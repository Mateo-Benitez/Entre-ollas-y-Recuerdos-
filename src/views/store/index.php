<?php /* Tienda pública. El menú, el carrito y el pedido los maneja public/js/app.js */ ?>
<a class="skip" href="#menu">Saltar al menú</a>

  <header class="topbar" id="top">
    <div class="wrap topbar__in">
      <a class="brand" href="#top" aria-label="Inicio">
        <img class="brand__logo" id="brandLogo" src="<?= html(url("/img/logo.svg")) ?>" alt="">
        <span class="brand__name" id="brandName"><?= html($businessName) ?></span>
      </a>
      <nav class="nav" aria-label="Secciones">
        <a href="#menu">Menú</a>
        <a href="#info">Horarios y envíos</a>
        <a href="#contacto">Contacto</a>
      </nav>
      <span class="status" id="openStatus" hidden></span>
      <button class="cart-btn" id="cartBtn" type="button" aria-label="Ver carrito">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.5" fill="currentColor"/><circle cx="17" cy="20" r="1.5" fill="currentColor"/></svg>
        <span class="cart-btn__count" id="cartCount" hidden>0</span>
      </button>
    </div>
  </header>

  <main>
    <!-- Portada -->
    <section class="hero" id="hero">
      <div class="hero__bg" id="heroBg" aria-hidden="true"></div>
      <div class="wrap hero__in">
        <p class="hero__kicker" id="heroKicker">Viandas de la semana</p>
        <h1 class="hero__title" id="heroTitle">Comida casera, rica y lista para disfrutar</h1>
        <p class="hero__text" id="heroText"></p>
        <div class="hero__actions">
          <a class="btn btn--primary btn--lg" href="#menu">Ver el menú semanal</a>
          <a class="btn btn--wa btn--lg" id="heroWa" href="#" target="_blank" rel="noopener" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-wa"/></svg> Escribinos
          </a>
        </div>
      </div>
    </section>

    <!-- Presentación -->
    <section class="about wrap" aria-labelledby="aboutTitle">
      <div class="about__text">
        <h2 id="aboutTitle">Cocinamos como en casa</h2>
        <p id="aboutBody"></p>
      </div>
      <ul class="features">
        <li><span aria-hidden="true">🥘</span><strong>Recetas caseras</strong><small>Hechas cada día</small></li>
        <li><span aria-hidden="true">🥕</span><strong>Ingredientes frescos</strong><small>Sin conservantes</small></li>
        <li><span aria-hidden="true">🛵</span><strong>Envío o retiro</strong><small>Como te quede mejor</small></li>
      </ul>
    </section>

    <!-- Menú -->
    <section class="menu" id="menu" aria-labelledby="menuTitle">
      <div class="wrap">
        <div class="menu__head">
          <div>
            <h2 id="menuTitle">Menú semanal</h2>
            <p class="menu__dates" id="menuDates"></p>
          </div>
          <div class="segmented" id="viewToggle" role="tablist" aria-label="Ordenar menú" hidden>
            <button type="button" role="tab" data-view="day" aria-selected="true">Por día</button>
            <button type="button" role="tab" data-view="category" aria-selected="false">Por categoría</button>
          </div>
        </div>
        <p class="menu__note" id="menuNote" hidden></p>
        <div class="notice" id="ordersPaused" hidden></div>
      </div>

      <div class="chips-bar" id="chipsBar" hidden>
        <div class="wrap chips" id="chips" role="tablist" aria-label="Filtrar"></div>
      </div>

      <div class="wrap">
        <div class="grid" id="products" aria-live="polite">
          <div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>
        </div>
        <div class="empty" id="menuEmpty" hidden>
          <span aria-hidden="true">🍲</span>
          <h3>Estamos preparando el menú de la semana</h3>
          <p>Volvé a visitarnos pronto o escribinos por WhatsApp.</p>
        </div>
      </div>
    </section>

    <!-- Información -->
    <section class="info wrap" id="info" aria-labelledby="infoTitle">
      <h2 id="infoTitle">Horarios, envíos y retiros</h2>
      <div class="info__grid">
        <article class="card-info">
          <h3><span aria-hidden="true">🕒</span> Horarios de atención</h3>
          <table class="hours" id="hoursTable"></table>
          <p class="muted" id="hoursNote"></p>
        </article>
        <article class="card-info" id="zonesCard">
          <h3><span aria-hidden="true">📍</span> Zonas de entrega</h3>
          <ul class="zones" id="zonesList"></ul>
          <p class="muted" id="minOrder"></p>
        </article>
        <article class="card-info">
          <h3><span aria-hidden="true">🛵</span> Envíos y retiros</h3>
          <div id="deliveryInfo"></div>
        </article>
      </div>
    </section>

    <section class="contact" id="contacto" aria-labelledby="contactTitle">
      <div class="wrap contact__in">
        <div>
          <h2 id="contactTitle">¿Tenés alguna consulta?</h2>
          <ul class="contact__list" id="contactList"></ul>
        </div>
        <a class="btn btn--wa btn--lg" id="contactWa" href="#" target="_blank" rel="noopener" hidden>
          <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-wa"/></svg> Hablar por WhatsApp
        </a>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="wrap">
      <p>© <span id="year"></span> <span id="footerName"></span> · Pedidos online por WhatsApp</p>
    </div>
  </footer>

  <!-- Barra flotante del carrito (celular) -->
  <button type="button" class="cartbar" id="cartBar" hidden>
    <span class="cartbar__count" id="cartBarCount">0</span>
    <span>Ver mi pedido</span>
    <strong id="cartBarTotal">$0</strong>
  </button>

  <a class="wa-float" id="waFloat" href="#" target="_blank" rel="noopener" aria-label="Escribinos por WhatsApp" hidden>
    <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-wa"/></svg>
  </a>

  <!-- Carrito / checkout -->
  <div class="drawer" id="drawer" aria-hidden="true">
    <div class="drawer__backdrop" data-close></div>
    <aside class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
      <header class="drawer__head">
        <button type="button" class="icon-btn" id="drawerBack" aria-label="Volver" hidden>
          <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <h2 id="drawerTitle">Tu pedido</h2>
        <button type="button" class="icon-btn" data-close aria-label="Cerrar">
          <svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
        </button>
      </header>
      <ol class="steps" id="steps" aria-label="Pasos">
        <li class="is-active">Carrito</li><li>Tus datos</li><li>Confirmar</li>
      </ol>

      <!-- Paso 1: carrito -->
      <section class="drawer__body" data-step="1">
        <div id="cartWarnings"></div>
        <ul class="cart-list" id="cartList"></ul>
        <div class="empty empty--sm" id="cartEmpty">
          <span aria-hidden="true">🧺</span>
          <p>Tu carrito está vacío.<br>Agregá viandas desde el menú.</p>
        </div>
      </section>

      <!-- Paso 2: datos -->
      <section class="drawer__body" data-step="2" hidden>
        <form id="checkoutForm" novalidate>
          <div class="field">
            <label for="fName">Nombre y apellido *</label>
            <input id="fName" name="name" autocomplete="name" maxlength="80" required>
            <small class="err" data-err="name"></small>
          </div>
          <fieldset class="field">
            <legend>Forma de entrega *</legend>
            <div class="radio-cards" id="deliveryOptions"></div>
            <small class="err" data-err="delivery_method"></small>
          </fieldset>
          <div id="deliveryFields">
            <div class="field" id="zoneField">
              <label for="fZone">Zona de entrega *</label>
              <select id="fZone" name="zone_id"></select>
              <small class="err" data-err="zone_id"></small>
            </div>
            <div class="field">
              <label for="fAddress">Dirección de entrega *</label>
              <input id="fAddress" name="address" autocomplete="street-address" maxlength="200" placeholder="Calle, número, piso/depto, entre calles">
              <small class="err" data-err="address"></small>
            </div>
          </div>
          <p class="pickup-hint" id="pickupHint" hidden></p>
          <div class="field" id="paymentField">
            <label for="fPayment">Forma de pago *</label>
            <select id="fPayment" name="payment_method"></select>
            <small class="err" data-err="payment_method"></small>
          </div>
          <div class="field">
            <label for="fNotes">Observaciones <span class="muted">(opcional)</span></label>
            <textarea id="fNotes" name="notes" rows="3" maxlength="500" placeholder="Ej: sin sal, tocar timbre 2B, horario preferido…"></textarea>
          </div>
        </form>
      </section>

      <!-- Paso 3: revisión -->
      <section class="drawer__body" data-step="3" hidden>
        <div class="review" id="review"></div>
      </section>

      <footer class="drawer__foot">
        <p class="form-error" id="formError" role="alert" hidden></p>
        <div class="totals" id="totals">
          <span>Total</span><strong id="cartTotal">$0</strong>
        </div>
        <button type="button" class="btn btn--primary btn--block" id="nextBtn">Continuar</button>
        <a class="btn btn--wa btn--block" id="sendBtn" href="#" target="_blank" rel="noopener" hidden>
          <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-wa"/></svg> Finalizar pedido por WhatsApp
        </a>
      </footer>
    </aside>
  </div>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-wa" viewBox="0 0 24 24"><path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 18.15h-.01a8.23 8.23 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.25-8.23 2.2 0 4.27.86 5.83 2.42a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.22-8.24 8.22zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.51.11-.11.25-.29.37-.43.12-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.11-.23-.17-.48-.3z"/></symbol>
  </svg>
