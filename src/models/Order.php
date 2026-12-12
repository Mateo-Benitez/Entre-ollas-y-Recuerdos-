<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;
use Database;

/**
 * Pedidos: se validan contra la base de datos, se calculan los importes en el servidor
 * (nunca se usan precios enviados por el navegador) y se arma el mensaje de WhatsApp.
 */
final class Order extends Model
{
  public const STATUSES = ["generado", "enviado", "confirmado", "entregado", "cancelado"];
  private const MAX_QTY = 50;

  public function __construct(
    Database $database,
    private readonly Setting $settings,
    private readonly Menu $menus,
    private readonly Zone $zones,
  ) {
    parent::__construct($database);
  }

  /**
   * @param array<string, mixed> $payload { items: [{product_id, day, qty}], customer: {...} }
   * @return array<string, mixed>
   */
  public function build(array $payload): array
  {
    $s = $this->settings->all();

    if (empty($s["orders_enabled"])) {
      throw ApiError::badRequest("En este momento no estamos tomando pedidos.");
    }

    $whatsapp = normalize_whatsapp($s["whatsapp"] ?? "");
    if (!is_valid_whatsapp($whatsapp)) {
      throw ApiError::badRequest("El negocio todavía no configuró su número de WhatsApp.");
    }

    if (empty($s["accept_orders_when_closed"]) && !Dates::openStatus($s["business_hours"] ?? [])["is_open"]) {
      throw ApiError::badRequest("Estamos cerrados en este momento. Revisá nuestros horarios de atención.");
    }

    $menu = $this->menus->current();
    if ($menu === null) {
      throw ApiError::badRequest("No hay un menú disponible en este momento.");
    }

    $lines = $this->buildLines($payload["items"] ?? null, (int) $menu["id"]);
    $subtotal = array_sum(array_column($lines, "subtotal"));

    // --- Datos del cliente
    $customer = is_array($payload["customer"] ?? null) ? $payload["customer"] : [];

    $name = clean_line($customer["name"] ?? "", 80);
    if (mb_strlen($name) < 2) {
      throw ApiError::badRequest("Ingresá tu nombre.", "name");
    }

    $method = $customer["delivery_method"] ?? "";
    if (!in_array($method, ["envio", "retiro"], true)) {
      throw ApiError::badRequest("Elegí la forma de entrega.", "delivery_method");
    }
    if ($method === "envio" && empty($s["delivery_enabled"])) {
      throw ApiError::badRequest("Por el momento no hacemos envíos.", "delivery_method");
    }
    if ($method === "retiro" && empty($s["pickup_enabled"])) {
      throw ApiError::badRequest("Por el momento no hay retiro en el local.", "delivery_method");
    }

    $address = "";
    $zoneName = "";
    $deliveryCost = 0;
    if ($method === "envio") {
      $address = clean_line($customer["address"] ?? "", 200);
      if (mb_strlen($address) < 5) {
        throw ApiError::badRequest("Ingresá la dirección de entrega.", "address");
      }

      $zones = $this->zones->active();
      if ($zones !== []) {
        $zone = null;
        foreach ($zones as $candidate) {
          if ((int) $candidate["id"] === (int) ($customer["zone_id"] ?? 0)) {
            $zone = $candidate;
          }
        }
        if ($zone === null) {
          throw ApiError::badRequest("Elegí tu zona de entrega.", "zone_id");
        }
        $zoneName = (string) $zone["name"];
        $deliveryCost = (int) $zone["cost"];
      }
    }

    $minOrder = (int) ($s["min_order"] ?? 0);
    if ($method === "envio" && $minOrder > 0 && $subtotal < $minOrder) {
      throw ApiError::badRequest("El pedido mínimo para envío es de " . money($minOrder) . ".", "items");
    }

    $payment = "";
    $methods = is_array($s["payment_methods"] ?? null) ? $s["payment_methods"] : [];
    if ($methods !== []) {
      $payment = clean_line($customer["payment_method"] ?? "", 60);
      if (!in_array($payment, $methods, true)) {
        throw ApiError::badRequest("Elegí la forma de pago.", "payment_method");
      }
    }

    $notes = clean_text($customer["notes"] ?? "", 500);
    $total = $subtotal + $deliveryCost;
    $code = strtoupper(bin2hex(random_bytes(3)));

    $order = [
      "code" => $code,
      "lines" => $lines,
      "subtotal" => $subtotal,
      "delivery_cost" => $deliveryCost,
      "total" => $total,
      "customer" => [
        "name" => $name,
        "address" => $address,
        "delivery_method" => $method,
        "zone_name" => $zoneName,
        "payment_method" => $payment,
        "notes" => $notes,
      ],
    ];
    $order["message"] = self::message($order);
    $order["whatsapp_url"] = "https://wa.me/$whatsapp?text=" . rawurlencode($order["message"]);

    return $order;
  }

