(function () {
  'use strict';

  var VISITA_ALERTA_INTERVALO_MS = 5 * 60 * 1000;

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function visitaAlertaStorageKey(idAlerta) {
    return 'alerta_ciudadana_visita_' + idAlerta;
  }

  function visitaAlertaRegistradaReciente(idAlerta) {
    try {
      var raw = sessionStorage.getItem(visitaAlertaStorageKey(idAlerta));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_ALERTA_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function visitaAlertaMarcarRegistrada(idAlerta) {
    try {
      sessionStorage.setItem(visitaAlertaStorageKey(idAlerta), String(Date.now()));
    } catch (e) {
      /* ignore */
    }
  }

  function actualizarContadorVisitasAlerta(visitas) {
    var el = document.getElementById('alerta-detail-views');
    if (el) {
      el.textContent = formatVisitasLabel(visitas);
    }
  }

  function registrarVisitaAlerta(idAlerta) {
    var id = parseInt(String(idAlerta), 10);
    if (!id || visitaAlertaRegistradaReciente(id)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_alerta', String(id));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/alerta_ciudadana_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        visitaAlertaMarcarRegistrada(id);
        actualizarContadorVisitasAlerta(json.visitas);
      })
      .catch(function () { /* silencioso */ });
  }

  function initAlertaDetalleMap() {
    var root = document.getElementById('alerta-detail-root');
    var el = document.getElementById('alerta-detail-map');
    if (!root || !el || !window.google || !google.maps) return;

    var lat = parseFloat(root.getAttribute('data-lat') || '');
    var lng = parseFloat(root.getAttribute('data-lng') || '');
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    var pos = { lat: lat, lng: lng };
    var map = new google.maps.Map(el, {
      center: pos,
      zoom: 16,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: true,
    });

    new google.maps.Marker({
      position: pos,
      map: map,
    });

    setTimeout(function () {
      google.maps.event.trigger(map, 'resize');
      map.setCenter(pos);
    }, 200);
  }

  function ensureGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (modal) return modal;

    modal = document.createElement('div');
    modal.id = 'afiliado-gallery-modal';
    modal.className = 'afiliado-gallery-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="afiliado-gallery-modal__backdrop" data-afiliado-gallery-close aria-hidden="true"></div>' +
      '<div class="afiliado-gallery-modal__box">' +
        '<button type="button" class="afiliado-gallery-modal__close" data-afiliado-gallery-close aria-label="Cerrar imagen">' +
          '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="afiliado-gallery-modal__stage">' +
          '<img class="afiliado-gallery-modal__img" src="" alt="">' +
        '</div>' +
      '</div>';
    document.body.appendChild(modal);

    modal.querySelectorAll('[data-afiliado-gallery-close]').forEach(function (btn) {
      btn.addEventListener('click', closeGalleryModal);
    });
    modal.addEventListener('click', function (e) {
      if (e.target === modal || e.target.classList.contains('afiliado-gallery-modal__backdrop')) {
        closeGalleryModal();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeGalleryModal();
    });

    return modal;
  }

  function openGalleryModal(src, alt) {
    var modal = ensureGalleryModal();
    var img = modal.querySelector('.afiliado-gallery-modal__img');
    if (!img) return;
    img.src = src;
    img.alt = alt || '';
    modal.hidden = false;
    document.body.classList.add('afiliado-gallery-modal-open');
    modal.querySelector('.afiliado-gallery-modal__close')?.focus();
  }

  function closeGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (!modal) return;
    modal.hidden = true;
    document.body.classList.remove('afiliado-gallery-modal-open');
    var img = modal.querySelector('.afiliado-gallery-modal__img');
    if (img) {
      img.removeAttribute('src');
      img.alt = '';
    }
  }

  function initGallery() {
    var root = document.getElementById('alerta-detail-root');
    if (!root) return;

    root.querySelectorAll('.afiliado-gallery').forEach(function (gallery) {
      if (gallery.dataset.galleryBound) return;
      gallery.dataset.galleryBound = '1';
      gallery.addEventListener('click', function (e) {
        var slide = e.target.closest('.afiliado-gallery__slide');
        if (!slide) return;
        e.preventDefault();
        var img = slide.querySelector('img');
        var src = slide.getAttribute('data-src') || (img && img.getAttribute('src')) || '';
        if (!src) return;
        openGalleryModal(src, img ? img.alt : '');
      });
    });
  }

  window._onAlertaDetalleMapsReady = function () {
    initAlertaDetalleMap();
  };

  document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('alerta-detail-root');
    if (root) {
      var idAlerta = parseInt(root.getAttribute('data-id-alerta') || '0', 10);
      if (idAlerta > 0) {
        registrarVisitaAlerta(idAlerta);
      }
    }

    initGallery();
    if (window.__alertaDetalleMapsReady) {
      initAlertaDetalleMap();
    }
  });
})();
