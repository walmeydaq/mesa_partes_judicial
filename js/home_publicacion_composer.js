(function () {
  'use strict';

  var API = '/modules/cuenta/models/cuenta_publicacion_model.php';
  var ID_PREFIX = 'home-pub';
  var autorUsuario = null;

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function el(suffix) {
    return document.getElementById(ID_PREFIX + suffix);
  }

  function displayNombreUsuario(autor) {
    if (!autor) return 'Usuario';
    var nombres = String(autor.nombres || '').trim();
    if (nombres) return nombres;
    var label = String(autor.label || '').trim();
    if (!label) return 'Usuario';
    return label.split(/\s+/)[0];
  }

  function renderAvatarHtml(opt) {
    if (!opt) return '';
    if (opt.avatar) {
      return '<img src="' + esc(opt.avatar) + '" alt="" class="cuenta-pub-composer__avatar">';
    }
    var initial = esc(displayNombreUsuario(opt).charAt(0).toUpperCase() || 'U');
    return '<span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial">' + initial + '</span>';
  }

  function findUsuarioAutor(opciones) {
    for (var i = 0; i < opciones.length; i++) {
      if (opciones[i].tipo === 'usuario') return opciones[i];
    }
    return null;
  }

  function panelMsg(text, ok, estado) {
    var msgEl = el('-msg');
    if (!msgEl) return;
    var enObservacion = ok && estado === 'pendiente';
    msgEl.style.display = 'block';
    msgEl.className = 'panel-message' + (enObservacion ? ' panel-message--observacion' : (ok ? ' success' : ' error'));
    var necesitaComunidad = !ok && /miembro de la Comunidad/i.test(String(text || ''));
    if (necesitaComunidad) {
      msgEl.innerHTML = esc(text) +
        ' <a href="/cuenta/comunidad" class="home-pub-comunidad-link" style="color:#991b1b;font-weight:700;text-decoration:underline;white-space:nowrap;">Ir a la Comunidad</a>';
    } else {
      msgEl.textContent = text;
    }
    msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function updateSubmitState() {
    var btn = el('-submit');
    var ta = el('-contenido');
    if (!btn || !ta) return;
    btn.disabled = ta.value.trim() === '';
  }

  function clearPreview() {
    var actual = el('-imagen-actual');
    if (actual) actual.value = '';
    var file = el('-imagen');
    if (file) file.value = '';
    var preview = el('-preview');
    if (preview) {
      preview.innerHTML = '';
      preview.hidden = true;
    }
  }

  function resetForm(keepMessage) {
    var form = el('-form');
    if (!form) return;
    form.reset();
    var idEl = el('-id');
    if (idEl) idEl.value = '0';
    clearPreview();
    var btn = el('-submit');
    if (btn) btn.textContent = 'Publicar';
    updateSubmitState();
    if (!keepMessage) {
      var msgEl = el('-msg');
      if (msgEl) msgEl.style.display = 'none';
    }
  }

  function buildComposerHtml(autor) {
    var nombre = esc(displayNombreUsuario(autor));
    var avatarHtml = renderAvatarHtml(autor);
    return (
      '<div class="home-pub-composer-wrap">' +
        '<div id="' + ID_PREFIX + '-msg" class="panel-message" style="display:none;" role="alert"></div>' +
        '<div class="cuenta-pub-composer" id="' + ID_PREFIX + '-composer">' +
          '<form id="' + ID_PREFIX + '-form" class="cuenta-pub-composer__form" enctype="multipart/form-data">' +
            '<input type="hidden" name="csrf_token" value="">' +
            '<input type="hidden" name="id_publicacion" id="' + ID_PREFIX + '-id" value="0">' +
            '<input type="hidden" name="imagen_actual" id="' + ID_PREFIX + '-imagen-actual" value="">' +
            '<input type="hidden" name="tipo_autor" value="usuario">' +
            '<input type="hidden" name="id_afiliado" value="0">' +
            '<div class="cuenta-pub-composer__head">' +
              '<div class="cuenta-pub-composer__avatar-wrap" aria-hidden="true">' + avatarHtml + '</div>' +
              '<div class="cuenta-pub-composer__meta">' +
                '<span class="cuenta-pub-composer__autor-label">Publicando como</span>' +
                '<span class="cuenta-pub-composer__autor-name">' + nombre + '</span>' +
              '</div>' +
            '</div>' +
            '<label class="sr-only" for="' + ID_PREFIX + '-contenido">Contenido de la publicación</label>' +
            '<textarea id="' + ID_PREFIX + '-contenido" name="contenido" rows="2" maxlength="2000" required placeholder="¿Qué novedades quieres compartir?"></textarea>' +
            '<div id="' + ID_PREFIX + '-preview" class="cuenta-pub-preview" hidden></div>' +
            '<div class="cuenta-pub-composer__actions">' +
              '<div class="cuenta-pub-composer__actions-left">' +
                '<span class="cuenta-pub-composer__toolbar-label">Agregar a tu publicación</span>' +
                '<label for="' + ID_PREFIX + '-imagen" class="cuenta-pub-composer__tool" title="Foto">' +
                  '<i class="fa-solid fa-image" aria-hidden="true"></i>' +
                  '<span class="sr-only">Foto</span>' +
                '</label>' +
                '<input type="file" id="' + ID_PREFIX + '-imagen" name="imagen" accept="image/jpeg,image/png,image/webp" class="cuenta-pub-composer__file" hidden>' +
              '</div>' +
              '<div class="cuenta-pub-composer__footer">' +
                '<button type="submit" class="cuenta-pub-composer__submit" id="' + ID_PREFIX + '-submit" disabled>Publicar</button>' +
              '</div>' +
            '</div>' +
          '</form>' +
        '</div>' +
      '</div>'
    );
  }

  function bindComposer() {
    var ta = el('-contenido');
    if (ta) ta.addEventListener('input', updateSubmitState);

    var imagenInput = el('-imagen');
    if (imagenInput) {
      imagenInput.addEventListener('change', function (e) {
        var file = e.target.files && e.target.files[0];
        var preview = el('-preview');
        if (!file || !preview) return;
        var url = URL.createObjectURL(file);
        preview.innerHTML = '<img src="' + esc(url) + '" alt="" class="cuenta-pub-preview__img"><button type="button" class="cuenta-pub-preview__remove" aria-label="Quitar imagen">&times;</button>';
        preview.hidden = false;
        var removeBtn = preview.querySelector('.cuenta-pub-preview__remove');
        if (removeBtn) removeBtn.addEventListener('click', clearPreview);
      });
    }

    var form = el('-form');
    if (!form) return;

    var csrfInput = form.querySelector('input[name="csrf_token"]');
    if (csrfInput && !csrfInput.value) {
      csrfInput.value = window.CSRF_TOKEN || window.CUENTA_CSRF || '';
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      fd.append('action', 'guardar');
      fd.set('tipo_autor', 'usuario');
      fd.set('id_afiliado', '0');
      if (!fd.get('csrf_token')) {
        fd.set('csrf_token', window.CSRF_TOKEN || window.CUENTA_CSRF || '');
      }
      var btn = el('-submit');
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
          panelMsg(json.msg || (ok ? 'Publicación guardada' : 'Error'), ok, json.estado);
          if (ok) {
            resetForm(pendiente);
            if (!pendiente && window.PubFeed && typeof window.PubFeed.loadFeed === 'function') {
              window.PubFeed.loadFeed();
            }
          }
        })
        .catch(function () {
          panelMsg('No se pudo guardar la publicación', false);
        })
        .finally(function () {
          updateSubmitState();
        });
    });

    updateSubmitState();
  }

  function initHomePublicacionComposer() {
    var slot = document.getElementById('home-pub-composer-slot');
    if (!slot) return;

    var isRedSocial = document.body.classList.contains('page-red-social');
    if (
      !isRedSocial &&
      slot.closest('.home-section--portada-grid') &&
      window.matchMedia &&
      window.matchMedia('(max-width: 1024px)').matches
    ) {
      return;
    }

    // HTML ya renderizado en servidor (Red Social / portada): solo enlazar eventos.
    if (slot.getAttribute('data-ready') === '1' && document.getElementById(ID_PREFIX + '-form')) {
      bindComposer();
      return;
    }

    fetch(API + '?action=opciones_autor', { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error('No autorizado');
        return r.json();
      })
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'Error');
        var opciones = json.data || [];
        autorUsuario = findUsuarioAutor(opciones) || opciones[0] || null;
        if (!autorUsuario) return;
        slot.innerHTML = buildComposerHtml(autorUsuario);
        slot.setAttribute('data-ready', '1');
        bindComposer();
      })
      .catch(function () {
        if (isRedSocial && slot && !document.getElementById(ID_PREFIX + '-form')) {
          slot.innerHTML =
            '<div class="home-pub-composer-wrap">' +
              '<p class="panel-message error" style="display:block;" role="alert">' +
                'No se pudo cargar el formulario de publicación. Recarga la página.' +
              '</p>' +
            '</div>';
        }
      });
  }

  document.addEventListener('DOMContentLoaded', initHomePublicacionComposer);
})();
