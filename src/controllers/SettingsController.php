<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Setting;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Configuración del negocio (panel).
 */
final class SettingsController
{
  public function __construct(private readonly Setting $settings) {}

  /** GET /api/admin/settings */
  public function show(Request $request, Response $response): Response
  {
    return json($response, $this->settings->forDisplay());
  }

  /** PUT /api/admin/settings */
  public function update(Request $request, Response $response): Response
  {
    $this->settings->save($this->settings->validate(body($request)));

    return json($response, $this->settings->forDisplay());
  }

  /** POST /api/admin/settings/image/{key} — logo o foto de portada */
  public function uploadImage(Request $request, Response $response, array $args): Response
  {
    $key = $this->imageKey($args);
    $file = $request->getUploadedFiles()["image"] ?? null;
    $name = $key === "logo"
      ? save_uploaded_image($file, 400, 400, "logo")
      : save_uploaded_image($file, 1920, 1280, "portada");

    if ($name === null) {
      throw ApiError::badRequest("Elegí una imagen.");
    }

    $previous = $this->settings->get($key);
    $this->settings->save([$key => $name]);
    delete_image($previous);

    return json($response, ["url" => image_url($name)]);
  }

  /** DELETE /api/admin/settings/image/{key} */
  public function deleteImage(Request $request, Response $response, array $args): Response
  {
    $key = $this->imageKey($args);
    $previous = $this->settings->get($key);
    $this->settings->save([$key => null]);
    delete_image($previous);

    return json($response, ["ok" => true]);
  }

  private function imageKey(array $args): string
  {
    $key = (string) $args["key"];
    if (!in_array($key, ["logo", "hero_image"], true)) {
      throw ApiError::notFound();
    }

    return $key;
  }
}
