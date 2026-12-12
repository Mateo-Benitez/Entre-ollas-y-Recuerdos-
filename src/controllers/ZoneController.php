<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Zone;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Zonas de entrega (panel → Configuración).
 */
final class ZoneController
{
  public function __construct(private readonly Zone $zones) {}

  public function index(Request $request, Response $response): Response
  {
    return json($response, $this->zones->list());
  }

  public function create(Request $request, Response $response): Response
  {
    return json($response, ["id" => $this->zones->create(Zone::validate(body($request)))], 201);
  }

  public function update(Request $request, Response $response, array $args): Response
  {
    $id = id_field($args["id"]);
    $fields = Zone::validate(body($request));
    if (!$this->zones->exists($id)) {
      throw ApiError::notFound();
    }
    $this->zones->update($id, $fields);

    return json($response, ["ok" => true]);
  }

  public function delete(Request $request, Response $response, array $args): Response
  {
    if (!$this->zones->delete(id_field($args["id"]))) {
      throw ApiError::notFound();
    }

    return json($response, ["ok" => true]);
  }
}
