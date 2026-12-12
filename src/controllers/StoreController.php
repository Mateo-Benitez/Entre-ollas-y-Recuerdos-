<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Dates;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Zone;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

/**
 * Tienda pública: página principal, menú y pedidos por WhatsApp.
 */
final class StoreController
{
  public function __construct(
    private readonly PhpRenderer $renderer,
    private readonly Setting $settings,
    private readonly Menu $menus,
    private readonly Category $categories,
    private readonly Zone $zones,
    private readonly Order $orders,
  ) {}

  /** GET / */
  public function home(Request $request, Response $response): Response
  {
    $name = (string) ($this->settings->get("business_name") ?? "Entre ollas y recuerdos");

    return view($this->renderer, $response, "store/index.php", [
      "title" => "$name · Viandas caseras",
      "styles" => ["css/styles.css"],
      "scripts" => ["js/app.js"],
      "fonts" => "Fraunces:opsz,wght@9..144,600;9..144,700&family=Nunito:wght@400;600;700;800",
      "businessName" => $name,
    ]);
  }

  /** GET /api/store — todo lo que necesita la tienda para mostrarse */
  public function store(Request $request, Response $response): Response
  {
    $menu = $this->menus->current();

    return json($response, [
      "settings" => $this->settings->forStore(),
      "status" => Dates::openStatus($this->settings->get("business_hours")),
      "day_names" => Dates::DAY_NAMES,
      "menu" => $menu === null ? null : [
        "id" => (int) $menu["id"],
        "title" => $menu["title"],
        "start_date" => $menu["start_date"],
        "end_date" => $menu["end_date"],
        "notes" => $menu["notes"],
      ],
      "products" => $menu === null ? [] : $this->menus->products((int) $menu["id"]),
      "categories" => $this->categories->list(),
      "zones" => $this->zones->active(),
    ]);
  }

  /** POST /api/orders — valida el pedido, lo guarda y devuelve el mensaje y el link de WhatsApp */
  public function createOrder(Request $request, Response $response): Response
  {
    $order = $this->orders->build(body($request));
    $this->orders->save($order);

    return json($response, $order);
  }

  /** POST /api/orders/{code}/sent — el cliente tocó "Finalizar pedido por WhatsApp" */
  public function markSent(Request $request, Response $response, array $args): Response
  {
    $this->orders->markSent((string) $args["code"]);

    return $response->withStatus(204);
  }
}
