<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Fechas y horarios en la zona horaria del negocio (Argentina).
 */
final class Dates
{
  public const DAY_NAMES = ["Toda la semana", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo"];

  public static function today(): string
  {
    return date("Y-m-d");
  }

  /** 1 = lunes … 7 = domingo */
  public static function weekday(): int
  {
    return (int) date("N");
  }

  /**
   * ¿Está abierto ahora según los horarios configurados?
   *
   * @param list<array{day: int, enabled: bool, open: string, close: string}>|null $hours
   * @return array{is_open: bool, weekday: int, today: string}
   */
  public static function openStatus(?array $hours): array
  {
    $weekday = self::weekday();
    $time = date("H:i");
    $today = null;

    foreach ($hours ?? [] as $row) {
      if ((int) $row["day"] === $weekday) {
        $today = $row;
      }
    }

    $isOpen = $today !== null && $today["enabled"] && $time >= $today["open"] && $time < $today["close"];

    return ["is_open" => $isOpen, "weekday" => $weekday, "today" => self::today()];
  }

  /** Suma días a una fecha YYYY-MM-DD. */
  public static function addDays(?string $date, int $days): ?string
  {
    return $date ? date("Y-m-d", strtotime("$date +$days days")) : null;
  }
}
