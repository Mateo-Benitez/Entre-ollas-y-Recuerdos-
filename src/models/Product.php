<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;

/**
 * Viandas: nombre, descripción, ingredientes, precio, foto, categoría y disponibilidad.
 */
final class Product extends Model
{
  /** Todas las viandas, para el panel. */
  public function list(): array
  {
    $rows = $this->rows(
      "SELECT p.*, c.name AS category_name FROM products p
       LEFT JOIN categories c ON c.id = p.category_id
       ORDER BY COALESCE(c.sort_order, 9999), p.name",
    );

    return array_map([self::class, "present"], $rows);
  }

  public function find(int $id): ?array
  {
    return $this->row("SELECT * FROM products WHERE id = ?", [$id]);
  }

  /** @return list<int> */
  public function ids(): array
  {
    return array_map("intval", array_column($this->rows("SELECT id FROM products"), "id"));
  }

  public function create(array $fields, ?string $image): int
  {
    $this->run(
      "INSERT INTO products (name, description, ingredients, price, category_id, available, image)
       VALUES (?, ?, ?, ?, ?, ?, ?)",
      [$fields["name"], $fields["description"], $fields["ingredients"], $fields["price"], $fields["category_id"], $fields["available"], $image],
    );

    return $this->lastId();
  }

  public function update(int $id, array $fields, ?string $image): void
  {
    $this->run(
      "UPDATE products SET name = ?, description = ?, ingredients = ?, price = ?, category_id = ?, available = ?, image = ?
       WHERE id = ?",
      [$fields["name"], $fields["description"], $fields["ingredients"], $fields["price"], $fields["category_id"], $fields["available"], $image, $id],
    );
  }

  public function setAvailable(int $id, bool $available): void
  {
    $this->run("UPDATE products SET available = ? WHERE id = ?", [$available ? 1 : 0, $id]);
  }

  public function setPrice(int $id, int $price): void
  {
    $this->run("UPDATE products SET price = ? WHERE id = ?", [$price, $id]);
  }

  /** También se quita de todos los menús. */
  public function delete(int $id): void
  {
    $this->run("DELETE FROM products WHERE id = ?", [$id]);
  }

  public function count(bool $onlySoldOut = false): int
  {
    return (int) $this->value("SELECT COUNT(*) FROM products" . ($onlySoldOut ? " WHERE available = 0" : ""));
  }

  /** Datos del formulario de vianda, validados. */
  public static function validate(array $data, Category $categories): array
  {
    $categoryId = ($data["category_id"] ?? "") !== "" ? (int) $data["category_id"] : null;
    if ($categoryId !== null && !$categories->exists($categoryId)) {
      throw ApiError::badRequest("La categoría no existe.");
    }

    return [
      "name" => str_field($data["name"] ?? "", 100, "El nombre", true),
      "description" => str_field($data["description"] ?? "", 600, "La descripción"),
      "ingredients" => str_field($data["ingredients"] ?? "", 600, "Los ingredientes"),
      "price" => int_field($data["price"] ?? "", "Precio", 0, 100000000),
      "category_id" => $categoryId,
      "available" => !array_key_exists("available", $data) || bool_field($data["available"]) ? 1 : 0,
    ];
  }

  /** Formato para el navegador: números como números y la foto como URL. */
  public static function present(array $row): array
  {
    $row["id"] = (int) $row["id"];
    $row["price"] = (int) $row["price"];
    $row["available"] = (int) $row["available"];
    $row["category_id"] = $row["category_id"] === null ? null : (int) $row["category_id"];
    $row["image"] = image_url($row["image"]);

    return $row;
  }
}
