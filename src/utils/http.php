<?php

use Psr\Http\Message\ResponseInterface;

/**
 * Error que se le muestra al usuario, con su código HTTP.
 * El middleware JsonErrors lo convierte en una respuesta JSON: { error, field }.
 */
final class ApiError extends RuntimeException
{
  public function __construct(
    string $message,
    public readonly int $status = 400,
    public readonly ?string $field = null,
  ) {
    parent::__construct($message);
  }

  public static function badRequest(string $message, ?string $field = null): self
  {
    return new self($message, 400, $field);
  }

  public static function notFound(string $message = "No encontrado."): self
  {
    return new self($message, 404);
  }
}

/**
 * Redirige a otra ruta interna (se le agrega la carpeta del sitio).
 */
function redirect(ResponseInterface $response, string $to, int $status = 302): ResponseInterface
{
  return $response->withHeader("Location", url($to))->withStatus($status);
}

/**
 * Responde con JSON.
 */
function json(ResponseInterface $response, mixed $data, int $status = 200): ResponseInterface
{
  $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

  return $response
    ->withHeader("Content-Type", "application/json; charset=utf-8")
    ->withHeader("Cache-Control", "no-store")
    ->withStatus($status);
}

/**
 * Cuerpo de la petición como array (JSON o formulario).
 *
 * @return array<string, mixed>
 */
function body(\Psr\Http\Message\ServerRequestInterface $request): array
{
  $data = $request->getParsedBody();

  return is_array($data) ? $data : [];
}

function client_ip(): string
{
  return substr((string) ($_SERVER["REMOTE_ADDR"] ?? ""), 0, 45);
}
