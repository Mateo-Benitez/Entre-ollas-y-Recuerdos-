<?php

use Slim\Factory\AppFactory;
use Slim\Views\PhpRenderer;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/database/database.php';

// Cargar variables de entorno desde el .env
Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

// Zona horaria de PHP: Argentina (UTC-3, sin horario de verano)
date_default_timezone_set("America/Argentina/Buenos_Aires");
mb_internal_encoding("UTF-8");

$env = $_ENV["APP_ENV"] ?? "prod";
$allowedEnvs = ["dev", "prod"];

if (!in_array($env, $allowedEnvs, true)) {
  throw new RuntimeException("APP_ENV inválido: $env");
}

$debug = $env === "dev";

// Sesión nativa de PHP (guarda solo el id del administrador que inició sesión)
if (session_status() === PHP_SESSION_NONE) {
  session_name("eoyr_sid");
  session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
  ]);
  session_start();
}

// Crear la aplicación de Slim
$app = AppFactory::create();

// Carpeta del sitio (ej: /entre-ollas-y-recuerdos cuando se usa XAMPP en htdocs)
$app->setBasePath(base_path());

// Lee los cuerpos JSON y de formularios
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// Crear el motor de plantillas
$renderer = new PhpRenderer(
  templatePath: __DIR__ . "/views",
  attributes: ["title" => "Entre ollas y recuerdos"],
);

// La conexión es perezosa: no se abre hasta la primera consulta
$database = new Database();

// Rutas
(require __DIR__ . '/routes/web.php')($app, $renderer, $database, $debug);

$app->addErrorMiddleware($debug, true, true);

return $app;
