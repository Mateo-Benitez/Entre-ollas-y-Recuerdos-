<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Zonas de entrega con su costo de envío.
 */
final class Zone extends Model
{
  /** Zonas activas, para la tienda. */
  public function active(): array
  {
    return $this->rows("SELECT id, name, cost FROM delivery_zones WHERE active = 1 ORDER BY sort_order, name");
  }

  public function list(): array
  {
    return $this->rows("SELECT * FROM delivery_zones ORDER BY sort_order, name");
  }

  public function exists(int $id): bool
  {
    return $this->row("SELECT id FROM delivery_zones WHERE id = ?", [$id]) !== null;
  }

  /** @param array{name: string, cost: int, active: int} $zone */
  public function create(array $zone): int
  {
    $order = (int) $this->value("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM delivery_zones");
    $this->run(
      "INSERT INTO delivery_zones (name, cost, active, sort_order) VALUES (?, ?, ?, ?)",
      [$zone["name"], $zone["cost"], $zone["active"], $order],
    );

    return $this->lastId();
  }

  public function update(int $id, array $zone): void
  {
    $this->run(
      "UPDATE delivery_zones SET name = ?, cost = ?, active = ? WHERE id = ?",
      [$zone["name"], $zone["cost"], $zone["active"], $id],
    );
  }

  public function delete(int $id): bool
  {
    return $this->run("DELETE FROM delivery_zones WHERE id = ?", [$id])->rowCount() > 0;
  }

  /** @return array{name: string, cost: int, active: int} */
  public static function validate(array $data): array
  {
    return [
      "name" => str_field($data["name"] ?? "", 80, "El nombre de la zona", true),
      "cost" => int_field($data["cost"] ?? "", "Costo de envío", 0, 10000000),
      "active" => !array_key_exists("active", $data) || bool_field($data["active"]) ? 1 : 0,
    ];
  }
}
