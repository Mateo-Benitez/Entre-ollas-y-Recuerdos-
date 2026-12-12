<?php

declare(strict_types=1);

namespace App\Models;

use Database;
use PDO;
use PDOException;
use PDOStatement;

/**
 * Base de los modelos: atajos para ejecutar consultas preparadas.
 */
abstract class Model
{
  public function __construct(protected readonly Database $database) {}

  protected function db(): PDO
  {
    return $this->database->getConnection();
  }

  /** @param array<int|string, mixed> $args */
  protected function run(string $sql, array $args = []): PDOStatement
  {
    $stmt = $this->db()->prepare($sql);
    $stmt->execute($args);

    return $stmt;
  }

  /** @return list<array<string, mixed>> */
  protected function rows(string $sql, array $args = []): array
  {
    return $this->run($sql, $args)->fetchAll();
  }

  /** @return array<string, mixed>|null */
  protected function row(string $sql, array $args = []): ?array
  {
    $row = $this->run($sql, $args)->fetch();

    return $row === false ? null : $row;
  }

  protected function value(string $sql, array $args = []): mixed
  {
    $value = $this->run($sql, $args)->fetchColumn();

    return $value === false ? null : $value;
  }

  protected function lastId(): int
  {
    return (int) $this->db()->lastInsertId();
  }

  protected static function isDuplicate(\Throwable $e): bool
  {
    return $e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062;
  }
}
