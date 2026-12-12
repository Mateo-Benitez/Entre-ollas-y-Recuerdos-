<?php

declare(strict_types=1);

/*
 * Carga platos y un menú de ejemplo para la semana actual:  composer seed
 * Solo funciona si todavía no hay ningún plato cargado (no pisa datos reales).
 */

use Dotenv\Dotenv;

$projectRoot = dirname(__DIR__);

require $projectRoot . '/vendor/autoload.php';

Dotenv::createImmutable($projectRoot)->safeLoad();
date_default_timezone_set("America/Argentina/Buenos_Aires");

require_once $projectRoot . '/src/database/database.php';

if (PHP_SAPI !== 'cli') {
  fwrite(STDERR, "Este script solo puede ejecutarse desde CLI.\n");
  exit(1);
}

$dishes = [
  // nombre, descripción, ingredientes, precio, categoría, días (0 = todos los días)
  ['Milanesa con puré', 'Milanesa de carne casera con puré de papas cremoso.', 'Nalga, pan rallado, huevo, papa, manteca, leche', 9500, 'Platos principales', [1, 5]],
  ['Pollo al horno con papas', 'Cuarto de pollo dorado al horno con papas y romero.', 'Pollo, papa, romero, ajo, aceite de oliva', 8900, 'Platos principales', [3]],
  ['Tallarines con tuco', 'Tallarines caseros con salsa de tomate y carne.', 'Harina, huevo, tomate, carne picada, cebolla, morrón', 8200, 'Platos principales', [2]],
  ['Guiso de lentejas', 'Guiso bien casero, ideal para los días frescos.', 'Lentejas, chorizo colorado, panceta, zapallo, papa', 8500, 'Platos principales', [3]],
  ['Pastel de papa', 'Carne picada condimentada cubierta con puré gratinado.', 'Carne picada, cebolla, huevo, aceitunas, papa, queso', 9200, 'Platos principales', [4]],
  ['Tarta de jamón y queso', 'Porción grande de tarta con masa casera.', 'Harina, jamón cocido, queso, huevo, crema', 6500, 'Tartas y empanadas', [2]],
  ['Tarta de verdura', 'Acelga, cebolla y queso, con masa casera.', 'Acelga, cebolla, huevo, queso, harina', 6200, 'Tartas y empanadas', [1, 4]],
  ['Empanadas de carne (x3)', 'Empanadas al horno, carne cortada a cuchillo.', 'Carne, cebolla de verdeo, huevo, aceitunas, comino', 5800, 'Tartas y empanadas', [5]],
  ['Ensalada completa', 'Lechuga, tomate, zanahoria, huevo y choclo.', 'Lechuga, tomate, zanahoria, huevo, choclo', 5200, 'Ensaladas', [0]],
  ['Flan casero con dulce de leche', 'El clásico de la abuela.', 'Huevo, leche, azúcar, dulce de leche', 3200, 'Postres', [0]],
];

try {
  $database = new Database();
  $pdo = $database->getConnection();

  if ((int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() > 0) {
    fwrite(STDOUT, "La base ya tiene platos cargados. No se agregaron datos de ejemplo.\n");
    exit(0);
  }

  // Semana actual: de lunes a domingo
  $monday = date('Y-m-d', strtotime('monday this week'));
  $sunday = date('Y-m-d', strtotime('sunday this week'));

  $database->runTransaction(function (PDO $pdo) use ($dishes, $monday, $sunday) {
    $categoryIds = [];
    $order = 1;
    foreach (array_unique(array_column($dishes, 4)) as $name) {
      $pdo->prepare('INSERT IGNORE INTO categories (name, sort_order) VALUES (?, ?)')->execute([$name, $order++]);
      $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
      $stmt->execute([$name]);
      $categoryIds[$name] = (int) $stmt->fetchColumn();
    }

    $pdo->prepare('INSERT INTO weekly_menus (title, start_date, end_date, active, notes) VALUES (?, ?, ?, 1, ?)')
      ->execute(['Menú de esta semana', $monday, $sunday, 'Hacé tu pedido con un día de anticipación.']);
    $menuId = (int) $pdo->lastInsertId();

    $insertProduct = $pdo->prepare('INSERT INTO products (name, description, ingredients, price, category_id) VALUES (?, ?, ?, ?, ?)');
    $insertItem = $pdo->prepare('INSERT INTO menu_items (menu_id, product_id, day, sort_order) VALUES (?, ?, ?, ?)');
    $position = 0;

    foreach ($dishes as [$name, $description, $ingredients, $price, $category, $days]) {
      $insertProduct->execute([$name, $description, $ingredients, $price, $categoryIds[$category]]);
      $productId = (int) $pdo->lastInsertId();
      foreach ($days as $day) {
        $insertItem->execute([$menuId, $productId, $day, $position++]);
      }
    }
  });

  fwrite(STDOUT, "Datos de ejemplo cargados: 4 categorías, 10 platos y 1 menú activo ($monday a $sunday).\n");
  exit(0);
} catch (Throwable $throwable) {
  $detail = $throwable->getPrevious()?->getMessage() ?? $throwable->getMessage();
  fwrite(STDERR, "No se pudieron cargar los datos: $detail\n");
  exit(1);
}
