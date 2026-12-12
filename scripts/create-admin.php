<?php

declare(strict_types=1);

/*
 * Crea un administrador desde la consola:  composer create-admin -- usuario contraseña
 * (También se puede crear el primero desde el navegador, entrando a /admin.)
 */

use App\Models\Admin;
use Dotenv\Dotenv;

$projectRoot = dirname(__DIR__);

require $projectRoot . '/vendor/autoload.php';

Dotenv::createImmutable($projectRoot)->safeLoad();

require_once $projectRoot . '/src/database/database.php';

if (PHP_SAPI !== 'cli') {
  fwrite(STDERR, "Este script solo puede ejecutarse desde CLI.\n");
  exit(1);
}

[$username, $password] = [$argv[1] ?? null, $argv[2] ?? null];

if ($username === null || $password === null) {
  fwrite(STDOUT, "Uso: composer create-admin -- usuario contraseña\n");
  exit(1);
}

try {
  (new Admin(new Database()))->create($username, $password);
  fwrite(STDOUT, "Administrador \"$username\" creado. Ingresá en /admin\n");
  exit(0);
} catch (Throwable $throwable) {
  fwrite(STDERR, $throwable->getMessage() . "\n");
  exit(1);
}
