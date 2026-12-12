<?php

declare(strict_types=1);

namespace App\Middleware;

use ApiError;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Throwable;

/**
 * Convierte los errores de la API en respuestas JSON { error, field } que el navegador sabe mostrar.
 */
final class JsonErrors implements MiddlewareInterface
{
  public function __construct(
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly bool $debug = false,
  ) {}

  public function process(Request $request, RequestHandler $handler): Response
  {
    try {
      return $handler->handle($request);
    } catch (ApiError $e) {
      return json($this->responseFactory->createResponse(), ["error" => $e->getMessage(), "field" => $e->field], $e->status);
    } catch (Throwable $e) {
      error_log((string) $e);
      $message = str_contains($e->getMessage(), "conexión a la base de datos")
        ? "No se pudo conectar con la base de datos. Revisá que MySQL esté iniciado en XAMPP y los datos del archivo .env."
        : ($this->debug ? $e->getMessage() : "Ocurrió un error inesperado. Intentá nuevamente.");

      return json($this->responseFactory->createResponse(), ["error" => $message], 500);
    }
  }
}
