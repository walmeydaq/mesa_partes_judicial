(function () {
  'use strict';

  var TIPOS_VALIDOS = ['arqueologico', 'turismo', 'comercial', 'estatal', 'otro'];
  var CHINCHA_MAP_CENTER = { lat: -13.409, lng: -76.132 };

  var _guiaMap = null;
  var _guiaMarkers = [];
  var _guiaInfoWindow = null;
  var _guiaMapItemsById = {};

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function parseGuiaPathTipo() {
    var match = String(window.location.pathname || '').match(/\/guia_turistica\/([a-z0-9-]+)\/?$/i);
    if (!match) return '';
    var slug = decodeURIComponent(match[1]).toLowerCase();
    return TIPOS_VALIDOS.indexOf(slug) !== -1 ? slug : '';
  }

  function getGuiaListParams() {
    var params = new URLSearchParams(window.location.search);
    var init = window.GUIA_INIT || {};
    var tipo = params.get('tipo') || parseGuiaPathTipo() || init.tipo || '';
    if (tipo) params.set('tipo', tipo);
    return params;
  }

  var GUIA_PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];
  var guiaListPerPage = GUIA_PER_PAGE_OPTIONS[0] || 15;

  function initGuiaPerPageFromUrl() {
    var perFromUrl = parseInt(new URLSearchParams(window.location.search).get('per_page') || '0', 10);
    if (perFromUrl && GUIA_PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
      guiaListPerPage = perFromUrl;
    }
  }

  function syncGuiaListUrl(page) {
    var params = getGuiaListParams();
    if (page > 1) params.set('page', String(page));
    else params.delete('page');
    if (guiaListPerPage && guiaListPerPage !== (GUIA_PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(guiaListPerPage));
    } else {
      params.delete('per_page');
    }
    window.history.replaceState({}, '', buildGuiaListUrl(params));
  }

  function buildGuiaListUrl(params) {
    var qsParams = new URLSearchParams(params.toString());
    var tipo = qsParams.get('tipo') || parseGuiaPathTipo() || (window.GUIA_INIT && window.GUIA_INIT.tipo) || '';
    qsParams.delete('tipo');
    var qs = qsParams.toString();
    if (tipo && TIPOS_VALIDOS.indexOf(tipo) !== -1) {
      return '/guia_turistica/' + encodeURIComponent(tipo) + (qs ? '?' + qs : '');
    }
    return '/guia_turistica' + (qs ? '?' + qs : '');
  }

  function hasGuiaCoords(item) {
    if (!item) return false;
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function renderCardHtml(item) {
    return item.card_html || '';
  }

  function loadGuiaList() {
    var grid = document.getElementById('guia-grid');
    if (!grid) return;

    var params = getGuiaListParams();
    params.set('page', params.get('page') || '1');
    params.set('per_page', String(guiaListPerPage));

    grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Cargando puntos turísticos...', 'fa-solid fa-spinner')
      : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Cargando puntos turísticos...</p></div>';

    fetch('/models/guia_turistica_listar.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) {
          grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No se pudieron cargar los resultados.', 'fa-solid fa-triangle-exclamation')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No se pudieron cargar los resultados.</p></div>';
          renderPagination(null);
          return;
        }
        grid.innerHTML = data.items.length
          ? data.items.map(renderCardHtml).join('')
          : (typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No se encontraron puntos turísticos.', 'fa-solid fa-map-marked-alt')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No se encontraron puntos turísticos.</p></div>');
        bindGuiaCardMapHover(grid);
        renderPagination(data);
        updateGuiaResultsTitle(data);
        renderGuiaMapMarkers(data.map_items || data.items);
        syncTipoChipsActive();
        syncGuiaListUrl(Number(data.page || params.get('page') || 1));
      })
      .catch(function () {
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('Error de conexión.', 'fa-solid fa-wifi')
          : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Error de conexión.</p></div>';
        renderPagination(null);
      });
  }

  function syncTipoChipsActive() {
    var params = getGuiaListParams();
    var tipo = params.get('tipo') || '';
    document.querySelectorAll('.guia-tipo-chip').forEach(function (chip) {
      var href = chip.getAttribute('href') || '';
      var match = href.match(/\/guia_turistica\/([a-z0-9-]+)\/?$/i);
      var chipTipo = match ? match[1] : '';
      chip.classList.toggle('is-active', tipo !== '' && chipTipo === tipo);
    });
  }

  function renderPagination(data) {
    var pag = document.getElementById('pagination-container') || document.getElementById('guia-pagination');
    if (!pag) return;
    if (!data) {
      pag.innerHTML = '';
      return;
    }
    var meta = data.pagination || {
      page: data.page || 1,
      per_page: data.per_page || guiaListPerPage,
      total_pages: data.total_pages || 1,
      total_items: data.total || 0,
    };
    if (!(Number(meta.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pag.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var rendered = window.AdminPagination.renderFromResponse(pag, meta, {
        fallbackPerPage: guiaListPerPage,
        onPageChange: function (p) {
          syncGuiaListUrl(p);
          loadGuiaList();
          var results = document.querySelector('.directorio-results');
          if (results) results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        onPerPageChange: function (n) {
          guiaListPerPage = n;
          syncGuiaListUrl(1);
          loadGuiaList();
        },
      });
      if (rendered) {
        guiaListPerPage = rendered.perPage;
      }
      return;
    }
    window.AdminPagination.render(pag, {
      currentPage: Number(meta.page || 1),
      totalPages: Number(meta.total_pages || 1),
      totalItems: Number(meta.total_items || 0),
      perPage: Number(meta.per_page || guiaListPerPage),
      allowedPerPage: GUIA_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        syncGuiaListUrl(p);
        loadGuiaList();
      },
      onPerPageChange: function (n) {
        guiaListPerPage = n;
        syncGuiaListUrl(1);
        loadGuiaList();
      },
    });
  }

  function updateGuiaResultsTitle(data) {
    var titleEl = document.getElementById('guia-results-title');
    if (!titleEl) return;
    var params = getGuiaListParams();
    var q = (params.get('q') || '').trim();
    var tipo = (params.get('tipo') || '').trim();
    var tipoLabel = '';
    if (tipo) {
      var activeChip = document.querySelector('.guia-tipo-chip.is-active span');
      tipoLabel = activeChip ? (activeChip.textContent || '').trim() : tipo;
    }
    if (tipoLabel) {
      titleEl.textContent = 'Resultados para: ' + tipoLabel;
    } else if (q) {
      titleEl.textContent = 'Resultados para: ' + q;
    } else {
      titleEl.textContent = 'Guía Turística';
    }
    if (typeof data.total === 'number') {
      titleEl.setAttribute('data-total', String(data.total));
    }
  }

  function initFiltersCollapse(btnId, formId, storageKey) {
    var collapseBtn = document.getElementById(btnId);
    var searchForm = document.getElementById(formId);
    if (!collapseBtn || !searchForm) return;

    function setFiltersOpen(open) {
      if (open) searchForm.removeAttribute('hidden');
      else searchForm.setAttribute('hidden', '');
      collapseBtn.classList.toggle('is-active', open);
      collapseBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
      collapseBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      collapseBtn.title = open ? 'Ocultar filtros' : 'Mostrar filtros';
      try {
        sessionStorage.setItem(storageKey, open ? '1' : '0');
      } catch (e) { /* ignore */ }
    }

    var savedOpen = false;
    try {
      var raw = sessionStorage.getItem(storageKey);
      if (raw === '1') savedOpen = true;
      if (raw === '0') savedOpen = false;
    } catch (e) { /* ignore */ }
    setFiltersOpen(savedOpen);

    collapseBtn.addEventListener('click', function () {
      setFiltersOpen(searchForm.hasAttribute('hidden'));
    });
  }

  function initFiltersToggle() {
    var toggle = document.getElementById('guia-filters-toggle');
    var panel = document.getElementById('guia-filters-panel');
    if (toggle && panel) {
      toggle.addEventListener('click', function () {
        var open = panel.hasAttribute('hidden');
        if (open) panel.removeAttribute('hidden'); else panel.setAttribute('hidden', '');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    initFiltersCollapse('guia-filters-collapse', 'guia-search-form', 'guia_filters_open');
  }

  function buildGuiaMapInfoHtml(item) {
    if (window.DirMapPopup && typeof window.DirMapPopup.buildGuiaHtml === 'function') {
      return window.DirMapPopup.buildGuiaHtml(item);
    }
    return '';
  }

  function bindGuiaMapPopupClose() {
    if (window.DirMapPopup && typeof window.DirMapPopup.bindClose === 'function') {
      window.DirMapPopup.bindClose(_guiaInfoWindow);
    }
  }

  function openGuiaMapInfo(item, marker) {
    if (!_guiaInfoWindow || !_guiaMap) return;
    _guiaInfoWindow.setContent(buildGuiaMapInfoHtml(item));
    _guiaInfoWindow.open(_guiaMap, marker);
    bindGuiaMapPopupClose();
  }

  function clearGuiaMapMarkers() {
    _guiaMarkers.forEach(function (m) { m.setMap(null); });
    _guiaMarkers = [];
  }

  function setGuiaMapEmptyState(hasPoints) {
    var emptyEl = document.getElementById('guia-map-empty');
    if (!emptyEl) return;
    if (hasPoints) {
      emptyEl.setAttribute('hidden', '');
      emptyEl.classList.add('is-hidden');
    } else {
      emptyEl.removeAttribute('hidden');
      emptyEl.classList.remove('is-hidden');
    }
  }

  function scheduleGuiaMapRelayout(bounds) {
    if (!_guiaMap) return;
    setTimeout(function () {
      if (!_guiaMap) return;
      google.maps.event.trigger(_guiaMap, 'resize');
      if (bounds && typeof bounds.isEmpty === 'function' && !bounds.isEmpty()) {
        _guiaMap.fitBounds(bounds, 56);
      }
    }, 280);
  }

  function renderGuiaMapMarkers(items) {
    var el = document.getElementById('guia-map');
    if (!el) return;

    var points = (items || []).filter(hasGuiaCoords);
    window._guiaMapPendingItems = points;
    setGuiaMapEmptyState(points.length > 0);

    if (!window.google || !window.google.maps) return;

    if (!_guiaMap) {
      _guiaMap = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _guiaInfoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearGuiaMapMarkers();
    _guiaMapItemsById = {};

    if (!points.length) {
      _guiaMap.setCenter(CHINCHA_MAP_CENTER);
      _guiaMap.setZoom(14);
      scheduleGuiaMapRelayout(null);
      return;
    }

    var bounds = new google.maps.LatLngBounds();
    points.forEach(function (item) {
      var lat = parseFloat(item.latitud);
      var lng = parseFloat(item.longitud);
      var pos = { lat: lat, lng: lng };
      var marker = new google.maps.Marker({
        position: pos,
        map: _guiaMap,
        title: item.nombre || '',
      });
      marker.addListener('click', function () {
        openGuiaMapInfo(item, marker);
      });
      marker.__puntoId = item.id_punto;
      marker.__puntoItem = item;
      if (item.id_punto) {
        _guiaMapItemsById[item.id_punto] = item;
      }
      _guiaMarkers.push(marker);
      bounds.extend(pos);
    });

    if (points.length === 1) {
      _guiaMap.setCenter(bounds.getCenter());
      _guiaMap.setZoom(16);
    } else {
      _guiaMap.fitBounds(bounds, 56);
    }

    scheduleGuiaMapRelayout(points.length > 1 ? bounds : null);
  }

  window._onGuiaGoogleMapsReady = function () {
    if (Array.isArray(window._guiaMapPendingItems)) {
      renderGuiaMapMarkers(window._guiaMapPendingItems);
    }
  };

  window.addEventListener('chincha:maps-ready', function () {
    if (typeof window._onGuiaGoogleMapsReady === 'function') window._onGuiaGoogleMapsReady();
  });
  window.addEventListener('chincha:maps-enabled', function () {
    if (typeof window._onGuiaGoogleMapsReady === 'function') window._onGuiaGoogleMapsReady();
  });

  function isGuiaMapMobileViewport() {
    return window.matchMedia('(max-width: 640px)').matches;
  }

  function guiaMapHiddenStorageKey() {
    return isGuiaMapMobileViewport() ? 'guia_map_hidden_m' : 'guia_map_hidden_d';
  }

  function syncGuiaMapToggleUi(mapHidden) {
    var split = document.getElementById('guia-split');
    var headerBtn = document.getElementById('guia-map-view-toggle');
    var sideBtn = document.getElementById('guia-map-toggle');
    if (split) {
      split.classList.toggle('directorio-split--map-hidden', mapHidden);
      split.classList.add('directorio-split--map-ready');
    }
    if (headerBtn) {
      headerBtn.classList.toggle('is-active', !mapHidden);
      headerBtn.setAttribute('aria-pressed', mapHidden ? 'false' : 'true');
      headerBtn.setAttribute('title', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
      headerBtn.setAttribute('aria-label', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
    }
    if (sideBtn) {
      sideBtn.setAttribute('aria-label', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
      sideBtn.setAttribute('title', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
    }
    try {
      sessionStorage.setItem(guiaMapHiddenStorageKey(), mapHidden ? '1' : '0');
    } catch (e) { /* ignore */ }
    if (_guiaMap) {
      setTimeout(function () {
        google.maps.event.trigger(_guiaMap, 'resize');
      }, 300);
    }
  }

  function toggleGuiaMapVisibility() {
    var split = document.getElementById('guia-split');
    if (!split) return;
    syncGuiaMapToggleUi(!split.classList.contains('directorio-split--map-hidden'));
  }

  function initGuiaMapToggle() {
    var sideBtn = document.getElementById('guia-map-toggle');
    var headerBtn = document.getElementById('guia-map-view-toggle');
    var mapHidden = isGuiaMapMobileViewport();
    try {
      var stored = sessionStorage.getItem(guiaMapHiddenStorageKey());
      if (stored === '1' || stored === '0') {
        mapHidden = stored === '1';
      }
    } catch (e) { /* ignore */ }
    syncGuiaMapToggleUi(mapHidden);
    if (sideBtn) sideBtn.addEventListener('click', toggleGuiaMapVisibility);
    if (headerBtn) headerBtn.addEventListener('click', toggleGuiaMapVisibility);
  }

  function applyGuiaView(view) {
    var grid = document.getElementById('guia-grid');
    if (!grid) return;
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (b) {
      var active = b.getAttribute('data-view') === view;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    grid.classList.toggle('directorio-grid--list', view === 'list');
    try {
      sessionStorage.setItem('guia_view', view);
    } catch (e) { /* ignore */ }
  }

  function initGuiaViewToggle() {
    var grid = document.getElementById('guia-grid');
    if (!grid) return;
    var savedView = 'list';
    try {
      savedView = sessionStorage.getItem('guia_view') || 'list';
    } catch (e) { /* ignore */ }
    if (savedView === 'list' || savedView === 'grid') {
      applyGuiaView(savedView);
    }
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyGuiaView(btn.getAttribute('data-view') || 'list');
      });
    });
  }

  function bindGuiaCardMapHover(root) {
    if (!root) return;
    root.querySelectorAll('.dir-card[data-id-punto]').forEach(function (card) {
      var id = parseInt(card.getAttribute('data-id-punto'), 10);
      if (!id) return;
      card.addEventListener('mouseenter', function () {
        if (!window.google || !google.maps || !google.maps.Animation) return;
        var marker = _guiaMarkers.find(function (m) { return m.__puntoId === id; });
        if (marker) marker.setAnimation(google.maps.Animation.BOUNCE);
      });
      card.addEventListener('mouseleave', function () {
        var marker = _guiaMarkers.find(function (m) { return m.__puntoId === id; });
        if (marker) marker.setAnimation(null);
      });
      card.addEventListener('click', function (e) {
        if (e.target.closest('a, button')) return;
        var marker = _guiaMarkers.find(function (m) { return m.__puntoId === id; });
        if (!marker || !marker.__puntoItem) return;
        openGuiaMapInfo(marker.__puntoItem, marker);
        if (_guiaMap) _guiaMap.panTo(marker.getPosition());
      });
    });
  }

  function initGuiaSearchForm() {
    var form = document.getElementById('guia-search-form');
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      var params = new URLSearchParams();
      fd.forEach(function (value, key) {
        if (String(value).trim() !== '') params.set(key, String(value));
      });
      params.delete('page');
      if (guiaListPerPage && guiaListPerPage !== (GUIA_PER_PAGE_OPTIONS[0] || 15)) {
        params.set('per_page', String(guiaListPerPage));
      }
      window.location.href = buildGuiaListUrl(params);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.getElementById('guia-grid')) return;
    initGuiaPerPageFromUrl();
    initGuiaMapToggle();
    initGuiaViewToggle();
    initFiltersToggle();
    initGuiaSearchForm();
    loadGuiaList();
  });
})();
