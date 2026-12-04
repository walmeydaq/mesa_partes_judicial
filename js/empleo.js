(function () {
  'use strict';

  var VISITA_INTERVALO_MS = 5 * 60 * 1000;

  function visitaStorageKey(id) {
    return 'oferta_trabajo_visita_' + id;
  }

  function visitaReciente(id) {
    try {
      var raw = sessionStorage.getItem(visitaStorageKey(id));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function marcarVisita(id) {
    try {
      sessionStorage.setItem(visitaStorageKey(id), String(Date.now()));
    } catch (e) { /* ignore */ }
  }

  function actualizarContador(id, visitas) {
    var label = visitas + ' visita' + (visitas === 1 ? '' : 's');
    document.querySelectorAll('[data-empleo-visits="' + id + '"] .dir-card__visits-count, #empleo-detail-views').forEach(function (el) {
      if (el.id === 'empleo-detail-views') {
        el.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' + label;
      } else {
        el.textContent = label;
      }
    });
  }

  function registrarVisita(idOferta) {
    var id = parseInt(String(idOferta), 10);
    if (!id || visitaReciente(id)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_oferta', String(id));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/oferta_trabajo_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        marcarVisita(id);
        actualizarContador(id, json.visitas);
      })
      .catch(function () { /* silencioso */ });
  }

  function renderCierreHint() {
    var el = document.getElementById('empleo-fecha-cierre');
    var hint = document.getElementById('empleo-cierre-hint');
    if (!el || !hint) return;
    var raw = el.getAttribute('data-fecha') || '';
    if (!raw) return;
    var cierre = new Date(String(raw).replace(' ', 'T'));
    if (Number.isNaN(cierre.getTime())) return;
    var hoy = new Date();
    hoy.setHours(0, 0, 0, 0);
    cierre.setHours(23, 59, 59, 999);
    var diffMs = cierre.getTime() - hoy.getTime();
    var dias = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
    if (dias < 0) {
      hint.textContent = 'Esta vacante ya cerró.';
    } else if (dias === 0) {
      hint.textContent = 'Cierra hoy.';
    } else if (dias === 1) {
      hint.textContent = 'Queda 1 día para postular.';
    } else {
      hint.textContent = 'Quedan ' + dias + ' días para postular.';
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderCierreHint();
    var root = document.getElementById('empleo-detail-root');
    if (root) {
      var id = parseInt(root.getAttribute('data-id-oferta') || '0', 10);
      if (id > 0) registrarVisita(id);
    }
  });
})();
