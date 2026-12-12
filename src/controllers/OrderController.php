<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Pedidos recibidos (panel).
 */
final class OrderController
{
  public function __construct(private readonly Order $orders) {}

  /** GET /api/admin/orders?status=... */
  public function index(Request $request, Response $response): Response
  {
    $query = $request->getQueryParams();

    return json($response, $this->orders->list((string) ($query["status"] ?? ""), (int) ($query["limit"] ?? 100)));
  }

  /** PATCH /api/admin/orders/{id} */
  public function setStatus(Request $request, Response $response, array $args): Response
  {
    $this->orders->setStatus(id_field($args["id"]), (string) (body($request)["status"] ?? ""));

    return json($response, ["ok" => true]);
  }
}
