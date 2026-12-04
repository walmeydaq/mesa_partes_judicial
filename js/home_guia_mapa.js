(function () {
  'use strict';

  var CHINCHA_CENTER = { lat: -13.409, lng: -76.132 };
  var _map = null;
  var _markers = [];
  var _infoWindow = null;
  var _allPoints = null;
  var _mapsLoading = false;

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function $(id) {
    return document.getElementById(id);
  }

  function hasCoords(item) {
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function buildInfoHtml(item) {
    if (window.DirMapPopup && typeof window.DirMapPopup.buildGuiaHtml === 'function') {
      return window.DirMapPopup.buildGuiaHtml(item);
    }
    return '';
  }

  function bindPopupClose() {
    if (window.DirMapPopup && typeof window.DirMapPopup.bindClose === 'function') {
      window.DirMapPopup.bindClose(_infoWindow);
    }
  }

  function clearMarkers() {
    _markers.forEach(function (m) { m.setMap(null); });
    _markers = [];
  }

  function renderMarkers(items) {
    var canvas = $('home-guia-mapa-canvas');
    var emptyEl = $('home-guia-mapa-empty');
    if (!canvas) return;

    var points = (items || []).filter(hasCoords);
    if (emptyEl) {
      if (points.length) {
        emptyEl.textContent = 'No hay puntos con ubicación en el mapa.';
        emptyEl.setAttribute('hidden', '');
      } else {
        emptyEl.removeAttribute('hidden');
      }
    }

    if (!window.google || !window.google.maps) return;

    if (!_map) {
      _map = new google.maps.Map(canvas, {
        center: CHINCHA_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _infoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearMarkers();

    if (!points.length) {
      _map.setCenter(CHINCHA_CENTER);
      _map.setZoom(14);
      setTimeout(function () {
        if (_map) google.maps.event.trigger(_map, 'resize');
      }, 200);
      return;
    }

    var bounds = new google.maps.LatLngBounds();
    points.forEach(function (item) {
      var pos = { lat: parseFloat(item.latitud), lng: parseFloat(item.longitud) };
      var marker = new google.maps.Marker({
        position: pos,
        map: _map,
        title: item.nombre || '',
      });
      marker.addListener('click', function () {
        if (!_infoWindow) return;
        _infoWindow.setContent(buildInfoHtml(item));
        _infoWindow.open(_map, marker);
        bindPopupClose();
      });
      _markers.push(marker);
      bounds.extend(pos);
    });

    if (points.length === 1) {
      _map.setCenter(bounds.getCenter());
      _map.setZoom(16);
    } else {
      _map.fitBounds(bounds, 56);
    }

    setTimeout(function () {
      if (!_map) return;
      google.maps.event.trigger(_map, 'resize');
      if (points.length > 1) _map.fitBounds(bounds, 56);
    }, 280);
  }

  function setLoading(show) {
    var loadingEl = $('home-guia-mapa-loading');
    if (!loadingEl) return;
    if (show) loadingEl.removeAttribute('hidden');
    else loadingEl.setAttribute('hidden', '');
  }

  function fetchAllPoints() {
    if (_allPoints) return Promise.resolve(_allPoints);
    return fetch('/models/guia_turistica_listar.php?per_page=150')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) throw new Error('No se pudieron cargar los puntos');
        _allPoints = data.map_items || data.items || [];
        return _allPoints;
      });
  }

  function parseTipos(btn) {
    return String(btn.getAttribute('data-guia-mapa-tipos') || '')
      .split(',')
      .map(function (tipo) { return tipo.trim(); })
      .filter(Boolean);
  }

  function filterPointsByTipos(items, tipos) {
    if (!tipos.length) return items || [];
    return (items || []).filter(function (item) {
      return tipos.indexOf(String(item.tipo || '')) !== -1;
    });
  }

  function updateModalCopy(btn) {
    var titleEl = $('home-guia-mapa-title');
    var subtitleEl = $('home-guia-mapa-subtitle');
    if (titleEl) {
      titleEl.textContent = btn.getAttribute('data-guia-mapa-title') || 'Guía turística en el mapa';
    }
    if (subtitleEl) {
      subtitleEl.textContent = btn.getAttribute('data-guia-mapa-subtitle') || '';
    }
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
      if (_mapsLoading || document.getElementById('home-guia-maps-script')) {
        window._homeGuiaMapaApiQueue = window._homeGuiaMapaApiQueue || [];
        window._homeGuiaMapaApiQueue.push(resolve);
        return;
      }
      _mapsLoading = true;
      var key = window.GOOGLE_MAPS_KEY || '';
      if (!key) {
        _mapsLoading = false;
        reject(new Error('Google Maps no configurado'));
        return;
      }
      window.initHomeGuiaMapaApi = function () {
        _mapsLoading = false;
        resolve();
        (window._homeGuiaMapaApiQueue || []).forEach(function (fn) { fn(); });
        window._homeGuiaMapaApiQueue = [];
      };
      var script = document.createElement('script');
      script.id = 'home-guia-maps-script';
      script.async = true;
      script.defer = true;
      script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&callback=initHomeGuiaMapaApi';
      script.onerror = function () {
        _mapsLoading = false;
        reject(new Error('Error al cargar Google Maps'));
      };
      document.head.appendChild(script);
    });
  }

  function openModal(btn) {
    var modal = $('home-guia-mapa-modal');
    if (!modal || !btn) return;

    updateModalCopy(btn);
    modal.removeAttribute('hidden');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('home-guia-mapa-open');
    setLoading(true);

    var tipos = parseTipos(btn);

    Promise.all([fetchAllPoints(), ensureGoogleMaps()])
      .then(function (results) {
        renderMarkers(filterPointsByTipos(results[0], tipos));
      })
      .catch(function (err) {
        var emptyEl = $('home-guia-mapa-empty');
        if (emptyEl) {
          if (err && String(err.message || '') === 'consent_required') {
            emptyEl.innerHTML = 'Para ver el mapa permite mapas y terceros. '
              + '<button type="button" class="chincha-map-consent__btn" data-chincha-enable-maps>Activar mapa</button>';
          } else {
            emptyEl.textContent = 'No se pudo cargar el mapa. Intenta de nuevo.';
          }
          emptyEl.removeAttribute('hidden');
        }
      })
      .finally(function () {
        setLoading(false);
      });
  }

  function closeModal() {
    var modal = $('home-guia-mapa-modal');
    if (!modal) return;
    modal.setAttribute('hidden', '');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('home-guia-mapa-open');
    if (_infoWindow) _infoWindow.close();
  }

  function init() {
    var triggers = document.querySelectorAll('[data-guia-mapa-trigger]');
    var closeBtn = $('home-guia-mapa-close');
    if (!triggers.length || !closeBtn) return;

    triggers.forEach(function (btn) {
      btn.addEventListener('click', function () {
        openModal(btn);
      });
    });

    closeBtn.addEventListener('click', closeModal);

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeModal();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
