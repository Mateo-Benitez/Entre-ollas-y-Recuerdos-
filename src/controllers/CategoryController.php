<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Category;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class CategoryController
{
  public function __construct(private readonly Category $categories) {}

  /** GET /api/admin/categories */
  public function index(Request $request, Response $response): Response
  {
    return json($response, $this->categories->listWithCounts());
  }

  /** POST /api/admin/categories */
  public function create(Request $request, Response $response): Response
  {
    $name = str_field(body($request)["name"] ?? "", 60, "El nombre", true);

    return json($response, ["id" => $this->categories->create($name)], 201);
  }

  /** PUT /api/admin/categories/{id} */
  public function rename(Request $request, Response $response, array $args): Response
  {
    $name = str_field(body($request)["name"] ?? "", 60, "El nombre", true);
    $this->categories->rename(id_field($args["id"]), $name);

    return json($response, ["ok" => true]);
  }

  /** PUT /api/admin/categories-order */
  public function reorder(Request $request, Response $response): Response
  {
    $ids = array_slice(array_filter(array_map("intval", (array) (body($request)["ids"] ?? []))), 0, 500);
    $this->categories->reorder($ids);

    return json($response, ["ok" => true]);
  }

  /** DELETE /api/admin/categories/{id} */
  public function delete(Request $request, Response $response, array $args): Response
  {
    if (!$this->categories->delete(id_field($args["id"]))) {
      throw ApiError::notFound();
    }

    return json($response, ["ok" => true]);
  }
}
