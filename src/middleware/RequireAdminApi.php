<?php

declare(strict_types=1);

namespace App\Middleware;

use ApiError;
use App\Models\Admin;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/**
 * API del panel: exige sesión iniciada y protege contra CSRF
 * (las modificaciones tienen que venir del propio panel, con el encabezado X-Requested-With).
 * Deja el administrador en el atributo "admin" de la petición.
 */
final class RequireAdminApi implements MiddlewareInterface
{
  public function __construct(private readonly Admin $admins) {}

  public function process(Request $request, RequestHandler $handler): Response
  {
    $admin = !empty($_SESSION["admin_id"]) ? $this->admins->find((int) $_SESSION["admin_id"]) : null;

    if ($admin === null) {
      unset($_SESSION["admin_id"]);
      throw new ApiError("Sesión expirada. Volvé a ingresar.", 401);
    }

    if ($request->getMethod() !== "GET" && $request->getHeaderLine("X-Requested-With") !== "fetch") {
      throw new ApiError("Solicitud no permitida.", 403);
    }

    return $handler->handle($request->withAttribute("admin", $admin));
  }
}
