<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Dates;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Resumen de la pantalla de inicio del panel.
 */
final class DashboardController
{
  public function __construct(
    private readonly Setting $settings,
    private readonly Menu $menus,
    private readonly Product $products,
    private readonly Order $orders,
  ) {}

  /** GET /api/admin/dashboard */
  public function show(Request $request, Response $response): Response
  {
    $menu = $this->menus->current();

    return json($response, [
      "today" => Dates::today(),
      "current_menu" => $menu,
      "counts" => [
        "products" => $this->products->count(),
        "sold_out" => $this->products->count(onlySoldOut: true),
        "menus" => $this->menus->count(),
        "menu_items" => $menu === null ? 0 : $this->menus->itemCount((int) $menu["id"]),
        "orders_week" => $this->orders->countLastWeek(),
      ],
      "whatsapp_ok" => is_valid_whatsapp(normalize_whatsapp($this->settings->get("whatsapp") ?? "")),
    ]);
  }
}
