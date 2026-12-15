/* NEXBISSA — impresos y firma en pantalla: botón de imprimir y recuadros de firma con el dedo o el ratón. */
(function () {
  document.querySelectorAll('[data-imprimir]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  document.querySelectorAll('canvas.fx-pad').forEach(function (cv) {
    var campo = document.getElementById(cv.getAttribute('data-campo'));
    var ctx = cv.getContext('2d'), dib = false, vacio = true, ult = null;
    function ajustar() {
      var r = cv.getBoundingClientRect(), d = window.devicePixelRatio || 1;
      cv.width = Math.round(r.width * d); cv.height = Math.round(r.height * d);
      ctx.setTransform(d, 0, 0, d, 0, 0); ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0E2A47';
      vacio = true; if (campo) campo.value = '';
    }
    function pos(ev) { var r = cv.getBoundingClientRect(); return [ev.clientX - r.left, ev.clientY - r.top]; }
    cv.addEventListener('pointerdown', function (ev) { ev.preventDefault(); cv.setPointerCapture(ev.pointerId); dib = true; ult = pos(ev); ctx.beginPath(); ctx.arc(ult[0], ult[1], 1, 0, 6.3); ctx.fill(); });
    cv.addEventListener('pointermove', function (ev) { if (!dib) return; var p = pos(ev); ctx.beginPath(); ctx.moveTo(ult[0], ult[1]); ctx.lineTo(p[0], p[1]); ctx.stroke(); ult = p; vacio = false; });
    function fin() { if (!dib) return; dib = false; if (!vacio && campo) campo.value = cv.toDataURL('image/png'); }
    cv.addEventListener('pointerup', fin); cv.addEventListener('pointercancel', fin); cv.addEventListener('pointerleave', fin);
    var borrar = document.querySelector('[data-borrar="' + cv.id + '"]');
    if (borrar) borrar.addEventListener('click', function () { ctx.clearRect(0, 0, cv.width, cv.height); vacio = true; if (campo) campo.value = ''; });
    ajustar();
  });
  document.querySelectorAll('form.fx-form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      var falta = Array.prototype.some.call(f.querySelectorAll('input.fx-firma[required-firma]'), function (i) { return !i.value; });
      if (falta) { ev.preventDefault(); var m = f.querySelector('.fx-aviso'); if (m) m.hidden = false; }
    });
  });
})();
