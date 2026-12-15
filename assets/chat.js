/* NEXBISSA — asistente de la web. Botón flotante + panel de conversación.
   La conversación vive solo en esta pestaña (sessionStorage); el servidor no la guarda. */
(function () {
  var script = document.currentScript;
  var base = script ? script.src.replace(/assets\/chat\.js.*$/, '') : '/';
  var htmlLang = (document.documentElement.lang || 'es').toLowerCase();
  var lang = htmlLang.indexOf('pt') === 0 ? 'pt' : htmlLang.indexOf('en') === 0 ? 'en' : 'es';

  var T = {
    es: { abrir: 'Hablar con el asistente', titulo: 'Asistente NEXBISSA', cerrar: 'Cerrar',
          hola: 'Hola. Puedo explicarle qué hace NEXBISSA, cómo funciona el acceso privado y qué solicitud le corresponde. ¿En qué le ayudo?',
          aviso: 'Asistente automático. No comparta datos confidenciales. No es asesoramiento financiero ni jurídico. <a href="' + base + 'es/privacidad.html#asistente">Privacidad</a>',
          ph: 'Escriba su pregunta…', enviar: 'Enviar', pensando: 'Escribiendo…',
          error: 'No he podido responder. Inténtelo de nuevo o escríbanos a access@nexbissa.com.',
          chips: ['¿Qué hace NEXBISSA?', '¿Qué requisitos piden?', 'Tengo un proyecto', '¿Cómo cobran?'] },
    en: { abrir: 'Talk to the assistant', titulo: 'NEXBISSA assistant', cerrar: 'Close',
          hola: 'Hello. I can explain what NEXBISSA does, how private access works and which request suits you. How can I help?',
          aviso: 'Automated assistant. Do not share confidential information. This is not financial or legal advice. <a href="' + base + 'en/privacy.html#assistant">Privacy</a>',
          ph: 'Type your question…', enviar: 'Send', pensando: 'Typing…',
          error: 'I could not reply. Please try again or write to access@nexbissa.com.',
          chips: ['What does NEXBISSA do?', 'What are the requirements?', 'I have a project', 'How do you charge?'] },
    pt: { abrir: 'Falar com o assistente', titulo: 'Assistente NEXBISSA', cerrar: 'Fechar',
          hola: 'Olá. Posso explicar o que a NEXBISSA faz, como funciona o acesso privado e qual solicitação é a sua. Como posso ajudar?',
          aviso: 'Assistente automático. Não compartilhe dados confidenciais. Não é assessoria financeira nem jurídica. <a href="' + base + 'pt-br/privacidade.html#assistente">Privacidade</a>',
          ph: 'Escreva sua pergunta…', enviar: 'Enviar', pensando: 'Digitando…',
          error: 'Não consegui responder. Tente novamente ou escreva para access@nexbissa.com.',
          chips: ['O que a NEXBISSA faz?', 'Quais são os requisitos?', 'Tenho um projeto', 'Como vocês cobram?'] }
  }[lang];

  // Dentro del área privada: aviso reforzado y conversación guardada aparte de la pública.
  var privada = /\/area-privada\//.test(location.pathname);
  if (privada) {
    T.aviso = {
      es: 'Asistente automático para dudas generales. No comparta aquí información confidencial ni datos de su proyecto: para su expediente, escriba a su contacto en NEXBISSA. <a href="' + base + 'es/privacidad.html#asistente">Privacidad</a>',
      en: 'Automated assistant for general questions. Do not share confidential information or project data here: for your file, write to your NEXBISSA contact. <a href="' + base + 'en/privacy.html#assistant">Privacy</a>',
      pt: 'Assistente automático para dúvidas gerais. Não compartilhe aqui informações confidenciais nem dados do seu projeto: para o seu expediente, escreva ao seu contato na NEXBISSA. <a href="' + base + 'pt-br/privacidade.html#assistente">Privacidade</a>'
    }[lang];
  }

  var css = '' +
    '.nxc-btn{position:fixed;right:20px;bottom:20px;z-index:9998;display:flex;align-items:center;gap:10px;background:#1F4E79;color:#fff;border:2px solid #fff;border-radius:999px;padding:12px 18px 12px 14px;font:600 15px/1.2 Archivo,Arial,sans-serif;cursor:pointer;box-shadow:0 8px 24px rgba(14,42,71,.25)}' +
    '.nxc-btn:hover{background:#173E62}.nxc-btn:focus-visible,.nxc-panel button:focus-visible,.nxc-panel textarea:focus-visible{outline:3px solid #8FB3D9;outline-offset:2px}' +
    '.nxc-btn svg{flex:none}' +
    '.nxc-panel{position:fixed;right:20px;bottom:20px;z-index:9999;width:380px;max-width:calc(100vw - 32px);height:560px;max-height:calc(100vh - 40px);display:none;flex-direction:column;background:#fff;color:#0E2A47;border:1px solid #D5DCE4;border-radius:14px;overflow:hidden;box-shadow:0 18px 48px rgba(14,42,71,.28);font:15px/1.5 Archivo,Arial,sans-serif}' +
    '.nxc-panel.is-open{display:flex}' +
    '.nxc-head{display:flex;align-items:center;justify-content:space-between;gap:8px;background:#0E2A47;color:#fff;padding:12px 14px}' +
    '.nxc-head strong{display:flex;align-items:center;gap:8px;font-weight:700;letter-spacing:.02em;min-width:0}' +
    '.nxc-x{display:inline-flex;align-items:center;gap:6px;flex:none;min-height:40px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.35);color:#fff;font:600 14px Archivo,Arial,sans-serif;cursor:pointer;padding:6px 12px;border-radius:999px}.nxc-x:hover{background:rgba(255,255,255,.18)}.nxc-x b{font-size:20px;line-height:1;font-weight:400}' +
    '.nxc-aviso{background:#E9EDF2;color:#4A5868;font-size:12px;line-height:1.4;padding:8px 14px;margin:0}.nxc-aviso a{color:#1F4E79}' +
    '.nxc-log{flex:1;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:14px;display:flex;flex-direction:column;gap:10px}' +
    '.nxc-btn,.nxc-panel button,.nxc-panel textarea{-webkit-tap-highlight-color:transparent;-webkit-appearance:none;appearance:none}' +
    '.nxc-m{max-width:88%;padding:9px 12px;border-radius:12px;white-space:pre-wrap;word-wrap:break-word}' +
    '.nxc-m a{color:#1F4E79;font-weight:600}' +
    '.nxc-bot{align-self:flex-start;background:#F1F4F8;border-top-left-radius:4px}' +
    '.nxc-yo{align-self:flex-end;background:#1F4E79;color:#fff;border-top-right-radius:4px}.nxc-yo a{color:#fff}' +
    '.nxc-chips{display:flex;flex-wrap:wrap;gap:6px;padding:0 14px 10px}' +
    '.nxc-chip{background:#fff;border:1px solid #D5DCE4;color:#1F4E79;border-radius:999px;padding:6px 11px;font:500 13px Archivo,Arial,sans-serif;cursor:pointer}.nxc-chip:hover{border-color:#1F4E79}' +
    '.nxc-form{display:flex;gap:8px;border-top:1px solid #D5DCE4;padding:10px}' +
    '.nxc-form textarea{flex:1;resize:none;border:1px solid #D5DCE4;border-radius:10px;padding:9px 10px;font:16px/1.4 Archivo,Arial,sans-serif;color:#0E2A47;max-height:110px;min-width:0}' +
    '.nxc-form button{background:#1F4E79;color:#fff;border:0;border-radius:10px;padding:0 14px;font:600 14px Archivo,Arial,sans-serif;cursor:pointer}.nxc-form button:disabled{opacity:.5;cursor:default}' +
    '@media (max-width:600px){.nxc-btn{right:calc(14px + env(safe-area-inset-right,0px));bottom:calc(14px + env(safe-area-inset-bottom,0px));padding:14px}.nxc-btn span{display:none}.nxc-panel{top:0;left:0;right:0;bottom:auto;width:100%;max-width:none;height:100vh;height:-webkit-fill-available;height:100dvh;max-height:none;border:0;border-radius:0;box-shadow:none}.nxc-head{padding:calc(10px + env(safe-area-inset-top,0px)) calc(12px + env(safe-area-inset-right,0px)) 10px calc(14px + env(safe-area-inset-left,0px))}.nxc-x{min-height:44px;padding:8px 14px;font-size:15px}.nxc-aviso{font-size:11.5px}.nxc-form{padding:10px calc(10px + env(safe-area-inset-right,0px)) calc(10px + env(safe-area-inset-bottom,0px)) calc(10px + env(safe-area-inset-left,0px))}.nxc-form button{min-height:44px}}' +
    'html.nxc-lock,html.nxc-lock body{overflow:hidden}';

  var icono = '<svg width="20" height="20" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#FFFFFF"/><polygon points="30,18 44,18 66,82 52,82" fill="#FFFFFF"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg>';

  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  var btn = document.createElement('button');
  btn.type = 'button'; btn.className = 'nxc-btn'; btn.setAttribute('aria-haspopup', 'dialog');
  btn.innerHTML = icono + '<span>' + T.abrir + '</span>';
  btn.setAttribute('aria-label', T.abrir);

  var panel = document.createElement('div');
  panel.className = 'nxc-panel'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', T.titulo);
  panel.innerHTML =
    '<div class="nxc-head"><strong>' + icono + T.titulo + '</strong><button type="button" class="nxc-x" aria-label="' + T.cerrar + '">' + T.cerrar + ' <b aria-hidden="true">×</b></button></div>' +
    '<p class="nxc-aviso">' + T.aviso + '</p>' +
    '<div class="nxc-log" aria-live="polite"></div>' +
    '<div class="nxc-chips"></div>' +
    '<form class="nxc-form"><label class="visually-hidden" for="nxc-in" style="position:absolute;left:-9999px">' + T.ph + '</label>' +
    '<textarea id="nxc-in" rows="1" maxlength="600" placeholder="' + T.ph + '"></textarea><button type="submit">' + T.enviar + '</button></form>';

  document.body.appendChild(btn); document.body.appendChild(panel);

  var log = panel.querySelector('.nxc-log'), chips = panel.querySelector('.nxc-chips');
  var form = panel.querySelector('.nxc-form'), input = panel.querySelector('textarea'), send = form.querySelector('button');
  var KEY = 'nxc-' + (privada ? 'priv-' : '') + lang, mensajes = [], ocupado = false, terminado = false;

  try { mensajes = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { mensajes = []; }
  function guardar() { try { sessionStorage.setItem(KEY, JSON.stringify(mensajes.slice(-24))); } catch (e) {} }

  function esc(s) { return s.replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function enlaces(s) {
    var h = esc(s);
    h = h.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    h = h.replace(/\[([^\]]{1,80})\]\(((?:https?:\/\/(?:www\.)?nexbissa\.com)?\/(?:es|en|pt-br)\/[a-z0-9\-]+\.html(?:#[a-z0-9\-]+)?)\)/gi, function (m, txt, url) {
      return '<a href="' + url.replace(/^https?:\/\/(?:www\.)?nexbissa\.com/i, '') + '">' + txt + '</a>';
    });
    h = h.replace(/\b([a-z0-9._%+-]+@nexbissa\.com)\b/gi, '<a href="mailto:$1">$1</a>');
    h = h.replace(/(^|[\s(])((?:https?:\/\/(?:www\.)?nexbissa\.com)?\/(?:es|en|pt-br)\/[a-z0-9\-]+\.html(?:#[a-z0-9\-]+)?)/gi, function (m, pre, url) {
      var href = url.replace(/^https?:\/\/(?:www\.)?nexbissa\.com/i, '');
      return pre + '<a href="' + href + '">' + url + '</a>';
    });
    return h;
  }
  function pintar(role, texto) {
    var d = document.createElement('div');
    d.className = 'nxc-m ' + (role === 'user' ? 'nxc-yo' : 'nxc-bot');
    d.innerHTML = role === 'user' ? esc(texto) : enlaces(texto);
    log.appendChild(d); log.scrollTop = log.scrollHeight; return d;
  }
  function pintarChips() {
    chips.innerHTML = '';
    if (mensajes.length) return;
    T.chips.forEach(function (c) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'nxc-chip'; b.textContent = c;
      b.addEventListener('click', function () { preguntar(c); }); chips.appendChild(b);
    });
  }
  function iniciar() {
    log.innerHTML = ''; pintar('assistant', T.hola);
    mensajes.forEach(function (m) { pintar(m.role, m.content); });
    pintarChips();
  }

  function preguntar(texto) {
    texto = (texto || '').trim();
    if (!texto || ocupado || terminado) return;
    ocupado = true; send.disabled = true; chips.innerHTML = '';
    mensajes.push({ role: 'user', content: texto.slice(0, 600) }); guardar();
    pintar('user', texto); input.value = '';
    var espera = pintar('assistant', T.pensando);
    fetch(base + 'chat.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ lang: lang, mensajes: mensajes }) })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var t = (d && d.texto) ? d.texto : T.error;
        espera.innerHTML = enlaces(t);
        if (d && d.texto && !d.fin) { mensajes.push({ role: 'assistant', content: t }); guardar(); }
        if (d && d.fin) { terminado = true; input.disabled = true; }
      })
      .catch(function () { espera.textContent = T.error; mensajes.pop(); guardar(); })
      .then(function () { ocupado = false; send.disabled = terminado; log.scrollTop = log.scrollHeight; if (!terminado) input.focus(); });
  }

  var movil = window.matchMedia ? window.matchMedia('(max-width: 600px)') : { matches: false };
  var conHistorial = false;
  var vv = window.visualViewport;
  var scrollY = 0;
  function ajustar() {   // el panel ocupa solo la parte visible (barra de Safari y teclado incluidos)
    if (!panel.classList.contains('is-open') || !movil.matches) { panel.style.height = ''; panel.style.top = ''; return; }
    var h = vv ? vv.height : window.innerHeight, top = vv ? vv.offsetTop : 0;
    panel.style.height = Math.round(h) + 'px'; panel.style.top = Math.round(top) + 'px';
    log.scrollTop = log.scrollHeight;
  }
  if (vv) { vv.addEventListener('resize', ajustar); vv.addEventListener('scroll', ajustar); }
  window.addEventListener('resize', ajustar);
  window.addEventListener('orientationchange', function () { setTimeout(ajustar, 300); });
  function bloquear() {   // en Safari de iPhone, overflow:hidden no basta: se fija el body y se recuerda la posición
    scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
    document.documentElement.classList.add('nxc-lock');
    var s = document.body.style; s.position = 'fixed'; s.top = (-scrollY) + 'px'; s.left = '0'; s.right = '0'; s.width = '100%';
  }
  function desbloquear() {
    if (!document.documentElement.classList.contains('nxc-lock')) return;
    document.documentElement.classList.remove('nxc-lock');
    var s = document.body.style; s.position = ''; s.top = ''; s.left = ''; s.right = ''; s.width = '';
    var de = document.documentElement, prev = de.style.scrollBehavior, y = scrollY;
    de.style.scrollBehavior = 'auto'; window.scrollTo(0, y);   // sin animación (la web usa scroll suave)
    setTimeout(function () { window.scrollTo(0, y); de.style.scrollBehavior = prev; }, 30);   // Safari puede restaurar otra posición al volver atrás
  }
  function abrir() {
    panel.classList.add('is-open'); btn.style.display = 'none';
    if (!log.children.length) iniciar();
    if (movil.matches) {
      bloquear();
      try { history.pushState({ nxc: 1 }, ''); conHistorial = true; } catch (e) { conHistorial = false; }
      ajustar(); panel.querySelector('.nxc-x').focus();
    } else { input.focus(); }
  }
  function cerrarPanel() {
    panel.classList.remove('is-open'); btn.style.display = '';
    if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    desbloquear(); panel.style.height = ''; panel.style.top = '';
    try { btn.focus({ preventScroll: true }); } catch (e) { btn.focus(); }
  }
  function cerrar() {
    if (conHistorial) { conHistorial = false; try { history.back(); return; } catch (e) {} }
    cerrarPanel();
  }
  window.addEventListener('popstate', function () { if (panel.classList.contains('is-open')) { conHistorial = false; cerrarPanel(); } });

  btn.addEventListener('click', abrir);
  panel.querySelector('.nxc-x').addEventListener('click', cerrar);
  panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrar(); });
  form.addEventListener('submit', function (e) { e.preventDefault(); preguntar(input.value); });
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); preguntar(input.value); } });
})();
