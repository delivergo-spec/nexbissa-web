/* NEXBISSA — comprobaciones de requisitos en los formularios de acceso.
   Los textos de los avisos están en el HTML (uno por idioma); aquí solo se muestran u ocultan.
   La validación definitiva se repite en el servidor (enviar.php). */
(function () {
  "use strict";

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function setup(form) {
    var ts = $('input[name="ts"]', form);
    if (ts) ts.value = String(Math.floor(Date.now() / 1000));

    var submit = $('button[type="submit"]', form);
    var blockers = {};

    function refresh() {
      var blocked = Object.keys(blockers).some(function (k) { return blockers[k]; });
      if (submit) submit.disabled = blocked;
    }

    // Empresa: capacidad empresarial mínima (facturación o volumen anual).
    var capacity = $('select[name="capacidad"]', form);
    var capacityStop = $('[data-alert="capacidad"]', form);
    if (capacity && capacityStop) {
      var checkCapacity = function () {
        var below = capacity.value === "menos-1m";
        capacityStop.hidden = !below;
        blockers.capacidad = below;
        refresh();
      };
      capacity.addEventListener("change", checkCapacity);
      checkCapacity();
    }

    // Proyecto: un intermediario necesita mandato del promotor.
    var role = $('select[name="rol"]', form);
    var mandate = $('[data-show="mandato"]', form);
    if (role && mandate) {
      var mandateBox = $('input', mandate);
      var checkRole = function () {
        var intermediary = role.value === "intermediario";
        mandate.hidden = !intermediary;
        if (mandateBox) mandateBox.required = intermediary;
      };
      role.addEventListener("change", checkRole);
      checkRole();
    }

    // Proyecto: hace falta al menos un resumen ejecutivo o una presentación.
    var coreDocs = $all('input[data-core-doc]', form);
    var docsStop = $('[data-alert="documentos"]', form);
    if (coreDocs.length && docsStop) {
      var checkDocs = function () {
        var touched = $all('input[name="documentos[]"]', form).some(function (i) { return i.checked; });
        var ok = coreDocs.some(function (i) { return i.checked; });
        docsStop.hidden = ok || !touched;
        return ok;
      };
      $all('input[name="documentos[]"]', form).forEach(function (i) { i.addEventListener("change", checkDocs); });
      form.addEventListener("submit", function (e) {
        if (!checkDocs()) {
          e.preventDefault();
          e.stopImmediatePropagation();
          docsStop.hidden = false;
          docsStop.scrollIntoView({ block: "center" });
        }
      });
    }

    // Proyecto: el mercado potencial debe estar cuantificado.
    var market = $('select[name="mercado"]', form);
    var marketNote = $('[data-alert="mercado"]', form);
    if (market && marketNote) {
      var checkMarket = function () {
        marketNote.hidden = market.value !== "menos-10m";
      };
      market.addEventListener("change", checkMarket);
      checkMarket();
    }

    form.addEventListener("submit", function (e) {
      if (form.hasAttribute("data-preview")) {
        e.preventDefault();
        var note = $('[data-alert="preview"]', form);
        if (note) { note.hidden = false; note.scrollIntoView({ block: "center" }); }
      }
    });
  }


  // Mensajes de error devueltos por enviar.php (?error=...)
  var MSG = {
    es: { campos: "Faltan datos obligatorios. Revise el formulario.", capacidad: "Por ahora trabajamos con empresas a partir de 1 millón de USD de facturación o volumen anual.", mandato: "Como intermediario, necesitamos un mandato por escrito del promotor.", documentos: "Necesitamos al menos un resumen ejecutivo o una presentación.", tiempo: "El formulario ha caducado o se envió demasiado rápido. Inténtelo de nuevo.", config: "El envío todavía no está activado en este servidor.", envio: "No se pudo enviar la solicitud. Inténtelo más tarde." },
    en: { campos: "Some required details are missing. Please review the form.", capacidad: "For now we work with companies from USD 1 million in annual revenue or transaction volume.", mandato: "As an intermediary, we need a written mandate from the promoter.", documentos: "We need at least an executive summary or a presentation.", tiempo: "The form expired or was sent too quickly. Please try again.", config: "Sending is not yet enabled on this server.", envio: "The request could not be sent. Please try again later." },
    pt: { campos: "Faltam dados obrigatórios. Revise o formulário.", capacidad: "Por enquanto trabalhamos com empresas a partir de USD 1 milhão de faturamento ou volume anual.", mandato: "Como intermediário, precisamos de um mandato por escrito do promotor.", documentos: "Precisamos de pelo menos um resumo executivo ou uma apresentação.", tiempo: "O formulário expirou ou foi enviado rápido demais. Tente novamente.", config: "O envio ainda não está ativado neste servidor.", envio: "Não foi possível enviar a solicitação. Tente mais tarde." }
  };
  var m = /[?&]error=([a-z]+)/.exec(location.search);
  if (m) {
    var lang = (document.documentElement.lang || "es").slice(0, 2);
    var text = (MSG[lang] || MSG.es)[m[1]];
    var main = $("#main");
    if (text && main) {
      var box = document.createElement("div");
      box.className = "wrap";
      box.innerHTML = '<p class="alert alert--stop" role="alert" style="margin:24px 0"></p>';
      box.firstChild.textContent = text;
      main.insertBefore(box, main.firstChild);
    }
  }

  $all("form[data-access-form]").forEach(setup);
})();
