<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Admin;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Cuenta del administrador y otros usuarios del panel.
 */
final class AccountController
{
  public function __construct(private readonly Admin $admins) {}

  /** GET /api/admin/me */
  public function me(Request $request, Response $response): Response
  {
    return json($response, $request->getAttribute("admin"));
  }

  /** POST /api/admin/password */
  public function changePassword(Request $request, Response $response): Response
  {
    $me = $request->getAttribute("admin");
    $data = body($request);

    if (!$this->admins->checkPassword((int) $me["id"], (string) ($data["current"] ?? ""))) {
      throw ApiError::badRequest("La contraseña actual no es correcta.");
    }
    $this->admins->changePassword((int) $me["id"], $data["password"] ?? "");

    return json($response, ["ok" => true]);
  }

  /** GET /api/admin/admins */
  public function index(Request $request, Response $response): Response
  {
    return json($response, $this->admins->list());
  }

  /** POST /api/admin/admins */
  public function create(Request $request, Response $response): Response
  {
    $data = body($request);

    return json($response, ["id" => $this->admins->create($data["username"] ?? "", $data["password"] ?? "")], 201);
  }

  /** DELETE /api/admin/admins/{id} */
  public function delete(Request $request, Response $response, array $args): Response
  {
    $id = id_field($args["id"]);
    $me = $request->getAttribute("admin");

    if ($id === (int) $me["id"]) {
      throw ApiError::badRequest("No podés eliminar tu propio usuario.");
    }
    if ($this->admins->count() <= 1) {
      throw ApiError::badRequest("Tiene que quedar al menos un administrador.");
    }
    if (!$this->admins->delete($id)) {
      throw ApiError::notFound();
    }

    return json($response, ["ok" => true]);
  }
}
