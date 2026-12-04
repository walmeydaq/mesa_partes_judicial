// js/contacto.js — formulario + mapa Google de ubicaciones

(function () {
  'use strict';

  var CHINCHA_MAP_CENTER = { lat: -13.42, lng: -76.13 };
  var _contactoMap = null;
  var _contactoInfoWindow = null;
  var _contactoMarkers = [];
  var _contactoMapBooted = false;

  function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      })[c];
    });
  }

  function clearMarkers() {
    _contactoMarkers.forEach(function (m) {
      m.setMap(null);
    });
    _contactoMarkers = [];
  }

  function ensureGoogleMaps() {
    if (window.ChinchaMaps && typeof window.ChinchaMaps.load === 'function') {
      return window.ChinchaMaps.load({
        key: window.GOOGLE_MAPS_KEY || ''
      });
    }
    return new Promise(function (resolve, reject) {
      if (window.google && window.google.maps) {
        resolve();
        return;
      }
      reject(new Error('ChinchaMaps no disponible'));
    });
  }

  function showMapMessage(html) {
    var el = document.getElementById('mapa-tiendas');
    if (!el) return;
    el.innerHTML = '<div class="contacto-map-msg">' + html + '</div>';
    el.removeAttribute('data-chincha-map-ready');
    _contactoMap = null;
    _contactoMapBooted = false;
  }

  function renderMarkers(tiendas) {
    var el = document.getElementById('mapa-tiendas');
    if (!el || !window.google || !google.maps) return;

    if (!_contactoMap) {
      el.innerHTML = '';
      _contactoMap = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 13,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'cooperative'
      });
      _contactoInfoWindow = new google.maps.InfoWindow({ maxWidth: 280 });
      el.setAttribute('data-chincha-map-ready', '1');
    }

    clearMarkers();
    var bounds = new google.maps.LatLngBounds();
    var hasAny = false;

    (tiendas || []).forEach(function (tienda) {
      var lat = parseFloat(tienda.latitud);
      var lng = parseFloat(tienda.longitud);
      if (Number.isNaN(lat) || Number.isNaN(lng)) return;

      hasAny = true;
      var pos = { lat: lat, lng: lng };
      var marker = new google.maps.Marker({
        position: pos,
        map: _contactoMap,
        title: tienda.nombre || 'Ubicación'
      });

      marker.addListener('click', function () {
        var html =
          '<div class="contacto-map-popup">' +
          '<strong>' + escapeHtml(tienda.nombre || '') + '</strong>' +
          (tienda.direccion
            ? '<br><span>' + escapeHtml(tienda.direccion) + '</span>'
            : '') +
          (tienda.telefono
            ? '<br><span>Tel: ' + escapeHtml(String(tienda.telefono)) + '</span>'
            : '') +
          '</div>';
        _contactoInfoWindow.setContent(html);
        _contactoInfoWindow.open(_contactoMap, marker);
      });

      _contactoMarkers.push(marker);
      bounds.extend(pos);
    });

    if (hasAny) {
      if (_contactoMarkers.length === 1) {
        _contactoMap.setCenter(bounds.getCenter());
        _contactoMap.setZoom(16);
      } else {
        _contactoMap.fitBounds(bounds, 48);
      }
    } else {
      _contactoMap.setCenter(CHINCHA_MAP_CENTER);
      _contactoMap.setZoom(13);
    }

    setTimeout(function () {
      if (_contactoMap) {
        google.maps.event.trigger(_contactoMap, 'resize');
      }
    }, 150);
  }

  async function loadTiendasAndRender() {
    try {
      var res = await fetch('/models/contacto_mapa_model.php');
      var data = await res.json();
      var tiendas = data && data.ok && Array.isArray(data.tiendas) ? data.tiendas : [];
      renderMarkers(tiendas);
    } catch (err) {
      console.error('Error cargando ubicaciones:', err);
      showMapMessage('<p>No se pudieron cargar las ubicaciones.</p>');
    }
  }

  function bootContactoMap() {
    if (_contactoMapBooted && _contactoMap) {
      loadTiendasAndRender();
      return;
    }

    ensureGoogleMaps()
      .then(function () {
        _contactoMapBooted = true;
        return loadTiendasAndRender();
      })
      .catch(function (err) {
        var msg = err && err.message ? String(err.message) : '';
        if (msg === 'consent_required') {
          showMapMessage(
            '<p>Para ver el mapa permite mapas y terceros.</p>' +
              '<button type="button" class="chincha-map-consent__btn" data-chincha-enable-maps>Activar mapa</button>'
          );
          return;
        }
        if (msg === 'Google Maps no configurado') {
          showMapMessage('<p>Google Maps no está configurado.</p>');
          return;
        }
        console.error('Contacto mapa:', err);
        showMapMessage('<p>No se pudo cargar el mapa de Google.</p>');
      });
  }

  window._onContactoGoogleMapsReady = function () {
    bootContactoMap();
  };

  window.addEventListener('chincha:maps-ready', function () {
    if (typeof window._onContactoGoogleMapsReady === 'function') {
      window._onContactoGoogleMapsReady();
    }
  });
  window.addEventListener('chincha:maps-enabled', function () {
    if (typeof window._onContactoGoogleMapsReady === 'function') {
      window._onContactoGoogleMapsReady();
    }
  });
  window.addEventListener('chincha:consent', function (ev) {
    if (ev && ev.detail && ev.detail.choice === 'terceros') {
      bootContactoMap();
    }
  });

  function initContactForm() {
    var form = document.getElementById('form-contacto');
    var statusDiv = document.getElementById('form-status');
    var captchaImg = document.getElementById('captcha-img');
    var btnRefresh = document.getElementById('btn-refresh-captcha');
    var dni = document.getElementById('dni');
    var celular = document.getElementById('celular');

    if (!form || !statusDiv || !captchaImg || !btnRefresh) return;

    btnRefresh.addEventListener('click', function () {
      captchaImg.src = '/includes/captcha.php?t=' + Date.now();
    });

    if (dni) {
      dni.addEventListener('input', function () {
        dni.value = dni.value.replace(/\D+/g, '').slice(0, 15);
      });
    }
    if (celular) {
      celular.addEventListener('input', function () {
        celular.value = celular.value.replace(/[^\d+]/g, '').slice(0, 15);
      });
    }

    form.addEventListener('submit', async function (e) {
      e.preventDefault();

      var btnSubmit = document.getElementById('contacto-btn-enviar') || form.querySelector('button[type="submit"]');
      var originalText = btnSubmit ? btnSubmit.textContent : '';
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Enviando…';
      }
      statusDiv.style.display = 'none';
      statusDiv.className = 'alert';

      try {
        var formData = new FormData(form);
        var res = await fetch('/models/contacto_model.php', {
          method: 'POST',
          body: formData
        });
        var json = await res.json();

        statusDiv.textContent = json.msg || (json.ok ? 'Mensaje enviado.' : 'No se pudo enviar.');
        statusDiv.style.display = 'block';

        if (json.ok) {
          statusDiv.classList.add('ok');
          form.reset();
          captchaImg.src = '/includes/captcha.php?t=' + Date.now();
        } else {
          statusDiv.classList.add('err');
          captchaImg.src = '/includes/captcha.php?t=' + Date.now();
        }
      } catch (err) {
        console.error(err);
        statusDiv.textContent = 'Ocurrió un error de conexión. Intente nuevamente.';
        statusDiv.style.display = 'block';
        statusDiv.classList.add('err');
        captchaImg.src = '/includes/captcha.php?t=' + Date.now();
      } finally {
        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.textContent = originalText || 'Enviar mensaje';
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initContactForm();
    if (window.__contactoGoogleMapsReady || (window.google && window.google.maps)) {
      bootContactoMap();
    }
  });
})();
