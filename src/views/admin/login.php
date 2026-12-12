<main class="login">
    <img src="<?= html(url("/img/logo.svg")) ?>" alt="" class="login__logo">
<?php if ($dbError): ?>
    <h1>Falta un paso</h1>
    <p class="alert alert--error"><?= html($dbError) ?></p>
    <p class="muted">Seguí los pasos del README.md y recargá esta página.</p>
<?php else: ?>
<?php if ($needsSetup): ?>
    <h1>Crear administrador</h1>
    <p class="muted">Es la primera vez que entrás. Elegí el usuario y la contraseña con los que vas a manejar la tienda.</p>
<?php else: ?>
    <h1>Panel de administración</h1>
    <p class="muted">Ingresá con tu usuario y contraseña.</p>
<?php endif; ?>
    <form id="loginForm" data-setup="<?= $needsSetup ? '1' : '0' ?>" novalidate>
      <label class="field"><span>Usuario</span>
        <input name="username" autocomplete="username" autocapitalize="none" required autofocus>
      </label>
      <label class="field"><span>Contraseña</span>
        <input name="password" type="password" autocomplete="<?= $needsSetup ? 'new-password' : 'current-password' ?>" required>
      </label>
<?php if ($needsSetup): ?>
      <label class="field"><span>Repetir contraseña</span>
        <input name="password2" type="password" autocomplete="new-password" required>
      </label>
<?php endif; ?>
      <p class="alert alert--error" id="err" role="alert" hidden></p>
      <button class="btn btn--primary btn--block" type="submit"><?= $needsSetup ? 'Crear e ingresar' : 'Ingresar' ?></button>
    </form>
<?php endif; ?>
    <a href="<?= html(url("/")) ?>" class="login__back">← Volver a la tienda</a>
  </main>
