/* NEXBISSA — botón «ojo» para ver u ocultar la clave en los campos de contraseña. */
(function () {
  var L = { es: ['Mostrar clave', 'Ocultar clave'], en: ['Show password', 'Hide password'], pt: ['Mostrar senha', 'Ocultar senha'] };
  var lang = (document.documentElement.lang || 'es').slice(0, 2);
  var t = L[lang] || L.es;
  var ojo = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var tachado = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.9 9.9 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
  document.querySelectorAll('input[type="password"]').forEach(function (inp) {
    var caja = document.createElement('span');
    caja.className = 'ap-clave';
    inp.parentNode.insertBefore(caja, inp);
    caja.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'ap-ojo';
    b.setAttribute('aria-label', t[0]);
    b.setAttribute('aria-pressed', 'false');
    b.innerHTML = tachado; // oculta: ojo tachado
    b.addEventListener('click', function () {
      var ver = inp.type === 'password';
      inp.type = ver ? 'text' : 'password';
      b.innerHTML = ver ? ojo : tachado; // visible: ojo abierto
      b.setAttribute('aria-label', t[ver ? 1 : 0]);
      b.setAttribute('aria-pressed', ver ? 'true' : 'false');
      inp.focus();
    });
    caja.appendChild(b);
  });
  // Antes de enviar, se vuelven a ocultar para que el navegador no guarde la clave como texto.
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      f.querySelectorAll('.ap-clave input').forEach(function (i) { i.type = 'password'; });
    });
  });
})();

/* Reuniones y calendario (la política de seguridad no permite onclick en línea). */
(function () {
  document.addEventListener('click', function (ev) {
    var h = ev.target.closest('[data-hueco]');
    if (h) { var i = document.getElementById('inicio'); if (i) { i.value = h.getAttribute('data-hueco'); i.focus(); }
      document.querySelectorAll('[data-hueco]').forEach(function (b) { b.classList.remove('btn--dark'); }); h.classList.add('btn--dark'); return; }
    var k = ev.target.closest('a[data-keep-hash]');
    if (k && location.hash) { k.href = k.getAttribute('href') + location.hash; }
  });
  document.querySelectorAll('input[data-select]').forEach(function (i) { i.addEventListener('focus', function () { i.select(); }); });
  // Menú «Más»: se cierra al pulsar fuera o con Escape.
  var mas = document.querySelector('.nav-mas');
  if (mas) {
    document.addEventListener('click', function (e) { if (mas.open && !mas.contains(e.target)) mas.open = false; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mas.open) { mas.open = false; mas.querySelector('summary').focus(); } });
  }
})();
