(function () {
  'use strict';

  var VISITA_INTERVALO_MS = 5 * 60 * 1000;

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function visitaKey(id) {
    return 'se_busca_visita_' + id;
  }

  function visitaReciente(id) {
    try {
      var raw = sessionStorage.getItem(visitaKey(id));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function marcarVisita(id) {
    try {
      sessionStorage.setItem(visitaKey(id), String(Date.now()));
    } catch (e) { /* ignore */ }
  }

  function registrarVisita(idAviso) {
    var id = parseInt(String(idAviso), 10);
    if (!id || visitaReciente(id)) return;
    var fd = new FormData();
    fd.append('id_aviso', String(id));
    fetch('/models/se_busca_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok) return;
        marcarVisita(id);
        var el = document.getElementById('se-busca-detail-views');
        if (el && typeof json.visitas !== 'undefined') {
          el.textContent = formatVisitasLabel(json.visitas);
        }
      })
      .catch(function () { /* silencioso */ });
  }

  function initMap() {
    var root = document.getElementById('se-busca-detail-root');
    var el = document.getElementById('se-busca-detail-map');
    if (!root || !el || !window.google || !google.maps) return;
    var lat = parseFloat(root.getAttribute('data-lat') || '');
    var lng = parseFloat(root.getAttribute('data-lng') || '');
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
    var pos = { lat: lat, lng: lng };
    var map = new google.maps.Map(el, {
      center: pos,
      zoom: 16,
      mapTypeControl: false,
      streetViewControl: true,
      fullscreenControl: true,
    });
    new google.maps.Marker({ position: pos, map: map });
  }

  function initLightbox() {
    var lb = document.getElementById('se-busca-lightbox');
    var img = document.getElementById('se-busca-lightbox-img');
    var closeBtn = document.getElementById('se-busca-lightbox-close');
    var galeria = document.getElementById('se-busca-detail-galeria');
    if (!lb || !img || !galeria) return;

    function open(src, alt) {
      img.src = src;
      img.alt = alt || '';
      lb.hidden = false;
      document.body.classList.add('se-busca-lightbox-open');
    }
    function close() {
      lb.hidden = true;
      img.src = '';
      document.body.classList.remove('se-busca-lightbox-open');
    }

    galeria.querySelectorAll('.afiliado-gallery__slide').forEach(function (btn) {
      btn.addEventListener('click', function () {
        open(btn.getAttribute('data-src') || '', btn.querySelector('img')?.alt || '');
      });
    });
    closeBtn?.addEventListener('click', close);
    lb.addEventListener('click', function (e) {
      if (e.target === lb) close();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !lb.hidden) close();
    });
  }

  window._onSeBuscaDetalleMapsReady = function () {
    initMap();
  };

  document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('se-busca-detail-root');
    if (root) {
      registrarVisita(root.getAttribute('data-id-aviso'));
    }
    initLightbox();
    if (window.__seBuscaDetalleMapsReady) initMap();
  });
})();
