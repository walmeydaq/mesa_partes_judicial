(function () {
  'use strict';

  var CHINCHA = { lat: -13.4172, lng: -76.1321 };
  var MAX_FOTOS = 5;
  var map = null;
  var mapReady = false;
  var mapInteracted = false;
  var pendingFotos = [];

  var EXT_OK = ['jpg', 'jpeg', 'png', 'webp'];
  var MIME_OK = ['image/jpeg', 'image/png', 'image/webp'];

  function byId(id) {
    return document.getElementById(id);
  }

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
      });
  }

  function showMsg(text, ok) {
    var msg = byId('pub-msg');
    if (!msg) return;
    msg.style.display = 'block';
    msg.className = 'panel-message ' + (ok ? 'success' : 'error');
    msg.textContent = text;
  }

  function tipoActual() {
    var checked = document.querySelector('input[name="tipo"]:checked');
    return checked ? checked.value : 'persona';
  }

  function syncTipoCampos() {
    var tipo = tipoActual();
    var persona = byId('sb-campos-persona');
    var animal = byId('sb-campos-animal');
    var especie = byId('sb-especie');
    var doc = byId('sb-documento');
    if (persona) persona.hidden = tipo !== 'persona';
    if (animal) animal.hidden = tipo !== 'animal';
    if (especie) especie.required = tipo === 'animal';
    if (doc) doc.required = tipo === 'persona';
  }

  function bindDocumentoPicker() {
    var input = byId('sb-documento');
    var nameEl = byId('sb-documento-name');
    if (!input || !nameEl) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var wrap = input.closest('.trabaja-file') || input.closest('.doc-file');
      if (file) {
        nameEl.textContent = file.name;
        if (wrap) {
          wrap.classList.add('trabaja-file--has-file');
          wrap.classList.add('doc-file--has-file');
        }
      } else {
        nameEl.textContent = 'Sin archivo seleccionado';
        if (wrap) {
          wrap.classList.remove('trabaja-file--has-file');
          wrap.classList.remove('doc-file--has-file');
        }
      }
    });
  }

  function syncRecompensa() {
    var on = !!(byId('sb-tiene-recompensa') && byId('sb-tiene-recompensa').checked);
    var g1 = byId('sb-grupo-recompensa-monto');
    var g2 = byId('sb-grupo-recompensa-detalle');
    if (g1) g1.hidden = !on;
    if (g2) g2.hidden = !on;
  }

  function validateImageFile(file) {
    if (!file) return false;
    var ext = (file.name.split('.').pop() || '').toLowerCase();
    var mimeOk = !file.type || MIME_OK.indexOf(file.type) >= 0;
    if (EXT_OK.indexOf(ext) < 0 || !mimeOk) {
      showMsg('Formato no permitido. Usa JPG, PNG o WEBP.', false);
      return false;
    }
    if (file.size > 5 * 1024 * 1024) {
      showMsg('Cada imagen no puede superar 5 MB.', false);
      return false;
    }
    return true;
  }

  function renderFotosGrid() {
    var grid = byId('sb-fotos-grid');
    var addBtn = byId('sb-fotos-add');
    if (!grid) return;

    grid.innerHTML = pendingFotos.map(function (item, idx) {
      return '<div class="admin-galeria__thumb" data-idx="' + idx + '">' +
        '<img src="' + esc(item.preview) + '" alt="Foto ' + (idx + 1) + '">' +
        '<button type="button" class="admin-media-clear" data-remove-idx="' + idx + '" aria-label="Quitar foto ' + (idx + 1) + '" title="Quitar">&times;</button>' +
      '</div>';
    }).join('');

    if (addBtn) {
      var full = pendingFotos.length >= MAX_FOTOS;
      addBtn.hidden = full;
      addBtn.disabled = full;
    }
  }

  function removeFotoAt(index) {
    var item = pendingFotos[index];
    if (item && item.preview) {
      try { URL.revokeObjectURL(item.preview); } catch (e) { /* noop */ }
    }
    pendingFotos.splice(index, 1);
    renderFotosGrid();
  }

  function bindFotosGaleria() {
    var input = byId('sb-fotos-input');
    var wrap = byId('sb-fotos-wrap');
    if (!input || !wrap) return;

    if (window.AdminMediaTile && typeof AdminMediaTile.wireGaleriaAdd === 'function') {
      AdminMediaTile.wireGaleriaAdd('sb-fotos-add', 'sb-fotos-input');
    } else {
      var addBtn = byId('sb-fotos-add');
      addBtn?.addEventListener('click', function () { input.click(); });
    }

    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files || []);
      input.value = '';
      files.forEach(function (file) {
        if (pendingFotos.length >= MAX_FOTOS) return;
        if (!validateImageFile(file)) return;
        pendingFotos.push({
          file: file,
          preview: URL.createObjectURL(file),
        });
      });
      renderFotosGrid();
    });

    wrap.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-remove-idx]');
      if (!btn) return;
      e.preventDefault();
      removeFotoAt(Number(btn.getAttribute('data-remove-idx')));
    });
  }

  function updateCoordsLabel(lat, lng) {
    var label = byId('sb-map-coords');
    if (!label) return;
    if (lat && lng) {
      label.textContent = 'Ubicación marcada: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
    } else {
      label.textContent = 'Mueva el mapa para marcar la ubicación.';
    }
  }

  function setLatLng(lat, lng) {
    var latEl = byId('sb-lat');
    var lngEl = byId('sb-lng');
    if (latEl) latEl.value = lat ? String(lat) : '';
    if (lngEl) lngEl.value = lng ? String(lng) : '';
    updateCoordsLabel(lat, lng);
  }

  function onMapIdle() {
    if (!map || !mapReady || !mapInteracted) return;
    var c = map.getCenter();
    if (!c) return;
    setLatLng(c.lat(), c.lng());
  }

  function initMap() {
    var el = byId('sb-map-picker');
    if (!el || !window.google || !google.maps) return;
    map = new google.maps.Map(el, {
      center: CHINCHA,
      zoom: 15,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: true,
    });
    map.addListener('dragstart', function () { mapInteracted = true; });
    map.addListener('zoom_changed', function () { mapInteracted = true; });
    map.addListener('idle', onMapIdle);
    mapReady = true;
    setLatLng(null, null);
  }

  window.initPublicarSeBuscaMap = function () {
    initMap();
  };

  function buildSubmitFormData(form) {
    var fd = new FormData();
    fd.append('csrf_token', form.querySelector('[name="csrf_token"]')?.value || '');
    fd.append('tipo', tipoActual());
    fd.append('titulo', byId('sb-titulo')?.value || '');
    fd.append('nombre_buscado', byId('sb-nombre')?.value || '');
    fd.append('descripcion', byId('sb-descripcion')?.value || '');
    fd.append('fecha_extravio', byId('sb-fecha')?.value || '');
    fd.append('direccion_referencia', byId('sb-direccion')?.value || '');
    fd.append('latitud', byId('sb-lat')?.value || '');
    fd.append('longitud', byId('sb-lng')?.value || '');
    fd.append('whatsapp_contacto', byId('sb-whatsapp')?.value || '');
    if (tipoActual() === 'persona') {
      fd.append('edad_aprox', byId('sb-edad')?.value || '');
      fd.append('sexo', byId('sb-sexo')?.value || '');
      fd.append('rasgos', byId('sb-rasgos')?.value || '');
      var doc = byId('sb-documento');
      if (doc && doc.files && doc.files[0]) {
        fd.append('documento_policial', doc.files[0]);
      }
    } else {
      fd.append('especie', byId('sb-especie')?.value || '');
      fd.append('raza', byId('sb-raza')?.value || '');
      fd.append('color', byId('sb-color')?.value || '');
      fd.append('tamanio', byId('sb-tamanio')?.value || '');
    }
    if (byId('sb-tiene-recompensa')?.checked) {
      fd.append('tiene_recompensa', '1');
      fd.append('recompensa_monto', byId('sb-recompensa-monto')?.value || '');
      fd.append('recompensa_detalle', byId('sb-recompensa-detalle')?.value || '');
    }
    pendingFotos.forEach(function (item) {
      fd.append('foto_imagen[]', item.file);
    });
    return fd;
  }

  function setupForm() {
    var form = byId('form-publicar-se-busca');
    if (!form) return;

    document.querySelectorAll('input[name="tipo"]').forEach(function (el) {
      el.addEventListener('change', syncTipoCampos);
    });
    byId('sb-tiene-recompensa')?.addEventListener('change', syncRecompensa);
    byId('sb-whatsapp')?.addEventListener('input', function () {
      this.value = this.value.replace(/[^\d+]/g, '').slice(0, 20);
    });

    syncTipoCampos();
    syncRecompensa();

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      if (!pendingFotos.length) {
        showMsg('Debe subir al menos una foto (máx. 5).', false);
        return;
      }
      if (pendingFotos.length > MAX_FOTOS) {
        showMsg('Puede subir como máximo 5 fotos.', false);
        return;
      }

      if (tipoActual() === 'persona') {
        var doc = byId('sb-documento');
        if (!doc || !doc.files || !doc.files[0]) {
          showMsg('Adjunte el documento policial de pérdida.', false);
          return;
        }
        if (doc.files[0].size > 5 * 1024 * 1024) {
          showMsg('El documento no debe superar 5 MB.', false);
          return;
        }
      }

      var lat = byId('sb-lat')?.value || '';
      var lng = byId('sb-lng')?.value || '';
      if (!lat || !lng || !mapInteracted) {
        showMsg('Mueva el mapa para marcar la última ubicación conocida.', false);
        return;
      }

      var msg = byId('pub-msg');
      if (msg) {
        msg.style.display = 'none';
        msg.textContent = '';
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;

      fetch('/models/se_busca_solicitud.php', {
        method: 'POST',
        body: buildSubmitFormData(form),
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          showMsg(d.msg || d.error || '', !!d.ok);
          if (d.ok) {
            setTimeout(function () {
              window.location.href = '/cuenta/mis_se_busca';
            }, 1500);
          } else if (btn) {
            btn.disabled = false;
          }
        })
        .catch(function () {
          showMsg('Error de conexión. Intente de nuevo.', false);
          if (btn) btn.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindFotosGaleria();
    renderFotosGrid();
    bindDocumentoPicker();
    setupForm();
  });
})();
