/* NEXBISSA — Cinta de referencias de mercado bajo la cabecera.
   Por defecto: datos públicos de cotizaciones.php (EIA y FMI vía FRED), servidos desde nuestro servidor; no llama a terceros ni usa cookies.
   Solo si el visitante pulsa «Tiempo real» se carga el widget «Ticker Tape» de TradingView (tercero: recibe la IP y puede usar sus cookies).
   No se recuerda la elección: cada visita empieza sin TradingView. */
(function () {
  var script = document.currentScript;
  var base = script ? script.src.replace(/assets\/ticker\.js.*$/, '') : '/';
  var lang = (document.documentElement.lang || 'es').slice(0, 2);
  var T = {
    es: { t: 'Referencias de mercado', n: 'Datos públicos con retraso · EIA y FMI vía FRED · información orientativa, no es una oferta', m: 'media mensual',
      rt: 'Tiempo real', rtt: 'Cargar cotizaciones en tiempo real de TradingView (servicio de un tercero)',
      tv: 'Cotizaciones en tiempo real o con breve retraso, de TradingView, cargadas a petición suya. TradingView recibe su dirección IP y puede usar sus propias cookies · información orientativa, no es una oferta',
      names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubái', ulsd_nyh: 'Diésel NY', henry_hub: 'Gas Henry Hub', gas_europa: 'Gas Europa', cobre: 'Cobre', estano: 'Estaño', aluminio: 'Aluminio', hierro: 'Mineral de hierro' } },
    en: { t: 'Market references', n: 'Delayed public data · EIA and IMF via FRED · for information only, not an offer', m: 'monthly avg.',
      rt: 'Real time', rtt: 'Load real-time quotes from TradingView (a third-party service)',
      tv: 'Real-time or slightly delayed quotes by TradingView, loaded at your request. TradingView receives your IP address and may use its own cookies · for information only, not an offer',
      names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubai', ulsd_nyh: 'Diesel NY', henry_hub: 'Henry Hub gas', gas_europa: 'Europe gas', cobre: 'Copper', estano: 'Tin', aluminio: 'Aluminium', hierro: 'Iron ore' } },
    pt: { t: 'Referências de mercado', n: 'Dados públicos com atraso · EIA e FMI via FRED · informação orientativa, não é uma oferta', m: 'média mensal',
      rt: 'Tempo real', rtt: 'Carregar cotações em tempo real da TradingView (serviço de terceiro)',
      tv: 'Cotações em tempo real ou com pequeno atraso, da TradingView, carregadas a seu pedido. A TradingView recebe o seu endereço IP e pode usar os seus próprios cookies · informação orientativa, não é uma oferta',
      names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubai', ulsd_nyh: 'Diesel NY', henry_hub: 'Gás Henry Hub', gas_europa: 'Gás Europa', cobre: 'Cobre', estano: 'Estanho', aluminio: 'Alumínio', hierro: 'Minério de ferro' } }
  }[lang] || null;
  if (!T || !window.fetch) return;
  var loc = { es: 'es-ES', en: 'en-GB', pt: 'pt-BR' }[lang];
  var TV = [
    ['TVC:UKOIL', 'Brent'], ['TVC:USOIL', 'WTI'], ['OANDA:NATGASUSD', { es: 'Gas natural', en: 'Natural gas', pt: 'Gás natural' }],
    ['OANDA:XCUUSD', { es: 'Cobre', en: 'Copper', pt: 'Cobre' }], ['TVC:GOLD', { es: 'Oro', en: 'Gold', pt: 'Ouro' }], ['TVC:SILVER', { es: 'Plata', en: 'Silver', pt: 'Prata' }],
    ['FX:EURUSD', 'EUR/USD'], ['FX_IDC:USDBRL', 'USD/BRL']
  ];
  function num(v, d) { return v.toLocaleString(loc, { minimumFractionDigits: d, maximumFractionDigits: d }); }
  function fecha(f) { var p = f.split('-'); return p[2] + '/' + p[1]; }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }

  fetch(base + 'cotizaciones.php', { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
    if (!d || !d.items || !d.items.length) return;
    var header = document.querySelector('.header'); if (!header) return;
    var bar = el('div', 'ticker'); bar.setAttribute('role', 'region'); bar.setAttribute('aria-label', T.t);
    var head = el('div', 'ticker-head'); head.appendChild(el('span', 'ticker-dot')); head.appendChild(el('span', null, T.t));
    var view = el('div', 'ticker-view'); var track = el('div', 'ticker-track');
    function lista(oculta) {
      var ul = el('ul', 'ticker-list'); if (oculta) ul.setAttribute('aria-hidden', 'true');
      d.items.forEach(function (i) {
        var li = el('li', 'ticker-item');
        li.appendChild(el('span', 'ticker-name', T.names[i.k] || i.k));
        li.appendChild(el('span', 'ticker-val', num(i.v, i.u === 'USD/gal' ? 3 : 2)));
        li.appendChild(el('span', 'ticker-unit', i.u));
        if (i['var'] !== null) {
          var up = i['var'] >= 0;
          var c = el('span', 'ticker-chg ' + (up ? 'is-up' : 'is-down'), (up ? '▲ ' : '▼ ') + num(Math.abs(i['var']), 1) + ' %');
          c.title = '30 d'; li.appendChild(c);
        }
        li.appendChild(el('span', 'ticker-date', i.m ? T.m + ' ' + new Date(i.f + 'T12:00:00Z').toLocaleDateString(loc, { month: 'short', year: '2-digit' }) : fecha(i.f)));
        ul.appendChild(li);
      });
      return ul;
    }
    track.appendChild(lista(false)); track.appendChild(lista(true));
    track.style.animationDuration = Math.max(30, d.items.length * 6) + 's';
    view.appendChild(track);
    var btn = el('button', 'ticker-rt', T.rt); btn.type = 'button'; btn.title = T.rtt; btn.setAttribute('aria-label', T.rtt);
    var note = el('p', 'ticker-note', T.n);
    var wrap = el('div', 'ticker-wrap'); wrap.appendChild(head); wrap.appendChild(view); wrap.appendChild(btn);
    bar.appendChild(wrap); bar.appendChild(note);
    header.insertAdjacentElement('afterend', bar);

    btn.addEventListener('click', function () {
      // Solo aquí, por decisión del visitante, se contacta con TradingView.
      btn.parentNode.removeChild(btn);
      bar.classList.add('ticker--tv');
      view.textContent = '';
      var box = el('div', 'tradingview-widget-container'); box.appendChild(el('div', 'tradingview-widget-container__widget'));
      var s = document.createElement('script'); s.async = true; s.src = 'https://s3.tradingview.com/external-embedding/embed-widget-ticker-tape.js';
      s.text = JSON.stringify({ symbols: TV.map(function (x) { return { proName: x[0], title: typeof x[1] === 'string' ? x[1] : x[1][lang] }; }),
        showSymbolLogo: false, isTransparent: true, displayMode: 'adaptive', colorTheme: 'dark', locale: { es: 'es', en: 'en', pt: 'br' }[lang] });
      s.onerror = function () { view.textContent = ''; view.appendChild(track); bar.classList.remove('ticker--tv'); note.textContent = T.n; };
      box.appendChild(s); view.appendChild(box);
      note.textContent = T.tv + ' · ';
      var a = el('a', null, 'TradingView'); a.href = 'https://www.tradingview.com/'; a.rel = 'noopener nofollow'; a.target = '_blank'; note.appendChild(a);
    });
  }).catch(function () {});
})();
