<?php

declare(strict_types=1);

namespace App\Controllers;

use ApiError;
use App\Models\Admin;
use App\Models\LoginAttempt;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;
use Throwable;

/**
 * Ingreso al panel. La primera vez (sin administradores) permite crear el usuario.
 */
final class AuthController
{
  public function __construct(
    private readonly PhpRenderer $renderer,
    private readonly Admin $admins,
    private readonly LoginAttempt $attempts,
  ) {}

  /** GET /admin/login */
  public function showLogin(Request $request, Response $response): Response
  {
    if (!empty($_SESSION["admin_id"])) {
      return redirect($response, "/admin");
    }

    $dbError = null;
    $needsSetup = false;
    try {
      $needsSetup = $this->admins->count() === 0;
    } catch (Throwable $e) {
      $dbError = str_contains($e->getPrevious()?->getMessage() ?? "", "Unknown database")
        ? "Falta crear la base de datos. Creala en phpMyAdmin y ejecutá composer migrate."
        : (str_contains($e->getPrevious()?->getMessage() ?? $e->getMessage(), "doesn't exist")
          ? "Faltan las tablas. Ejecutá composer migrate."
          : "No se pudo conectar con la base de datos. Revisá que MySQL esté iniciado en XAMPP y los datos del archivo .env.");
    }

    return view($this->renderer, $response, "admin/login.php", [
      "title" => $needsSetup ? "Crear administrador" : "Ingresar al panel",
      "styles" => ["css/admin.css"],
      "scripts" => ["js/login.js"],
      "fonts" => "Nunito:wght@400;600;700;800",
      "bodyClass" => "login-page",
      "needsSetup" => $needsSetup,
      "dbError" => $dbError,
    ]);
  }

  /** POST /api/admin/setup — crea el primer administrador (solo si no hay ninguno) */
  public function setup(Request $request, Response $response): Response
  {
    if ($this->admins->count() > 0) {
      throw new ApiError("Ya existe un administrador. Iniciá sesión.", 403);
    }

    $data = body($request);
    $id = $this->admins->create($data["username"] ?? "", $data["password"] ?? "");
    $this->startSession($id);

    return json($response, ["ok" => true]);
  }

  /** POST /api/admin/login */
  public function login(Request $request, Response $response): Response
  {
    $data = body($request);
    $username = mb_strtolower(trim((string) ($data["username"] ?? "")));
    $ip = client_ip();

    if ($this->attempts->isBlocked($ip, $username)) {
      throw new ApiError("Demasiados intentos fallidos. Esperá 15 minutos.", 429);
    }

    $admin = $username !== "" ? $this->admins->findByUsername($username) : null;

    if ($admin === null || !password_verify((string) ($data["password"] ?? ""), $admin["password_hash"])) {
      $this->attempts->register($ip, $username);
      throw new ApiError("Usuario o contraseña incorrectos.", 401);
    }

    $this->attempts->clear($ip, $username);
    $this->startSession((int) $admin["id"]);

    return json($response, ["ok" => true, "username" => $admin["username"]]);
  }

  /** POST /api/admin/logout */
  public function logout(Request $request, Response $response): Response
  {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_destroy();
    }

    return json($response, ["ok" => true]);
  }

  private function startSession(int $adminId): void
  {
    session_regenerate_id(true);
    $_SESSION["admin_id"] = $adminId;
    $this->admins->touchLogin($adminId);
  }
}
