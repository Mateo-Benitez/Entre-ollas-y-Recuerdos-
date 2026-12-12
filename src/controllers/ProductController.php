<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Category;
use App\Models\Product;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Viandas (panel). Crear y editar van como formulario porque pueden traer foto.
 */
final class ProductController
{
  public function __construct(
    private readonly Product $products,
    private readonly Category $categories,
  ) {}

  /** GET /api/admin/products */
  public function index(Request $request, Response $response): Response
  {
    return json($response, $this->products->list());
  }

  /** POST /api/admin/products */
  public function create(Request $request, Response $response): Response
  {
    $fields = Product::validate(body($request), $this->categories);
    $image = save_uploaded_image($request->getUploadedFiles()["image"] ?? null, 1200, 1200, "plato");

    return json($response, ["id" => $this->products->create($fields, $image)], 201);
  }

  /** POST /api/admin/products/{id} — modificar */
  public function update(Request $request, Response $response, array $args): Response
  {
    $id = id_field($args["id"]);
    $previous = $this->products->find($id) ?? throw ApiError::notFound("El plato no existe.");
    $data = body($request);
    $fields = Product::validate($data, $this->categories);

    $image = $previous["image"];
    $newImage = save_uploaded_image($request->getUploadedFiles()["image"] ?? null, 1200, 1200, "plato");
    if ($newImage !== null) {
      $image = $newImage;
    } elseif (bool_field($data["remove_image"] ?? "")) {
      $image = null;
    }

    $this->products->update($id, $fields, $image);
    if ($previous["image"] !== null && $previous["image"] !== $image) {
      delete_image($previous["image"]);
    }

    return json($response, ["ok" => true]);
  }

  /** PATCH /api/admin/products/{id} — cambio rápido de disponibilidad o precio */
  public function patch(Request $request, Response $response, array $args): Response
  {
    $id = id_field($args["id"]);
    $this->products->find($id) ?? throw ApiError::notFound();
    $data = body($request);

    if (!array_key_exists("available", $data) && !array_key_exists("price", $data)) {
      throw ApiError::badRequest("Nada para actualizar.");
    }
    if (array_key_exists("available", $data)) {
      $this->products->setAvailable($id, bool_field($data["available"]));
    }
    if (array_key_exists("price", $data)) {
      $this->products->setPrice($id, int_field($data["price"], "Precio", 0, 100000000));
    }

    return json($response, ["ok" => true]);
  }

  /** DELETE /api/admin/products/{id} */
  public function delete(Request $request, Response $response, array $args): Response
  {
    $id = id_field($args["id"]);
    $previous = $this->products->find($id) ?? throw ApiError::notFound();
    $this->products->delete($id);
    delete_image($previous["image"]);

    return json($response, ["ok" => true]);
  }
}
