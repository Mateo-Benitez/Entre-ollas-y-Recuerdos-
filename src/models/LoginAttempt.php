<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Intentos fallidos de ingreso: después de 5 en 15 minutos se bloquea un rato.
 */
final class LoginAttempt extends Model
{
  private const MAX_FAILS = 5;

  public function isBlocked(string $ip, string $username): bool
  {
    $this->run("DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY");

    $fails = (int) $this->value(
      "SELECT COUNT(*) FROM login_attempts
       WHERE ip = ? AND username = ? AND created_at > NOW() - INTERVAL 15 MINUTE",
      [$ip, $username],
    );

    return $fails >= self::MAX_FAILS;
  }

  public function register(string $ip, string $username): void
  {
    $this->run("INSERT INTO login_attempts (ip, username) VALUES (?, ?)", [$ip, $username]);
  }

  public function clear(string $ip, string $username): void
  {
    $this->run("DELETE FROM login_attempts WHERE ip = ? AND username = ?", [$ip, $username]);
  }
}
