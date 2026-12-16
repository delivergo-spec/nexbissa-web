/* NEXBISSA — Portada v2: aparición al hacer scroll, parallax de la franja, proceso y corredor interactivos. Sin dependencias. */
(function () {
  var doc = document.documentElement;
  doc.classList.add('js');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Aparición escalonada
  var rv = [].slice.call(document.querySelectorAll('.rv'));
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    rv.forEach(function (el) { io.observe(el); });
  } else rv.forEach(function (el) { el.classList.add('is-in'); });

  // 2. Parallax de la franja y progreso del proceso (un solo bucle por frame)
  var franja = document.querySelector('.franja'), fimg = franja && franja.querySelector('.franja-img');
  var proc = document.querySelector('.proc'), line = proc && proc.querySelector('.proc-line');
  var steps = proc ? [].slice.call(proc.querySelectorAll('.proc-step')) : [];
  var panelN = proc && proc.querySelector('.proc-panel .n'), panelP = proc && proc.querySelector('.proc-panel p');
  var manual = -1, ticking = false;
  function activar(i) {
    steps.forEach(function (s, k) { s.classList.toggle('is-on', k <= i); s.querySelector('button').setAttribute('aria-current', k === i ? 'step' : 'false'); });
    var s = steps[i]; if (!s) return;
    panelN.textContent = s.querySelector('.proc-dot').textContent + ' · ' + s.querySelector('strong').textContent;
    panelP.textContent = s.getAttribute('data-desc');
    if (line) line.style.setProperty('--p', steps.length > 1 ? i / (steps.length - 1) : 1);
  }
  function frame() {
    ticking = false;
    var vh = window.innerHeight;
    if (fimg && !reduce) {
      var r = franja.getBoundingClientRect();
      if (r.bottom > 0 && r.top < vh) fimg.style.transform = 'translate3d(0,' + ((r.top + r.height / 2 - vh / 2) * -0.18).toFixed(1) + 'px,0)';
    }
    if (proc && manual < 0) {
      var p = proc.getBoundingClientRect();
      var t = Math.min(1, Math.max(0, (vh * 0.8 - p.top) / (vh * 0.55)));
      activar(Math.min(steps.length - 1, Math.floor(t * (steps.length - 0.01))));
    }
  }
  function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  steps.forEach(function (s, i) { s.querySelector('button').addEventListener('click', function () { manual = i; activar(i); }); });
  frame();

  // 3. Corredor: pestañas y nodos del mapa sincronizados
  var corr = document.querySelector('.corr');
  if (corr) {
    var tabs = [].slice.call(corr.querySelectorAll('.corr-tabs button'));
    var nodes = [].slice.call(corr.querySelectorAll('.corr-node'));
    var arcs = [].slice.call(corr.querySelectorAll('.corr-arc'));
    var photo = corr.querySelector('.corr-photo');
    function sel(k) {
      tabs.forEach(function (b) { var on = b.getAttribute('data-k') === k; b.setAttribute('aria-selected', on); b.tabIndex = on ? 0 : -1; });
      corr.querySelectorAll('.corr-body').forEach(function (p) { p.hidden = p.getAttribute('data-k') !== k; });
      nodes.forEach(function (n) { n.classList.toggle('is-on', n.getAttribute('data-k') === k); });
      arcs.forEach(function (a) { a.classList.toggle('is-on', (a.getAttribute('data-k') || '').indexOf(k) >= 0); });
      var b = tabs.filter(function (x) { return x.getAttribute('data-k') === k; })[0];
      if (photo && b) photo.style.backgroundImage = b.getAttribute('data-img') ? 'url(' + b.getAttribute('data-img') + ')' : 'none';
    }
    tabs.forEach(function (b, i) {
      b.addEventListener('click', function () { sel(b.getAttribute('data-k')); });
      b.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (!d) return;
        var n = tabs[(i + d + tabs.length) % tabs.length]; n.focus(); sel(n.getAttribute('data-k'));
      });
    });
    nodes.forEach(function (n) {
      n.addEventListener('click', function () { sel(n.getAttribute('data-k')); });
      n.addEventListener('mouseenter', function () { sel(n.getAttribute('data-k')); });
    });
    sel(tabs[0].getAttribute('data-k'));
  }
})();
