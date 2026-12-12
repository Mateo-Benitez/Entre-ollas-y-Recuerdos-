<?php

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\MenuController;
use App\Controllers\OrderController;
use App\Controllers\PanelController;
use App\Controllers\ProductController;
use App\Controllers\SettingsController;
use App\Controllers\StoreController;
use App\Controllers\ZoneController;
use App\Middleware\JsonErrors;
use App\Middleware\RequireAdminApi;
use App\Middleware\RequireAuth;
use App\Models\Admin;
use App\Models\Category;
use App\Models\LoginAttempt;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Zone;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

return static function (App $app, PhpRenderer $renderer, Database $database, bool $debug): void {
  // Modelos
  $settings = new Setting($database);
  $categories = new Category($database);
  $products = new Product($database);
  $menus = new Menu($database);
  $zones = new Zone($database);
  $orders = new Order($database, $settings, $menus, $zones);
  $admins = new Admin($database);
  $attempts = new LoginAttempt($database);

  // Controladores
  $store = new StoreController($renderer, $settings, $menus, $categories, $zones, $orders);
  $auth = new AuthController($renderer, $admins, $attempts);
  $panel = new PanelController($renderer);
  $dashboard = new DashboardController($settings, $menus, $products, $orders);
  $productController = new ProductController($products, $categories);
  $categoryController = new CategoryController($categories);
  $menuController = new MenuController($menus, $products);
  $zoneController = new ZoneController($zones);
  $settingsController = new SettingsController($settings);
  $orderController = new OrderController($orders);
  $account = new AccountController($admins);

  // Middlewares
  $responseFactory = $app->getResponseFactory();
  $requireAuth = new RequireAuth($responseFactory);
  $requireAdminApi = new RequireAdminApi($admins);
  $jsonErrors = new JsonErrors($responseFactory, $debug);

  // ------------------------------------------------------------ Páginas
  $app->get("/", [$store, "home"]);
  $app->get("/admin/login", [$auth, "showLogin"]);
  $app->get("/admin", [$panel, "show"])->add($requireAuth);
  $app->get("/admin/", fn($request, $response) => redirect($response, "/admin"));

  // ------------------------------------------------------------ API de la tienda
  $app->group("/api", function (RouteCollectorProxy $api) use ($store, $auth) {
    $api->get("/store", [$store, "store"]);
    $api->post("/orders", [$store, "createOrder"]);
    $api->post("/orders/{code:[A-Fa-f0-9]{6}}/sent", [$store, "markSent"]);

    // Ingreso al panel (sin sesión)
    $api->post("/admin/setup", [$auth, "setup"]);
    $api->post("/admin/login", [$auth, "login"]);
    $api->post("/admin/logout", [$auth, "logout"]);
  })->add($jsonErrors);

  // ------------------------------------------------------------ API del panel (con sesión)
  $app->group("/api/admin", function (RouteCollectorProxy $api) use (
    $dashboard, $productController, $categoryController, $menuController,
    $zoneController, $settingsController, $orderController, $account,
  ) {
    $api->get("/me", [$account, "me"]);
    $api->post("/password", [$account, "changePassword"]);
    $api->get("/admins", [$account, "index"]);
    $api->post("/admins", [$account, "create"]);
    $api->delete("/admins/{id}", [$account, "delete"]);

    $api->get("/dashboard", [$dashboard, "show"]);

    $api->get("/products", [$productController, "index"]);
    $api->post("/products", [$productController, "create"]);
    $api->post("/products/{id}", [$productController, "update"]);
    $api->patch("/products/{id}", [$productController, "patch"]);
    $api->delete("/products/{id}", [$productController, "delete"]);

    $api->get("/categories", [$categoryController, "index"]);
    $api->post("/categories", [$categoryController, "create"]);
    $api->put("/categories/{id}", [$categoryController, "rename"]);
    $api->delete("/categories/{id}", [$categoryController, "delete"]);
    $api->put("/categories-order", [$categoryController, "reorder"]);

    $api->get("/menus", [$menuController, "index"]);
    $api->post("/menus", [$menuController, "create"]);
    $api->get("/menus/{id}", [$menuController, "show"]);
    $api->put("/menus/{id}", [$menuController, "update"]);
    $api->patch("/menus/{id}", [$menuController, "toggle"]);
    $api->delete("/menus/{id}", [$menuController, "delete"]);
    $api->put("/menus/{id}/items", [$menuController, "saveItems"]);
    $api->post("/menus/{id}/duplicate", [$menuController, "duplicate"]);

    $api->get("/zones", [$zoneController, "index"]);
    $api->post("/zones", [$zoneController, "create"]);
    $api->put("/zones/{id}", [$zoneController, "update"]);
    $api->delete("/zones/{id}", [$zoneController, "delete"]);

    $api->get("/settings", [$settingsController, "show"]);
    $api->put("/settings", [$settingsController, "update"]);
    $api->post("/settings/image/{key}", [$settingsController, "uploadImage"]);
    $api->delete("/settings/image/{key}", [$settingsController, "deleteImage"]);

    $api->get("/orders", [$orderController, "index"]);
    $api->patch("/orders/{id}", [$orderController, "setStatus"]);
  })->add($requireAdminApi)->add($jsonErrors);
};
