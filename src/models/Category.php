<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;
use PDOException;

/**
 * Categorías de platos (Platos principales, Tartas, Postres…).
 */
final class Category extends Model
{
  /** @return list<array<string, mixed>> */
  public function list(): array
  {
    return $this->rows("SELECT id, name, sort_order FROM categories ORDER BY sort_order, name");
  }

  /** Con la cantidad de viandas de cada una (para el panel). */
  public function listWithCounts(): array
  {
    return $this->rows(
      "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
       FROM categories c ORDER BY sort_order, name",
    );
  }

  public function exists(int $id): bool
  {
    return $this->row("SELECT id FROM categories WHERE id = ?", [$id]) !== null;
  }

  public function create(string $name): int
  {
    $order = (int) $this->value("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories");

    try {
      $this->run("INSERT INTO categories (name, sort_order) VALUES (?, ?)", [$name, $order]);
    } catch (PDOException $e) {
      throw self::isDuplicate($e) ? ApiError::badRequest("Ya existe una categoría con ese nombre.") : $e;
    }

    return $this->lastId();
  }

  public function rename(int $id, string $name): void
  {
    if (!$this->exists($id)) {
      throw ApiError::notFound();
    }

    try {
      $this->run("UPDATE categories SET name = ? WHERE id = ?", [$name, $id]);
    } catch (PDOException $e) {
      throw self::isDuplicate($e) ? ApiError::badRequest("Ya existe una categoría con ese nombre.") : $e;
    }
  }

  /** @param list<int> $ids */
  public function reorder(array $ids): void
  {
    $this->database->runTransaction(function ($pdo) use ($ids) {
      $stmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
      foreach (array_values($ids) as $index => $id) {
        $stmt->execute([$index + 1, $id]);
      }
    });
  }

  /** Las viandas de la categoría quedan "sin categoría". */
  public function delete(int $id): bool
  {
    return $this->run("DELETE FROM categories WHERE id = ?", [$id])->rowCount() > 0;
  }
}
