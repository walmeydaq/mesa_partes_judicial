(function () {
  'use strict';

  var API = '/models/libro_reclamaciones_model.php';

  function $(id) {
    return document.getElementById(id);
  }

  function showStatus(text, ok) {
    var el = $('libro-form-status');
    if (!el) return;
    el.textContent = text;
    el.className = 'alert ' + (ok ? 'ok' : 'err');
    el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function refreshCaptcha() {
    var img = $('libro-captcha-img');
    if (img) img.src = '/includes/captcha.php?t=' + Date.now();
    var inp = $('libro-captcha');
    if (inp) inp.value = '';
  }

  function titleCaseWords(s) {
    var t = String(s || '').trim();
    if (!t) return '';
    return t
      .split(/\s+/)
      .map(function (w) {
        return w.length ? w.charAt(0).toUpperCase() + w.slice(1).toLowerCase() : '';
      })
      .join(' ');
  }

  function nombreDesdeReniec(data) {
    if (!data || typeof data !== 'object') return '';
    var completo = String(data.nombre_completo || '').trim();
    if (completo) return titleCaseWords(completo);
    var apPat = String(data.apellido_paterno || '').trim();
    var apMat = String(data.apellido_materno || '').trim();
    var nombres = String(data.nombres || '').trim();
    var apellidos = [apPat, apMat].filter(Boolean).join(' ').trim();
    var joined = [apellidos, nombres].filter(Boolean).join(' ').trim();
    return titleCaseWords(joined);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var btnCap = $('libro-btn-refresh-captcha');
    if (btnCap) btnCap.addEventListener('click', refreshCaptcha);

    var tel = $('libro-telefono');
    if (tel) {
      tel.addEventListener('input', function () {
        tel.value = tel.value.replace(/[^\d+]/g, '').slice(0, 20);
      });
    }

    var docTipo = $('libro-doc-tipo');
    var docNro = $('libro-doc-nro');
    var inputNombres = $('libro-nombres');
    var btnConsultarDni = $('libro-btn-consultar-dni');
    var nombreCheck = $('libro-nombre-check');
    var dniConsultadoOk = null;

    function esDni() {
      return docTipo && String(docTipo.value || '').toUpperCase() === 'DNI';
    }

    function setNombreCheckVisible(ok) {
      if (!nombreCheck) return;
      nombreCheck.classList.toggle('is-visible', !!ok);
      nombreCheck.setAttribute('aria-hidden', ok ? 'false' : 'true');
    }

    function limpiarValidacionDni(opts) {
      opts = opts || {};
      dniConsultadoOk = null;
      setNombreCheckVisible(false);
      if (inputNombres) {
        if (opts.limpiarNombre) inputNombres.value = '';
        if (esDni()) {
          inputNombres.readOnly = true;
          inputNombres.classList.add('libro-field-reniec');
          inputNombres.placeholder = 'Consulte el DNI';
        } else {
          inputNombres.readOnly = false;
          inputNombres.classList.remove('libro-field-reniec');
          inputNombres.placeholder = '';
        }
      }
    }

    function syncModoDocumento() {
      var dniMode = esDni();
      if (btnConsultarDni) {
        btnConsultarDni.classList.toggle('is-hidden', !dniMode);
        btnConsultarDni.disabled = !dniMode;
      }
      if (docNro) {
        if (dniMode) {
          docNro.maxLength = 8;
          docNro.setAttribute('inputmode', 'numeric');
          docNro.value = docNro.value.replace(/\D+/g, '').slice(0, 8);
        } else {
          docNro.maxLength = 20;
          docNro.setAttribute('inputmode', 'text');
        }
      }
      if (!dniMode) {
        limpiarValidacionDni({ limpiarNombre: true });
      } else if (dniConsultadoOk === null) {
        limpiarValidacionDni({ limpiarNombre: true });
      } else if (inputNombres) {
        inputNombres.readOnly = true;
        inputNombres.classList.add('libro-field-reniec');
      }
    }

    if (docNro) {
      docNro.addEventListener('input', function () {
        if (esDni()) {
          docNro.value = docNro.value.replace(/\D+/g, '').slice(0, 8);
        } else {
          docNro.value = docNro.value.replace(/[^A-Za-z0-9]/g, '').slice(0, 20);
        }
        var actual = docNro.value.trim();
        if (dniConsultadoOk !== null && actual !== dniConsultadoOk) {
          limpiarValidacionDni({ limpiarNombre: true });
        }
      });
    }

    if (docTipo) {
      docTipo.addEventListener('change', syncModoDocumento);
      syncModoDocumento();
    }

    if (btnConsultarDni && docNro && inputNombres) {
      btnConsultarDni.addEventListener('click', function () {
        if (!esDni()) return;
        var dni = docNro.value.trim();
        if (dni.length !== 8) {
          showStatus('Ingrese un DNI de 8 dígitos.', false);
          return;
        }

        var status = $('libro-form-status');
        if (status) status.style.display = 'none';

        var labelOriginal = btnConsultarDni.innerHTML;
        btnConsultarDni.disabled = true;
        btnConsultarDni.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Consultando…';
        inputNombres.placeholder = 'Consultando...';

        fetch('/includes/api_dni.php?dni=' + encodeURIComponent(dni), { credentials: 'same-origin' })
          .then(function (resp) { return resp.json(); })
          .then(function (res) {
            if (res && res.success && res.data) {
              var nombre = nombreDesdeReniec(res.data);
              if (!nombre) {
                limpiarValidacionDni({ limpiarNombre: true });
                showStatus('No se obtuvieron apellidos y nombres para este DNI.', false);
                return;
              }
              inputNombres.value = nombre.slice(0, 150);
              inputNombres.readOnly = true;
              inputNombres.classList.add('libro-field-reniec');
              inputNombres.placeholder = 'Consulte el DNI';
              dniConsultadoOk = dni;
              setNombreCheckVisible(true);
            } else {
              limpiarValidacionDni({ limpiarNombre: true });
              showStatus((res && res.message) || 'No se pudo obtener datos del DNI.', false);
            }
          })
          .catch(function () {
            limpiarValidacionDni({ limpiarNombre: true });
            showStatus('Error al consultar el DNI.', false);
          })
          .finally(function () {
            btnConsultarDni.disabled = false;
            btnConsultarDni.innerHTML = labelOriginal;
            if (dniConsultadoOk === null && inputNombres) {
              inputNombres.placeholder = 'Consulte el DNI';
            }
          });
      });
    }

    var form = $('form-libro-reclamaciones');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();

      if (esDni()) {
        var dniVal = docNro ? docNro.value.trim() : '';
        var nomVal = inputNombres ? inputNombres.value.trim() : '';
        if (!nomVal || dniConsultadoOk === null || dniVal !== dniConsultadoOk) {
          showStatus('Debe consultar tu DNI con el botón de la lupa para poder validarlo.', false);
          return;
        }
      }

      var btn = $('libro-btn-enviar');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Registrando…';
      }
      var status = $('libro-form-status');
      if (status) status.style.display = 'none';

      var fd = new FormData(form);
      fd.set('action', 'enviar');

      fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (json.ok) {
            if (status) status.style.display = 'none';
            form.style.display = 'none';
            var box = $('libro-form-success');
            if (box) {
              var codigo = json.codigo || '';
              var hoja = json.hoja_url || '';
              box.innerHTML =
                '<strong>Hoja registrada</strong>' +
                '<p>Tu número de hoja es <strong>' + String(codigo).replace(/[<>&]/g, '') + '</strong>.</p>' +
                (hoja
                  ? '<p><a href="' + String(hoja).replace(/"/g, '') + '" target="_blank" rel="noopener">Ver / imprimir constancia</a></p>'
                  : '') +
                '<p>Guarda este número. Te responderemos en el plazo legal correspondiente.</p>';
              box.style.display = 'block';
              box.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            if (json.csrf_token) {
              var csrf = $('libro-csrf');
              if (csrf) csrf.value = json.csrf_token;
            }
          } else {
            showStatus(json.msg || 'No se pudo registrar.', false);
            refreshCaptcha();
          }
        })
        .catch(function () {
          showStatus('Error de conexión.', false);
          refreshCaptcha();
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
            btn.textContent = 'Registrar hoja';
          }
        });
    });
  });
})();
