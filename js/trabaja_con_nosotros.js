(function () {
  'use strict';

  var API = '/models/trabaja_con_nosotros_model.php';

  function $(id) {
    return document.getElementById(id);
  }

  function notify(text, ok) {
    if (typeof window.showToast === 'function') {
      window.showToast(text, { ok: !!ok });
      return;
    }
    var el = $('trabaja-form-status');
    if (!el) return;
    el.textContent = text;
    el.className = 'alert ' + (ok ? 'ok' : 'err');
    el.style.display = 'block';
  }

  function refreshCaptcha() {
    var img = $('trabaja-captcha-img');
    if (img) img.src = '/includes/captcha.php?t=' + Date.now();
    var inp = $('trabaja-captcha');
    if (inp) inp.value = '';
  }

  function loadPuestos() {
    var box = $('trabaja-puestos-list');
    if (!box) return;
    fetch(API + '?action=puestos_vigentes')
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || !json.data || !json.data.length) {
          box.innerHTML = '<p class="trabaja-puestos-loading">No hay puestos vigentes por el momento.</p>';
          return;
        }
        box.innerHTML = json.data.map(function (p) {
          var id = 'puesto-' + p.id_puesto;
          return (
            '<label for="' + id + '">' +
              '<input type="checkbox" id="' + id + '" name="puestos[]" value="' + p.id_puesto + '">' +
              '<span></span>' +
            '</label>'
          ).replace('<span></span>', '<span>' + esc(p.nombre) + '</span>');
        }).join('');
      })
      .catch(function () {
        box.innerHTML = '<p class="trabaja-puestos-loading">No se pudieron cargar los puestos.</p>';
      });
  }

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadPuestos();

    var btnCap = $('trabaja-btn-refresh-captcha');
    if (btnCap) btnCap.addEventListener('click', refreshCaptcha);

    var cvInput = $('trabaja-cv');
    var cvName = $('trabaja-cv-name');
    if (cvInput && cvName) {
      cvInput.addEventListener('change', function () {
        var file = cvInput.files && cvInput.files[0];
        var wrap = cvInput.closest('.trabaja-file');
        if (file) {
          cvName.textContent = file.name;
          if (wrap) wrap.classList.add('trabaja-file--has-file');
        } else {
          cvName.textContent = 'Sin archivo seleccionado';
          if (wrap) wrap.classList.remove('trabaja-file--has-file');
        }
      });
    }

    var dni = $('trabaja-dni');
    if (dni) {
      dni.addEventListener('input', function () {
        dni.value = dni.value.replace(/\D+/g, '').slice(0, 8);
      });
    }
    var tel = $('trabaja-telefono');
    if (tel) {
      tel.addEventListener('input', function () {
        tel.value = tel.value.replace(/\D+/g, '').slice(0, 15);
      });
    }

    var form = $('form-trabaja');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var nombres = ($('trabaja-nombres') && $('trabaja-nombres').value.trim()) || '';
      var apellidos = ($('trabaja-apellidos') && $('trabaja-apellidos').value.trim()) || '';
      var dniVal = ($('trabaja-dni') && $('trabaja-dni').value.trim()) || '';
      var telVal = ($('trabaja-telefono') && $('trabaja-telefono').value.replace(/\D+/g, '')) || '';
      var email = ($('trabaja-email') && $('trabaja-email').value.trim()) || '';
      var captcha = ($('trabaja-captcha') && $('trabaja-captcha').value.trim()) || '';
      if (!nombres) { notify('Ingresa tus nombres.'); return; }
      if (!apellidos) { notify('Ingresa tus apellidos.'); return; }
      if (!/^\d{8}$/.test(dniVal)) { notify('Ingresa un DNI de 8 dígitos.'); return; }
      if (telVal.length < 9) { notify('Ingresa un teléfono o WhatsApp válido.'); return; }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { notify('Ingresa un correo electrónico válido.'); return; }
      var checked = form.querySelectorAll('input[name="puestos[]"]:checked');
      if (!checked.length) {
        notify('Selecciona al menos un puesto al que postulas.');
        return;
      }
      var cv = $('trabaja-cv');
      if (!cv || !cv.files || !cv.files[0]) {
        notify('Adjunta tu currículum en PDF.');
        return;
      }
      if (cv.files[0].size > 5 * 1024 * 1024) {
        notify('El CV no debe superar 5 MB.');
        return;
      }
      if (!captcha) { notify('Ingresa el código de seguridad.'); return; }

      var btn = $('trabaja-btn-enviar');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Enviando…';
      }

      var fd = new FormData(form);
      fd.set('action', 'enviar');
      // Normalizar name puestos[] → puestos (PHP acepta ambos; model espera puestos)
      fd.delete('puestos[]');
      checked.forEach(function (el) {
        fd.append('puestos[]', el.value);
      });

      fetch(API, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (json.ok) {
            notify(json.msg || 'Postulación enviada.', true);
            form.reset();
            if (cvName) cvName.textContent = 'Sin archivo seleccionado';
            if (cvInput) {
              var wrap = cvInput.closest('.trabaja-file');
              if (wrap) wrap.classList.remove('trabaja-file--has-file');
            }
            loadPuestos();
            if (json.csrf_token) {
              var csrf = $('trabaja-csrf');
              if (csrf) csrf.value = json.csrf_token;
            }
            refreshCaptcha();
          } else {
            notify(json.msg || 'No se pudo enviar.');
            refreshCaptcha();
          }
        })
        .catch(function () {
          notify('Error de conexión.');
          refreshCaptcha();
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
            btn.textContent = 'Enviar postulación';
          }
        });
    });
  });
})();
