<!doctype html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="description" content="Comida casera, rica y lista para disfrutar. Pedí tus viandas de la semana por WhatsApp." />
    <meta name="theme-color" content="#FBF6EE" />
    <title><?= html($title ?? "Entre ollas y recuerdos") ?></title>
    <link rel="icon" href="<?= html(url("/img/favicon.svg")) ?>" type="image/svg+xml" />

    <!-- Fuentes -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=<?= html($fonts ?? "Nunito:wght@400;600;700;800") ?>&display=swap" rel="stylesheet" />

    <?php foreach ($styles ?? [] as $style): ?>
      <link rel="stylesheet" href="<?= html(url($style)) ?>" />
    <?php endforeach; ?>

    <!-- Carpeta del sitio, para que el JavaScript arme bien las URLs (ej: /entre-ollas-y-recuerdos) -->
    <script>window.APP_BASE = <?= json_encode(base_path()) ?>;</script>
  </head>
  <body<?= !empty($bodyClass) ? ' class="' . html($bodyClass) . '"' : "" ?>>
    <?= $content ?>

    <?php foreach ($scripts ?? [] as $script): ?>
      <script src="<?= html(url($script)) ?>" type="module"></script>
    <?php endforeach; ?>
  </body>
</html>
