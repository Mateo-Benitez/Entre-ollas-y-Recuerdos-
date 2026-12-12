<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Menu;
use App\Models\Product;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Menús semanales (panel).
 */
final class MenuController
{
  public function __construct(
    private readonly Menu $menus,
    private readonly Product $products,
  ) {}

  /** GET /api/admin/menus */
  public function index(Request $request, Response $response): Response
  {
    return json($response, $this->menus->list());
  }

  /** GET /api/admin/menus/{id} */
  public function show(Request $request, Response $response, array $args): Response
  {
    $menu = $this->menus->find(id_field($args["id"])) ?? throw ApiError::notFound("El menú no existe.");

    return json($response, $menu);
  }

  /** POST /api/admin/menus */
  public function create(Request $request, Response $response): Response
  {
    return json($response, ["id" => $this->menus->create(Menu::validate(body($request)))], 201);
  }

  /** PUT /api/admin/menus/{id} */
  public function update(Request $request, Response $response, array $args): Response
  {
    $id = $this->existing($args);
    $this->menus->update($id, Menu::validate(body($request)));

    return json($response, ["ok" => true]);
  }

  /** PATCH /api/admin/menus/{id} — activar o desactivar */
  public function toggle(Request $request, Response $response, array $args): Response
  {
    $id = $this->existing($args);
    $data = body($request);
    if (!array_key_exists("active", $data)) {
      throw ApiError::badRequest("Nada para actualizar.");
    }
    $this->menus->setActive($id, bool_field($data["active"]));

    return json($response, ["ok" => true]);
  }

  /** PUT /api/admin/menus/{id}/items — reemplaza los platos: [{ product_id, day }] */
  public function saveItems(Request $request, Response $response, array $args): Response
  {
    $id = $this->existing($args);
    $items = body($request)["items"] ?? [];
    $items = is_array($items) ? $items : [];
    if (count($items) > 2000) {
      throw ApiError::badRequest("Demasiados platos.");
    }

    $valid = array_flip($this->products->ids());
    $clean = [];
    $seen = [];
    foreach ($items as $item) {
      $productId = (int) ($item["product_id"] ?? 0);
      $day = $item["day"] ?? -1;
      if (!is_int($day) || $day < 0 || $day > 7) {
        throw ApiError::badRequest("Día inválido.");
      }
      if (!isset($valid[$productId])) {
        throw ApiError::badRequest("Uno de los platos no existe.");
      }
      if (isset($seen["$productId:$day"])) {
        continue;
      }
      $seen["$productId:$day"] = true;
      $clean[] = ["product_id" => $productId, "day" => $day];
    }

    $this->menus->replaceItems($id, $clean);

    return json($response, ["ok" => true]);
  }

  /** POST /api/admin/menus/{id}/duplicate — copia para la semana siguiente */
  public function duplicate(Request $request, Response $response, array $args): Response
  {
    return json($response, ["id" => $this->menus->duplicate(id_field($args["id"]))], 201);
  }

  /** DELETE /api/admin/menus/{id} */
  public function delete(Request $request, Response $response, array $args): Response
  {
    if (!$this->menus->delete(id_field($args["id"]))) {
      throw ApiError::notFound();
    }

    return json($response, ["ok" => true]);
  }

  private function existing(array $args): int
  {
    $id = id_field($args["id"]);
    if (!$this->menus->exists($id)) {
      throw ApiError::notFound("El menú no existe.");
    }

    return $id;
  }
}
