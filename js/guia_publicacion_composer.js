(function () {
  'use strict';

  var API = '/modules/cuenta/models/cuenta_publicacion_model.php';
  var DEFAULT_PREFIXES = ['guia-pub', 'guia-inicio-pub'];
  var boundPrefixes = [];

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function el(idPrefix, suffix) {
    return document.getElementById(idPrefix + suffix);
  }

  function panelMsg(idPrefix, text, ok, estado) {
    var msgEl = el(idPrefix, '-msg');
    if (!msgEl) return;
    var enObservacion = ok && estado === 'pendiente';
    msgEl.style.display = 'block';
    msgEl.className = 'panel-message' + (enObservacion ? ' panel-message--observacion' : (ok ? ' success' : ' error'));
    msgEl.textContent = text;
    msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function updateSubmitState(idPrefix) {
    var btn = el(idPrefix, '-submit');
    var ta = el(idPrefix, '-contenido');
    if (!btn || !ta) return;
    btn.disabled = ta.value.trim() === '';
  }

  function clearPreview(idPrefix) {
    var actual = el(idPrefix, '-imagen-actual');
    if (actual) actual.value = '';
    var file = el(idPrefix, '-imagen');
    if (file) file.value = '';
    var preview = el(idPrefix, '-preview');
    if (preview) {
      preview.innerHTML = '';
      preview.hidden = true;
    }
  }

  function resetForm(idPrefix) {
    var form = el(idPrefix, '-form');
    if (!form) return;
    form.reset();
    var idEl = el(idPrefix, '-id');
    if (idEl) idEl.value = '0';
    clearPreview(idPrefix);
    var btn = el(idPrefix, '-submit');
    if (btn) btn.textContent = 'Publicar';
    updateSubmitState(idPrefix);
  }

  function resetAllForms(prefixes) {
    prefixes.forEach(function (idPrefix) {
      resetForm(idPrefix);
    });
  }

  function bindComposerInstance(idPrefix, punto, opts) {
    if (boundPrefixes.indexOf(idPrefix) !== -1) return;
    var form = el(idPrefix, '-form');
    if (!form) return;
    boundPrefixes.push(idPrefix);

    var csrfInput = form.querySelector('input[name="csrf_token"]');
    if (csrfInput && !csrfInput.value) {
      csrfInput.value = window.CSRF_TOKEN || window.CUENTA_CSRF || '';
    }

    var ta = el(idPrefix, '-contenido');
    if (ta) {
      ta.addEventListener('input', function () {
        updateSubmitState(idPrefix);
      });
    }

    var imagenInput = el(idPrefix, '-imagen');
    if (imagenInput) {
      imagenInput.addEventListener('change', function (e) {
        var file = e.target.files && e.target.files[0];
        var preview = el(idPrefix, '-preview');
        if (!file || !preview) return;
        var url = URL.createObjectURL(file);
        preview.innerHTML = '<img src="' + esc(url) + '" alt="" class="cuenta-pub-preview__img"><button type="button" class="cuenta-pub-preview__remove" data-prefix="' + esc(idPrefix) + '" aria-label="Quitar imagen">&times;</button>';
        preview.hidden = false;
        var removeBtn = preview.querySelector('.cuenta-pub-preview__remove');
        if (removeBtn) {
          removeBtn.addEventListener('click', function () {
            clearPreview(idPrefix);
          });
        }
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      fd.append('action', 'guardar');
      fd.set('tipo_autor', 'guia');
      fd.set('id_punto', String(punto.id_punto || 0));
      fd.set('id_afiliado', '0');
      if (!fd.get('csrf_token')) {
        fd.set('csrf_token', window.CSRF_TOKEN || window.CUENTA_CSRF || '');
      }
      var btn = el(idPrefix, '-submit');
      if (btn) btn.disabled = true;
      fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) {
          return r.json().then(function (json) {
            return { status: r.status, json: json };
          });
        })
        .then(function (res) {
          var json = res.json;
          var ok = !!json.ok && res.status !== 429;
          var pendiente = !!(ok && json.estado === 'pendiente');
          panelMsg(idPrefix, json.msg || (ok ? 'Publicación guardada' : 'Error'), ok, json.estado);
          if (ok) {
            var prefixes = opts.allPrefixes || [idPrefix];
            resetAllForms(prefixes);
            if (typeof opts.onPublished === 'function') {
              opts.onPublished(pendiente);
            }
          }
        })
        .catch(function () {
          panelMsg(idPrefix, 'No se pudo guardar la publicación', false);
        })
        .finally(function () {
          updateSubmitState(idPrefix);
        });
    });

    updateSubmitState(idPrefix);
  }

  window.initGuiaPublicacionComposer = function (punto, opts) {
    opts = opts || {};
    if (!punto || !punto.puede_publicar) return;

    var prefixes = opts.prefixes || DEFAULT_PREFIXES;
    var composerOpts = {
      onPublished: opts.onPublished,
      allPrefixes: prefixes,
    };

    prefixes.forEach(function (idPrefix) {
      bindComposerInstance(idPrefix, punto, composerOpts);
    });
  };
})();
