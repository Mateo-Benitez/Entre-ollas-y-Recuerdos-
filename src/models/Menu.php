<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;

/**
 * Menús semanales y qué vianda se ofrece cada día (día 0 = todos los días).
 */
final class Menu extends Model
{
  /**
   * Menú vigente: activo y dentro de su rango de fechas (si tiene).
   * Si hay varios, gana el que empieza más tarde. Así se puede "programar"
   * un menú: se crea activo con fecha futura y aparece solo ese día.
   */
  public function current(): ?array
  {
    $today = Dates::today();

    return $this->row(
      "SELECT * FROM weekly_menus
       WHERE active = 1
         AND (start_date IS NULL OR start_date <= ?)
         AND (end_date   IS NULL OR end_date   >= ?)
       ORDER BY start_date IS NULL, start_date DESC, id DESC
       LIMIT 1",
      [$today, $today],
    );
  }

  /** Platos de un menú con los días en que se ofrece cada uno (para la tienda). */
  public function products(int $menuId): array
  {
    $rows = $this->rows(
      "SELECT p.id, p.name, p.description, p.ingredients, p.price, p.image, p.available,
              p.category_id, c.name AS category_name, mi.day
       FROM menu_items mi
       JOIN products p ON p.id = mi.product_id
       LEFT JOIN categories c ON c.id = p.category_id
       WHERE mi.menu_id = ?
       ORDER BY mi.day, COALESCE(c.sort_order, 9999), mi.sort_order, p.name",
      [$menuId],
    );

    $products = [];
    foreach ($rows as $row) {
      $id = (int) $row["id"];
      if (!isset($products[$id])) {
        $products[$id] = [
          "id" => $id,
          "name" => $row["name"],
          "description" => $row["description"],
          "ingredients" => $row["ingredients"],
          "price" => (int) $row["price"],
          "image" => image_url($row["image"]),
          "available" => (bool) $row["available"],
          "category_id" => $row["category_id"] === null ? null : (int) $row["category_id"],
          "category_name" => $row["category_name"] ?? "Otros",
          "days" => [],
        ];
      }
      $products[$id]["days"][] = (int) $row["day"];
    }

    return array_values($products);
  }

  /** Platos del menú indexados por "idVianda:día", para validar pedidos. */
  public function itemIndex(int $menuId): array
  {
    $index = [];
    foreach ($this->rows(
      "SELECT p.id, p.name, p.price, p.available, mi.day
       FROM menu_items mi JOIN products p ON p.id = mi.product_id WHERE mi.menu_id = ?",
      [$menuId],
    ) as $row) {
      $index[$row["id"] . ":" . $row["day"]] = $row;
    }

    return $index;
  }

  /** Todos los menús, para el panel. */
  public function list(): array
  {
    $current = $this->current();
    $rows = $this->rows(
      "SELECT m.*, (SELECT COUNT(*) FROM menu_items mi WHERE mi.menu_id = m.id) AS item_count
       FROM weekly_menus m ORDER BY COALESCE(m.start_date, DATE(m.created_at)) DESC, m.id DESC",
    );

    return array_map(
      static fn(array $menu): array => [...$menu, "is_current" => $current !== null && (int) $current["id"] === (int) $menu["id"]],
      $rows,
    );
  }

  public function find(int $id): ?array
  {
    $menu = $this->row("SELECT * FROM weekly_menus WHERE id = ?", [$id]);
    if ($menu === null) {
      return null;
    }

    $menu["items"] = $this->rows(
      "SELECT product_id, day, sort_order FROM menu_items WHERE menu_id = ? ORDER BY day, sort_order",
      [$id],
    );
    $current = $this->current();
    $menu["is_current"] = $current !== null && (int) $current["id"] === $id;

    return $menu;
  }

  public function exists(int $id): bool
  {
    return $this->row("SELECT id FROM weekly_menus WHERE id = ?", [$id]) !== null;
  }

  public function create(array $fields): int
  {
    $this->run(
      "INSERT INTO weekly_menus (title, start_date, end_date, notes, active) VALUES (?, ?, ?, ?, ?)",
      [$fields["title"], $fields["start_date"], $fields["end_date"], $fields["notes"], $fields["active"]],
    );

    return $this->lastId();
  }

