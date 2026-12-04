(function () {
  'use strict';

  var CHINCHA = { lat: -13.4172, lng: -76.1321 };
  var MAX_FOTOS = 3;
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
    var grid = byId('alerta-fotos-grid');
    var addBtn = byId('alerta-fotos-add');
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
    var input = byId('alerta-fotos-input');
    var wrap = byId('alerta-fotos-wrap');
    if (!input || !wrap) return;

    if (window.AdminMediaTile && typeof AdminMediaTile.wireGaleriaAdd === 'function') {
      AdminMediaTile.wireGaleriaAdd('alerta-fotos-add', 'alerta-fotos-input');
    } else {
      var addBtn = byId('alerta-fotos-add');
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
    var label = byId('alerta-map-coords');
    if (!label) return;
    if (lat && lng) {
      label.textContent = 'Ubicación marcada: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
    } else {
      label.textContent = 'Mueva el mapa para marcar la ubicación.';
    }
  }

  function setLatLng(lat, lng) {
    var latEl = byId('alerta-lat');
    var lngEl = byId('alerta-lng');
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
    var el = byId('alerta-map-picker');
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

  window.initPublicarAlertaMap = function () {
    initMap();
  };

  function buildSubmitFormData(form) {
    var fd = new FormData();
    fd.append('csrf_token', form.querySelector('[name="csrf_token"]')?.value || '');
    fd.append('tipo', byId('alerta-tipo')?.value || '');
    fd.append('descripcion', byId('alerta-descripcion')?.value || '');
    fd.append('latitud', byId('alerta-lat')?.value || '');
    fd.append('longitud', byId('alerta-lng')?.value || '');
    fd.append('direccion_referencia', byId('alerta-direccion')?.value || '');
    if (byId('alerta-anonimo')?.checked) {
      fd.append('es_anonimo', '1');
    }
    pendingFotos.forEach(function (item) {
      fd.append('foto_imagen[]', item.file);
    });
    return fd;
  }

  function setupForm() {
    var form = byId('form-publicar-alerta');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      if (!pendingFotos.length) {
        showMsg('Debe subir al menos una foto de evidencia (máx. 3).', false);
        return;
      }
      if (pendingFotos.length > MAX_FOTOS) {
        showMsg('Puede subir como máximo 3 fotos.', false);
        return;
      }

      var lat = byId('alerta-lat')?.value || '';
      var lng = byId('alerta-lng')?.value || '';
      if (!lat || !lng || !mapInteracted) {
        showMsg('Mueva el mapa para marcar la ubicación de la alerta.', false);
        return;
      }

      var msg = byId('pub-msg');
      if (msg) {
        msg.style.display = 'none';
        msg.textContent = '';
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;

      fetch('/models/alerta_ciudadana_solicitud.php', {
        method: 'POST',
        body: buildSubmitFormData(form),
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          showMsg(d.msg || d.error || '', !!d.ok);
          if (d.ok) {
            setTimeout(function () {
              window.location.href = '/cuenta/mis_alertas';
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
    setupForm();
  });
})();
