<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;

/**
 * Configuración del negocio: WhatsApp, horarios, envíos, formas de pago, etc.
 * Se guarda en la tabla settings como clave → valor JSON.
 */
final class Setting extends Model
{
  /** Datos que se pueden mostrar a los clientes en la tienda. */
  public const PUBLIC_KEYS = [
    "business_name", "slogan", "about", "logo", "hero_image", "phone", "email", "instagram", "address",
    "business_hours", "hours_note", "service_days", "orders_enabled", "accept_orders_when_closed",
    "delivery_enabled", "pickup_enabled", "pickup_address", "delivery_info", "pickup_info",
    "min_order", "payment_methods",
  ];

  /** @return array<string, mixed> */
  public function all(): array
  {
    $out = [];

    foreach ($this->rows("SELECT `key`, `value` FROM settings") as $row) {
      $out[$row["key"]] = json_decode((string) $row["value"], true);
    }

    return $out;
  }

  public function get(string $key): mixed
  {
    return $this->all()[$key] ?? null;
  }

  /** @param array<string, mixed> $values */
  public function save(array $values): void
  {
    $this->database->runTransaction(function ($pdo) use ($values) {
      $stmt = $pdo->prepare(
        "INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
      );
      foreach ($values as $key => $value) {
        $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
      }
    });
  }

  /** Configuración con las URLs de las imágenes listas para el navegador. */
  public function forDisplay(): array
  {
    $settings = $this->all();
    $settings["logo"] = image_url($settings["logo"] ?? null);
    $settings["hero_image"] = image_url($settings["hero_image"] ?? null);

    return $settings;
  }

  /** Lo que ve el cliente (sin datos internos). */
  public function forStore(): array
  {
    $all = $this->forDisplay();
    $out = [];
    foreach (self::PUBLIC_KEYS as $key) {
      $out[$key] = $all[$key] ?? null;
    }
    $whatsapp = normalize_whatsapp($all["whatsapp"] ?? "");
    $out["whatsapp"] = is_valid_whatsapp($whatsapp) ? $whatsapp : null;

    return $out;
  }

  /**
   * Valida lo que llega desde el panel → Configuración.
   *
   * @param array<string, mixed> $data
   * @return array<string, mixed>
   */
  public function validate(array $data): array
  {
    $out = [];
    $text = [
      "business_name" => 80, "slogan" => 120, "about" => 1500, "phone" => 40, "email" => 120,
      "instagram" => 80, "address" => 200, "hours_note" => 300, "pickup_address" => 200,
      "delivery_info" => 600, "pickup_info" => 600,
    ];

    foreach ($text as $key => $max) {
      if (array_key_exists($key, $data)) {
        $out[$key] = str_field($data[$key], $max, "Un campo");
      }
    }
    if (array_key_exists("business_name", $out) && $out["business_name"] === "") {
      throw ApiError::badRequest("El nombre del negocio es obligatorio.");
    }
    if (!empty($out["email"]) && !filter_var($out["email"], FILTER_VALIDATE_EMAIL)) {
      throw ApiError::badRequest("El email no es válido.");
    }
    if (array_key_exists("instagram", $out)) {
      $out["instagram"] = preg_replace(["#^@#", "#^https?://(www\.)?instagram\.com/#", "#/.*$#"], "", $out["instagram"]);
    }

    if (array_key_exists("whatsapp", $data)) {
      $whatsapp = normalize_whatsapp($data["whatsapp"]);
      if ($whatsapp !== "" && !is_valid_whatsapp($whatsapp)) {
        throw ApiError::badRequest(
          "El número de WhatsApp debe tener entre 8 y 15 dígitos, con código de país (ej: 5491112345678).",
        );
      }
      $out["whatsapp"] = $whatsapp;
    }

    foreach (["orders_enabled", "accept_orders_when_closed", "delivery_enabled", "pickup_enabled"] as $key) {
      if (array_key_exists($key, $data)) {
        $out[$key] = bool_field($data[$key]);
      }
    }

    if (array_key_exists("min_order", $data)) {
      $out["min_order"] = int_field($data["min_order"] === "" ? 0 : $data["min_order"], "Pedido mínimo", 0, 100000000);
    }

    if (array_key_exists("business_hours", $data)) {
      if (!is_array($data["business_hours"])) {
        throw ApiError::badRequest("Horarios inválidos.");
      }
      $hours = [];
      $timePattern = "/^([01]\d|2[0-3]):[0-5]\d$/";
      foreach (range(1, 7) as $day) {
        $row = [];
        foreach ($data["business_hours"] as $item) {
          if ((int) ($item["day"] ?? 0) === $day) {
            $row = $item;
          }
        }
        $open = preg_match($timePattern, (string) ($row["open"] ?? "")) ? $row["open"] : "09:00";
        $close = preg_match($timePattern, (string) ($row["close"] ?? "")) ? $row["close"] : "18:00";
        $enabled = bool_field($row["enabled"] ?? false);
        if ($enabled && $close <= $open) {
          throw ApiError::badRequest("En los horarios, la hora de cierre debe ser posterior a la de apertura.");
        }
        $hours[] = ["day" => $day, "enabled" => $enabled, "open" => $open, "close" => $close];
      }
      $out["business_hours"] = $hours;
    }

    if (array_key_exists("service_days", $data)) {
      if (!is_array($data["service_days"])) {
        throw ApiError::badRequest("Días inválidos.");
      }
      $days = array_values(array_unique(array_filter(
        array_map("intval", $data["service_days"]),
        static fn(int $day): bool => $day >= 1 && $day <= 7,
      )));
      sort($days);
      $out["service_days"] = $days;
    }

    if (array_key_exists("payment_methods", $data)) {
      if (!is_array($data["payment_methods"])) {
        throw ApiError::badRequest("Formas de pago inválidas.");
      }
      $methods = [];
      foreach ($data["payment_methods"] as $method) {
        $method = str_field($method, 40, "Forma de pago");
        if ($method !== "" && !in_array($method, $methods, true)) {
          $methods[] = $method;
        }
      }
      $out["payment_methods"] = array_slice($methods, 0, 10);
    }

    $merged = array_merge($this->all(), $out);
    if (empty($merged["delivery_enabled"]) && empty($merged["pickup_enabled"])) {
      throw ApiError::badRequest("Tiene que haber al menos una forma de entrega habilitada (envío o retiro).");
    }

    return $out;
  }
}
