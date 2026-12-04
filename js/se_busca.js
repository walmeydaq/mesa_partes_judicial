(function () {
  'use strict';

  var CHINCHA_MAP_CENTER = { lat: -13.4172, lng: -76.1321 };
  var _map = null;
  var _markers = [];
  var _infoWindow = null;
  var PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [12, 15, 25, 50, 100];
  var listPerPage = PER_PAGE_OPTIONS[0] || 12;

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function getListParams() {
    var params = new URLSearchParams(window.location.search);
    var init = window.SE_BUSCA_INIT || {};
    ['tipo', 'q', 'recompensa', 'orden'].forEach(function (k) {
      if (!params.get(k) && init[k]) params.set(k, init[k]);
    });
    return params;
  }

  function hasCoords(item) {
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0);
  }

  function detailUrl(item) {
    if (item && item.url) return String(item.url);
    if (item && item.slug) return '/se-busca/' + encodeURIComponent(String(item.slug));
    return '/se-busca/' + Number(item && item.id_aviso || 0);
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
    var id = Number(item.id_aviso);
    var url = detailUrl(item);
    var title = item.titulo || item.nombre_buscado || item.descripcion || '';
    var ref = item.direccion_referencia
      ? '<p class="dir-card__meta-line"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' + esc(item.direccion_referencia) + '</p>'
      : '';
    var rec = item.tiene_recompensa
      ? '<span class="se-busca-card__reward"><i class="fa-solid fa-gift" aria-hidden="true"></i> Recompensa</span>'
      : '';
    var mapBtn = hasCoords(item)
      ? '<button type="button" class="se-busca-card__map-btn" data-lat="' + esc(item.latitud) + '" data-lng="' + esc(item.longitud) + '" title="Ver en mapa" aria-label="Ver en mapa"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></button>'
      : '';

    return (
      '<article class="dir-card dir-card--se-busca" data-id="' + id + '" role="listitem">' +
        '<div class="dir-card__media">' +
          '<span class="dir-card__rubro dir-card__rubro--media se-busca-card__tipo" style="--alerta-color:' + esc(item.tipo_color) + '">' +
            '<i class="fa-solid ' + esc(item.tipo_icon || 'fa-magnifying-glass') + '" aria-hidden="true"></i> ' +
            esc(item.tipo_label) +
          '</span>' +
          '<a href="' + esc(url) + '">' +
            '<img src="' + esc(item.url_imagen) + '" alt="' + esc(title) + '" loading="lazy" decoding="async">' +
          '</a>' +
        '</div>' +
        '<div class="dir-card__body">' +
          '<span class="dir-card__rubro dir-card__rubro--inline se-busca-card__tipo" style="--alerta-color:' + esc(item.tipo_color) + '">' +
            '<i class="fa-solid ' + esc(item.tipo_icon || 'fa-magnifying-glass') + '" aria-hidden="true"></i> ' +
            esc(item.tipo_label) +
          '</span> ' + rec +
          '<h3 class="dir-card__title"><a href="' + esc(url) + '">' + esc(truncateText(title, 90)) + '</a></h3>' +
          '<p class="dir-card__desc">' + esc(truncateText(item.nombre_buscado || item.descripcion, 120)) + '</p>' +
          ref +
        '</div>' +
        '<div class="dir-card__footer se-busca-card__footer">' +
          '<div class="se-busca-card__footer-meta">' +
            '<span class="se-busca-card__date"><i class="fa-regular fa-clock" aria-hidden="true"></i> ' + esc(item.fecha_publicacion_fmt || '') + '</span>' +
            '<span class="se-busca-card__visits"><i class="fa-regular fa-eye" aria-hidden="true"></i> ' +
              esc(formatVisitasLabel(item.visitas)) + '</span>' +
          '</div>' +
          mapBtn +
        '</div>' +
      '</article>'
    );
  }

  function syncListUrl(page) {
    var params = getListParams();
    if (page > 1) params.set('page', String(page));
    else params.delete('page');
    if (listPerPage && listPerPage !== (PER_PAGE_OPTIONS[0] || 12)) params.set('per_page', String(listPerPage));
    else params.delete('per_page');
    var qs = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (qs ? '?' + qs : ''));
  }

  function renderPagination(data) {
    var pag = document.getElementById('pagination-container');
    if (!pag || !data || typeof window.AdminPagination === 'undefined') {
      if (pag) pag.innerHTML = '';
      return;
    }
    var meta = {
      page: data.page || 1,
      per_page: data.per_page || listPerPage,
      total_pages: data.total_pages || 1,
      total_items: data.total || 0,
    };
    if (!(Number(meta.total_items) > 0)) {
      pag.innerHTML = '';
      return;
    }
    window.AdminPagination.renderFromResponse(pag, meta, {
      fallbackPerPage: listPerPage,
      onPageChange: function (p) {
        syncListUrl(p);
        loadList();
      },
      onPerPageChange: function (n) {
        listPerPage = n;
        syncListUrl(1);
        loadList();
      },
    });
  }

  function clearMarkers() {
    _markers.forEach(function (m) { m.setMap(null); });
    _markers = [];
  }

  function markerIcon(color) {
    return {
      path: google.maps.SymbolPath.CIRCLE,
      fillColor: color || '#b45309',
      fillOpacity: 1,
      strokeColor: '#ffffff',
      strokeWeight: 2,
      scale: 10,
    };
  }

  function popupHtml(item) {
    var url = detailUrl(item);
    return '<div class="dir-map-popup">' +
      '<strong>' + esc(item.titulo || item.nombre_buscado || '') + '</strong>' +
      '<p>' + esc(item.tipo_label || '') + '</p>' +
      '<a href="' + esc(url) + '">Ver aviso</a></div>';
  }

  function renderMapMarkers(items) {
    var el = document.getElementById('se-busca-map');
    if (!el) return;
    var points = (items || []).filter(hasCoords);
    window._seBuscaMapPendingItems = points;
    if (!window.google || !google.maps) return;

    if (!_map) {
      _map = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _infoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearMarkers();
    var bounds = new google.maps.LatLngBounds();
    var hasAny = false;
    points.forEach(function (item) {
      hasAny = true;
      var pos = { lat: parseFloat(item.latitud), lng: parseFloat(item.longitud) };
      var marker = new google.maps.Marker({
        position: pos,
        map: _map,
        title: item.titulo || '',
        icon: markerIcon(item.tipo_color),
      });
      marker.__avisoId = Number(item.id_aviso) || 0;
      marker.__avisoItem = item;
      marker.addListener('click', function () {
        _infoWindow.setContent(popupHtml(item));
        _infoWindow.open(_map, marker);
      });
      _markers.push(marker);
      bounds.extend(pos);
    });

    var empty = document.getElementById('se-busca-map-empty');
    if (empty) {
      empty.hidden = hasAny;
      empty.classList.toggle('is-hidden', hasAny);
    }
    if (hasAny) {
      if (points.length === 1) {
        _map.setCenter(bounds.getCenter());
        _map.setZoom(16);
      } else {
        _map.fitBounds(bounds, 56);
      }
    } else {
      _map.setCenter(CHINCHA_MAP_CENTER);
      _map.setZoom(14);
    }
  }

  function applyView(view) {
    var grid = document.getElementById('se-busca-grid');
    if (!grid) return;
    document.querySelectorAll('#se-busca-split .directorio-results__view[data-view]').forEach(function (btn) {
      var active = btn.getAttribute('data-view') === view;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    grid.classList.toggle('directorio-grid--list', view === 'list');
  }

  function initViewToggle() {
    applyView('list');
    document.querySelectorAll('#se-busca-split .directorio-results__view[data-view]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyView(btn.getAttribute('data-view') || 'list');
      });
    });
  }

  function initFilters() {
    var collapseBtn = document.getElementById('se-busca-filters-collapse');
    var searchForm = document.getElementById('se-busca-search-form');
    if (collapseBtn && searchForm) {
      function setOpen(open) {
        if (open) searchForm.removeAttribute('hidden');
        else searchForm.setAttribute('hidden', '');
        collapseBtn.classList.toggle('is-active', open);
        collapseBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      setOpen(false);
      collapseBtn.addEventListener('click', function () {
        setOpen(searchForm.hasAttribute('hidden'));
      });
    }

    var params = getListParams();
    var ordenSel = document.getElementById('se-busca-filter-orden');
    var recSel = document.getElementById('se-busca-filter-recompensa');
    if (ordenSel) ordenSel.value = params.get('orden') || 'recientes';
    if (recSel) recSel.value = params.get('recompensa') || '';

    function reloadFromFilters() {
      var p = getListParams();
      var qEl = document.getElementById('se-busca-q');
      if (qEl && qEl.value.trim()) p.set('q', qEl.value.trim());
      else p.delete('q');
      if (ordenSel && ordenSel.value && ordenSel.value !== 'recientes') p.set('orden', ordenSel.value);
      else p.delete('orden');
      if (recSel && recSel.value) p.set('recompensa', recSel.value);
      else p.delete('recompensa');
      p.delete('page');
      var qs = p.toString();
      window.location.href = window.location.pathname + (qs ? '?' + qs : '');
    }
    ordenSel?.addEventListener('change', reloadFromFilters);
    recSel?.addEventListener('change', reloadFromFilters);
    searchForm?.addEventListener('submit', function (e) {
      e.preventDefault();
      reloadFromFilters();
    });
  }

  function findMarker(id) {
    return _markers.find(function (m) { return Number(m.__avisoId) === Number(id); }) || null;
  }

  function bindCardMap(root) {
    if (!root) return;
    root.querySelectorAll('.dir-card--se-busca[data-id]').forEach(function (card) {
      var id = parseInt(card.getAttribute('data-id'), 10);
      card.addEventListener('click', function (e) {
        if (e.target.closest('a')) return;
        var mapBtn = e.target.closest('.se-busca-card__map-btn');
        if (!mapBtn && e.target.closest('button')) return;
        var marker = findMarker(id);
        if (!marker) return;
        e.preventDefault();
        var split = document.getElementById('se-busca-split');
        if (split && split.classList.contains('directorio-split--map-hidden')) {
          split.classList.remove('directorio-split--map-hidden');
          google.maps.event.trigger(_map, 'resize');
        }
        _map.panTo(marker.getPosition());
        _map.setZoom(17);
        _infoWindow.setContent(popupHtml(marker.__avisoItem));
        _infoWindow.open(_map, marker);
      });
    });
  }

  function bindMapToggle() {
    var split = document.getElementById('se-busca-split');
    var toggle = document.getElementById('se-busca-map-toggle');
    var viewBtn = document.getElementById('se-busca-map-view-toggle');
    var isMobile = window.matchMedia('(max-width: 640px)').matches;
    var storageKey = isMobile ? 'se_busca_map_hidden_m' : 'se_busca_map_hidden_d';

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
      if (show && _map) google.maps.event.trigger(_map, 'resize');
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
      setMapVisible(!!split?.classList.contains('directorio-split--map-hidden'));
    });
    viewBtn?.addEventListener('click', function () {
      setMapVisible(!!split?.classList.contains('directorio-split--map-hidden'));
    });
  }

  function loadList() {
    var grid = document.getElementById('se-busca-grid');
    if (!grid) return;
    var params = getListParams();
    params.set('page', params.get('page') || '1');
    params.set('per_page', String(listPerPage));
    grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Cargando avisos...', 'fa-solid fa-spinner')
      : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Cargando avisos...</p></div>';

    fetch('/models/se_busca_listar.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) {
          grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No se pudieron cargar los avisos.', 'fa-solid fa-triangle-exclamation')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No se pudieron cargar los avisos.</p></div>';
          renderPagination(null);
          return;
        }
        var items = data.items || [];
        grid.innerHTML = items.length
          ? items.map(renderCardItem).join('')
          : (typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No hay avisos publicados con estos filtros.', 'fa-solid fa-magnifying-glass')
            : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">No hay avisos publicados con estos filtros.</p></div>');
        renderPagination(data);
        renderMapMarkers(data.map_items || items);
        bindCardMap(grid);
        syncListUrl(Number(data.page || params.get('page') || 1));
      })
      .catch(function () {
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('Error de conexión.', 'fa-solid fa-wifi')
          : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Error de conexión.</p></div>';
        renderPagination(null);
      });
  }

  window._onSeBuscaGoogleMapsReady = function () {
    if (Array.isArray(window._seBuscaMapPendingItems)) {
      renderMapMarkers(window._seBuscaMapPendingItems);
    } else {
      loadList();
    }
  };

  window.addEventListener('chincha:maps-ready', function () {
    if (typeof window._onSeBuscaGoogleMapsReady === 'function') window._onSeBuscaGoogleMapsReady();
  });

  document.addEventListener('DOMContentLoaded', function () {
    var perFromUrl = parseInt(new URLSearchParams(window.location.search).get('per_page') || '0', 10);
    if (perFromUrl && PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) listPerPage = perFromUrl;
    initViewToggle();
    initFilters();
    bindMapToggle();
    if (window.__seBuscaGoogleMapsReady) loadList();
    else loadList();
  });
})();
