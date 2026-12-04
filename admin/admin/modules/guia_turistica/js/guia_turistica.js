(function () {
  'use strict';

  var API = 'models/guia_turistica_model.php';
  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'orden', dir: 'ASC' };
  var CHINCHA_COORDS = { lat: -13.4172, lng: -76.1321 };

  var map = null;
  var mapInteracted = false;
  var ubicacionSeleccionada = false;

  var listPanel = document.getElementById('panel-gp-list');
  var formPanel = document.getElementById('panel-gp-form');
  var form = document.getElementById('form-guia');
  var tabla = document.querySelector('#tabla-guia tbody');
  var idInput = document.getElementById('gp-id');
  var imagenPanel = document.getElementById('gp-imagen-panel');
  var imagenHint = document.getElementById('gp-imagen-hint');
  var galeriaPanel = document.getElementById('gp-galeria-panel');
  var galeriaHint = document.getElementById('gp-galeria-hint');
  var videosPanel = document.getElementById('gp-videos-panel');
  var videosHint = document.getElementById('gp-videos-hint');
  var videosList = document.getElementById('gp-videos-list');
  var imagenPreview = document.getElementById('gp-imagen-preview');
  var galeriaGrid = document.getElementById('gp-galeria-grid');
  var coordsLabel = document.getElementById('gp-coords-label');
  var gestorBuscar = document.getElementById('gp-gestor-buscar');
  var gestorIdInput = document.getElementById('gp-id-usuario');
  var gestorLabel = document.getElementById('gp-gestor-label');
  var gestorSugerencias = document.getElementById('gp-gestor-sugerencias');
  var gestorSearchTimer = null;
  var codigoInput = document.getElementById('gp-codigo-asociacion');
  var codigoCopiarBtn = document.getElementById('gp-codigo-copiar');
  var codigoRegenerarBtn = document.getElementById('gp-codigo-regenerar');
  var codigoHint = document.getElementById('gp-codigo-hint');

  function esc(s) {
    if (window.escapeHtml) return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function csrfToken() {
    if (window.ADMIN_CSRF) return String(window.ADMIN_CSRF);
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute('content') || '') : '';
  }

  function appendCsrf(fd) {
    var token = csrfToken();
    if (token && !fd.has('csrf_token')) fd.append('csrf_token', token);
    return fd;
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    if (String(options.method || 'GET').toUpperCase() === 'POST' && options.body instanceof FormData) {
      options.body = appendCsrf(options.body);
    }
    return fetch(url, options).then(function (r) {
      return r.text().then(function (text) {
        try { return JSON.parse(text); }
        catch (e) { throw new Error('Respuesta inválida del servidor'); }
      });
    });
  }

  function msg(text, ok) {
    var el = document.getElementById('gp-msg');
    if (!el) return;
    el.style.display = 'block';
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function getId() {
    return parseInt(idInput.value, 10) || 0;
  }

  function showForm(show) {
    if (listPanel) listPanel.style.display = 'block';
    if (formPanel) formPanel.style.display = show ? 'block' : 'none';
    if (show && formPanel) {
      setTimeout(function () {
        formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else if (!show && listPanel) {
      listPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function toggleMediaPanels(id) {
    var ok = id > 0;
    imagenPanel.hidden = !ok;
    galeriaPanel.hidden = !ok;
    if (videosPanel) videosPanel.hidden = !ok;
    imagenHint.hidden = ok;
    galeriaHint.hidden = ok;
    if (videosHint) videosHint.hidden = ok;
  }

  function getImagenMediaTile() {
    return document.querySelector('[data-gp-imagen-media] .admin-media-tile');
  }

  function updateImagenPreview(path, opts) {
    opts = opts || {};
    var tile = getImagenMediaTile();
    var img = imagenPreview;
    var clearBtn = document.getElementById('gp-imagen-clear');
    if (!tile || !img) return;

    var raw = String(path || '').trim();
    var isObjectUrl = !!opts.isObjectUrl || /^blob:/i.test(raw);
    var url = raw;
    if (raw && !isObjectUrl && !/^https?:\/\//i.test(raw) && raw.indexOf('/') !== 0) {
      url = '/' + raw.replace(/^\/+/, '');
    }
    var has = !!url && url !== '/img/imagen-no-disponible.webp';

    img.hidden = !has;
    img.src = has ? url : '';
    if (!isObjectUrl) {
      img.setAttribute('data-image-path', has ? raw : '');
    }
    tile.classList.toggle('has-image', has);
    if (clearBtn) clearBtn.hidden = !has;
  }

  function clearImagenPreviewLocal() {
    var file = document.getElementById('gp-imagen-file');
    if (file) file.value = '';
    if (imagenPreview) {
      imagenPreview.src = '';
      imagenPreview.hidden = true;
      imagenPreview.setAttribute('data-image-path', '');
    }
    var tile = getImagenMediaTile();
    if (tile) tile.classList.remove('has-image');
    var clearBtn = document.getElementById('gp-imagen-clear');
    if (clearBtn) clearBtn.hidden = true;
  }

  function setPreview(url) {
    updateImagenPreview(url || '');
  }

  function updateCoordsLabel(lat, lng) {
    if (!coordsLabel) return;
    if (!lat || !lng) {
      coordsLabel.textContent = 'Coordenadas: sin ubicación seleccionada';
      return;
    }
    coordsLabel.textContent = 'Coordenadas: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
  }

  function setupGoogleMap() {
    if (map) return true;
    var mapElement = document.getElementById('map-gp');
    if (!mapElement) return false;
    if (!window.google || !window.google.maps) return false;

    map = new google.maps.Map(mapElement, {
      center: CHINCHA_COORDS,
      zoom: 15,
      streetViewControl: false,
      mapTypeControl: false,
      fullscreenControl: false,
      gestureHandling: 'greedy',
      scrollwheel: true,
    });

    google.maps.event.addListener(map, 'dragstart', function () { mapInteracted = true; });
    google.maps.event.addListener(map, 'zoom_changed', function () { mapInteracted = true; });
    google.maps.event.addListener(map, 'idle', onMapIdle);
    return true;
  }

  function getMapCenterCoords() {
    if (!map) return null;
    var c = map.getCenter();
    if (!c) return null;
    return { lat: c.lat(), lng: c.lng() };
  }

  function setLatLng(lat, lng) {
    var la = Number(lat);
    var ln = Number(lng);
    document.getElementById('gp-lat').value = String(la);
    document.getElementById('gp-lng').value = String(ln);
    ubicacionSeleccionada = true;
    updateCoordsLabel(la, ln);
  }

  function onMapIdle() {
    if (!map || !mapInteracted) return;
    var c = getMapCenterCoords();
    if (!c) return;
    setLatLng(c.lat, c.lng);
  }

  function syncCoordsFromMapCenter() {
    var c = getMapCenterCoords();
    if (!c) return false;
    document.getElementById('gp-lat').value = String(c.lat);
    document.getElementById('gp-lng').value = String(c.lng);
    updateCoordsLabel(c.lat, c.lng);
    return c.lat !== 0 && c.lng !== 0;
  }

  function centerMapAt(lat, lng, zoom) {
    if (!map) return;
    var p = { lat: Number(lat), lng: Number(lng) };
    map.setCenter(p);
    if (zoom) map.setZoom(zoom);
    setLatLng(p.lat, p.lng);
  }

  function scheduleMapInit(lat, lng) {
    setTimeout(function () {
      setupGoogleMap();
      if (!map) return;
      google.maps.event.trigger(map, 'resize');

      var la = Number(lat);
      var ln = Number(lng);
      if (la && ln) {
        mapInteracted = false;
        centerMapAt(la, ln, 16);
        ubicacionSeleccionada = true;
        return;
      }

      map.setCenter(CHINCHA_COORDS);
      map.setZoom(15);
      mapInteracted = false;
      ubicacionSeleccionada = false;
      document.getElementById('gp-lat').value = '';
      document.getElementById('gp-lng').value = '';
      updateCoordsLabel(0, 0);
    }, 250);
  }

  var mapLoadPromise = new Promise(function (resolve) {
    if (window.google && window.google.maps) {
      resolve();
      return;
    }
    window._onGuiaMapReady = function () { resolve(); };
    setTimeout(function () { resolve(); }, 6000);
  });

  function setGestor(id, label) {
    if (gestorIdInput) gestorIdInput.value = id ? String(id) : '';
    if (gestorBuscar) gestorBuscar.value = label || '';
    if (gestorLabel) {
      gestorLabel.textContent = id
        ? 'Gestor: ' + (label || ('Usuario #' + id))
        : 'Sin gestor asignado (solo admin edita el punto).';
    }
    if (gestorSugerencias) {
      gestorSugerencias.innerHTML = '';
      gestorSugerencias.hidden = true;
    }
  }

  function setCodigoAsociacion(codigo, idPunto) {
    var val = codigo ? String(codigo).toUpperCase() : '';
    if (codigoInput) codigoInput.value = val;
    var enabled = !!val && parseInt(idPunto, 10) > 0;
    if (codigoCopiarBtn) codigoCopiarBtn.disabled = !enabled;
    if (codigoRegenerarBtn) codigoRegenerarBtn.disabled = !enabled;
    if (codigoHint) {
      codigoHint.textContent = enabled
        ? 'Comparte este código con quien gestionará el punto. Solo funciona mientras no haya gestor asignado.'
        : 'Guarda el punto para generar el código de asociación.';
    }
  }

  function buscarGestores(q, incluirId) {
    var url = API + '?action=buscar_usuario&q=' + encodeURIComponent(q || '');
    if (incluirId) url += '&incluir=' + encodeURIComponent(incluirId);
    return fetchJSON(url);
  }

  function renderGestorSugerencias(rows) {
    if (!gestorSugerencias) return;
    if (!rows || !rows.length) {
      gestorSugerencias.innerHTML = '<li><span style="display:block;padding:8px 12px;color:#6b7280">Sin resultados</span></li>';
      gestorSugerencias.hidden = false;
      return;
    }
    gestorSugerencias.innerHTML = rows.map(function (u) {
      return '<li><button type="button" data-id="' + u.id_usuario + '" data-label="' + esc(u.label || u.email || '') + '">' +
        esc(u.label || u.email || ('Usuario #' + u.id_usuario)) + '</button></li>';
    }).join('');
    gestorSugerencias.hidden = false;
    gestorSugerencias.querySelectorAll('button[data-id]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setGestor(parseInt(btn.getAttribute('data-id'), 10), btn.getAttribute('data-label') || '');
      });
    });
  }

  function resetForm() {
    form.reset();
    idInput.value = '0';
    setGestor(0, '');
    setCodigoAsociacion('', 0);
    setPreview('');
    clearImagenPreviewLocal();
    toggleMediaPanels(0);
    galeriaGrid.innerHTML = '';
    renderVideosList([]);
    var videoUrlInput = document.getElementById('gp-video-url');
    if (videoUrlInput) videoUrlInput.value = '';
    updateCoordsLabel(0, 0);
    updateQrFormVisibility();
  }

  function fillForm(p) {
    idInput.value = String(p.id_punto || 0);
    document.getElementById('gp-nombre').value = p.nombre || '';
    document.getElementById('gp-slug').value = p.slug || '';
    document.getElementById('gp-tipo').value = p.tipo || 'turismo';
    document.getElementById('gp-estado').value = p.estado || 'activo';
    document.getElementById('gp-orden').value = p.orden || 0;
    document.getElementById('gp-desc').value = p.descripcion || '';
    document.getElementById('gp-maps-360').value = p.url_maps_360 || '';
    document.getElementById('gp-lat').value = p.latitud || '';
    document.getElementById('gp-lng').value = p.longitud || '';
    setGestor(p.id_usuario || 0, p.gestor_label || '');
    setCodigoAsociacion(p.codigo_asociacion || '', p.id_punto || 0);
    setPreview(p.url_imagen_publica);
    toggleMediaPanels(parseInt(p.id_punto, 10) || 0);
    updateCoordsLabel(p.latitud, p.longitud);
    cargarGaleria(parseInt(p.id_punto, 10) || 0);
    cargarVideos(parseInt(p.id_punto, 10) || 0);
    updateQrFormVisibility();
  }

  function guiaPublicUrl(slug) {
    var s = String(slug || '').replace(/^\/+|\/+$/g, '');
    if (!s) return '';
    return '/guia_turistica/' + encodeURIComponent(s);
  }

  function openGuiaQr(slug, nombre) {
    if (typeof window.openAfiliadoQr !== 'function') {
      msg('No se pudo cargar el generador de QR.', false);
      return;
    }
    var s = String(slug || '').replace(/^\/+|\/+$/g, '');
    if (!s) {
      msg('El punto aún no tiene slug público.', false);
      return;
    }
    window.openAfiliadoQr({
      slug: s,
      nombre: String(nombre || 'Punto turístico').trim() || 'Punto turístico',
      url: guiaPublicUrl(s),
      fileBase: 'guia-' + s,
      lead: 'Escanea este código para abrir el punto turístico',
      shareLabel: 'Mira este punto en la guía: ',
    });
  }

  function updateQrFormVisibility() {
    var wrap = document.getElementById('gp-qr-wrap');
    var btn = document.getElementById('gp-btn-qr');
    if (!wrap || !btn) return;
    var id = getId();
    var slug = String((document.getElementById('gp-slug') || {}).value || '').trim();
    var show = id > 0 && slug !== '';
    wrap.hidden = !show;
    btn.disabled = !show;
    if (show) {
      btn.setAttribute('data-slug', slug);
      btn.setAttribute('data-nombre', String((document.getElementById('gp-nombre') || {}).value || ''));
    }
  }

  function renderOrdenCell(p) {
    return '<div style="display:flex;gap:5px;align-items:center;flex-wrap:nowrap;">' +
      '<span style="min-width:24px;font-weight:600;">' + esc(p.orden) + '</span>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-id="' + p.id_punto + '" data-direction="up" title="Subir" aria-label="Subir orden"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-id="' + p.id_punto + '" data-direction="down" title="Bajar" aria-label="Bajar orden"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>' +
    '</div>';
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-guia th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function getFiltrosListado() {
    return {
      q: (document.getElementById('gp-busqueda') || {}).value || '',
      estado: (document.getElementById('gp-filtro-estado') || {}).value || '',
      tipo: (document.getElementById('gp-filtro-tipo') || {}).value || '',
    };
  }

  function renderTabla(rows) {
    if (!tabla) return;
    if (!rows || !rows.length) {
      tabla.innerHTML = adminEmptyRow(8, 'fas fa-map-marked-alt', 'Sin resultados.');
      return;
    }
    tabla.innerHTML = rows.map(function (p) {
      var img = p.url_imagen_publica || '/img/imagen-no-disponible.webp';
      var gestor = p.gestor_label ? esc(p.gestor_label) : '—';
      return '<tr data-id="' + p.id_punto + '">' +
        '<td><img class="tabla-guia-thumb" src="' + esc(img) + '" alt=""></td>' +
        '<td><strong>' + esc(p.nombre) + '</strong><br><small>' + esc(p.slug) + '</small></td>' +
        '<td>' + esc(p.tipo_label || p.tipo) + '</td>' +
        '<td>' + renderOrdenCell(p) + '</td>' +
        '<td>' + esc(p.estado) + '</td>' +
        '<td>' + esc(String(p.visitas ?? 0)) + '</td>' +
        '<td>' + gestor + '</td>' +
        '<td class="admin-table__actions">' +
          (p.slug
            ? '<button type="button" class="btn small secondary btn-qr" data-slug="' + esc(p.slug) + '" data-nombre="' + esc(p.nombre || '') + '" title="Código QR" aria-label="Código QR"><i class="fas fa-qrcode" aria-hidden="true"></i></button> '
            : '') +
          (!p.id_usuario && String(p.estado || '') === 'activo'
            ? '<button type="button" class="btn small secondary btn-invitar" data-id="' + p.id_punto + '" data-nombre="' + esc(p.nombre || '') + '" title="Enviar invitación por correo" aria-label="Enviar invitación"><i class="fas fa-envelope" aria-hidden="true"></i></button> '
            : '') +
          '<button type="button" class="btn small secondary btn-edit" data-id="' + p.id_punto + '" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
        '</td>' +
      '</tr>';
    }).join('');
  }

  function renderPagination(res) {
    var container = document.getElementById('pagination-container');
    if (!container || !window.AdminPagination) return;
    AdminPagination.render(container, {
      currentPage: res.page || 1,
      totalPages: res.total_pages || 1,
      totalItems: res.total_items || 0,
      perPage: res.per_page || perPage,
      onPageChange: function (p) { page = p; cargarListado(); },
      onPerPageChange: function (n) { perPage = n; page = 1; cargarListado(); },
    });
  }

  function cargarListado() {
    var filtros = getFiltrosListado();
    var url = API + '?action=listar&page=' + page + '&per_page=' + perPage +
      '&sort=' + encodeURIComponent(ordenActual.col) +
      '&dir=' + encodeURIComponent(ordenActual.dir) +
      '&q=' + encodeURIComponent(filtros.q) +
      '&estado=' + encodeURIComponent(filtros.estado) +
      '&tipo=' + encodeURIComponent(filtros.tipo);

    fetchJSON(url).then(function (res) {
      if (!res.ok) {
        msg(res.msg || res.error || 'Error al cargar', false);
        return;
      }
      actualizarIconosOrden();
      renderTabla(res.data || []);
      renderPagination(res);
    }).catch(function (err) {
      msg(err.message || 'Error al cargar listado', false);
    });
  }

  function moverOrden(id, direction) {
    var filtros = getFiltrosListado();
    var fd = new FormData();
    fd.append('action', 'move_orden');
    fd.append('id_punto', String(id));
    fd.append('direction', direction);
    if (filtros.q) fd.append('q', filtros.q);
    if (filtros.estado) fd.append('estado', filtros.estado);
    if (filtros.tipo) fd.append('tipo', filtros.tipo);
    fetchJSON(API, { method: 'POST', body: fd }).then(function (res) {
      if (!res.ok) {
        msg(res.msg || 'No se pudo cambiar el orden.', false);
        return;
      }
      cargarListado();
    }).catch(function (err) {
      msg(err.message || 'Error al cambiar el orden.', false);
    });
  }

  function cargarGaleria(id) {
    if (id <= 0) {
      galeriaGrid.innerHTML = '';
      return Promise.resolve();
    }
    return fetchJSON(API + '?action=galeria_listar&id_punto=' + id).then(function (res) {
      if (!res.ok) return;
      galeriaGrid.innerHTML = (res.data || []).map(function (g) {
        var url = g.url || g.url_imagen || '';
        return '<div class="admin-galeria__thumb" data-id="' + g.id_galeria + '">' +
          '<img src="' + esc(url) + '" alt="">' +
          '<button type="button" class="admin-media-clear gp-galeria-thumb__del" data-id="' + g.id_galeria + '" aria-label="Eliminar" title="Quitar">&times;</button>' +
        '</div>';
      }).join('');
      galeriaGrid.querySelectorAll('.gp-galeria-thumb__del').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!confirm('¿Eliminar esta imagen?')) return;
          var fd = new FormData();
          fd.append('action', 'galeria_eliminar');
          fd.append('id_punto', String(id));
          fd.append('id_galeria', btn.getAttribute('data-id'));
          fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
            msg(x.msg || x.error || 'Listo', !!x.ok);
            if (x.ok) cargarGaleria(id);
          });
        });
      });
    });
  }

  function renderVideosList(items) {
    if (!videosList) return;
    if (!items || !items.length) {
      videosList.innerHTML = '<p class="form-hint">Aún no hay videos. Agrega un enlace de YouTube.</p>';
      return;
    }
    videosList.innerHTML = items.map(function (v) {
      var watch = esc(v.url_youtube || '#');
      var id = parseInt(v.id_video, 10) || 0;
      return '<article class="gp-video-card" data-id-video="' + id + '">' +
        '<span class="gp-video-card__icon" aria-hidden="true"><i class="fab fa-youtube"></i></span>' +
        '<div class="gp-video-card__main">' +
          '<p class="gp-video-card__url"><a href="' + watch + '" target="_blank" rel="noopener noreferrer">' + watch + '</a></p>' +
        '</div>' +
        '<div class="gp-video-card__actions">' +
          '<a href="' + watch + '" target="_blank" rel="noopener noreferrer" class="btn small secondary">Ver</a>' +
          '<button type="button" class="btn small secondary gp-video-card__del" data-id-video="' + id + '" title="Quitar">Quitar</button>' +
        '</div>' +
      '</article>';
    }).join('');
    videosList.querySelectorAll('.gp-video-card__del').forEach(function (btn) {
      btn.addEventListener('click', function () {
        eliminarVideo(parseInt(btn.getAttribute('data-id-video'), 10) || 0);
      });
    });
  }

  function cargarVideos(id) {
    if (!videosList) return Promise.resolve();
    if (id <= 0) {
      renderVideosList([]);
      return Promise.resolve();
    }
    return fetchJSON(API + '?action=video_listar&id_punto=' + id).then(function (res) {
      if (!res.ok) {
        renderVideosList([]);
        return;
      }
      renderVideosList(res.data || []);
    }).catch(function () {
      renderVideosList([]);
    });
  }

  function agregarVideo() {
    var id = getId();
    var input = document.getElementById('gp-video-url');
    var url = input ? String(input.value || '').trim() : '';
    if (id <= 0 || !url) {
      msg('Ingresa un enlace de YouTube.', false);
      return;
    }
    var fd = new FormData();
    fd.append('action', 'video_agregar');
    fd.append('id_punto', String(id));
    fd.append('url_youtube', url);
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || (x.ok ? 'Video agregado' : 'Error'), !!x.ok);
      if (x.ok) {
        if (input) input.value = '';
        cargarVideos(id);
      }
    }).catch(function (err) {
      msg(err.message || 'Error al agregar video', false);
    });
  }

  function eliminarVideo(idVideo) {
    if (idVideo == null || idVideo < 0 || !confirm('¿Eliminar este video?')) return;
    var id = getId();
    if (id <= 0) return;
    var fd = new FormData();
    fd.append('action', 'video_eliminar');
    fd.append('id_punto', String(id));
    fd.append('id_video', String(idVideo));
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || (x.ok ? 'Video eliminado' : 'Error'), !!x.ok);
      if (x.ok) cargarVideos(id);
    }).catch(function (err) {
      msg(err.message || 'Error al eliminar video', false);
    });
  }

  function openForm(id) {
    document.getElementById('gp-form-title').textContent = id ? 'Editar punto' : 'Nuevo punto';
    showForm(true);

    mapLoadPromise.then(function () {
      if (!id) {
        resetForm();
        scheduleMapInit(0, 0);
        return;
      }

      fetchJSON(API + '?action=obtener&id_punto=' + id).then(function (res) {
        if (!res.ok || !res.data) {
          msg(res.msg || res.error || 'No se pudo cargar', false);
          showForm(false);
          return;
        }
        fillForm(res.data);
        scheduleMapInit(res.data.latitud || 0, res.data.longitud || 0);
      }).catch(function (err) {
        msg(err.message || 'Error al cargar punto', false);
        showForm(false);
      });
    });
  }

  function setInvitacionMsg(text, isError) {
    var el = document.getElementById('gp-invitacion-msg');
    if (!el) return;
    if (!text) {
      el.hidden = true;
      el.textContent = '';
      el.classList.remove('is-error', 'is-success');
      return;
    }
    el.hidden = false;
    el.textContent = text;
    el.classList.toggle('is-error', !!isError);
    el.classList.toggle('is-success', !isError);
  }

  function setInvitacionLoading(loading) {
    var btn = document.getElementById('gp-invitacion-submit');
    if (!btn) return;
    if (!btn.dataset.defaultLabel) {
      btn.dataset.defaultLabel = btn.innerHTML;
    }
    if (loading) {
      btn.disabled = true;
      btn.classList.add('is-loading');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Enviando...</span>';
      return;
    }
    btn.disabled = false;
    btn.classList.remove('is-loading');
    btn.innerHTML = btn.dataset.defaultLabel || 'Enviar invitación';
  }

  function openInvitacionModal(idPunto, nombre) {
    var modal = document.getElementById('gp-invitacion-modal');
    if (!modal) return;
    var idInput = document.getElementById('gp-invitacion-id');
    var emailInput = document.getElementById('gp-invitacion-email');
    var puntoEl = document.getElementById('gp-invitacion-punto');
    if (idInput) idInput.value = String(idPunto || 0);
    if (emailInput) emailInput.value = '';
    if (puntoEl) puntoEl.textContent = nombre ? ('Punto: ' + nombre) : '';
    setInvitacionMsg('', false);
    setInvitacionLoading(false);
    modal.hidden = false;
    document.body.classList.add('gp-invitacion-modal-open');
    if (emailInput) {
      setTimeout(function () { emailInput.focus(); }, 50);
    }
  }

  function closeInvitacionModal() {
    var modal = document.getElementById('gp-invitacion-modal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('gp-invitacion-modal-open');
    setInvitacionMsg('', false);
    setInvitacionLoading(false);
  }

  function initInvitacionModal() {
    var modal = document.getElementById('gp-invitacion-modal');
    var form = document.getElementById('gp-invitacion-form');
    if (!modal || !form || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';

    modal.querySelectorAll('[data-gp-invitacion-close]').forEach(function (el) {
      el.addEventListener('click', closeInvitacionModal);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeInvitacionModal();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var id = parseInt((document.getElementById('gp-invitacion-id') || {}).value || '0', 10);
      var email = String((document.getElementById('gp-invitacion-email') || {}).value || '').trim();
      if (!id) {
        setInvitacionMsg('Punto no válido.', true);
        return;
      }
      if (!email || email.indexOf('@') < 1) {
        setInvitacionMsg('Ingresa un correo electrónico válido.', true);
        return;
      }

      setInvitacionLoading(true);
      setInvitacionMsg('Enviando invitación…', false);
      var fd = new FormData();
      fd.append('action', 'enviar_invitacion');
      fd.append('id_punto', String(id));
      fd.append('email', email);

      fetchJSON(API, { method: 'POST', body: fd }).then(function (res) {
        if (!res.ok) {
          setInvitacionMsg(res.msg || 'No se pudo enviar la invitación.', true);
          setInvitacionLoading(false);
          return;
        }
        setInvitacionMsg(res.msg || 'Invitación enviada.', false);
        setInvitacionLoading(false);
        msg(res.msg || 'Invitación enviada.', true);
        setTimeout(closeInvitacionModal, 900);
      }).catch(function (err) {
        setInvitacionMsg(err.message || 'Error de conexión.', true);
        setInvitacionLoading(false);
      });
    });
  }

  function bindTableActions() {
    if (!tabla || tabla.dataset.actionsBound) return;
    tabla.dataset.actionsBound = '1';
    tabla.addEventListener('click', function (e) {
      var moveBtn = e.target.closest('.btn-move-orden');
      if (moveBtn) {
        moverOrden(parseInt(moveBtn.getAttribute('data-id'), 10), moveBtn.getAttribute('data-direction'));
        return;
      }
      var qrBtn = e.target.closest('.btn-qr');
      if (qrBtn) {
        openGuiaQr(qrBtn.getAttribute('data-slug'), qrBtn.getAttribute('data-nombre'));
        return;
      }
      var inviteBtn = e.target.closest('.btn-invitar');
      if (inviteBtn) {
        openInvitacionModal(
          parseInt(inviteBtn.getAttribute('data-id'), 10),
          inviteBtn.getAttribute('data-nombre') || ''
        );
        return;
      }
      var btn = e.target.closest('.btn-edit');
      if (!btn) return;
      openForm(parseInt(btn.getAttribute('data-id'), 10));
    });
  }

  document.querySelectorAll('#tabla-guia th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'ASC';
      }
      page = 1;
      cargarListado();
    });
  });

  document.getElementById('btn-nuevo-gp').addEventListener('click', function () { openForm(0); });
  document.getElementById('btn-cancel-gp').addEventListener('click', function () { showForm(false); });
  document.getElementById('btn-buscar-gp').addEventListener('click', function () { page = 1; cargarListado(); });

  var gpBtnQr = document.getElementById('gp-btn-qr');
  if (gpBtnQr) {
    gpBtnQr.addEventListener('click', function () {
      openGuiaQr(
        gpBtnQr.getAttribute('data-slug') || (document.getElementById('gp-slug') || {}).value || '',
        gpBtnQr.getAttribute('data-nombre') || (document.getElementById('gp-nombre') || {}).value || ''
      );
    });
  }

  var gpSlugInput = document.getElementById('gp-slug');
  var gpNombreInput = document.getElementById('gp-nombre');
  if (gpSlugInput) {
    gpSlugInput.addEventListener('input', updateQrFormVisibility);
  }
  if (gpNombreInput) {
    gpNombreInput.addEventListener('input', updateQrFormVisibility);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!syncCoordsFromMapCenter()) {
      msg('Selecciona la ubicación en el mapa', false);
      return;
    }
    var fd = new FormData(form);
    fd.append('action', 'guardar');
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || (x.ok ? 'Guardado' : 'Error'), !!x.ok);
      if (x.ok) {
        if (x.id_punto) {
          idInput.value = String(x.id_punto);
          toggleMediaPanels(parseInt(x.id_punto, 10) || 0);
        }
        if (x.codigo_asociacion) {
          setCodigoAsociacion(x.codigo_asociacion, x.id_punto || getId());
        }
        showForm(false);
        cargarListado();
      }
    }).catch(function (err) {
      msg(err.message || 'Error al guardar', false);
    });
  });

  document.getElementById('gp-imagen-file').addEventListener('change', function () {
    var id = getId();
    if (id <= 0 || !this.files || !this.files[0]) return;
    var file = this.files[0];
    var fd = new FormData();
    fd.append('action', 'imagen_subir');
    fd.append('id_punto', String(id));
    fd.append('imagen', file);
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || 'Listo', !!x.ok);
      if (x.ok) {
        updateImagenPreview(x.url_imagen_publica || '');
        cargarListado();
      }
      this.value = '';
    }.bind(this));
  });

  document.getElementById('gp-imagen-clear').addEventListener('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    var id = getId();
    if (id <= 0) {
      clearImagenPreviewLocal();
      return;
    }
    var saved = (imagenPreview && (imagenPreview.getAttribute('data-image-path') || '').trim()) || '';
    if (!saved && !(imagenPreview && imagenPreview.src)) {
      clearImagenPreviewLocal();
      return;
    }
    if (!confirm('¿Quitar imagen principal?')) return;
    var fd = new FormData();
    fd.append('action', 'imagen_eliminar');
    fd.append('id_punto', String(id));
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || 'Listo', !!x.ok);
      if (x.ok) {
        clearImagenPreviewLocal();
        cargarListado();
      }
    });
  });

  document.getElementById('gp-galeria-add').addEventListener('click', function () {
    var id = getId();
    if (id <= 0) return;
    var input = document.getElementById('gp-galeria-files');
    if (input) input.click();
  });

  document.getElementById('gp-galeria-files').addEventListener('change', function () {
    var id = getId();
    if (id <= 0 || !this.files || !this.files.length) return;
    var fd = new FormData();
    fd.append('action', 'galeria_subir');
    fd.append('id_punto', String(id));
    for (var i = 0; i < this.files.length; i++) {
      fd.append('galeria[]', this.files[i]);
    }
    fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
      msg(x.msg || x.error || 'Listo', !!x.ok);
      if (x.ok) cargarGaleria(id);
      this.value = '';
    }.bind(this));
  });

  var toggle = document.querySelector('.admin-filters__toggle');
  var filtersPanel = document.getElementById('gp-filters');
  if (toggle && filtersPanel) {
    toggle.addEventListener('click', function () {
      var open = filtersPanel.hidden;
      filtersPanel.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  if (gestorBuscar) {
    gestorBuscar.addEventListener('input', function () {
      clearTimeout(gestorSearchTimer);
      var q = gestorBuscar.value.trim();
      if (q.length < 2) {
        if (gestorSugerencias) gestorSugerencias.hidden = true;
        return;
      }
      gestorSearchTimer = setTimeout(function () {
        buscarGestores(q, 0).then(function (res) {
          if (res.ok) renderGestorSugerencias(res.data || []);
        }).catch(function () {});
      }, 300);
    });
    gestorBuscar.addEventListener('focus', function () {
      var q = gestorBuscar.value.trim();
      if (q.length >= 2) {
        buscarGestores(q, gestorIdInput ? gestorIdInput.value : 0).then(function (res) {
          if (res.ok) renderGestorSugerencias(res.data || []);
        }).catch(function () {});
      }
    });
  }
  var btnGestorQuitar = document.getElementById('gp-gestor-quitar');
  if (btnGestorQuitar) {
    btnGestorQuitar.addEventListener('click', function () { setGestor(0, ''); });
  }
  if (codigoCopiarBtn && codigoInput) {
    codigoCopiarBtn.addEventListener('click', function () {
      var val = (codigoInput.value || '').trim();
      if (!val) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(val).then(function () {
          msg('Código copiado', true);
        }).catch(function () {
          window.prompt('Copia el código:', val);
        });
      } else {
        window.prompt('Copia el código:', val);
      }
    });
  }
  if (codigoRegenerarBtn) {
    codigoRegenerarBtn.addEventListener('click', function () {
      var id = getId();
      if (id <= 0) return;
      if (!confirm('¿Regenerar el código de asociación? El código anterior dejará de funcionar.')) return;
      var fd = new FormData();
      fd.append('action', 'regenerar_codigo');
      fd.append('id_punto', String(id));
      fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
        msg(x.msg || x.error || 'Listo', !!x.ok);
        if (x.ok && x.codigo_asociacion) {
          setCodigoAsociacion(x.codigo_asociacion, id);
        }
      }).catch(function (err) {
        msg(err.message || 'Error al regenerar', false);
      });
    });
  }
  document.addEventListener('click', function (e) {
    if (!gestorSugerencias || gestorSugerencias.hidden) return;
    if (e.target === gestorBuscar || gestorSugerencias.contains(e.target)) return;
    gestorSugerencias.hidden = true;
  });

  bindTableActions();
  initInvitacionModal();

  var gpVideoAddBtn = document.getElementById('gp-video-add-btn');
  var gpVideoUrlInput = document.getElementById('gp-video-url');
  if (gpVideoAddBtn) {
    gpVideoAddBtn.addEventListener('click', agregarVideo);
  }
  if (gpVideoUrlInput) {
    gpVideoUrlInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        agregarVideo();
      }
    });
  }

  cargarListado();
})();
