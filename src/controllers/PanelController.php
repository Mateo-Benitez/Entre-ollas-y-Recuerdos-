<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

/**
 * Página del panel de administración. Las secciones se cargan desde public/js/admin.js
 * usando la API /api/admin/...
 */
final class PanelController
{
  public function __construct(private readonly PhpRenderer $renderer) {}

  /** GET /admin */
  public function show(Request $request, Response $response): Response
  {
    return view($this->renderer, $response->withHeader("Cache-Control", "no-store"), "admin/panel.php", [
      "title" => "Panel · Entre ollas y recuerdos",
      "styles" => ["css/admin.css"],
      "scripts" => ["js/admin.js"],
      "fonts" => "Nunito:wght@400;600;700;800",
    ]);
  }
}