  /** @return list<array<string, mixed>> */
  private function buildLines(mixed $items, int $menuId): array
  {
    $items = is_array($items) ? $items : [];
    if ($items === []) {
      throw ApiError::badRequest("El carrito está vacío.");
    }
    if (count($items) > 60) {
      throw ApiError::badRequest("El pedido tiene demasiados productos.");
    }

    // Junta las líneas repetidas (misma vianda y mismo día)
    $merged = [];
    foreach ($items as $item) {
      $productId = $item["product_id"] ?? null;
      $day = $item["day"] ?? 0;
      $qty = $item["qty"] ?? null;

      if (!is_int($productId) || !is_int($day) || $day < 0 || $day > 7) {
        throw ApiError::badRequest("Hay un producto inválido en el carrito.");
      }
      if (!is_int($qty) || $qty < 1 || $qty > self::MAX_QTY) {
        throw ApiError::badRequest("La cantidad de cada producto debe ser entre 1 y " . self::MAX_QTY . ".");
      }
      $key = "$productId:$day";
      $merged[$key] = ($merged[$key] ?? 0) + $qty;
    }

    $index = $this->menus->itemIndex($menuId);
    $lines = [];
    foreach ($merged as $key => $qty) {
      $product = $index[$key] ?? null;
      if ($product === null) {
        throw ApiError::badRequest("Uno de los productos ya no está en el menú. Actualizá la página.", "items");
      }
      if (!$product["available"]) {
        throw ApiError::badRequest("\"{$product['name']}\" está agotado. Quitalo del carrito para continuar.", "items");
      }
      if ($qty > self::MAX_QTY) {
        throw ApiError::badRequest("Máximo " . self::MAX_QTY . " unidades de \"{$product['name']}\".");
      }

      $day = (int) $product["day"];
      $lines[] = [
        "product_id" => (int) $product["id"],
        "day" => $day,
        "day_name" => $day !== 0 ? Dates::DAY_NAMES[$day] : "",
        "name" => $product["name"],
        "qty" => $qty,
        "unit_price" => (int) $product["price"],
        "subtotal" => (int) $product["price"] * $qty,
      ];
    }

    // Ordenadas por día (los de "cualquier día" al final) y por nombre
    usort($lines, static fn($a, $b) => (($a["day"] ?: 8) <=> ($b["day"] ?: 8)) ?: strcmp($a["name"], $b["name"]));

    return $lines;
  }

  /** Mensaje que se abre en WhatsApp con todo el detalle del pedido. */
  private static function message(array $order): string
  {
    $customer = $order["customer"];
    $lines = ["¡Hola! Quiero realizar el siguiente pedido:", ""];

    $hasDays = array_filter($order["lines"], static fn($line) => $line["day"] !== 0) !== [];
    $lastDay = null;
    foreach ($order["lines"] as $line) {
      if ($hasDays && $line["day"] !== $lastDay) {
        if ($lastDay !== null) {
          $lines[] = "";
        }
        $lines[] = "*" . ($line["day"] !== 0 ? $line["day_name"] : "Para cualquier día") . "*";
        $lastDay = $line["day"];
      }
      $lines[] = "{$line['qty']}x {$line['name']} - " . money($line["subtotal"]);
    }

    $lines[] = "";
    if ($customer["delivery_method"] === "envio") {
      $zone = $customer["zone_name"] !== "" ? " ({$customer['zone_name']})" : "";
      $lines[] = "Subtotal: " . money($order["subtotal"]);
      $lines[] = "Envío$zone: " . ($order["delivery_cost"] > 0 ? money($order["delivery_cost"]) : "a coordinar");
    }
    $lines[] = "*Total: " . money($order["total"]) . "*";
    $lines[] = "";
    $lines[] = "Nombre: {$customer['name']}";
    $lines[] = "Forma de entrega: " . ($customer["delivery_method"] === "envio" ? "Envío a domicilio" : "Retiro en el local");
    if ($customer["delivery_method"] === "envio") {
      $lines[] = "Dirección: {$customer['address']}" . ($customer["zone_name"] !== "" ? " ({$customer['zone_name']})" : "");
    }
    if ($customer["payment_method"] !== "") {
      $lines[] = "Forma de pago: {$customer['payment_method']}";
    }
    $lines[] = "Observaciones: " . ($customer["notes"] !== "" ? $customer["notes"] : "-");
    $lines[] = "";
    $lines[] = "Pedido N° {$order['code']}";
    $lines[] = "¡Muchas gracias!";

    return implode("\n", $lines);
  }

  public function save(array $order): void
  {
    $c = $order["customer"];
    $this->run(
      "INSERT INTO orders (code, customer_name, address, delivery_method, zone_name, payment_method, notes,
                           items_json, subtotal, delivery_cost, total, message)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
      [
        $order["code"], $c["name"], $c["address"], $c["delivery_method"], $c["zone_name"], $c["payment_method"], $c["notes"],
        json_encode($order["lines"], JSON_UNESCAPED_UNICODE), $order["subtotal"], $order["delivery_cost"], $order["total"], $order["message"],
      ],
    );
  }

  /** El cliente tocó "Finalizar pedido por WhatsApp". */
  public function markSent(string $code): void
  {
    $this->run("UPDATE orders SET status = 'enviado' WHERE code = ? AND status = 'generado'", [strtoupper($code)]);
  }

  /** Pedidos para el panel. Sin filtro, oculta los que nunca se enviaron. */
  public function list(string $status = "", int $limit = 100): array
  {
    $limit = min(max($limit, 1), 500);
    $rows = in_array($status, self::STATUSES, true)
      ? $this->rows("SELECT * FROM orders WHERE status = ? ORDER BY id DESC LIMIT $limit", [$status])
      : $this->rows("SELECT * FROM orders WHERE status <> 'generado' ORDER BY id DESC LIMIT $limit");

    foreach ($rows as &$row) {
      $row["items"] = json_decode((string) $row["items_json"], true);
      unset($row["items_json"]);
    }

    return $rows;
  }

  public function setStatus(int $id, string $status): void
  {
    if (!in_array($status, self::STATUSES, true)) {
      throw ApiError::badRequest("Estado inválido.");
    }
    if ($this->row("SELECT id FROM orders WHERE id = ?", [$id]) === null) {
      throw ApiError::notFound();
    }
    $this->run("UPDATE orders SET status = ? WHERE id = ?", [$status, $id]);
  }

  public function countLastWeek(): int
  {
    return (int) $this->value(
      "SELECT COUNT(*) FROM orders WHERE status <> 'generado' AND created_at >= NOW() - INTERVAL 7 DAY",
    );
  }
}