  public function update(int $id, array $fields): void
  {
    $this->run(
      "UPDATE weekly_menus SET title = ?, start_date = ?, end_date = ?, notes = ?, active = ? WHERE id = ?",
      [$fields["title"], $fields["start_date"], $fields["end_date"], $fields["notes"], $fields["active"], $id],
    );
  }

  public function setActive(int $id, bool $active): void
  {
    $this->run("UPDATE weekly_menus SET active = ? WHERE id = ?", [$active ? 1 : 0, $id]);
  }

  /**
   * Reemplaza todos los platos del menú.
   *
   * @param list<array{product_id: int, day: int}> $items
   */
  public function replaceItems(int $id, array $items): void
  {
    $this->database->runTransaction(function ($pdo) use ($id, $items) {
      $pdo->prepare("DELETE FROM menu_items WHERE menu_id = ?")->execute([$id]);

      foreach (array_chunk($items, 200) as $chunkIndex => $chunk) {
        $values = [];
        foreach ($chunk as $i => $item) {
          array_push($values, $id, $item["product_id"], $item["day"], $chunkIndex * 200 + $i);
        }
        $placeholders = implode(", ", array_fill(0, count($chunk), "(?, ?, ?, ?)"));
        $pdo->prepare("INSERT INTO menu_items (menu_id, product_id, day, sort_order) VALUES $placeholders")
          ->execute($values);
      }

      $pdo->prepare("UPDATE weekly_menus SET updated_at = NOW() WHERE id = ?")->execute([$id]);
    });
  }

  /** Copia un menú con las fechas corridas una semana. Queda inactivo. */
  public function duplicate(int $id): int
  {
    $source = $this->row("SELECT * FROM weekly_menus WHERE id = ?", [$id]);
    if ($source === null) {
      throw ApiError::notFound("El menú no existe.");
    }

    return $this->database->runTransaction(function ($pdo) use ($source, $id) {
      $pdo->prepare("INSERT INTO weekly_menus (title, start_date, end_date, notes, active) VALUES (?, ?, ?, ?, 0)")
        ->execute([
          mb_substr($source["title"] . " (copia)", 0, 80),
          Dates::addDays($source["start_date"], 7),
          Dates::addDays($source["end_date"], 7),
          $source["notes"],
        ]);
      $newId = (int) $pdo->lastInsertId();
      $pdo->prepare(
        "INSERT INTO menu_items (menu_id, product_id, day, sort_order)
         SELECT ?, product_id, day, sort_order FROM menu_items WHERE menu_id = ?",
      )->execute([$newId, $id]);

      return $newId;
    });
  }

  public function delete(int $id): bool
  {
    return $this->run("DELETE FROM weekly_menus WHERE id = ?", [$id])->rowCount() > 0;
  }

  public function count(): int
  {
    return (int) $this->value("SELECT COUNT(*) FROM weekly_menus");
  }

  public function itemCount(int $id): int
  {
    return (int) $this->value("SELECT COUNT(*) FROM menu_items WHERE menu_id = ?", [$id]);
  }

  /** Datos del formulario de menú, validados. */
  public static function validate(array $data): array
  {
    $start = str_field($data["start_date"] ?? "", 10) ?: null;
    $end = str_field($data["end_date"] ?? "", 10) ?: null;

    if ($start !== null && !valid_date($start)) {
      throw ApiError::badRequest("Fecha de inicio inválida.");
    }
    if ($end !== null && !valid_date($end)) {
      throw ApiError::badRequest("Fecha de fin inválida.");
    }
    if ($start !== null && $end !== null && $end < $start) {
      throw ApiError::badRequest("La fecha de fin no puede ser anterior a la de inicio.");
    }

    return [
      "title" => str_field($data["title"] ?? "", 80, "El nombre del menú", true),
      "start_date" => $start,
      "end_date" => $end,
      "notes" => str_field($data["notes"] ?? "", 400, "La nota"),
      "active" => bool_field($data["active"] ?? false) ? 1 : 0,
    ];
  }
}
