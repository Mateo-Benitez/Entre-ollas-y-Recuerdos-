const BASE = window.APP_BASE || '';
const form = document.getElementById('loginForm');
if (form) form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const setup = f.dataset.setup === '1';
  const err = document.getElementById('err');
  const btn = f.querySelector('button');
  const label = btn.textContent;
  const fail = (msg) => { err.textContent = msg; err.hidden = false; };
  err.hidden = true;
  if (!f.username.value.trim() || !f.password.value) return fail('Completá usuario y contraseña.');
  if (setup) {
    if (f.password.value.length < 8) return fail('La contraseña debe tener al menos 8 caracteres.');
    if (f.password.value !== f.password2.value) return fail('Las contraseñas no coinciden.');
  }
  btn.disabled = true;
  btn.textContent = setup ? 'Creando…' : 'Ingresando…';
  try {
    const res = await fetch(`${BASE}/api/admin/${setup ? 'setup' : 'login'}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username: f.username.value.trim(), password: f.password.value }),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || 'No se pudo ingresar.');
    location.href = `${BASE}/admin`;
  } catch (ex) {
    fail(ex.message === 'Failed to fetch' ? 'Sin conexión con el servidor. ¿Está iniciado Apache en XAMPP?' : ex.message);
    if (!setup) { f.password.value = ''; f.password.focus(); }
  } finally {
    btn.disabled = false;
    btn.textContent = label;
  }
});
