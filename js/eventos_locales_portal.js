(function () {
  'use strict';

  var CHINCHA_MAP_CENTER = { lat: -13.4172, lng: -76.1321 };

  var _evtMap = null;
  var _evtMarkers = [];
  var _evtInfoWindow = null;
  var _evtMapItemsById = {};

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function getEvtListParams() {
    var params = new URLSearchParams(window.location.search);
    var init = window.EVENTOS_INIT || {};
    if (!params.get('categoria') && init.categoria) {
      params.set('categoria', String(init.categoria));
    }
    return params;
  }

  var EVENTOS_PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];
  var eventosListPerPage = EVENTOS_PER_PAGE_OPTIONS[0] || 15;

  function initEventosPerPageFromUrl() {
    var perFromUrl = parseInt(new URLSearchParams(window.location.search).get('per_page') || '0', 10);
    if (perFromUrl && EVENTOS_PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
      eventosListPerPage = perFromUrl;
    }
  }

  function syncEventosListUrl(page) {
    var params = getEvtListParams();
    if (page > 1) params.set('page', String(page));
    else params.delete('page');
    if (eventosListPerPage && eventosListPerPage !== (EVENTOS_PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(eventosListPerPage));
    } else {
      params.delete('per_page');
    }
    window.history.replaceState({}, '', buildEvtListUrl(params));
  }

  function buildEvtListUrl(params) {
    var qs = params.toString();
    return '/eventos' + (qs ? '?' + qs : '');
  }

  function hasEvtCoords(item) {
    if (!item) return false;
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function renderCardHtml(item) {
    return item.card_html || '';
  }

  function loadEventosList() {
    var grid = document.getElementById('eventos-grid');
    if (!grid) return;

    var params = getEvtListParams();
    params.set('page', params.get('page') || '1');
    params.set('per_page', String(eventosListPerPage));

    grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Cargando eventos...', 'fa-solid fa-spinner')
      : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Cargando eventos...</p></div>';

    fetch('/models/evento_local_listar.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) {
          grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No se pudieron cargar los eventos.', 'fa-solid fa-triangle-exclamation')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No se pudieron cargar los eventos.</p></div>';
          renderPagination(null);
          return;
        }
        grid.innerHTML = data.items.length
          ? data.items.map(renderCardHtml).join('')
          : (typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No hay eventos publicados con los filtros seleccionados.', 'fa-solid fa-calendar-week')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No hay eventos publicados con los filtros seleccionados.</p></div>');
        bindEvtCardMapHover(grid);
        renderPagination(data);
        updateEventosResultsTitle(data);
        renderEventosMapMarkers(data.map_items || data.items);
        syncCategoriaChipsActive();
        syncEventosListUrl(Number(data.page || params.get('page') || 1));
      })
      .catch(function () {
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('Error al cargar eventos.', 'fa-solid fa-wifi')
          : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Error al cargar eventos.</p></div>';
        renderPagination(null);
      });
  }

  function syncCategoriaChipsActive() {
    var params = getEvtListParams();
    var cat = params.get('categoria') || '';
    document.querySelectorAll('.eventos-tipo-chip').forEach(function (chip) {
      var chipCat = chip.getAttribute('data-categoria') || '';
      chip.classList.toggle('is-active', cat !== '' && chipCat === cat);
    });
    var todos = document.querySelector('.eventos-tipo-chip[data-categoria=""]');
    if (todos) todos.classList.toggle('is-active', cat === '');
  }

  function renderPagination(data) {
    var pag = document.getElementById('pagination-container') || document.getElementById('eventos-pagination');
    if (!pag) return;
    if (!data) {
      pag.innerHTML = '';
      return;
    }
    var meta = data.pagination || {
      page: data.page || 1,
      per_page: data.per_page || eventosListPerPage,
      total_pages: data.total_pages || 1,
      total_items: data.total || 0,
    };
    if (!(Number(meta.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pag.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var rendered = window.AdminPagination.renderFromResponse(pag, meta, {
        fallbackPerPage: eventosListPerPage,
        onPageChange: function (p) {
          syncEventosListUrl(p);
          loadEventosList();
          var results = document.querySelector('.directorio-results');
          if (results) results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        onPerPageChange: function (n) {
          eventosListPerPage = n;
          syncEventosListUrl(1);
          loadEventosList();
        },
      });
      if (rendered) {
        eventosListPerPage = rendered.perPage;
      }
      return;
    }
    window.AdminPagination.render(pag, {
      currentPage: Number(meta.page || 1),
      totalPages: Number(meta.total_pages || 1),
      totalItems: Number(meta.total_items || 0),
      perPage: Number(meta.per_page || eventosListPerPage),
      allowedPerPage: EVENTOS_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        syncEventosListUrl(p);
        loadEventosList();
      },
      onPerPageChange: function (n) {
        eventosListPerPage = n;
        syncEventosListUrl(1);
        loadEventosList();
      },
    });
  }

  function updateEventosResultsTitle(data) {
    var titleEl = document.getElementById('eventos-results-title');
    if (!titleEl) return;
    var params = getEvtListParams();
    var q = (params.get('q') || '').trim();
    var cat = (params.get('categoria') || '').trim();
    var catLabel = '';
    if (cat) {
      var activeChip = document.querySelector('.eventos-tipo-chip.is-active');
      if (activeChip && activeChip.getAttribute('data-categoria') === cat) {
        catLabel = (activeChip.textContent || '').trim();
      }
    }
    if (catLabel) {
      titleEl.textContent = 'Resultados para: ' + catLabel;
    } else if (q) {
      titleEl.textContent = 'Resultados para: ' + q;
    } else {
      titleEl.textContent = 'Eventos';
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
    var toggle = document.getElementById('evt-filters-toggle');
    var panel = document.getElementById('evt-filters-panel');
    if (toggle && panel) {
      toggle.addEventListener('click', function () {
        var open = panel.hasAttribute('hidden');
        if (open) panel.removeAttribute('hidden');
        else panel.setAttribute('hidden', '');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    initFiltersCollapse('eventos-filters-collapse', 'eventos-search-form', 'eventos_filters_open');
  }

  function buildEventoMapInfoHtml(item) {
    if (window.DirMapPopup && typeof window.DirMapPopup.buildEventoHtml === 'function') {
      return window.DirMapPopup.buildEventoHtml(item);
    }
    return '';
  }

  function bindEventoMapPopupClose() {
    if (window.DirMapPopup && typeof window.DirMapPopup.bindClose === 'function') {
      window.DirMapPopup.bindClose(_evtInfoWindow);
    }
  }

  function openEventoMapInfo(item, marker) {
    if (!_evtInfoWindow || !_evtMap) return;
    _evtInfoWindow.setContent(buildEventoMapInfoHtml(item));
    _evtInfoWindow.open(_evtMap, marker);
    bindEventoMapPopupClose();
  }

  function clearEventosMapMarkers() {
    _evtMarkers.forEach(function (m) { m.setMap(null); });
    _evtMarkers = [];
  }

  function setEventosMapEmptyState(hasPoints) {
    var emptyEl = document.getElementById('eventos-map-empty');
    if (!emptyEl) return;
    if (hasPoints) {
      emptyEl.setAttribute('hidden', '');
      emptyEl.classList.add('is-hidden');
    } else {
      emptyEl.removeAttribute('hidden');
      emptyEl.classList.remove('is-hidden');
    }
  }

  function scheduleEventosMapRelayout(bounds) {
    if (!_evtMap) return;
    setTimeout(function () {
      if (!_evtMap) return;
      google.maps.event.trigger(_evtMap, 'resize');
      if (bounds && typeof bounds.isEmpty === 'function' && !bounds.isEmpty()) {
        _evtMap.fitBounds(bounds, 56);
      }
    }, 280);
  }

  function renderEventosMapMarkers(items) {
    var el = document.getElementById('eventos-map');
    if (!el) return;

    var points = (items || []).filter(hasEvtCoords);
    window._eventosMapPendingItems = points;
    setEventosMapEmptyState(points.length > 0);

    if (!window.google || !window.google.maps) return;

    if (!_evtMap) {
      _evtMap = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _evtInfoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearEventosMapMarkers();
    _evtMapItemsById = {};

    if (!points.length) {
      _evtMap.setCenter(CHINCHA_MAP_CENTER);
      _evtMap.setZoom(14);
      scheduleEventosMapRelayout(null);
      return;
    }

    var bounds = new google.maps.LatLngBounds();
    points.forEach(function (item) {
      var lat = parseFloat(item.latitud);
      var lng = parseFloat(item.longitud);
      var pos = { lat: lat, lng: lng };
      var marker = new google.maps.Marker({
        position: pos,
        map: _evtMap,
        title: item.titulo || '',
      });
      marker.addListener('click', function () {
        openEventoMapInfo(item, marker);
      });
      marker.__eventoId = item.id_evento;
      marker.__eventoItem = item;
      if (item.id_evento) {
        _evtMapItemsById[item.id_evento] = item;
      }
      _evtMarkers.push(marker);
      bounds.extend(pos);
    });

    if (points.length === 1) {
      _evtMap.setCenter(bounds.getCenter());
      _evtMap.setZoom(16);
    } else {
      _evtMap.fitBounds(bounds, 56);
    }

    scheduleEventosMapRelayout(points.length > 1 ? bounds : null);
  }

  window._onEventosGoogleMapsReady = function () {
    if (Array.isArray(window._eventosMapPendingItems)) {
      renderEventosMapMarkers(window._eventosMapPendingItems);
    }
  };

  window.addEventListener('chincha:maps-ready', function () {
    if (typeof window._onEventosGoogleMapsReady === 'function') window._onEventosGoogleMapsReady();
  });
  window.addEventListener('chincha:maps-enabled', function () {
    if (typeof window._onEventosGoogleMapsReady === 'function') window._onEventosGoogleMapsReady();
  });

  function isEventosMapMobileViewport() {
    return window.matchMedia('(max-width: 640px)').matches;
  }

  function eventosMapHiddenStorageKey() {
    return isEventosMapMobileViewport() ? 'eventos_map_hidden_m' : 'eventos_map_hidden_d';
  }

  function syncEventosMapToggleUi(mapHidden) {
    var split = document.getElementById('eventos-split');
    var headerBtn = document.getElementById('eventos-map-view-toggle');
    var sideBtn = document.getElementById('eventos-map-toggle');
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
      sessionStorage.setItem(eventosMapHiddenStorageKey(), mapHidden ? '1' : '0');
    } catch (e) { /* ignore */ }
    if (_evtMap) {
      setTimeout(function () {
        google.maps.event.trigger(_evtMap, 'resize');
      }, 300);
    }
  }

  function toggleEventosMapVisibility() {
    var split = document.getElementById('eventos-split');
    if (!split) return;
    syncEventosMapToggleUi(!split.classList.contains('directorio-split--map-hidden'));
  }

  function initEventosMapToggle() {
    var sideBtn = document.getElementById('eventos-map-toggle');
    var headerBtn = document.getElementById('eventos-map-view-toggle');
    var mapHidden = isEventosMapMobileViewport();
    try {
      var stored = sessionStorage.getItem(eventosMapHiddenStorageKey());
      if (stored === '1' || stored === '0') {
        mapHidden = stored === '1';
      }
    } catch (e) { /* ignore */ }
    syncEventosMapToggleUi(mapHidden);
    if (sideBtn) sideBtn.addEventListener('click', toggleEventosMapVisibility);
    if (headerBtn) headerBtn.addEventListener('click', toggleEventosMapVisibility);
  }

  function applyEventosView(view) {
    var grid = document.getElementById('eventos-grid');
    if (!grid) return;
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (b) {
      var active = b.getAttribute('data-view') === view;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    grid.classList.toggle('directorio-grid--list', view === 'list');
    try {
      sessionStorage.setItem('eventos_view', view);
    } catch (e) { /* ignore */ }
  }

  function initEventosViewToggle() {
    var grid = document.getElementById('eventos-grid');
    if (!grid) return;
    var savedView = 'list';
    try {
      savedView = sessionStorage.getItem('eventos_view') || 'list';
    } catch (e) { /* ignore */ }
    if (savedView === 'list' || savedView === 'grid') {
      applyEventosView(savedView);
    }
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyEventosView(btn.getAttribute('data-view') || 'list');
      });
    });
  }

  function bindEvtCardMapHover(root) {
    if (!root) return;
    root.querySelectorAll('[data-id-evento]').forEach(function (card) {
      var id = parseInt(card.getAttribute('data-id-evento'), 10);
      if (!id) return;

      function openDetail(e) {
        var url = card.getAttribute('data-href') || '';
        if (!url) return;
        if (e && (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button === 1)) {
          window.open(url, '_blank', 'noopener');
          return;
        }
        window.location.href = url;
      }

      card.addEventListener('mouseenter', function () {
        if (!window.google || !google.maps || !google.maps.Animation) return;
        var marker = _evtMarkers.find(function (m) { return m.__eventoId === id; });
        if (marker) marker.setAnimation(google.maps.Animation.BOUNCE);
      });
      card.addEventListener('mouseleave', function () {
        var marker = _evtMarkers.find(function (m) { return m.__eventoId === id; });
        if (marker) marker.setAnimation(null);
      });
      card.addEventListener('click', function (e) {
        if (e.defaultPrevented) return;
        if (e.target.closest('a, button, input, textarea, select, label, form, .noticias-card__actions')) {
          return;
        }
        openDetail(e);
      });
      card.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        if (e.target !== card) return;
        e.preventDefault();
        openDetail(e);
      });
    });
  }

  function initEventosSearchForm() {
    var form = document.getElementById('eventos-search-form');
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      var params = new URLSearchParams();
      fd.forEach(function (value, key) {
        if (String(value).trim() !== '') params.set(key, String(value));
      });
      params.delete('page');
      if (eventosListPerPage && eventosListPerPage !== (EVENTOS_PER_PAGE_OPTIONS[0] || 15)) {
        params.set('per_page', String(eventosListPerPage));
      }
      window.location.href = buildEvtListUrl(params);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.getElementById('eventos-grid')) return;
    initEventosPerPageFromUrl();
    initEventosMapToggle();
    initEventosViewToggle();
    initFiltersToggle();
    initEventosSearchForm();
    loadEventosList();
  });
})();
