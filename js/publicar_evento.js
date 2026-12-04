(function () {
  'use strict';

  var CHINCHA = { lat: -13.4172, lng: -76.1321 };
  var map = null;
  var mapReady = false;
  var mapInteracted = false;

  function byId(id) {
    return document.getElementById(id);
  }

  function updateCoordsLabel(lat, lng) {
    var label = byId('evt-map-coords');
    if (!label) return;
    if (lat && lng) {
      label.textContent = 'Ubicación marcada: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
    } else {
      label.textContent = 'Opcional: mueva el mapa para marcar la ubicación del evento.';
    }
  }

  function setLatLng(lat, lng) {
    var latEl = byId('evt-lat');
    var lngEl = byId('evt-lng');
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
    var el = byId('evt-map-picker');
    if (!el || !window.google || !google.maps) return;
    map = new google.maps.Map(el, {
      center: CHINCHA,
      zoom: 14,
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

  window.initPublicarEventoMap = function () {
    initMap();
  };

  function setupBannerPreview() {
    bindEventoTile('evt-banner-media');
    bindEventoTile('evt-banner-pub-media');
  }

  function bindEventoTile(wrapperId) {
    var container = byId(wrapperId);
    if (!container || !window.AdminMediaTile) return;

    AdminMediaTile.bind(container, {
      onChange: function (file, input) {
        if (!file) return;
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        var mimeOk = !file.type || /^(image\/(jpeg|png|webp))$/i.test(file.type);
        if (['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) < 0 || !mimeOk) {
          input.value = '';
          AdminMediaTile.clear(container);
          alert('Formato no válido. Use JPG, PNG o WebP.');
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          input.value = '';
          AdminMediaTile.clear(container);
          alert('La imagen no debe superar 5 MB.');
        }
      },
    });
  }

  function setupForm() {
    var form = byId('form-publicar-evento');
    var msg = byId('pub-msg');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var banner = byId('evt-banner-input');
      if (!banner || !banner.files || !banner.files.length) {
        if (msg) {
          msg.style.display = 'block';
          if (window.CUENTA_SECTION === 'publicar_evento') {
            msg.className = 'panel-message error';
          } else {
            msg.className = 'auth-alert auth-alert-error';
          }
          msg.textContent = 'Debe subir una imagen de banner de cabecera.';
        }
        return;
      }

      var fechaEvento = byId('evt-fecha-evento');
      if (!fechaEvento || !fechaEvento.value) {
        if (msg) {
          msg.style.display = 'block';
          if (window.CUENTA_SECTION === 'publicar_evento') {
            msg.className = 'panel-message error';
          } else {
            msg.className = 'auth-alert auth-alert-error';
          }
          msg.textContent = 'Indique la fecha del evento.';
        }
        return;
      }

      if (msg) {
        msg.style.display = 'none';
        msg.textContent = '';
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;

      fetch('/models/evento_local_solicitud.php', {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (msg) {
            msg.style.display = 'block';
            if (window.CUENTA_SECTION === 'publicar_evento') {
              msg.className = 'panel-message ' + (d.ok ? 'success' : 'error');
            } else {
              msg.className = 'auth-alert ' + (d.ok ? 'auth-alert-success' : 'auth-alert-error');
            }
            msg.textContent = d.msg || d.error || '';
          }
          if (d.ok) {
            form.reset();
            var showMap = byId('evt-mostrar-mapa');
            if (showMap) showMap.checked = true;
            var comments = byId('evt-permitir-comentarios');
            if (comments) comments.checked = false;
            var pubName = byId('evt-mostrar-publicador');
            if (pubName) pubName.checked = false;
            var media = byId('evt-banner-media');
            if (media && window.AdminMediaTile) {
              AdminMediaTile.clear(media);
            }
            var mediaPub = byId('evt-banner-pub-media');
            if (mediaPub && window.AdminMediaTile) {
              AdminMediaTile.clear(mediaPub);
            }
            setLatLng(null, null);
            mapInteracted = false;
            if (map) {
              map.setCenter(CHINCHA);
              map.setZoom(14);
            }
            if (d.ok && window.CUENTA_SECTION === 'publicar_evento') {
              setTimeout(function () {
                window.location.href = '/cuenta/mis_eventos';
              }, 1500);
            }
          }
        })
        .catch(function () {
          if (msg) {
            msg.style.display = 'block';
            if (window.CUENTA_SECTION === 'publicar_evento') {
              msg.className = 'panel-message error';
            } else {
              msg.className = 'auth-alert auth-alert-error';
            }
            msg.textContent = 'Error de conexión. Intente nuevamente.';
          }
        })
        .finally(function () {
          if (btn) btn.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupBannerPreview();
    setupForm();
    if (window.google && window.google.maps) {
      initMap();
    }
  });
})();
