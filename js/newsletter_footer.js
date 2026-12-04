(function () {
  'use strict';

  var form = document.getElementById('form-footer-newsletter');
  if (!form) return;

  var statusEl = document.getElementById('nl-status');
  var btn = document.getElementById('nl-submit');
  var API = '/models/newsletter_model.php';
  var cooldownUntil = 0;
  var cooldownTimer = null;

  function showStatus(msg, ok) {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.textContent = msg || '';
    statusEl.className = 'footer-newsletter__status ' + (ok ? 'is-ok' : 'is-err');
  }

  function formatCooldown(sec) {
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    if (m > 0) {
      return m + ' min' + (s > 0 ? ' ' + s + ' s' : '');
    }
    return s + ' s';
  }

  function setCooldown(seconds) {
    seconds = Math.max(0, parseInt(seconds, 10) || 0);
    if (seconds <= 0) {
      cooldownUntil = 0;
      if (cooldownTimer) {
        clearInterval(cooldownTimer);
        cooldownTimer = null;
      }
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Suscribirme';
      }
      return;
    }
    cooldownUntil = Date.now() + seconds * 1000;
    if (btn) btn.disabled = true;
    if (cooldownTimer) clearInterval(cooldownTimer);
    function tick() {
      var left = Math.ceil((cooldownUntil - Date.now()) / 1000);
      if (left <= 0) {
        setCooldown(0);
        return;
      }
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Espera ' + formatCooldown(left);
      }
    }
    tick();
    cooldownTimer = setInterval(tick, 1000);
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (cooldownUntil && Date.now() < cooldownUntil) {
      var left = Math.ceil((cooldownUntil - Date.now()) / 1000);
      showStatus('Espera ' + formatCooldown(left) + ' para solicitar otro correo de confirmación.', false);
      return;
    }
    var email = (document.getElementById('nl-email') || {}).value || '';
    var consent = document.getElementById('nl-consent');
    if (!consent || !consent.checked) {
      showStatus('Debes aceptar recibir promociones y ofertas.', false);
      return;
    }
    email = String(email).trim();
    if (!email || email.indexOf('@') < 1) {
      showStatus('Indica un correo electrónico válido.', false);
      return;
    }

    var fd = new FormData(form);
    fd.set('consentimiento', '1');
    if (btn) btn.disabled = true;

    fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text().then(function (text) { return { status: r.status, text: text }; }); })
      .then(function (res) {
        var json;
        try { json = JSON.parse(res.text); } catch (e) { throw new Error('Respuesta inválida'); }
        showStatus(json.msg || (json.ok ? 'Revisa tu correo.' : 'No se pudo suscribir.'), !!json.ok);
        if (json.ok) {
          form.reset();
          var wait = parseInt(json.retry_after, 10);
          if (wait > 0) {
            setCooldown(wait);
          } else if (btn) {
            btn.disabled = false;
            btn.textContent = 'Suscribirme';
          }
        } else if (res.status === 429 || json.retry_after) {
          setCooldown(parseInt(json.retry_after, 10) || 300);
        } else if (btn) {
          btn.disabled = false;
          btn.textContent = 'Suscribirme';
        }
      })
      .catch(function () {
        showStatus('Error de conexión. Inténtalo de nuevo.', false);
        if (btn) btn.disabled = false;
      });
  });
})();
