<?php

use Slim\Views\PhpRenderer;
use Psr\Http\Message\ResponseInterface;

/**
 * Renderiza una vista con un layout intermedio opcional, envuelto en el layout base.
 *
 * Flujo de renderizado:
 *   $template → [$layout →] layouts/base.php → $response
 *
 * @param  array<string, mixed> $data  Variables para la plantilla y el layout.
 */
function view(
  PhpRenderer $renderer,
  ResponseInterface $response,
  string $template,
  array $data = [],
  ?string $layout = null,
): ResponseInterface {
  $page = $renderer->fetch($template, $data);

  $content = $layout
    ? $renderer->fetch($layout, [...$data, "content" => $page])
    : $page;

  return $renderer->render($response, "layouts/base.php", [
    ...$data,
    "content" => $content,
  ]);
}

/**
 * Carpeta del sitio vista desde el navegador.
 * Con XAMPP en htdocs/entre-ollas-y-recuerdos es "/entre-ollas-y-recuerdos";
 * con `composer serve` es "" (raíz). Se puede forzar con BASE_PATH en el .env.
 */
function base_path(): string
{
  static $base = null;
  if ($base !== null) {
    return $base;
  }

  if (isset($_ENV["BASE_PATH"]) && $_ENV["BASE_PATH"] !== "") {
    return $base = rtrim($_ENV["BASE_PATH"], "/");
  }

  $script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
  $scriptDir = rtrim(dirname($script), "/");
  $uri = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";

  // Si se entra por la carpeta raíz del proyecto, el .htaccess reescribe a public/
  if ($scriptDir !== "" && !str_starts_with($uri, $scriptDir . "/") && $uri !== $scriptDir) {
    $scriptDir = rtrim(dirname($scriptDir), "/");
  }

  return $base = $scriptDir === "/" ? "" : $scriptDir;
}

/**
 * Arma una URL interna del sitio, ej: url("/admin") → "/entre-ollas-y-recuerdos/admin".
 */
function url(string $path = "/"): string
{
  return base_path() . "/" . ltrim($path, "/");
}
