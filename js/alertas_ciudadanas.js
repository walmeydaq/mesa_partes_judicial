(function () {
  'use strict';

  var CHINCHA_MAP_CENTER = { lat: -13.4172, lng: -76.1321 };
  var _alertasMap = null;
  var _alertasMarkers = [];
  var _alertasInfoWindow = null;

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function getListParams() {
    var params = new URLSearchParams(window.location.search);
    var init = window.ALERTAS_INIT || {};
    if (!params.get('tipo') && init.tipo) {
      params.set('tipo', init.tipo);
    }
    return params;
  }

  var ALERTAS_PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];
  var alertasListPerPage = ALERTAS_PER_PAGE_OPTIONS[0] || 15;

  function initAlertasPerPageFromUrl() {
    var perFromUrl = parseInt(new URLSearchParams(window.location.search).get('per_page') || '0', 10);
    if (perFromUrl && ALERTAS_PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
      alertasListPerPage = perFromUrl;
    }
  }

  function syncAlertasListUrl(page) {
    var params = getListParams();
    if (page > 1) params.set('page', String(page));
    else params.delete('page');
    if (alertasListPerPage && alertasListPerPage !== (ALERTAS_PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(alertasListPerPage));
    } else {
      params.delete('per_page');
    }
    var qs = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (qs ? '?' + qs : ''));
  }

  function hasCoords(item) {
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0);
  }

  function alertaDetailUrl(itemOrId, slug) {
    if (itemOrId && typeof itemOrId === 'object') {
      if (itemOrId.url) return String(itemOrId.url);
      if (itemOrId.slug) return '/alertas_ciudadanas/' + encodeURIComponent(String(itemOrId.slug));
      return '/alertas_ciudadanas/' + Number(itemOrId.id_alerta || 0);
    }
    if (slug) return '/alertas_ciudadanas/' + encodeURIComponent(String(slug));
    return '/alertas_ciudadanas/' + Number(itemOrId);
  }

  function truncateText(text, max) {
    var s = String(text || '').trim();
    if (s.length <= max) return s;
    return s.slice(0, max - 1).trim() + '…';
  }

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function renderCardItem(item) {
    var id = Number(item.id_alerta);
    var url = alertaDetailUrl(item);
    var ref = item.direccion_referencia
      ? '<p class="dir-card__meta-line"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' + esc(item.direccion_referencia) + '</p>'
      : '';
    var mapBtn = hasCoords(item)
      ? '<button type="button" class="alertas-card__map-btn" data-lat="' + esc(item.latitud) + '" data-lng="' + esc(item.longitud) + '" title="Ver en mapa" aria-label="Ver en mapa"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></button>'
      : '';

    return (
      '<article class="dir-card dir-card--alerta" data-id="' + id + '" role="listitem">' +
        '<div class="dir-card__media">' +
          '<span class="dir-card__rubro dir-card__rubro--media alertas-card__tipo" style="--alerta-color:' + esc(item.tipo_color) + '">' +
            '<i class="fa-solid ' + esc(item.tipo_icon || 'fa-triangle-exclamation') + '" aria-hidden="true"></i> ' +
            esc(item.tipo_label) +
          '</span>' +
          '<a href="' + esc(url) + '">' +
            '<img src="' + esc(item.url_imagen) + '" alt="' + esc(item.tipo_label) + '" loading="lazy" decoding="async">' +
          '</a>' +
        '</div>' +
        '<div class="dir-card__body">' +
          '<span class="dir-card__rubro dir-card__rubro--inline alertas-card__tipo alertas-card__tipo--inline" style="--alerta-color:' + esc(item.tipo_color) + '">' +
            '<i class="fa-solid ' + esc(item.tipo_icon || 'fa-triangle-exclamation') + '" aria-hidden="true"></i> ' +
            esc(item.tipo_label) +
          '</span>' +
          '<h3 class="dir-card__title">' +
            '<a href="' + esc(url) + '">' + esc(truncateText(item.descripcion, 90)) + '</a>' +
          '</h3>' +
          '<p class="dir-card__desc">' + esc(truncateText(item.descripcion, 160)) + '</p>' +
          ref +
        '</div>' +
        '<div class="dir-card__footer alertas-card__footer">' +
          '<div class="alertas-card__footer-meta">' +
            '<span class="alertas-card__date"><i class="fa-regular fa-clock" aria-hidden="true"></i> ' + esc(item.fecha_publicacion_fmt || '') + '</span>' +
            '<span class="alertas-card__visits" data-alerta-visits="' + id + '">' +
              '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' +
              '<span class="dir-card__visits-count">' + esc(formatVisitasLabel(item.visitas)) + '</span>' +
            '</span>' +
          '</div>' +
          mapBtn +
        '</div>' +
      '</article>'
    );
  }

  function renderPagination(data) {
    var pag = document.getElementById('pagination-container') || document.getElementById('alertas-pagination');
    if (!pag) return;
    if (!data) {
      pag.innerHTML = '';
      return;
    }
    var meta = data.pagination || {
      page: data.page || 1,
      per_page: data.per_page || alertasListPerPage,
      total_pages: data.total_pages || 1,
      total_items: data.total || 0,
    };
    if (!(Number(meta.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pag.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var rendered = window.AdminPagination.renderFromResponse(pag, meta, {
        fallbackPerPage: alertasListPerPage,
        onPageChange: function (p) {
          syncAlertasListUrl(p);
          loadAlertasList();
          var results = document.querySelector('.directorio-results');
          if (results) results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        onPerPageChange: function (n) {
          alertasListPerPage = n;
          syncAlertasListUrl(1);
          loadAlertasList();
        },
      });
      if (rendered) {
        alertasListPerPage = rendered.perPage;
      }
      return;
    }
    window.AdminPagination.render(pag, {
      currentPage: Number(meta.page || 1),
      totalPages: Number(meta.total_pages || 1),
      totalItems: Number(meta.total_items || 0),
      perPage: Number(meta.per_page || alertasListPerPage),
      allowedPerPage: ALERTAS_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        syncAlertasListUrl(p);
        loadAlertasList();
      },
      onPerPageChange: function (n) {
        alertasListPerPage = n;
        syncAlertasListUrl(1);
        loadAlertasList();
      },
    });
  }

  function clearMarkers() {
    _alertasMarkers.forEach(function (m) { m.setMap(null); });
    _alertasMarkers = [];
  }

  function markerIcon(color) {
    return {
      path: google.maps.SymbolPath.CIRCLE,
      fillColor: color || '#dc2626',
      fillOpacity: 1,
      strokeColor: '#ffffff',
      strokeWeight: 2,
      scale: 10,
    };
  }

  function buildAlertasMapInfoHtml(item) {
    if (window.DirMapPopup && typeof window.DirMapPopup.buildAlertaHtml === 'function') {
      return window.DirMapPopup.buildAlertaHtml(item);
    }
    return '';
  }

  function bindAlertasMapPopupClose() {
    if (window.DirMapPopup && typeof window.DirMapPopup.bindClose === 'function') {
      window.DirMapPopup.bindClose(_alertasInfoWindow);
    }
  }

  function openAlertasMapInfo(item, marker) {
    if (!_alertasInfoWindow || !_alertasMap) return;
    _alertasInfoWindow.setContent(buildAlertasMapInfoHtml(item));
    _alertasInfoWindow.open(_alertasMap, marker);
    bindAlertasMapPopupClose();
  }

  function renderMapMarkers(items) {
    var el = document.getElementById('alertas-map');
    if (!el) return;

    var points = (items || []).filter(hasCoords);
    window._alertasMapPendingItems = points;

    if (!window.google || !google.maps) return;

    if (!_alertasMap) {
      _alertasMap = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _alertasInfoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearMarkers();
    var bounds = new google.maps.LatLngBounds();
    var hasAny = false;

    points.forEach(function (item) {
      hasAny = true;
      var pos = { lat: parseFloat(item.latitud), lng: parseFloat(item.longitud) };
      var marker = new google.maps.Marker({
        position: pos,
        map: _alertasMap,
        title: item.tipo_label || '',
        icon: markerIcon(item.tipo_color),
      });
      marker.__alertaId = Number(item.id_alerta) || 0;
      marker.__alertaItem = item;
      marker.addListener('click', function () {
        openAlertasMapInfo(item, marker);
      });
      _alertasMarkers.push(marker);
      bounds.extend(pos);
    });

    var empty = document.getElementById('alertas-map-empty');
    if (empty) {
      empty.hidden = hasAny;
      empty.classList.toggle('is-hidden', hasAny);
    }
    if (hasAny) {
      if (points.length === 1) {
        _alertasMap.setCenter(bounds.getCenter());
        _alertasMap.setZoom(16);
      } else {
        _alertasMap.fitBounds(bounds, 56);
      }
    } else {
      _alertasMap.setCenter(CHINCHA_MAP_CENTER);
      _alertasMap.setZoom(14);
    }
  }

  function applyAlertasView(view) {
    var grid = document.getElementById('alertas-grid');
    if (!grid) return;
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (btn) {
      var active = btn.getAttribute('data-view') === view;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    grid.classList.toggle('directorio-grid--list', view === 'list');
    try {
      sessionStorage.setItem('alertas_view', view);
    } catch (e) { /* ignore */ }
  }

  function initAlertasViewToggle() {
    var grid = document.getElementById('alertas-grid');
    if (!grid) return;
    var savedView = 'list';
    try {
      savedView = sessionStorage.getItem('alertas_view') || 'list';
    } catch (e) { /* ignore */ }
    if (savedView === 'list' || savedView === 'grid') {
      applyAlertasView(savedView);
    }
    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyAlertasView(btn.getAttribute('data-view') || 'list');
      });
    });
  }

  function initAlertasFiltersCollapse() {
    var collapseBtn = document.getElementById('alertas-filters-collapse');
    var searchForm = document.getElementById('alertas-search-form');
    if (!collapseBtn || !searchForm) return;

    function setFiltersOpen(open) {
      if (open) searchForm.removeAttribute('hidden');
      else searchForm.setAttribute('hidden', '');
      collapseBtn.classList.toggle('is-active', open);
      collapseBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
      collapseBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      collapseBtn.title = open ? 'Ocultar filtros' : 'Mostrar filtros';
      try {
        sessionStorage.setItem('alertas_filters_open', open ? '1' : '0');
      } catch (e) { /* ignore */ }
    }

    var savedOpen = false;
    try {
      var raw = sessionStorage.getItem('alertas_filters_open');
      if (raw === '1') savedOpen = true;
      if (raw === '0') savedOpen = false;
    } catch (e) { /* ignore */ }
    setFiltersOpen(savedOpen);

    collapseBtn.addEventListener('click', function () {
      setFiltersOpen(searchForm.hasAttribute('hidden'));
    });

    var extraToggle = document.getElementById('alertas-filters-toggle');
    var extraPanel = document.getElementById('alertas-filters-panel');
    if (extraToggle && extraPanel) {
      extraToggle.addEventListener('click', function () {
        var open = extraPanel.hasAttribute('hidden');
        if (open) extraPanel.removeAttribute('hidden');
        else extraPanel.setAttribute('hidden', '');
        extraToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    var ordenSel = document.getElementById('alertas-filter-orden');
    if (ordenSel) {
      var params = getListParams();
      var orden = params.get('orden') || 'recientes';
      if (orden === 'antiguos' || orden === 'recientes') {
        ordenSel.value = orden;
      }
      ordenSel.addEventListener('change', function () {
        var p = getListParams();
        if (ordenSel.value && ordenSel.value !== 'recientes') p.set('orden', ordenSel.value);
        else p.delete('orden');
        p.delete('page');
        var qs = p.toString();
        window.location.href = window.location.pathname + (qs ? '?' + qs : '');
      });
    }
  }

  function loadAlertasList() {
    var grid = document.getElementById('alertas-grid');
    if (!grid) return;

    var params = getListParams();
    params.set('page', params.get('page') || '1');
    params.set('per_page', String(alertasListPerPage));

    grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Cargando alertas…', 'fa-solid fa-spinner')
      : '<p class="alertas-list__loading">Cargando alertas…</p>';

    fetch('/models/alerta_ciudadana_listar.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) {
          grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No se pudieron cargar las alertas.', 'fa-solid fa-triangle-exclamation')
            : '<p class="alertas-list__empty">No se pudieron cargar las alertas.</p>';
          renderPagination(null);
          return;
        }
        var items = data.items || [];
        grid.innerHTML = items.length
          ? items.map(renderCardItem).join('')
          : (typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No hay alertas publicadas con estos filtros.', 'fa-solid fa-bell')
            : '<p class="alertas-list__empty">No hay alertas publicadas con estos filtros.</p>');
        renderPagination(data);
        renderMapMarkers(data.map_items || items);
        bindAlertasCardMapInteractions(grid);
        syncAlertasListUrl(Number(data.page || params.get('page') || 1));
      })
      .catch(function () {
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('Error de conexión.', 'fa-solid fa-wifi')
          : '<p class="alertas-list__empty">Error de conexión.</p>';
        renderPagination(null);
      });
  }

  function findMarkerByAlertaId(id) {
    var alertaId = Number(id) || 0;
    if (!alertaId) return null;
    return _alertasMarkers.find(function (m) {
      return Number(m.__alertaId) === alertaId;
    }) || null;
  }

  function showAlertaOnMap(item, marker) {
    if (!_alertasMap || !marker) return;
    var split = document.getElementById('alertas-split');
    if (split && split.classList.contains('directorio-split--map-hidden')) {
      split.classList.remove('directorio-split--map-hidden');
      google.maps.event.trigger(_alertasMap, 'resize');
    }
    _alertasMap.panTo(marker.getPosition());
    _alertasMap.setZoom(17);
    openAlertasMapInfo(item || marker.__alertaItem, marker);
  }

  function bindAlertasCardMapInteractions(root) {
    if (!root) return;
    root.querySelectorAll('.dir-card--alerta[data-id]').forEach(function (card) {
      var id = parseInt(card.getAttribute('data-id'), 10);
      if (!id) return;

      card.addEventListener('mouseenter', function () {
        if (!window.google || !google.maps || !google.maps.Animation) return;
        var marker = findMarkerByAlertaId(id);
        if (marker) marker.setAnimation(google.maps.Animation.BOUNCE);
      });
      card.addEventListener('mouseleave', function () {
        var marker = findMarkerByAlertaId(id);
        if (marker) marker.setAnimation(null);
      });
      card.addEventListener('click', function (e) {
        if (e.target.closest('a')) return;
        var mapBtn = e.target.closest('.alertas-card__map-btn');
        if (mapBtn) {
          e.preventDefault();
          e.stopPropagation();
        } else if (e.target.closest('button')) {
          return;
        }
        var marker = findMarkerByAlertaId(id);
        if (!marker || !marker.__alertaItem) return;
        e.preventDefault();
        showAlertaOnMap(marker.__alertaItem, marker);
      });
    });
  }

  function bindMapToggle() {
    var split = document.getElementById('alertas-split');
    var toggle = document.getElementById('alertas-map-toggle');
    var viewBtn = document.getElementById('alertas-map-view-toggle');
    var isMobile = window.matchMedia('(max-width: 640px)').matches;
    var storageKey = isMobile ? 'alertas_map_hidden_m' : 'alertas_map_hidden_d';

    function setMapVisible(show) {
      if (!split) return;
      split.classList.toggle('directorio-split--map-hidden', !show);
      split.classList.add('directorio-split--map-ready');
      if (toggle) {
        toggle.setAttribute('aria-label', show ? 'Ocultar mapa' : 'Mostrar mapa');
        toggle.setAttribute('title', show ? 'Ocultar mapa' : 'Mostrar mapa');
      }
      if (viewBtn) {
        viewBtn.classList.toggle('is-active', show);
        viewBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
        viewBtn.setAttribute('title', show ? 'Ocultar mapa' : 'Mostrar mapa');
        viewBtn.setAttribute('aria-label', show ? 'Ocultar mapa' : 'Mostrar mapa');
      }
      try {
        sessionStorage.setItem(storageKey, show ? '0' : '1');
      } catch (e) { /* ignore */ }
      if (show && _alertasMap) {
        google.maps.event.trigger(_alertasMap, 'resize');
      }
    }

    var mapHidden = isMobile;
    try {
      var stored = sessionStorage.getItem(storageKey);
      if (stored === '1' || stored === '0') {
        mapHidden = stored === '1';
      }
    } catch (e) { /* ignore */ }
    setMapVisible(!mapHidden);

    toggle?.addEventListener('click', function () {
      var hidden = split?.classList.contains('directorio-split--map-hidden');
      setMapVisible(!!hidden);
    });
    viewBtn?.addEventListener('click', function () {
      var hidden = split?.classList.contains('directorio-split--map-hidden');
      setMapVisible(!!hidden);
    });
  }

  window._onAlertasGoogleMapsReady = function () {
    if (Array.isArray(window._alertasMapPendingItems)) {
      renderMapMarkers(window._alertasMapPendingItems);
    } else {
      loadAlertasList();
    }
  };

  window.addEventListener('chincha:maps-ready', function () {
    if (typeof window._onAlertasGoogleMapsReady === 'function') window._onAlertasGoogleMapsReady();
  });
  window.addEventListener('chincha:maps-enabled', function () {
    if (typeof window._onAlertasGoogleMapsReady === 'function') window._onAlertasGoogleMapsReady();
  });

  document.addEventListener('DOMContentLoaded', function () {
    initAlertasPerPageFromUrl();
    initAlertasViewToggle();
    initAlertasFiltersCollapse();
    bindMapToggle();
    if (window.__alertasGoogleMapsReady) {
      loadAlertasList();
    }
  });
})();
