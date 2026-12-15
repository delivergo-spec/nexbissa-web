/* NEXBISSA — Cinta de referencias de mercado bajo la cabecera.
   Lee cotizaciones.php (series públicas EIA y FMI vía FRED). Si no hay datos, no se muestra nada. */
(function () {
  var script = document.currentScript;
  var base = script ? script.src.replace(/assets\/ticker\.js.*$/, '') : '/';
  var lang = (document.documentElement.lang || 'es').slice(0, 2);
  var T = {
    es: { t: 'Referencias de mercado', n: 'Datos públicos con retraso · EIA y FMI vía FRED · información orientativa, no es una oferta', m: 'media mensual', names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubái', ulsd_nyh: 'Diésel NY', henry_hub: 'Gas Henry Hub', gas_europa: 'Gas Europa', cobre: 'Cobre', estano: 'Estaño', aluminio: 'Aluminio', hierro: 'Mineral de hierro' } },
    en: { t: 'Market references', n: 'Delayed public data · EIA and IMF via FRED · for information only, not an offer', m: 'monthly avg.', names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubai', ulsd_nyh: 'Diesel NY', henry_hub: 'Henry Hub gas', gas_europa: 'Europe gas', cobre: 'Copper', estano: 'Tin', aluminio: 'Aluminium', hierro: 'Iron ore' } },
    pt: { t: 'Referências de mercado', n: 'Dados públicos com atraso · EIA e FMI via FRED · informação orientativa, não é uma oferta', m: 'média mensal', names: { brent: 'Brent spot', wti: 'WTI spot', dubai: 'Dubai', ulsd_nyh: 'Diesel NY', henry_hub: 'Gás Henry Hub', gas_europa: 'Gás Europa', cobre: 'Cobre', estano: 'Estanho', aluminio: 'Alumínio', hierro: 'Minério de ferro' } }
  }[lang] || null;
  if (!T || !window.fetch) return;
  var loc = { es: 'es-ES', en: 'en-GB', pt: 'pt-BR' }[lang];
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
    view.appendChild(track);
    var note = el('p', 'ticker-note', T.n);
    var wrap = el('div', 'ticker-wrap'); wrap.appendChild(head); wrap.appendChild(view);
    bar.appendChild(wrap); bar.appendChild(note);
    header.insertAdjacentElement('afterend', bar);
    track.style.animationDuration = Math.max(30, d.items.length * 6) + 's';
  }).catch(function () {});
})();
