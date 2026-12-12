<?php

/*
 * Validación y limpieza de datos que llegan desde los formularios.
 */

function str_field(mixed $value, int $max, string $label = "Campo", bool $required = false): string
{
  $text = trim((string) ($value ?? ""));

  if ($required && $text === "") {
    throw ApiError::badRequest("$label es obligatorio.");
  }
  if (mb_strlen($text) > $max) {
    throw ApiError::badRequest("$label es demasiado largo (máx. $max caracteres).");
  }

  return $text;
}

/**
 * Número entero positivo. Acepta "8.700", "$ 8700" o "8700".
 */
function int_field(mixed $value, string $label = "Valor", int $min = 0, int $max = 1000000000): int
{
  $text = str_replace([".", " ", "$"], "", (string) ($value ?? ""));
  $text = str_replace(",", ".", $text);

  if ($text === "" || !is_numeric($text)) {
    throw ApiError::badRequest("$label inválido.");
  }

  $number = (int) round((float) $text);

  if ($number < $min || $number > $max) {
    throw ApiError::badRequest("$label inválido.");
  }

  return $number;
}

function bool_field(mixed $value): bool
{
  return $value === true || $value === 1 || $value === "1" || $value === "true" || $value === "on";
}

/**
 * Id numérico de la URL. Si no es válido, responde 404.
 */
function id_field(mixed $value): int
{
  $text = (string) $value;

  if (!ctype_digit($text) || (int) $text < 1) {
    throw ApiError::notFound();
  }

  return (int) $text;
}

function valid_date(string $date): bool
{
  $parsed = DateTime::createFromFormat("Y-m-d", $date);

  return $parsed !== false && $parsed->format("Y-m-d") === $date;
}

/** Deja solo los dígitos del número de WhatsApp (formato internacional para wa.me). */
function normalize_whatsapp(mixed $raw): string
{
  return preg_replace("/\D/", "", (string) $raw) ?? "";
}

function is_valid_whatsapp(string $digits): bool
{
  return (bool) preg_match("/^\d{8,15}$/", $digits);
}

/** Formato de precio argentino: $9.500 */
function money(int $amount): string
{
  return "$" . number_format($amount, 0, ",", ".");
}

/** Texto de una línea: sin saltos ni caracteres de control. */
function clean_line(mixed $value, int $max): string
{
  $text = preg_replace("/[\x00-\x1F\x7F]/u", " ", (string) ($value ?? "")) ?? "";
  $text = trim(preg_replace("/\s+/u", " ", $text) ?? "");

  return mb_substr($text, 0, $max);
}

/** Texto de varias líneas (observaciones). */
function clean_text(mixed $value, int $max): string
{
  $text = preg_replace("/[\x00-\x09\x0B-\x1F\x7F]/u", "", (string) ($value ?? "")) ?? "";

  return mb_substr(trim($text), 0, $max);
}
