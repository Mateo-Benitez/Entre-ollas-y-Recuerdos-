# Entre ollas y recuerdos

Entre ollas y recuerdos es una tienda online de viandas caseras. Los clientes ven el menú de la semana, arman su pedido y lo envían por WhatsApp con todo el detalle y el total. El dueño del emprendimiento administra las viandas, los precios, el menú semanal y los datos del negocio desde un panel privado, sin tocar código.

Proyecto institucional **E.E.S.T Nº4 de Berazategui**.

## Elevator's Pitch

- Para emprendimientos de comida casera que venden viandas por semana
- Quienes hoy toman pedidos a mano por WhatsApp y pierden tiempo armando cada mensaje y calculando totales
- Entre ollas y recuerdos es una tienda web con carrito y panel de administración
- Que muestra el menú actualizado, calcula el total con el envío y manda el pedido listo al WhatsApp del negocio
- Diferente a publicar el menú en una imagen o en un estado de WhatsApp
- Nuestro proyecto permite cambiar el menú, los precios y las viandas agotadas en un minuto desde el celular, y cada pedido llega ordenado y sin errores de cuenta.

## Requisitos

- PHP 8.1 o superior, con las extensiones PDO MySQL y GD (vienen en XAMPP).
- MySQL o MariaDB (XAMPP).
- [Composer](https://getcomposer.org/).

## Instalación con XAMPP

1. Copiá la carpeta del proyecto en `C:\xampp\htdocs\entre-ollas-y-recuerdos`.
2. En el XAMPP Control Panel, iniciá **Apache** y **MySQL**.
3. En http://localhost/phpmyadmin creá una base de datos llamada `entre_ollas` (cotejamiento `utf8mb4_unicode_ci`).
4. Abrí una terminal en la carpeta del proyecto y ejecutá:

```bash
composer install
copy .env.example .env      # en Linux/Mac: cp .env.example .env
composer migrate
composer seed               # opcional: carga platos y un menú de ejemplo
```

5. Entrá a:
   - Tienda: http://localhost/entre-ollas-y-recuerdos/
   - Panel: http://localhost/entre-ollas-y-recuerdos/admin

La primera vez que entrás al panel te pide crear el usuario administrador.

También se puede correr sin Apache con `composer serve` y entrar a http://localhost:8000

## Variables de entorno (.env)

| Variable | Para qué sirve | Ejemplo |
|---|---|---|
| `APP_ENV` | `dev` muestra los errores en detalle, `prod` los oculta | `dev` |
| `DB_DRIVER` | Motor de base de datos | `mysql` |
| `DB_HOST` / `DB_PORT` | Servidor de MySQL | `localhost` / `3306` |
| `DB_NAME` | Nombre de la base | `entre_ollas` |
| `DB_USER` / `DB_PASS` | Usuario y contraseña de MySQL (XAMPP: `root` sin contraseña) | `root` / vacío |
| `BASE_PATH` | Opcional. Carpeta del sitio si no se detecta sola | `/entre-ollas-y-recuerdos` |

## MVP

- Página de inicio con presentación, horarios, zonas de entrega y contacto
- Menú semanal por día o por categoría, con fotos, ingredientes y precios
- Carrito: agregar, cambiar cantidades, eliminar y ver el total
- Pedido por WhatsApp con nombre, entrega (envío o retiro), zona, dirección, forma de pago y observaciones
- Panel de administración con usuario y contraseña
- Cargar, editar y eliminar viandas con foto
- Marcar viandas como agotadas
- Armar el menú de cada semana y programar el de la semana siguiente
- Configurar WhatsApp, horarios, envíos, zonas y formas de pago
- Registro de pedidos con su estado

## Estructura

```
public/                 Lo único que se sirve por la web
  index.php             Punto de entrada (Slim)
  css/ js/ img/         Estilos, JavaScript de la tienda y del panel, imágenes
  uploads/              Fotos subidas desde el panel
src/
  bootstrap.php         Crea la aplicación Slim, la sesión y la conexión
  routes/web.php        Todas las rutas (páginas y API)
  controllers/          Reciben la petición y responden (Store, Auth, Panel, Product, Menu…)
  models/               Consultas a la base y reglas del negocio (Product, Menu, Order…)
  middleware/           RequireAuth, RequireAdminApi (sesión + CSRF) y JsonErrors
  views/                Plantillas PHP (layouts, tienda y panel)
  utils/                Funciones de ayuda (html, view, http, validación, imágenes)
  database/
    database.php        Conexión PDO
    migrations/         Archivos .sql numerados
scripts/                migrate.php, seed.php y create-admin.php
```

## Migraciones

Colocá tus archivos `.sql` en `src/database/migrations/` (con número al principio) y ejecutá:

```bash
composer migrate
```

Solo se aplican los que todavía no se aplicaron (se registran en la tabla `schema_migrations`).

## Comandos

| Comando | Qué hace |
|---|---|
| `composer migrate` | Crea o actualiza las tablas |
| `composer seed` | Carga platos y un menú de ejemplo (solo si no hay platos) |
| `composer create-admin -- usuario contraseña` | Crea un administrador desde la consola |
| `composer serve` | Levanta el sitio en http://localhost:8000 sin Apache |

## Cómo llega un pedido

1. El cliente arma el carrito y completa sus datos.
2. El servidor valida todo contra la base de datos y calcula los importes (no usa precios enviados por el navegador).
3. El cliente revisa el resumen y toca **Finalizar pedido por WhatsApp**: se abre el chat del negocio con el mensaje listo.
4. El pedido queda registrado en **Panel → Pedidos**.

## Seguridad

Contraseñas con `password_hash`, sesión con cookie `HttpOnly`, protección CSRF en la API del panel, bloqueo tras 5 intentos fallidos de ingreso, consultas preparadas con PDO y fotos re-procesadas con GD.
