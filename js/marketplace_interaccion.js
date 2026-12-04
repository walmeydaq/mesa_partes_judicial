(function () {
  'use strict';

  var root = document.getElementById('mp-vendedor-actions');
  if (!root) return;

  var API = '/models/marketplace_interaccion.php';
  var idVendedor = root.getAttribute('data-id-vendedor') || '0';
  var idProducto = root.getAttribute('data-id-producto') || '0';
  var csrf = root.getAttribute('data-csrf') || '';
  var msgEl = document.getElementById('mp-interaccion-msg');
  var formVal = document.getElementById('mp-form-valorar');
  var formRep = document.getElementById('mp-form-reportar');
  var toggleRep = document.getElementById('mp-reportar-toggle');
  var ratingSummary = document.getElementById('mp-rating-summary');

  function showMsg(text, ok) {
    if (!msgEl) return;
    msgEl.hidden = false;
    msgEl.textContent = text;
    msgEl.className = 'mp-interaccion-msg ' + (ok ? 'is-ok' : 'is-err');
  }

  function post(action, fields) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', csrf);
    fd.append('id_vendedor', idVendedor);
    fd.append('id_producto', idProducto);
    Object.keys(fields || {}).forEach(function (k) {
      fd.append(k, String(fields[k]));
    });
    return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }

  function paintStars() {
    var checked = formVal && formVal.querySelector('input[name="puntuacion"]:checked');
    var n = checked ? parseInt(checked.value, 10) : 0;
    root.querySelectorAll('.mp-stars__item').forEach(function (lab) {
      var inp = lab.querySelector('input');
      var v = inp ? parseInt(inp.value, 10) : 0;
      lab.classList.toggle('is-on', v <= n && n > 0);
    });
  }

  if (formVal) {
    formVal.querySelectorAll('input[name="puntuacion"]').forEach(function (inp) {
      inp.addEventListener('change', paintStars);
    });
    paintStars();
    formVal.addEventListener('submit', function (e) {
      e.preventDefault();
      var pts = formVal.querySelector('input[name="puntuacion"]:checked');
      if (!pts) {
        showMsg('Elige una puntuación.', false);
        return;
      }
      var btn = formVal.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      post('valorar', {
        puntuacion: pts.value,
        comentario: (document.getElementById('mp-comentario') || {}).value || ''
      }).then(function (j) {
        showMsg(j.msg || (j.ok ? 'Guardado.' : 'Error'), !!j.ok);
        if (j.ok && j.rating && ratingSummary) {
          if (j.rating.total > 0) {
            ratingSummary.innerHTML = '<i class="fas fa-star" aria-hidden="true"></i>' +
              '<span class="mp-stat__value">' + Number(j.rating.promedio).toFixed(1) + '</span>' +
              '<span class="mp-stat__label">(' + j.rating.total + ')</span>';
          }
          if (btn) btn.textContent = 'Actualizar valoración';
        }
      }).catch(function () {
        showMsg('Error de conexión.', false);
      }).finally(function () {
        if (btn) btn.disabled = false;
      });
    });
  }

  if (toggleRep && formRep) {
    toggleRep.addEventListener('click', function () {
      formRep.hidden = !formRep.hidden;
    });
  }

  if (formRep) {
    formRep.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = formRep.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      post('reportar', {
        motivo: (document.getElementById('mp-motivo') || {}).value || 'otro',
        comentario: (document.getElementById('mp-reporte-comentario') || {}).value || ''
      }).then(function (j) {
        showMsg(j.msg || (j.ok ? 'Enviado.' : 'Error'), !!j.ok);
        if (j.ok) {
          formRep.hidden = true;
          if (toggleRep) {
            toggleRep.outerHTML = '<p class="mp-reportar-done"><i class="fas fa-flag" aria-hidden="true"></i> Ya reportaste a este vendedor.</p>';
          }
          formRep.remove();
        }
      }).catch(function () {
        showMsg('Error de conexión.', false);
      }).finally(function () {
        if (btn) btn.disabled = false;
      });
    });
  }
})();
