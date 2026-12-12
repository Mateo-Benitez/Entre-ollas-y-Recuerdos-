<?php

declare(strict_types=1);

namespace App\Models;

use ApiError;
use PDOException;

/**
 * Usuarios del panel de administración.
 */
final class Admin extends Model
{
  public function count(): int
  {
    return (int) $this->value("SELECT COUNT(*) FROM admins");
  }

  public function find(int $id): ?array
  {
    return $this->row("SELECT id, username FROM admins WHERE id = ?", [$id]);
  }

  public function findByUsername(string $username): ?array
  {
    return $this->row("SELECT * FROM admins WHERE username = ?", [$username]);
  }

  public function list(): array
  {
    return $this->rows("SELECT id, username, created_at, last_login FROM admins ORDER BY id");
  }

  public function create(mixed $username, mixed $password): int
  {
    $username = trim((string) $username);
    if (!preg_match("/^[a-zA-Z0-9._-]{3,32}$/", $username)) {
      throw ApiError::badRequest("El usuario debe tener entre 3 y 32 caracteres (letras, números, punto, guion).");
    }

    try {
      $this->run(
        "INSERT INTO admins (username, password_hash) VALUES (?, ?)",
        [$username, password_hash(self::validatePassword($password), PASSWORD_DEFAULT)],
      );
    } catch (PDOException $e) {
      throw self::isDuplicate($e) ? ApiError::badRequest("Ese usuario ya existe.") : $e;
    }

    return $this->lastId();
  }

  public function checkPassword(int $id, string $password): bool
  {
    $hash = (string) $this->value("SELECT password_hash FROM admins WHERE id = ?", [$id]);

    return password_verify($password, $hash);
  }

  public function changePassword(int $id, mixed $password): void
  {
    $this->run(
      "UPDATE admins SET password_hash = ? WHERE id = ?",
      [password_hash(self::validatePassword($password), PASSWORD_DEFAULT), $id],
    );
  }

  public function touchLogin(int $id): void
  {
    $this->run("UPDATE admins SET last_login = NOW() WHERE id = ?", [$id]);
  }

  public function delete(int $id): bool
  {
    return $this->run("DELETE FROM admins WHERE id = ?", [$id])->rowCount() > 0;
  }

  public static function validatePassword(mixed $password): string
  {
    if (!is_string($password) || strlen($password) < 8) {
      throw ApiError::badRequest("La contraseña debe tener al menos 8 caracteres.");
    }
    if (strlen($password) > 128) {
      throw ApiError::badRequest("La contraseña es demasiado larga.");
    }

    return $password;
  }
}
