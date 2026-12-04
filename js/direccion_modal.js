/**
 * Modal compartido de dirección (Google Maps).
 * Usado en pedido_previo.php y panel Mis direcciones.
 */
window.DireccionModal = (function () {
  'use strict';

  const API = {
    guardar: '/models/cliente_direcciones_guardar.php',
  };

  const DEFAULT_CENTER = { lat: -13.4083, lng: -76.1322 };

  let MAP = null;
  let GEOCODER = null;
  let bound = false;
  let onSaved = null;
  let notifyFn = null;
  let ubicacionSeleccionada = false;
  let mapInteracted = false;

  const $ = (id) => document.getElementById(id);

  function getCsrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return window.CSRF_TOKEN || (m && m.getAttribute('content')) || '';
  }

  function notify(msg, ok) {
    if (typeof notifyFn === 'function') {
      notifyFn(msg, ok);
      return;
    }
    alert(msg);
  }

  function setDireccionEntrega(addr) {
    const input = $('dir-direccion');
    if (!input || !addr) return;
    input.value = addr;
    input.classList.add('dir-direccion--autofill');
    window.setTimeout(() => input.classList.remove('dir-direccion--autofill'), 600);
  }

  function reverseGeocode(lat, lng) {
    if (!window.google || !window.google.maps) return;
    if (!GEOCODER) GEOCODER = new google.maps.Geocoder();
    GEOCODER.geocode({ location: { lat: Number(lat), lng: Number(lng) } }, (results, status) => {
      if (status !== 'OK' || !results || !results.length) return;
      const addr = results[0].formatted_address || '';
      if (addr) setDireccionEntrega(addr);
    });
  }

  function hasMapCoords() {
    const lat = parseFloat($('dir-lat')?.value || '');
    const lng = parseFloat($('dir-lng')?.value || '');
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function getMapCenterCoords() {
    if (!MAP) return null;
    const c = MAP.getCenter();
    if (!c) return null;
    return { lat: c.lat(), lng: c.lng() };
  }

  function setLatLng(lat, lng, geocode) {
    const la = Number(lat);
    const ln = Number(lng);
    if ($('dir-lat')) $('dir-lat').value = String(la);
    if ($('dir-lng')) $('dir-lng').value = String(ln);
    ubicacionSeleccionada = true;
    if (geocode !== false) reverseGeocode(la, ln);
  }

  function syncCoordsFromMapCenter() {
    const c = getMapCenterCoords();
    if (!c) return false;
    if ($('dir-lat')) $('dir-lat').value = String(c.lat);
    if ($('dir-lng')) $('dir-lng').value = String(c.lng);
    return c.lat !== 0 && c.lng !== 0;
  }

  function onMapIdle() {
    if (!MAP || !mapInteracted) return;
    const c = getMapCenterCoords();
    if (!c) return;
    setLatLng(c.lat, c.lng, true);
  }

  function centerMapAt(lat, lng, zoom, geocode) {
    if (!MAP) return;
    const p = { lat: Number(lat), lng: Number(lng) };
    MAP.setCenter(p);
    if (zoom) MAP.setZoom(zoom);
    setLatLng(p.lat, p.lng, geocode);
  }

  function resetUbicacionState() {
    ubicacionSeleccionada = false;
    mapInteracted = false;
    if ($('dir-lat')) $('dir-lat').value = '';
    if ($('dir-lng')) $('dir-lng').value = '';
  }

  function ensureMap() {
    if (MAP) return;
    if (!window.google || !window.google.maps) return;
    const mapEl = $('map-direccion');
    if (!mapEl) return;

    MAP = new google.maps.Map(mapEl, {
      center: DEFAULT_CENTER,
      zoom: 14,
      streetViewControl: false,
      mapTypeControl: false,
      fullscreenControl: false,
      gestureHandling: 'greedy',
      scrollwheel: true,
    });
    GEOCODER = new google.maps.Geocoder();

    google.maps.event.addListener(MAP, 'dragstart', () => {
      mapInteracted = true;
    });
    google.maps.event.addListener(MAP, 'zoom_changed', () => {
      mapInteracted = true;
    });
    google.maps.event.addListener(MAP, 'idle', onMapIdle);
  }

  function scheduleMapInit(lat, lng, useGeolocation, skipGeocodeOnPlace) {
    setTimeout(() => {
      ensureMap();
      if (!MAP) return;

      const la = Number(lat);
      const ln = Number(lng);
      if (la && ln) {
        mapInteracted = false;
        centerMapAt(la, ln, 16, skipGeocodeOnPlace ? false : undefined);
        return;
      }

      MAP.setCenter(DEFAULT_CENTER);
      MAP.setZoom(13);
      resetUbicacionState();

      if (useGeolocation && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            mapInteracted = true;
            centerMapAt(pos.coords.latitude, pos.coords.longitude, 16);
          },
          () => { /* usuario denegó ubicación */ },
          { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
        );
      }
    }, 200);
  }

  function close() {
    const modal = $('modal-direccion');
    if (modal) {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
    }
  }

  async function open(idEdit, saved, options) {
    options = options || {};
    const modal = $('modal-direccion');
    if (!modal) return;

    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    $('modal-dir-title').textContent = idEdit ? 'Editar dirección' : 'Nueva dirección';
    $('dir-id').value = idEdit ? String(idEdit) : '0';

    if (saved) {
      $('dir-direccion').value = saved.direccion || '';
      $('dir-referencia').value = saved.referencia || '';
      $('dir-predeterminada').checked = Number(saved.es_predeterminada) === 1;
      const lat = Number(saved.latitud) || 0;
      const lng = Number(saved.longitud) || 0;
      scheduleMapInit(lat, lng, false, true);
    } else {
      const form = $('form-direccion');
      if (form) form.reset();
      $('dir-id').value = '0';
      $('dir-direccion').value = '';
      $('dir-referencia').value = '';
      $('dir-predeterminada').checked = Boolean(options.marcarPredeterminada);
      scheduleMapInit(0, 0, true, false);
    }

    setTimeout(() => {
      if (MAP && typeof google !== 'undefined') {
        google.maps.event.trigger(MAP, 'resize');
        const latVal = parseFloat($('dir-lat')?.value || '');
        const lngVal = parseFloat($('dir-lng')?.value || '');
        if (latVal && lngVal) {
          MAP.setCenter({ lat: latVal, lng: lngVal });
        }
      }
    }, 350);
  }

  async function guardarDireccion(ev) {
    ev.preventDefault();

    syncCoordsFromMapCenter();

    if (!hasMapCoords() || (!ubicacionSeleccionada && !mapInteracted)) {
      notify('Mueve el mapa para ubicar el indicador en tu dirección.', false);
      return;
    }

    const direccionTxt = ($('dir-direccion')?.value || '').trim();
    if (direccionTxt.length < 4) {
      notify('Indica la dirección de entrega (mínimo 4 caracteres).', false);
      return;
    }

    const fd = new FormData();
    fd.append('csrf_token', getCsrf());
    fd.append('id_direccion', $('dir-id')?.value || '0');
    fd.append('direccion', direccionTxt);
    fd.append('referencia', ($('dir-referencia')?.value || '').trim());
    fd.append('latitud', $('dir-lat')?.value || '0');
    fd.append('longitud', $('dir-lng')?.value || '0');
    fd.append('es_predeterminada', $('dir-predeterminada')?.checked ? '1' : '0');

    const csrf = getCsrf();
    if (!csrf) {
      notify('Sesión expirada. Recarga la página e intenta de nuevo.', false);
      return;
    }

    const btnSubmit = $('form-direccion')?.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const r = await fetch(API.guardar, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      });
      const text = await r.text();
      let j = null;
      try {
        j = JSON.parse(text);
      } catch (parseErr) {
        console.error('guardar direccion parse', parseErr, text);
        notify('Respuesta inválida del servidor.', false);
        return;
      }
      if (!j.ok) {
        notify(j.mensaje || 'No se pudo guardar', false);
        return;
      }
      close();
      notify(j.mensaje || 'Dirección guardada.', true);
      if (typeof onSaved === 'function') {
        await onSaved(j);
      }
    } catch (e) {
      console.error(e);
      notify('Error de conexión', false);
    } finally {
      if (btnSubmit) btnSubmit.disabled = false;
    }
  }

  function bindEvents() {
    if (bound) return;
    bound = true;

    const btnClose = $('btn-close-dir-modal');
    if (btnClose) btnClose.addEventListener('click', close);

    const btnCancel = $('btn-cancel-dir');
    if (btnCancel) btnCancel.addEventListener('click', close);

    const modal = $('modal-direccion');
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) close();
      });
    }

    const form = $('form-direccion');
    if (form) form.addEventListener('submit', guardarDireccion);
  }

  function init(options) {
    options = options || {};
    onSaved = options.onSaved || null;
    notifyFn = options.notify || null;
    if (window.google && window.google.maps) window.__mapsReady = true;
    bindEvents();
  }

  return { init, open, close, ensureMap };
})();
