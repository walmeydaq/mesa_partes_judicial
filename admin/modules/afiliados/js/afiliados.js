(function () {

  'use strict';



  var page = 1;
  var perPage = 15;
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var pageEstado = 1;
  var perPageEstado = 15;
  var pageBi = 1;
  var perPageBi = 15;
  var afTab = 'cuentas';
  var afFormFrom = 'cuentas';
  var afEstadoSort = { col: 'fecha_fin', dir: 'ASC' };
  var afBiSort = { col: 'fecha_registro', dir: 'DESC' };
  var facturarCtx = null;

  var api = 'models/afiliados_model.php';

  var apiUbicacion = '../asociados/models/asociados_model.php';

  var apiPlanes = '../directorio_planes/models/planes_model.php';

  var LOGO_BASE = '../../../';

  var CHINCHA_COORDS = { lat: -13.4172, lng: -76.1321 };

  var map = null;
  var geocoder = null;
  var mapInteracted = false;
  var ubicacionSeleccionada = false;
  var horariosCache = {};
  var planesCache = {};
  var slugCheckTimer = null;
  var slugDisponible = true;
  var afSort = { col: 'id_afiliado', dir: 'DESC' };

  function slugifyAfiliado(texto) {
    return String(texto || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function setAfSlugStatus(msg, type) {
    var el = document.getElementById('af-slug-status');
    if (!el) return;
    if (!msg) {
      el.hidden = true;
      el.textContent = '';
      return;
    }
    el.hidden = false;
    el.textContent = msg;
    el.style.color = type === 'error' ? '#b91c1c' : (type === 'ok' ? '#065f46' : '#6b7280');
  }

  function verificarSlugAfiliado() {
    var slugInput = document.getElementById('af-slug');
    var idInput = document.getElementById('af-id');
    if (!slugInput) {
      slugDisponible = true;
      return Promise.resolve(true);
    }

    var slugRaw = String(slugInput.value || '').trim();
    if (slugRaw === '') {
      setAfSlugStatus('', '');
      slugDisponible = true;
      return Promise.resolve(true);
    }

    var slug = slugifyAfiliado(slugRaw);
    slugInput.value = slug;
    if (!slug) {
      setAfSlugStatus('Slug inválido', 'error');
      slugDisponible = false;
      return Promise.resolve(false);
    }

    var idAf = idInput ? String(idInput.value || '').trim() : '';
    var qs = new URLSearchParams({
      action: 'check_slug',
      slug: slug,
    });
    if (idAf) qs.set('id_afiliado', idAf);

    return fetchJSON(api + '?' + qs.toString())
      .then(function (data) {
        if (data.slug) slugInput.value = data.slug;
        if (data.disponible) {
          setAfSlugStatus(data.msg || 'Slug disponible', 'ok');
          slugDisponible = true;
          return true;
        }
        setAfSlugStatus(data.msg || 'El slug ya está en uso', 'error');
        slugDisponible = false;
        return false;
      })
      .catch(function () {
        slugDisponible = true;
        return true;
      });
  }

  function getPlanFeatures(planId) {
    var p = planesCache[String(planId)];
    return p && p.caracteristicas ? p.caracteristicas : null;
  }

  function applyBiFormMode(isBi) {
    var hint = document.getElementById('af-form-bi-hint');
    if (hint) hint.hidden = !isBi;
    togglePlanSection(document.getElementById('af-grupo-plan'), !isBi);
    togglePlanSection(document.getElementById('af-grupo-usuario'), !isBi);
    togglePlanSection(document.getElementById('af-seccion-visibilidad'), !isBi);
    togglePlanSection(document.getElementById('af-grupo-url-fuente'), !!isBi);
    if (isBi) {
      togglePlanSection(document.getElementById('af-seccion-contacto'), true);
      togglePlanSection(document.getElementById('af-grupo-telefonos'), true);
      togglePlanSection(document.getElementById('af-grupo-correo-web'), true);
      togglePlanSection(document.getElementById('af-grupo-correo'), true);
      togglePlanSection(document.getElementById('af-grupo-web'), true);
      togglePlanSection(document.getElementById('af-seccion-perfil'), true);
      togglePlanSection(document.getElementById('af-grupo-etiquetas'), true);
      togglePlanSection(document.getElementById('af-seccion-horarios'), false);
      togglePlanSection(document.getElementById('af-seccion-galeria'), false);
      togglePlanSection(document.getElementById('af-seccion-catalogo'), false);
      togglePlanSection(document.getElementById('af-grupo-portada'), false);
      togglePlanSection(document.getElementById('af-grupo-mapa'), false);
      togglePlanSection(document.getElementById('af-seccion-ubicacion'), false);
    }
  }

  function togglePlanSection(el, visible) {
    if (!el) return;
    if (visible) {
      el.removeAttribute('hidden');
      el.style.display = '';
    } else {
      el.setAttribute('hidden', '');
      el.style.display = 'none';
    }
  }

  function applyPlanFeaturesToForm() {
    var planSel = document.getElementById('af-plan');
    if (!planSel) return;
    var planId = planSel.value || '1';
    var planRow = planesCache[String(planId)] || {};
    var feats = getPlanFeatures(planId) || {
      logotipo: true,
      portada: false,
      mapa: false,
      galeria: false,
      horarios: false,
      perfil: true,
      ubicacion: false,
      datos_principales: true,
      whatsapp_celular: true,
      datos_contacto: true,
      rubro: true,
      perfil_publico: false,
      catalogo: false
    };
    togglePlanSection(document.getElementById('af-seccion-contacto'), true);
    togglePlanSection(document.getElementById('af-grupo-telefonos'), !!feats.whatsapp_celular);
    togglePlanSection(document.getElementById('af-grupo-correo-web'), true);
    togglePlanSection(document.getElementById('af-grupo-correo'), true);
    togglePlanSection(document.getElementById('af-grupo-web'), true);
    togglePlanSection(document.getElementById('af-grupo-datos-contacto'), !!feats.datos_contacto);
    togglePlanSection(document.getElementById('af-seccion-ubicacion'), !!feats.ubicacion);
    togglePlanSection(document.getElementById('af-seccion-perfil'), !!feats.perfil);
    togglePlanSection(document.getElementById('af-seccion-horarios'), !!feats.horarios);
    togglePlanSection(document.getElementById('af-seccion-galeria'), !!feats.galeria);
    togglePlanSection(document.getElementById('af-seccion-catalogo'), !!feats.catalogo);
    togglePlanSection(document.getElementById('af-grupo-logotipo'), !!feats.logotipo);
    togglePlanSection(document.getElementById('af-grupo-portada'), !!feats.portada);
    togglePlanSection(document.getElementById('af-grupo-mapa'), !!(feats.mapa || feats.ubicacion));
    togglePlanSection(document.getElementById('af-grupo-ruc'), !!feats.datos_principales);
    togglePlanSection(document.getElementById('af-grupo-razon'), !!feats.datos_principales);
    togglePlanSection(document.getElementById('af-grupo-rubro'), true);
    togglePlanSection(document.getElementById('af-grupo-etiquetas'), true);
    var rubroSel = document.getElementById('af-rubro');
    if (rubroSel) {
      rubroSel.required = true;
    }
    togglePlanSection(
      document.getElementById('af-seccion-imagenes'),
      !!(feats.logotipo || feats.portada || feats.mapa || feats.ubicacion)
    );
    if (afFormFrom === 'busqueda') {
      applyBiFormMode(true);
    }
    var galHint = document.getElementById('af-galeria-hint');
    if (galHint) {
      var maxF = parseInt(planRow.max_fotos, 10) || 3;
      galHint.textContent = feats.galeria
        ? 'Guarda el afiliado primero para subir fotos (WebP, máx. 5 MB c/u). Límite del plan: ' + maxF + ' fotos.'
        : 'La galería no está incluida en el plan seleccionado.';
    }
  }



  function csrfToken() {

    if (window.ADMIN_CSRF) return String(window.ADMIN_CSRF);

    var meta = document.querySelector('meta[name="csrf-token"]');

    return meta ? String(meta.getAttribute('content') || '') : '';

  }



  function appendCsrf(fd) {

    var token = csrfToken();

    if (token && !fd.has('csrf_token')) {

      fd.append('csrf_token', token);

    }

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

        try {

          return JSON.parse(text);

        } catch (err) {

          console.error('Respuesta inválida:', text);

          throw new Error('Respuesta inválida del servidor');

        }

      });

    });

  }



  function msg(text, ok) {

    var el = document.getElementById('af-msg');

    if (!el) return;

    el.style.display = 'block';

    el.textContent = text;

    el.className = 'admin-message ' + (ok ? 'success' : 'error');

    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

  }



  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s ?? '');
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function setupGoogleMap() {
    if (map) return true;
    var mapElement = document.getElementById('map-af');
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
    geocoder = new google.maps.Geocoder();

    google.maps.event.addListener(map, 'dragstart', function () {
      mapInteracted = true;
    });
    google.maps.event.addListener(map, 'zoom_changed', function () {
      mapInteracted = true;
    });
    google.maps.event.addListener(map, 'idle', onMapIdle);
    return true;
  }

  function getMapCenterCoords() {
    if (!map) return null;
    var c = map.getCenter();
    if (!c) return null;
    return { lat: c.lat(), lng: c.lng() };
  }

  function setLatLng(lat, lng, geocode) {
    var la = Number(lat);
    var ln = Number(lng);
    document.getElementById('af-lat').value = String(la);
    document.getElementById('af-lng').value = String(ln);
    ubicacionSeleccionada = true;
    if (geocode !== false) reverseGeocode(la, ln);
  }

  function reverseGeocode(lat, lng) {
    if (!window.google || !window.google.maps) return;
    if (!geocoder) geocoder = new google.maps.Geocoder();
    geocoder.geocode({ location: { lat: Number(lat), lng: Number(lng) } }, function (results, status) {
      if (status !== 'OK' || !results || !results.length) return;
      var addr = results[0].formatted_address || '';
      var input = document.getElementById('af-dir');
      if (addr && input) input.value = addr;
    });
  }

  function onMapIdle() {
    if (!map || !mapInteracted) return;
    var c = getMapCenterCoords();
    if (!c) return;
    setLatLng(c.lat, c.lng, true);
  }

  function syncCoordsFromMapCenter() {
    var c = getMapCenterCoords();
    if (!c) return false;
    document.getElementById('af-lat').value = String(c.lat);
    document.getElementById('af-lng').value = String(c.lng);
    return c.lat !== 0 && c.lng !== 0;
  }

  function centerMapAt(lat, lng, zoom, geocode) {
    if (!map) return;
    var p = { lat: Number(lat), lng: Number(lng) };
    map.setCenter(p);
    if (zoom) map.setZoom(zoom);
    setLatLng(p.lat, p.lng, geocode);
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
        centerMapAt(la, ln, 16, false);
        ubicacionSeleccionada = true;
        return;
      }

      map.setCenter(CHINCHA_COORDS);
      map.setZoom(15);
      mapInteracted = false;
      ubicacionSeleccionada = false;
      document.getElementById('af-lat').value = '';
      document.getElementById('af-lng').value = '';
    }, 250);
  }



  var mapLoadPromise = new Promise(function (resolve) {
    if (window.google && window.google.maps) {
      resolve();
      return;
    }
    var previo = typeof window.initMapAf === 'function' ? window.initMapAf : null;
    window.initMapAf = function () {
      try { if (previo) previo(); } catch (e) { /* noop */ }
      resolve();
    };
    setTimeout(function () {
      if (!window.google || !window.google.maps) {
        console.warn('[afiliados] Google Maps no cargó en 6s, continuando sin mapa');
      }
      resolve();
    }, 6000);
  });



  function setMediaTilePreview(wrapperId, path) {
    var container = document.getElementById(wrapperId);
    if (container && window.AdminMediaTile) {
      AdminMediaTile.update(container, path || '', { urlPrefix: LOGO_BASE });
    }
  }

  function clearMediaTile(wrapperId) {
    var container = document.getElementById(wrapperId);
    if (container && window.AdminMediaTile) {
      AdminMediaTile.clear(container);
    }
  }

  function bindMediaTiles() {
    var EXT_OK = ['jpg', 'jpeg', 'png', 'webp'];
    var MIME_OK = ['image/jpeg', 'image/png', 'image/webp'];

    function validateFile(file) {
      var ext = (file.name.split('.').pop() || '').toLowerCase();
      var mimeOk = !file.type || MIME_OK.indexOf(file.type) >= 0;
      if (EXT_OK.indexOf(ext) < 0 || !mimeOk) {
        alert('Formato no permitido. Usa JPG, PNG o WEBP.');
        return false;
      }
      if (file.size > 5 * 1024 * 1024) {
        alert('La imagen no puede superar 5 MB.');
        return false;
      }
      return true;
    }

    function bindTile(wrapperId, onClearExtra) {
      var container = document.getElementById(wrapperId);
      if (!container || !window.AdminMediaTile) return;
      AdminMediaTile.bind(container, {
        onChange: function (file, input) {
          if (!validateFile(file)) {
            input.value = '';
            AdminMediaTile.clear(container);
          }
        },
        onClear: function () {
          if (typeof onClearExtra === 'function') onClearExtra();
        }
      });
    }

    bindTile('af-logo-media', function () {
      document.getElementById('af-logo-act').value = '';
    });
    bindTile('af-port-media', function () {
      document.getElementById('af-port-act').value = '';
    });

    if (window.AdminMediaTile) {
      AdminMediaTile.wireGaleriaAdd('af-galeria-add', 'af-galeria-files');
    }
  }

  function getAfiliadoId() {
    return parseInt(document.getElementById('af-id').value, 10) || 0;
  }

  function toggleExtrasSections(idAf) {
    var hasId = idAf > 0;
    var horHint = document.getElementById('af-horarios-hint');
    var horPanel = document.getElementById('af-horarios-panel');
    var galHint = document.getElementById('af-galeria-hint');
    var galPanel = document.getElementById('af-galeria-panel');
    var catHint = document.getElementById('af-catalogo-hint');
    var catPanel = document.getElementById('af-catalogo-panel');
    if (horHint) horHint.hidden = hasId;
    if (horPanel) horPanel.hidden = !hasId;
    if (galHint) galHint.hidden = hasId;
    if (galPanel) galPanel.hidden = !hasId;
    if (catHint) catHint.hidden = hasId;
    if (catPanel) catPanel.hidden = !hasId;
  }

  function setupCatalogoPanel(a) {
    var idAf = parseInt(a.id_afiliado, 10) || 0;
    var chk = document.getElementById('af-catalogo-activo');
    var link = document.getElementById('af-catalogo-gestionar');
    if (!chk || !link) return;
    chk.checked = parseInt(a.catalogo_activo, 10) === 1;
    link.href = '/admin/catalogo_afiliados/catalogo_afiliado_detalle?id=' + idAf;
    link.hidden = idAf <= 0;
  }

  function saveCatalogoToggle() {
    var idAf = getAfiliadoId();
    if (idAf <= 0) return Promise.resolve();
    var chk = document.getElementById('af-catalogo-activo');
    if (!chk) return Promise.resolve();
    var fd = new FormData();
    fd.append('action', 'catalogo_toggle');
    fd.append('id_afiliado', String(idAf));
    if (chk.checked) fd.append('catalogo_activo', '1');
    return fetchJSON(api, { method: 'POST', body: fd });
  }

  function showHorarioForm() {
    var form = document.getElementById('af-horarios-form');
    var addBtn = document.getElementById('btn-af-hor-add');
    if (form) form.hidden = false;
    if (addBtn) addBtn.hidden = true;
  }

  function hideHorarioForm() {
    var form = document.getElementById('af-horarios-form');
    var addBtn = document.getElementById('btn-af-hor-add');
    if (form) form.hidden = true;
    if (addBtn) addBtn.hidden = false;
    resetHorarioFormFields();
  }

  function resetHorarioFormFields() {
    document.getElementById('af-hor-id').value = '';
    document.getElementById('af-hor-dia').value = 'Lunes';
    document.getElementById('af-hor-inicio').value = '';
    document.getElementById('af-hor-fin').value = '';
    document.getElementById('af-hor-estado').value = 'activo';
  }

  function resetHorarioForm() {
    hideHorarioForm();
  }

  function renderHorariosTable(rows) {
    var tb = document.querySelector('#tabla-af-horarios tbody');
    if (!tb) return;
    horariosCache = {};
    if (!rows || !rows.length) {
      tb.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#64748b;">Sin horarios programados.</td></tr>';
      return;
    }
    tb.innerHTML = rows.map(function (h) {
      horariosCache[h.id_horario] = h;
      var ini = String(h.hora_inicio || '').substring(0, 5);
      var fin = String(h.hora_fin || '').substring(0, 5);
      var estClass = h.estado === 'activo' ? 'af-badge-estado--activo' : 'af-badge-estado--inactivo';
      return (
        '<tr>' +
          '<td>' + esc(h.dia_semana) + '</td>' +
          '<td><i class="far fa-clock" aria-hidden="true"></i> ' + esc(ini) + ' - ' + esc(fin) + '</td>' +
          '<td><span class="af-badge-rec ' + estClass + '" style="padding:2px 8px;border-radius:4px;font-size:0.72rem;font-weight:600;">' + esc(String(h.estado || '').toUpperCase()) + '</span></td>' +
          '<td class="admin-table__actions">' +
            '<button type="button" class="btn small secondary btn-hor-edit" data-id="' + esc(h.id_horario) + '" title="Editar"><i class="fas fa-edit"></i></button>' +
            '<button type="button" class="btn small danger btn-hor-del" data-id="' + esc(h.id_horario) + '" title="Eliminar"><i class="fas fa-trash"></i></button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function loadHorarios(idAf) {
    if (!idAf) {
      renderHorariosTable([]);
      return Promise.resolve();
    }
    return fetchJSON(api + '?action=horarios_listar&id_afiliado=' + encodeURIComponent(idAf))
      .then(function (d) {
        if (!d.ok) throw new Error(d.msg || 'No se pudieron cargar horarios');
        renderHorariosTable(d.data || []);
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar horarios', false);
      });
  }

  function saveHorario() {
    var idAf = getAfiliadoId();
    if (!idAf) {
      msg('Guarda el afiliado antes de programar horarios.', false);
      return;
    }
    var inicio = document.getElementById('af-hor-inicio').value;
    var fin = document.getElementById('af-hor-fin').value;
    if (!inicio || !fin) {
      msg('Completa hora de inicio y fin.', false);
      return;
    }
    if (inicio >= fin) {
      msg('La hora de inicio debe ser menor que la hora de fin.', false);
      return;
    }
    var fd = new FormData();
    fd.append('action', 'horario_guardar');
    fd.append('id_afiliado', String(idAf));
    fd.append('id_horario', document.getElementById('af-hor-id').value || '0');
    fd.append('dia_semana', document.getElementById('af-hor-dia').value);
    fd.append('hora_inicio', inicio);
    fd.append('hora_fin', fin);
    fd.append('estado', document.getElementById('af-hor-estado').value);
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Horario guardado' : 'No se pudo guardar'), !!d.ok);
        if (d.ok) {
          hideHorarioForm();
          loadHorarios(idAf);
        }
      })
      .catch(function (err) {
        msg(err.message || 'Error al guardar horario', false);
      });
  }

  function editHorario(idHor) {
    var h = horariosCache[idHor];
    if (!h) return;
    document.getElementById('af-hor-id').value = h.id_horario;
    document.getElementById('af-hor-dia').value = h.dia_semana;
    document.getElementById('af-hor-inicio').value = String(h.hora_inicio || '').substring(0, 5);
    document.getElementById('af-hor-fin').value = String(h.hora_fin || '').substring(0, 5);
    document.getElementById('af-hor-estado').value = h.estado || 'activo';
    showHorarioForm();
    document.getElementById('af-seccion-horarios').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function deleteHorario(idHor) {
    var idAf = getAfiliadoId();
    if (!idAf || !window.confirm('¿Eliminar este horario?')) return;
    var fd = new FormData();
    fd.append('action', 'horario_eliminar');
    fd.append('id_afiliado', String(idAf));
    fd.append('id_horario', String(idHor));
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Horario eliminado' : 'No se pudo eliminar'), !!d.ok);
        if (d.ok) {
          hideHorarioForm();
          loadHorarios(idAf);
        }
      })
      .catch(function (err) {
        msg(err.message || 'Error al eliminar horario', false);
      });
  }

  function renderGaleriaGrid(items) {
    var grid = document.getElementById('af-galeria-grid');
    if (!grid) return;
    grid.innerHTML = '';
    if (!items || !items.length) {
      return;
    }
    grid.innerHTML = items.map(function (item) {
      var url = LOGO_BASE + String(item.url_imagen || '').replace(/\\/g, '/');
      return '<div class="admin-galeria__thumb" data-id-galeria="' + item.id_galeria + '">' +
        '<img src="' + esc(url) + '" alt="">' +
        '<button type="button" class="admin-media-clear" data-id="' + item.id_galeria + '" aria-label="Eliminar" title="Quitar">&times;</button>' +
        '</div>';
    }).join('');
    grid.querySelectorAll('.admin-media-clear').forEach(function (btn) {
      btn.addEventListener('click', function () {
        deleteGaleriaItem(parseInt(btn.getAttribute('data-id'), 10));
      });
    });
  }

  function loadGaleria(idAf) {
    if (!idAf) {
      renderGaleriaGrid([]);
      return Promise.resolve();
    }
    return fetchJSON(api + '?action=galeria_listar&id_afiliado=' + encodeURIComponent(idAf))
      .then(function (d) {
        if (!d.ok) throw new Error(d.msg || 'No se pudo cargar la galería');
        renderGaleriaGrid(d.data || []);
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar galería', false);
      });
  }

  function uploadGaleriaFiles(files) {
    var idAf = getAfiliadoId();
    if (!idAf) {
      msg('Guarda el afiliado antes de subir fotos.', false);
      return;
    }
    if (!files || !files.length) return;
    var fd = new FormData();
    fd.append('action', 'galeria_subir');
    fd.append('id_afiliado', String(idAf));
    Array.prototype.forEach.call(files, function (f) {
      fd.append('galeria[]', f);
    });
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Fotos subidas' : 'No se pudieron subir'), !!d.ok);
        if (d.ok) {
          document.getElementById('af-galeria-files').value = '';
          loadGaleria(idAf);
        }
      })
      .catch(function (err) {
        msg(err.message || 'Error al subir fotos', false);
      });
  }

  function deleteGaleriaItem(idGal) {
    var idAf = getAfiliadoId();
    if (!idAf || !window.confirm('¿Eliminar esta foto de la galería?')) return;
    var fd = new FormData();
    fd.append('action', 'galeria_eliminar');
    fd.append('id_afiliado', String(idAf));
    fd.append('id_galeria', String(idGal));
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Foto eliminada' : 'No se pudo eliminar'), !!d.ok);
        if (d.ok) loadGaleria(idAf);
      })
      .catch(function (err) {
        msg(err.message || 'Error al eliminar foto', false);
      });
  }

  function bindHorariosGaleriaEvents() {
    document.getElementById('btn-af-hor-add').addEventListener('click', function () {
      resetHorarioFormFields();
      showHorarioForm();
      document.getElementById('af-hor-dia').focus();
    });
    document.getElementById('btn-af-hor-guardar').addEventListener('click', saveHorario);
    document.getElementById('btn-af-hor-quitar').addEventListener('click', hideHorarioForm);
    document.querySelector('#tabla-af-horarios tbody').addEventListener('click', function (e) {
      var editBtn = e.target.closest('.btn-hor-edit');
      if (editBtn) {
        editHorario(parseInt(editBtn.dataset.id, 10));
        return;
      }
      var delBtn = e.target.closest('.btn-hor-del');
      if (delBtn) deleteHorario(parseInt(delBtn.dataset.id, 10));
    });
    document.getElementById('af-galeria-files').addEventListener('change', function () {
      uploadGaleriaFiles(this.files);
    });
  }

  function refreshExtras(idAf) {
    toggleExtrasSections(idAf);
    resetHorarioForm();
    loadHorarios(idAf);
    loadGaleria(idAf);
  }

  function renderRow(row) {

    var id = row.id_afiliado;

    var rec = parseInt(row.recomendado, 10) === 1;

    var recBadge = rec

      ? '<span class="af-badge-rec af-badge-rec--yes">Sí</span>'

      : '<span class="af-badge-rec af-badge-rec--no">No</span>';

    var logoHtml = row.logotipo

      ? '<img src="' + esc(LOGO_BASE + row.logotipo) + '" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid #e5e7eb;" onerror="this.style.display=\'none\'">'

      : '<span style="display:inline-block;width:40px;height:40px;border-radius:6px;background:#f1f5f9;color:#94a3b8;text-align:center;line-height:40px;">—</span>';

    var estadoStyle = row.estado === 'activo'

      ? 'background:#d1fae5;color:#065f46;'

      : row.estado === 'pendiente'

        ? 'background:#fef3c7;color:#92400e;'

        : 'background:#fee2e2;color:#991b1b;';



    return (

      '<tr data-id-afiliado="' + esc(id) + '">' +

        '<td>' + logoHtml + '</td>' +

        '<td>' + esc(id) + '</td>' +

        '<td><strong>' + esc(row.nombre_comercial) + '</strong>' +

          (row.razon_social ? '<br><small style="color:#64748b;">' + esc(row.razon_social) + '</small>' : '') +

          (row.usuario_nombre ? '<br><small style="color:#0d9488;" title="Usuario vinculado"><i class="fas fa-user" aria-hidden="true"></i> ' + esc(row.usuario_nombre) + '</small>' : '') +

          '</td>' +

        '<td>' + esc(row.rubro_nombre || '—') + '</td>' +

        '<td>' + esc(row.plan_nombre || '—') + '</td>' +

        '<td>' + esc(String(row.visitas ?? 0)) + '</td>' +

        '<td><time datetime="' + esc(String(row.fecha_actualizacion || '')) + '">' + esc(row.fecha_actualizacion_fmt || '—') + '</time></td>' +

        '<td>' + recBadge + '</td>' +

        '<td><span class="badge" style="' + estadoStyle + 'padding:2px 8px;border-radius:4px;font-size:0.75rem;">' + esc(String(row.estado || '').toUpperCase()) + '</span></td>' +

        '<td class="admin-table__actions">' +

          '<button type="button" class="btn small secondary btn-edit" data-id="' + esc(id) + '" title="Editar" aria-label="Editar afiliado">' +

            '<i class="fas fa-edit" aria-hidden="true"></i>' +

          '</button>' +

          '<button type="button" class="btn small danger btn-delete" data-id="' + esc(id) + '" title="Eliminar" aria-label="Eliminar afiliado">' +

            '<i class="fas fa-trash" aria-hidden="true"></i>' +

          '</button>' +

        '</td>' +

      '</tr>'

    );

  }



  function showForm(show) {
    var listPanel = document.getElementById('panel-af-list');
    var formPanel = document.getElementById('panel-af-form');
    var biPanel = document.getElementById('panel-af-busqueda');
    var estadoPanel = document.getElementById('panel-af-estado');

    if (formPanel) formPanel.style.display = show ? 'block' : 'none';

    if (show) {
      if (afFormFrom === 'busqueda') {
        if (listPanel) listPanel.style.display = 'none';
        if (biPanel) biPanel.style.display = 'none';
        if (estadoPanel) estadoPanel.style.display = 'none';
      } else if (listPanel) {
        listPanel.style.display = 'block';
      }
      setTimeout(function () {
        if (formPanel) formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
      return;
    }

    applyBiFormMode(false);
    var volverBi = afFormFrom === 'busqueda';
    afFormFrom = 'cuentas';
    if (volverBi) {
      setAfTab('busqueda');
      return;
    }
    if (listPanel) {
      listPanel.style.display = 'block';
      listPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }



  function eliminarAfiliado(id) {

    var nombre = '';

    var tr = document.querySelector('#tabla-af tr[data-id-afiliado="' + id + '"]');

    if (tr) {

      var cells = tr.querySelectorAll('td');

      if (cells[2]) {

        var strong = cells[2].querySelector('strong');

        nombre = strong ? strong.textContent.trim() : '';

      }

    }

    var msgConfirm = nombre

      ? '¿Eliminar el afiliado "' + nombre + '"? Esta acción no se puede deshacer.'

      : '¿Eliminar este afiliado? Esta acción no se puede deshacer.';

    if (!window.confirm(msgConfirm)) return;



    var fd = new FormData();

    fd.append('action', 'eliminar');

    fd.append('id_afiliado', String(id));

    fetchJSON(api, { method: 'POST', body: fd })

      .then(function (d) {

        msg(d.msg || (d.ok ? 'Eliminado correctamente' : 'No se pudo eliminar'), !!d.ok);

        if (d.ok) {

          showForm(false);

          loadList();

        }

      })

      .catch(function (err) {

        msg(err.message || 'Error al eliminar', false);

      });

  }



  function bindTableActions() {

    var tb = document.querySelector('#tabla-af tbody');

    if (!tb || tb.dataset.actionsBound) return;

    tb.dataset.actionsBound = '1';

    tb.addEventListener('click', function (e) {

      var editBtn = e.target.closest('.btn-edit');

      if (editBtn) {

        openForm(parseInt(editBtn.dataset.id, 10));

        return;

      }

      var delBtn = e.target.closest('.btn-delete');

      if (delBtn) {

        eliminarAfiliado(parseInt(delBtn.dataset.id, 10));

      }

    });

  }



  function paintAfiliadosPagination(pag) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? page,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        loadList();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        loadList();
      },
    });
  }

  function loadList() {

    var q = document.getElementById('af-busqueda').value;

    var est = document.getElementById('af-estado').value;

    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';

    fetchJSON(api + '?action=listar&page=' + page + '&per_page=' + perPage + '&busqueda=' + encodeURIComponent(q) + '&estado=' + encodeURIComponent(est) + '&sort=' + encodeURIComponent(afSort.col) + '&dir=' + encodeURIComponent(afSort.dir))

      .then(function (d) {

        if (!d.ok) {

          msg(d.msg || 'No se pudo cargar el listado', false);

          return;

        }

        if (d.pagination) {
          perPage = d.pagination.per_page || perPage;
          page = d.pagination.page || page;
        }

        var tb = document.querySelector('#tabla-af tbody');

        var rows = d.data || [];

        tb.innerHTML = rows.length

          ? rows.map(renderRow).join('')

          : adminEmptyRow(10, 'fas fa-store', 'No hay afiliados registrados.');

        paintAfiliadosPagination(d.pagination);

      })

      .catch(function (err) {

        msg(err.message || 'Error al cargar afiliados', false);

      });

  }



  var afUsuarioBuscar = document.getElementById('af-usuario-buscar');
  var afUsuarioIdInput = document.getElementById('af-id-usuario');
  var afUsuarioLabel = document.getElementById('af-usuario-label');
  var afUsuarioSugerencias = document.getElementById('af-usuario-sugerencias');
  var afUsuarioSearchTimer = null;

  function setAfUsuario(id, label) {
    if (afUsuarioIdInput) afUsuarioIdInput.value = id ? String(id) : '';
    if (afUsuarioBuscar) afUsuarioBuscar.value = label || '';
    if (afUsuarioLabel) {
      afUsuarioLabel.textContent = id
        ? 'Usuario vinculado: ' + (label || ('Usuario #' + id))
        : 'Sin usuario vinculado.';
    }
    if (afUsuarioSugerencias) {
      afUsuarioSugerencias.innerHTML = '';
      afUsuarioSugerencias.hidden = true;
    }
  }

  function buscarAfUsuarios(q, incluirId) {
    var url = api + '?action=buscar_usuario&q=' + encodeURIComponent(q || '');
    if (incluirId) url += '&incluir=' + encodeURIComponent(incluirId);
    return fetchJSON(url);
  }

  function renderAfUsuarioSugerencias(rows) {
    if (!afUsuarioSugerencias) return;
    if (!rows || !rows.length) {
      afUsuarioSugerencias.innerHTML = '<li><span style="display:block;padding:8px 12px;color:#6b7280">Sin resultados</span></li>';
      afUsuarioSugerencias.hidden = false;
      return;
    }
    afUsuarioSugerencias.innerHTML = rows.map(function (u) {
      return '<li><button type="button" data-id="' + u.id_usuario + '" data-label="' + esc(u.label || u.email || '') + '">' +
        esc(u.label || u.email || ('Usuario #' + u.id_usuario)) + '</button></li>';
    }).join('');
    afUsuarioSugerencias.hidden = false;
    afUsuarioSugerencias.querySelectorAll('button[data-id]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setAfUsuario(parseInt(btn.getAttribute('data-id'), 10) || 0, btn.getAttribute('data-label') || '');
      });
    });
  }

  function desvincularAfUsuario() {
    setAfUsuario(0, '');
  }

  function loadRubros(selectId) {

    return fetchJSON(api + '?action=listar_rubros').then(function (d) {

      var s = document.getElementById('af-rubro');
      if (!s) return;

      var keep = selectId != null && selectId !== '' ? String(selectId) : String(s.value || '');

      s.innerHTML = '<option value="">— Seleccione —</option>';

      (d.items || []).forEach(function (i) {

        var o = document.createElement('option');

        o.value = i.id_rubro;

        o.textContent = i.nombre;

        s.appendChild(o);

      });

      if (keep) s.value = keep;

    }).catch(function () {});

  }

  function setRubroNuevoBox(open) {
    var box = document.getElementById('af-rubro-nuevo-box');
    var input = document.getElementById('af-rubro-nuevo-nombre');
    if (!box) return;
    box.hidden = !open;
    if (open && input) {
      input.value = '';
      setTimeout(function () { input.focus(); }, 30);
    }
  }

  function crearRubroRapido() {
    var input = document.getElementById('af-rubro-nuevo-nombre');
    var nombre = input ? String(input.value || '').trim() : '';
    if (!nombre) {
      msg('Escribe el nombre del rubro', false);
      if (input) input.focus();
      return;
    }
    var fd = new FormData();
    fd.append('action', 'crear_rubro_rapido');
    fd.append('nombre', nombre);
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo crear el rubro', false);
          return;
        }
        msg(d.msg || 'Rubro creado', true);
        setRubroNuevoBox(false);
        return loadRubros(d.id_rubro);
      })
      .catch(function (err) {
        msg(err.message || 'Error al crear el rubro', false);
      });
  }



  function loadPlanes() {

    return fetchJSON(apiPlanes + '?action=listar').then(function (d) {

      var s = document.getElementById('af-plan');

      s.innerHTML = '';

      var rows = d.data || [];

      if (!rows.length) {

        s.innerHTML = '<option value="1">Gratuito</option>';

        return;

      }

      rows.forEach(function (i) {
        planesCache[String(i.id_plan)] = i;
        var o = document.createElement('option');
        o.value = i.id_plan;
        o.textContent = i.nombre;
        s.appendChild(o);
      });
      applyPlanFeaturesToForm();

    }).catch(function () {

      var s = document.getElementById('af-plan');

      if (s && !s.options.length) {

        s.innerHTML = '<option value="1">Gratuito</option>';

      }

    });

  }



  function loadDepartamentos() {

    return fetchJSON(apiUbicacion + '?action=get_maestros').then(function (d) {

      if (!d.ok) return;

      var s = document.getElementById('af-departamento');

      s.innerHTML = '<option value="">Seleccione departamento...</option>';

      (d.departamentos || []).forEach(function (dep) {

        var o = document.createElement('option');

        o.value = dep.id_departamento;

        o.textContent = dep.nombre;

        s.appendChild(o);

      });

    }).catch(function () {});

  }



  function loadProvincias(idDep, selectedProv) {

    var s = document.getElementById('af-provincia');

    var d = document.getElementById('af-distrito');

    s.innerHTML = '<option value="">Seleccione provincia...</option>';

    d.innerHTML = '<option value="">Seleccione distrito...</option>';

    if (!idDep) return Promise.resolve();

    return fetchJSON(apiUbicacion + '?action=get_provincias&id_dep=' + encodeURIComponent(idDep)).then(function (res) {

      (res.data || []).forEach(function (p) {

        var o = document.createElement('option');

        o.value = p.id_provincia;

        o.textContent = p.nombre;

        s.appendChild(o);

      });

      if (selectedProv) s.value = String(selectedProv);

    });

  }



  function loadDistritos(idProv, selectedDist) {

    var s = document.getElementById('af-distrito');

    s.innerHTML = '<option value="">Seleccione distrito...</option>';

    if (!idProv) return Promise.resolve();

    return fetchJSON(apiUbicacion + '?action=get_distritos&id_prov=' + encodeURIComponent(idProv)).then(function (res) {

      (res.data || []).forEach(function (dist) {

        var o = document.createElement('option');

        o.value = dist.id_distrito;

        o.textContent = dist.nombre;

        s.appendChild(o);

      });

      if (selectedDist) s.value = String(selectedDist);

    });

  }



  function bindUbicacionCascade() {

    var dep = document.getElementById('af-departamento');

    var prov = document.getElementById('af-provincia');

    if (dep && !dep.dataset.bound) {

      dep.dataset.bound = '1';

      dep.addEventListener('change', function () {

        loadProvincias(dep.value, null);

      });

    }

    if (prov && !prov.dataset.bound) {

      prov.dataset.bound = '1';

      prov.addEventListener('change', function () {

        loadDistritos(prov.value, null);

      });

    }

  }



  function bindImagePreviews() {
    bindMediaTiles();
  }



  function resetForm() {

    document.getElementById('form-af').reset();

    document.getElementById('af-id').value = '';

    document.getElementById('af-logo-act').value = '';

    document.getElementById('af-port-act').value = '';

    document.getElementById('af-provincia').innerHTML = '<option value="">Seleccione provincia...</option>';

    document.getElementById('af-distrito').innerHTML = '<option value="">Seleccione distrito...</option>';

    clearMediaTile('af-logo-media');
    clearMediaTile('af-port-media');
    mapInteracted = false;
    ubicacionSeleccionada = false;
    document.getElementById('af-lat').value = '';
    document.getElementById('af-lng').value = '';
    setAfSlugStatus('', '');
    slugDisponible = true;
    refreshExtras(0);
    setAfUsuario(0, '');
    var urlFuente = document.getElementById('af-url-fuente');
    if (urlFuente) urlFuente.value = '';
    applyBiFormMode(false);
    setRubroNuevoBox(false);
  }



  function fillForm(a) {

    document.getElementById('af-id').value = a.id_afiliado;

    document.getElementById('af-comercial').value = a.nombre_comercial || '';

    document.getElementById('af-slug').value = a.slug || '';
    setAfSlugStatus('', '');
    slugDisponible = true;

    document.getElementById('af-estado-f').value = a.estado || 'pendiente';

    document.getElementById('af-razon').value = a.razon_social || '';

    document.getElementById('af-ruc').value = a.ruc || '';

    document.getElementById('af-rubro').value = a.id_rubro || '';

    document.getElementById('af-plan').value = a.id_plan || '1';
    applyPlanFeaturesToForm();

    document.getElementById('af-wa').value = a.whatsapp || '';
    document.getElementById('af-celular').value = a.celular || '';

    document.getElementById('af-correo').value = a.correo || '';

    document.getElementById('af-web').value = a.enlace_externo || '';
    document.getElementById('af-facebook').value = a.facebook || '';
    document.getElementById('af-instagram').value = a.instagram || '';
    document.getElementById('af-tiktok').value = a.tiktok || '';
    document.getElementById('af-youtube').value = a.youtube || '';
    document.getElementById('af-linkedin').value = a.linkedin || '';

    var urlFuente = document.getElementById('af-url-fuente');
    if (urlFuente) urlFuente.value = a.url_fuente || '';

    document.getElementById('af-dir').value = a.direccion || '';

    document.getElementById('af-detalle').value = a.detalle || '';

    document.getElementById('af-etiquetas').value = a.etiquetas || '';

    document.getElementById('af-logo-act').value = a.logotipo || '';

    document.getElementById('af-port-act').value = a.imagen_portada || '';

    document.getElementById('af-recomendado').value = String(a.recomendado != null ? a.recomendado : (a.destacado || 0));

    document.getElementById('af-verificado').value = String(a.verificado || 0);

    var idUsu = a.id_usuario ? parseInt(a.id_usuario, 10) : 0;
    setAfUsuario(idUsu, a.usuario_label || '');
    if (idUsu > 0 && !a.usuario_label) {
      buscarAfUsuarios('', idUsu).then(function (res) {
        var match = (res.data || []).find(function (u) { return Number(u.id_usuario) === idUsu; });
        if (match) setAfUsuario(idUsu, match.label || '');
      }).catch(function () {});
    }

    var chain = Promise.resolve();

    setupCatalogoPanel(a);

    if (a.logotipo) {
      setMediaTilePreview('af-logo-media', a.logotipo);
    } else {
      clearMediaTile('af-logo-media');
    }

    if (a.imagen_portada) {
      setMediaTilePreview('af-port-media', a.imagen_portada);
    } else {
      clearMediaTile('af-port-media');
    }



    if (a.id_departamento) {

      document.getElementById('af-departamento').value = String(a.id_departamento);

      chain = chain.then(function () {

        return loadProvincias(a.id_departamento, a.id_provincia || null);

      });

    }

    if (a.id_provincia) {

      chain = chain.then(function () {

        return loadDistritos(a.id_provincia, a.id_distrito || null);

      });

    } else if (a.id_distrito && !a.id_provincia) {

      document.getElementById('af-distrito').innerHTML = '<option value="' + esc(a.id_distrito) + '">Distrito #' + esc(a.id_distrito) + '</option>';

      document.getElementById('af-distrito').value = String(a.id_distrito);

    }

    return chain;

  }



  function openForm(id) {
    afFormFrom = 'cuentas';
    applyBiFormMode(false);
    document.getElementById('af-form-title').textContent = id ? 'Editar afiliado' : 'Nuevo afiliado';
    showForm(true);

    mapLoadPromise.then(function () {
      if (!id) {
        resetForm();
        applyPlanFeaturesToForm();
        scheduleMapInit(0, 0);
        return;
      }

      fetchJSON(api + '?action=obtener&id=' + id).then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar el afiliado', false);
          showForm(false);
          return;
        }
        fillForm(d.data);
        scheduleMapInit(d.data.latitud || 0, d.data.longitud || 0);
        refreshExtras(parseInt(d.data.id_afiliado, 10));
      }).catch(function (err) {
        msg(err.message || 'Error al cargar afiliado', false);
        showForm(false);
      });
    });
  }

  function openFormBi(id) {
    id = parseInt(id, 10) || 0;
    if (id <= 0) return;
    afFormFrom = 'busqueda';
    document.getElementById('af-form-title').textContent = 'Completar datos — Búsqueda Internet';
    showForm(true);

    mapLoadPromise.then(function () {
      fetchJSON(api + '?action=obtener&id=' + id).then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar el registro', false);
          showForm(false);
          return;
        }
        if (String(d.data.origen_listado || '') !== 'busqueda_internet') {
          msg('Este registro no es de Búsqueda Internet', false);
          showForm(false);
          return;
        }
        fillForm(d.data);
        applyBiFormMode(true);
        scheduleMapInit(0, 0);
        refreshExtras(0);
      }).catch(function (err) {
        msg(err.message || 'Error al cargar el registro', false);
        showForm(false);
      });
    });
  }



  document.getElementById('btn-nuevo-af').addEventListener('click', function () { openForm(0); });

  document.getElementById('btn-af-rubro-nuevo')?.addEventListener('click', function () {
    var box = document.getElementById('af-rubro-nuevo-box');
    setRubroNuevoBox(!(box && !box.hidden));
  });
  document.getElementById('btn-af-rubro-nuevo-guardar')?.addEventListener('click', crearRubroRapido);
  document.getElementById('btn-af-rubro-nuevo-cancelar')?.addEventListener('click', function () {
    setRubroNuevoBox(false);
  });
  document.getElementById('af-rubro-nuevo-nombre')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      crearRubroRapido();
    }
    if (e.key === 'Escape') {
      e.preventDefault();
      setRubroNuevoBox(false);
    }
  });

  document.getElementById('btn-cancel-af').addEventListener('click', function () {

    showForm(false);

  });

  document.getElementById('btn-buscar-af').addEventListener('click', function () { page = 1; loadList(); });

  var planSel = document.getElementById('af-plan');
  if (planSel) {
    planSel.addEventListener('change', applyPlanFeaturesToForm);
  }

  document.getElementById('form-af').addEventListener('submit', function (e) {
    e.preventDefault();
    syncCoordsFromMapCenter();

    verificarSlugAfiliado().then(function (slugOk) {
      if (!slugOk) {
        msg('El slug ya está en uso o no es válido. Elija otro slug.', false);
        return;
      }

      var fromBi = afFormFrom === 'busqueda';
      var fd = new FormData(document.getElementById('form-af'));
      fd.append('action', fromBi ? 'guardar_busqueda_internet' : 'guardar');
      if (fromBi) {
        fd.set('id_usuario', '');
        fd.set('recomendado', '0');
        fd.set('verificado', '0');
      }

      if (!fd.get('id_plan')) {
        fd.set('id_plan', '1');
      }

      fetchJSON(api, { method: 'POST', body: fd })
        .then(function (d) {
          msg(d.msg || (d.ok ? 'Guardado correctamente' : 'No se pudo guardar'), !!d.ok);
          if (d.ok) {
            showForm(false);
            if (!fromBi) {
              loadList();
            }
          }
        })
        .catch(function (err) {
          msg(err.message || 'Error al guardar', false);
        });
    });
  });

  var afSlugInput = document.getElementById('af-slug');
  if (afSlugInput) {
    afSlugInput.addEventListener('input', function () {
      clearTimeout(slugCheckTimer);
      slugCheckTimer = setTimeout(verificarSlugAfiliado, 350);
    });
    afSlugInput.addEventListener('blur', verificarSlugAfiliado);
  }

  var btnAfUsuarioQuitar = document.getElementById('btn-af-usuario-quitar');
  if (btnAfUsuarioQuitar) {
    btnAfUsuarioQuitar.addEventListener('click', desvincularAfUsuario);
  }

  if (afUsuarioBuscar) {
    afUsuarioBuscar.addEventListener('input', function () {
      clearTimeout(afUsuarioSearchTimer);
      var q = afUsuarioBuscar.value.trim();
      if (q.length < 2) {
        if (afUsuarioSugerencias) afUsuarioSugerencias.hidden = true;
        return;
      }
      afUsuarioSearchTimer = setTimeout(function () {
        buscarAfUsuarios(q, 0).then(function (res) {
          renderAfUsuarioSugerencias(res.data || []);
        }).catch(function () {});
      }, 300);
    });
    afUsuarioBuscar.addEventListener('focus', function () {
      var q = afUsuarioBuscar.value.trim();
      if (q.length >= 2) {
        buscarAfUsuarios(q, afUsuarioIdInput ? afUsuarioIdInput.value : 0).then(function (res) {
          renderAfUsuarioSugerencias(res.data || []);
        }).catch(function () {});
      }
    });
  }

  document.addEventListener('click', function (e) {
    if (!afUsuarioSugerencias || afUsuarioSugerencias.hidden) return;
    if (e.target === afUsuarioBuscar || afUsuarioSugerencias.contains(e.target)) return;
    afUsuarioSugerencias.hidden = true;
  });

  var catChk = document.getElementById('af-catalogo-activo');
  if (catChk) {
    catChk.addEventListener('change', function () {
      saveCatalogoToggle().then(function (d) {
        if (d && d.msg) msg(d.msg, !!d.ok);
      }).catch(function (err) {
        msg(err.message || 'Error al actualizar catálogo', false);
      });
    });
  }

  var toggle = document.querySelector('.admin-filters__toggle');

  if (toggle) toggle.addEventListener('click', function () {

    var p = document.getElementById('af-filters');

    var open = p.hasAttribute('hidden');

    if (open) p.removeAttribute('hidden'); else p.setAttribute('hidden', '');

    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

  });



  function actualizarAfSortHeaders() {
    document.querySelectorAll('#tabla-af th.sortable').forEach(function (th) {
      var col = th.dataset.sort || '';
      th.classList.remove('asc', 'desc');
      if (col === afSort.col) {
        th.classList.add(afSort.dir === 'ASC' ? 'asc' : 'desc');
      }
    });
  }

  document.querySelectorAll('#tabla-af th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort || 'id_afiliado';
      if (afSort.col === col) {
        afSort.dir = afSort.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        afSort.col = col;
        afSort.dir = col === 'fecha_actualizacion' ? 'DESC' : 'ASC';
      }
      page = 1;
      actualizarAfSortHeaders();
      loadList();
    });
  });
  actualizarAfSortHeaders();

  function money(n) {
    return 'S/ ' + (Number(n) || 0).toFixed(2);
  }

  function logoCell(row) {
    var logo = row.logo_url || row.logotipo || '';
    if (!logo) {
      return '<span class="af-logo-empty">—</span>';
    }
    var src = logo.indexOf('http') === 0 || logo.indexOf('/') === 0 ? logo : (LOGO_BASE + logo.replace(/^\//, ''));
    return '<img class="af-logo-thumb" src="' + esc(src) + '" alt="" loading="lazy">';
  }

  function setAfTab(tab) {
    if (tab !== 'estado' && tab !== 'busqueda') {
      tab = 'cuentas';
    }
    var formPanel = document.getElementById('panel-af-form');
    if (formPanel && formPanel.style.display === 'block') {
      formPanel.style.display = 'none';
      applyBiFormMode(false);
      afFormFrom = 'cuentas';
    }
    afTab = tab;
    document.querySelectorAll('.af-tab').forEach(function (btn) {
      var active = btn.getAttribute('data-tab') === afTab;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('.af-tab-panel').forEach(function (panel) {
      var match = panel.getAttribute('data-tab-panel') === afTab;
      panel.style.display = match ? '' : 'none';
      panel.classList.toggle('active', match);
    });
    if (afTab === 'estado') {
      loadEstadoCuenta();
    } else if (afTab === 'busqueda') {
      loadBusquedaInternet();
    } else {
      loadList();
    }
  }

  function paintEstadoPagination(pag) {
    var container = document.getElementById('pagination-estado-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? pageEstado,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPageEstado,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        pageEstado = p;
        loadEstadoCuenta();
      },
      onPerPageChange: function (n) {
        perPageEstado = n;
        pageEstado = 1;
        loadEstadoCuenta();
      },
    });
  }

  function actualizarEstadoSortHeaders() {
    document.querySelectorAll('#tabla-af-estado th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === afEstadoSort.col) {
        th.classList.add(afEstadoSort.dir === 'ASC' ? 'asc' : 'desc');
      }
    });
  }

  function renderEstadoRow(row) {
    var facturado = Number(row.facturado) === 1;
    var saldo = parseFloat(row.saldo) || 0;
    var acciones;
    if (facturado) {
      acciones = row.id_venta
        ? '<a class="btn small secondary" href="/admin/ventas" title="Ver ventas">' + esc(row.venta_label || 'Ver venta') + '</a>'
        : '—';
    } else if (saldo > 0) {
      acciones = '<button type="button" class="btn small primary btn-facturar-af" data-id-suscripcion="' + esc(row.id_suscripcion) + '" data-afiliado="' + esc(row.nombre_comercial || '') + '" data-importe="' + esc(saldo) + '" data-plan="' + esc(row.plan_nombre || '') + '"><i class="fas fa-file-invoice" aria-hidden="true"></i> Facturar</button>';
    } else {
      acciones = '<span style="color:#64748b;font-size:0.85rem;" title="Saldo a cobrar es 0">Sin saldo</span>';
    }

    return (
      '<tr data-id-suscripcion="' + esc(row.id_suscripcion) + '">' +
        '<td>' + logoCell(row) + '</td>' +
        '<td>' + esc(row.id_afiliado) + '</td>' +
        '<td>' + esc(row.nombre_comercial || '—') + '</td>' +
        '<td>' + esc(row.plan_nombre || '—') +
          '<div style="font-size:0.75rem;color:#64748b;">' + esc(row.periodo_label || '') + '</div></td>' +
        '<td>' + esc(money(row.importe_cobrar)) + '</td>' +
        '<td>' + esc(money(row.descuento)) + '</td>' +
        '<td>' + esc(money(row.saldo)) + '</td>' +
        '<td>' + esc(String(row.fecha_vencimiento || '—').slice(0, 10)) + '</td>' +
        '<td>' + (facturado
          ? '<span class="order-badge badge-success">Sí</span>'
          : '<span class="order-badge badge-warning">No</span>') + '</td>' +
        '<td class="admin-table__actions">' + acciones + '</td>' +
      '</tr>'
    );
  }

  function loadEstadoCuenta() {
    var q = (document.getElementById('af-ec-busqueda') || {}).value || '';
    var fact = (document.getElementById('af-ec-facturado') || {}).value || '';
    var pagBox = document.getElementById('pagination-estado-container');
    if (pagBox) pagBox.innerHTML = '';
    var tbody = document.querySelector('#tabla-af-estado tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;">Cargando...</td></tr>';

    var url = api + '?action=estado_cuenta_listar&page=' + pageEstado + '&per_page=' + perPageEstado
      + '&busqueda=' + encodeURIComponent(q)
      + '&facturado=' + encodeURIComponent(fact)
      + '&sort=' + encodeURIComponent(afEstadoSort.col)
      + '&dir=' + encodeURIComponent(afEstadoSort.dir);

    fetchJSON(url)
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar estado de cuenta', false);
          tbody.innerHTML = adminEmptyRow(10, 'fas fa-circle-exclamation', d.msg || 'Error');
          return;
        }
        if (d.pagination) {
          perPageEstado = d.pagination.per_page || perPageEstado;
          pageEstado = d.pagination.page || pageEstado;
        }
        actualizarEstadoSortHeaders();
        var rows = d.data || [];
        tbody.innerHTML = rows.length
          ? rows.map(renderEstadoRow).join('')
          : adminEmptyRow(10, 'fas fa-file-invoice', 'No hay suscripciones para mostrar.');
        paintEstadoPagination(d.pagination);
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar estado de cuenta', false);
        tbody.innerHTML = adminEmptyRow(10, 'fas fa-wifi', 'Error al cargar.');
      });
  }

  function openFacturarModal(ctx) {
    if (!ctx || !(parseFloat(ctx.importe) > 0)) {
      msg('No se puede facturar: el saldo a cobrar es 0.', false);
      return;
    }
    facturarCtx = ctx;
    var modal = document.getElementById('modal-af-facturar');
    var resumen = document.getElementById('af-facturar-resumen');
    if (resumen) {
      resumen.textContent = (ctx.afiliado || 'Afiliado')
        + (ctx.plan ? (' · ' + ctx.plan) : '')
        + ' · Saldo a cobrar ' + money(ctx.importe);
    }
    var nv = document.querySelector('input[name="af-facturar-tipo"][value="nota_venta"]');
    if (nv) nv.checked = true;
    if (modal) modal.classList.add('is-open');
  }

  function closeFacturarModal() {
    facturarCtx = null;
    var modal = document.getElementById('modal-af-facturar');
    if (modal) modal.classList.remove('is-open');
  }

  function confirmarFacturar() {
    if (!facturarCtx || !facturarCtx.idSuscripcion) return;
    if (!(parseFloat(facturarCtx.importe) > 0)) {
      msg('No se puede facturar: el saldo a cobrar es 0.', false);
      closeFacturarModal();
      return;
    }
    var tipoEl = document.querySelector('input[name="af-facturar-tipo"]:checked');
    var tipo = tipoEl ? tipoEl.value : 'nota_venta';
    var btn = document.getElementById('af-facturar-confirm');
    if (btn) btn.disabled = true;
    var fd = new FormData();
    fd.append('action', 'facturar_suscripcion');
    fd.append('id_suscripcion', String(facturarCtx.idSuscripcion));
    fd.append('tipo_documento', tipo);
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        if (btn) btn.disabled = false;
        if (!d.ok) {
          msg(d.msg || 'No se pudo facturar', false);
          return;
        }
        msg(d.msg || 'Comprobante emitido', true);
        closeFacturarModal();
        loadEstadoCuenta();
      })
      .catch(function (err) {
        if (btn) btn.disabled = false;
        msg(err.message || 'Error al facturar', false);
      });
  }

  document.querySelectorAll('.af-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setAfTab(btn.getAttribute('data-tab') || 'cuentas');
    });
  });

  function paintBiPagination(pag) {
    var container = document.getElementById('pagination-bi-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? pageBi,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPageBi,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        pageBi = p;
        loadBusquedaInternet();
      },
      onPerPageChange: function (n) {
        perPageBi = n;
        pageBi = 1;
        loadBusquedaInternet();
      },
    });
  }

  function actualizarBiSortHeaders() {
    document.querySelectorAll('#tabla-af-bi th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === afBiSort.col) {
        th.classList.add(afBiSort.dir === 'ASC' ? 'asc' : 'desc');
      }
    });
  }

  function renderBiRow(row) {
    var url = String(row.url_fuente || '');
    var urlCell = url
      ? '<a class="af-bi-url" href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">' + esc(url) + '</a>'
      : '—';
    return (
      '<tr data-id-afiliado="' + esc(row.id_afiliado) + '">' +
        '<td>' + esc(row.nombre_comercial || '—') + '</td>' +
        '<td>' + esc(row.rubro_nombre || '—') + '</td>' +
        '<td>' + esc(row.celular || '—') + '</td>' +
        '<td>' + urlCell + '</td>' +
        '<td>' + esc(row.fecha_registro_fmt || String(row.fecha_registro || '—').slice(0, 10)) + '</td>' +
        '<td class="admin-table__actions">' +
          '<button type="button" class="btn small secondary btn-edit-af-bi" data-id="' + esc(row.id_afiliado) + '" title="Editar" aria-label="Editar búsqueda internet">' +
            '<i class="fas fa-edit" aria-hidden="true"></i>' +
          '</button>' +
          '<button type="button" class="btn small danger btn-del-af-bi" data-id="' + esc(row.id_afiliado) + '" title="Eliminar"><i class="fas fa-trash"></i></button>' +
        '</td>' +
      '</tr>'
    );
  }

  function loadBusquedaInternet() {
    var q = (document.getElementById('af-bi-busqueda') || {}).value || '';
    var pagBox = document.getElementById('pagination-bi-container');
    if (pagBox) pagBox.innerHTML = '';
    var tbody = document.querySelector('#tabla-af-bi tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
    var url = api + '?action=listar_busqueda_internet&page=' + pageBi + '&per_page=' + perPageBi
      + '&busqueda=' + encodeURIComponent(q)
      + '&sort=' + encodeURIComponent(afBiSort.col)
      + '&dir=' + encodeURIComponent(afBiSort.dir);
    fetchJSON(url)
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar el listado', false);
          tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', d.msg || 'Error');
          return;
        }
        if (d.pagination) {
          perPageBi = d.pagination.per_page || perPageBi;
          pageBi = d.pagination.page || pageBi;
        }
        actualizarBiSortHeaders();
        var rows = d.data || [];
        tbody.innerHTML = rows.length
          ? rows.map(renderBiRow).join('')
          : adminEmptyRow(6, 'fas fa-globe', 'No hay negocios importados de internet.');
        paintBiPagination(d.pagination);
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar búsqueda internet', false);
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', 'Error al cargar.');
      });
  }

  function resetBiFilePicker() {
    var input = document.getElementById('af-bi-archivo');
    var nameEl = document.getElementById('af-bi-archivo-name');
    var wrap = input ? input.closest('.trabaja-file') : null;
    if (input) input.value = '';
    if (nameEl) nameEl.textContent = 'Sin archivo seleccionado';
    if (wrap) wrap.classList.remove('trabaja-file--has-file');
  }

  function pintarResumenImport(d) {
    var box = document.getElementById('af-bi-import-resumen');
    if (!box) return;
    var omitidos = d.omitidos || [];
    var html = '<strong>' + esc(d.msg || '') + '</strong>';
    if (omitidos.length) {
      html += '<ul>';
      omitidos.slice(0, 50).forEach(function (o) {
        html += '<li>Fila ' + esc(o.fila) + ': ' + esc(o.nombre || '—')
          + (o.celular ? ' (' + esc(o.celular) + ')' : '')
          + ' — ' + esc(o.motivo || '') + '</li>';
      });
      if (omitidos.length > 50) {
        html += '<li>… y ' + esc(omitidos.length - 50) + ' más</li>';
      }
      html += '</ul>';
    }
    box.innerHTML = html;
    box.hidden = false;
  }

  document.getElementById('btn-buscar-af-bi')?.addEventListener('click', function () {
    pageBi = 1;
    loadBusquedaInternet();
  });

  document.querySelectorAll('#tabla-af-bi th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort || 'fecha_registro';
      if (afBiSort.col === col) {
        afBiSort.dir = afBiSort.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        afBiSort.col = col;
        afBiSort.dir = 'ASC';
      }
      pageBi = 1;
      loadBusquedaInternet();
    });
  });

  document.querySelector('#tabla-af-bi tbody')?.addEventListener('click', function (ev) {
    var editBtn = ev.target.closest('.btn-edit-af-bi');
    if (editBtn) {
      openFormBi(parseInt(editBtn.getAttribute('data-id'), 10) || 0);
      return;
    }
    var btn = ev.target.closest('.btn-del-af-bi');
    if (!btn) return;
    var id = parseInt(btn.getAttribute('data-id'), 10) || 0;
    if (id <= 0) return;
    if (!window.confirm('¿Eliminar este registro de Búsqueda Internet?')) return;
    var fd = new FormData();
    fd.append('action', 'eliminar_busqueda_internet');
    fd.append('id_afiliado', String(id));
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo eliminar', false);
          return;
        }
        msg(d.msg || 'Eliminado', true);
        loadBusquedaInternet();
      })
      .catch(function (err) {
        msg(err.message || 'Error al eliminar', false);
      });
  });

  (function bindBiFilePicker() {
    var input = document.getElementById('af-bi-archivo');
    var nameEl = document.getElementById('af-bi-archivo-name');
    if (!input || !nameEl) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var wrap = input.closest('.trabaja-file');
      if (file) {
        nameEl.textContent = file.name;
        if (wrap) wrap.classList.add('trabaja-file--has-file');
      } else {
        nameEl.textContent = 'Sin archivo seleccionado';
        if (wrap) wrap.classList.remove('trabaja-file--has-file');
      }
    });
  })();

  (function bindBiPlantillaHref() {
    var el = document.getElementById('btn-af-bi-plantilla');
    if (!el || typeof adminModuleUrl !== 'function') return;
    el.href = adminModuleUrl('models/afiliados_model.php')
      + '?action=plantilla_busqueda_internet&formato=xlsx';
  })();

  document.getElementById('form-af-bi-import')?.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var input = document.getElementById('af-bi-archivo');
    var file = input && input.files && input.files[0];
    if (!file) {
      msg('Seleccione un archivo Excel o CSV', false);
      return;
    }
    var btn = document.getElementById('btn-af-bi-importar');
    if (btn) btn.disabled = true;
    var fd = new FormData();
    fd.append('action', 'importar_busqueda_internet');
    fd.append('archivo', file);
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        if (btn) btn.disabled = false;
        if (!d.ok) {
          msg(d.msg || 'No se pudo importar', false);
          return;
        }
        msg(d.msg || 'Importación finalizada', true);
        pintarResumenImport(d);
        resetBiFilePicker();
        pageBi = 1;
        loadBusquedaInternet();
      })
      .catch(function (err) {
        if (btn) btn.disabled = false;
        msg(err.message || 'Error al importar', false);
      });
  });

  document.getElementById('btn-buscar-af-ec')?.addEventListener('click', function () {
    pageEstado = 1;
    loadEstadoCuenta();
  });

  document.querySelectorAll('#tabla-af-estado th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort || 'fecha_fin';
      if (afEstadoSort.col === col) {
        afEstadoSort.dir = afEstadoSort.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        afEstadoSort.col = col;
        afEstadoSort.dir = 'ASC';
      }
      pageEstado = 1;
      loadEstadoCuenta();
    });
  });

  document.querySelector('#tabla-af-estado tbody')?.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn-facturar-af');
    if (!btn) return;
    openFacturarModal({
      idSuscripcion: parseInt(btn.getAttribute('data-id-suscripcion'), 10) || 0,
      afiliado: btn.getAttribute('data-afiliado') || '',
      plan: btn.getAttribute('data-plan') || '',
      importe: parseFloat(btn.getAttribute('data-importe') || '0') || 0,
    });
  });

  document.getElementById('modal-af-facturar-close')?.addEventListener('click', closeFacturarModal);
  document.getElementById('af-facturar-cancel')?.addEventListener('click', closeFacturarModal);
  document.getElementById('af-facturar-confirm')?.addEventListener('click', confirmarFacturar);
  document.getElementById('modal-af-facturar')?.addEventListener('click', function (e) {
    if (e.target.id === 'modal-af-facturar') closeFacturarModal();
  });

  Promise.all([loadRubros(), loadPlanes(), loadDepartamentos()]).then(function () {

    bindUbicacionCascade();

    bindImagePreviews();
    bindHorariosGaleriaEvents();
    bindTableActions();

    loadList();

  });

})();


