(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/eventos_locales_model.php')
    : 'models/eventos_locales_model.php';
  var evPage = 1;
  var evPerPage = 15;
  var evFiltros = { q: '', estado: '', tipo: '' };
  var ordenActual = { col: 'fecha_evento', dir: 'ASC' };
  var moduleFilters = null;
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var msgEl = document.getElementById('ev-msg');
  var listPanel = document.getElementById('panel-ev-list');
  var formPanel = document.getElementById('panel-ev-form');
  var categoriasPanel = document.getElementById('panel-ev-categorias');
  var solicitudesPanel = document.getElementById('panel-ev-solicitudes');
  var categoriasCache = [];
  var form = document.getElementById('form-evento');
  var evBannerMedia = document.getElementById('ev-banner-media');
  var evBannerPubMedia = document.getElementById('ev-banner-pub-media');

  function getEvBannerMedia() {
    return evBannerMedia || document.getElementById('ev-banner-media');
  }

  function getEvBannerPubMedia() {
    return evBannerPubMedia || document.getElementById('ev-banner-pub-media');
  }

  function clearEvBanner() {
    var media = getEvBannerMedia();
    if (media && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.clear(media);
    }
    var urlInput = document.getElementById('ev-url-imagen');
    if (urlInput) urlInput.value = '';
  }

  function setEvBanner(path) {
    var urlInput = document.getElementById('ev-url-imagen');
    var raw = String(path || '').trim().replace(/^\/+/, '');
    if (urlInput) urlInput.value = raw;
    var media = getEvBannerMedia();
    if (media && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.update(media, raw ? '/' + raw : '');
    }
  }

  function clearEvBannerPub() {
    var media = getEvBannerPubMedia();
    if (media && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.clear(media);
    }
    var urlInput = document.getElementById('ev-url-banner-pub');
    if (urlInput) urlInput.value = '';
  }

  function setEvBannerPub(path) {
    var urlInput = document.getElementById('ev-url-banner-pub');
    var raw = String(path || '').trim().replace(/^\/+/, '');
    if (urlInput) urlInput.value = raw;
    var media = getEvBannerPubMedia();
    if (media && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.update(media, raw ? '/' + raw : '');
    }
  }
  var CHINCHA = { lat: -13.4172, lng: -76.1321 };
  var map = null;
  var mapInteracted = false;

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function showMsg(text, isError) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'admin-message' + (isError ? ' error' : ' success');
    msgEl.style.display = 'block';
    msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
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

  function toDatetimeLocal(value) {
    if (!value) return '';
    var d = new Date(String(value).replace(' ', 'T'));
    if (isNaN(d.getTime())) return '';
    var pad = function (n) { return String(n).padStart(2, '0'); };
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) +
      'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }

  function estadoBadge(estado) {
    var cls = 'ev-estado-badge is-' + esc(estado || 'borrador');
    var label = estado === 'cancelado' ? 'suspendido' : (estado || 'borrador');
    return '<span class="' + cls + '">' + esc(label) + '</span>';
  }

  function showForm(show, mapLat, mapLng) {
    if (listPanel) listPanel.style.display = 'block';
    if (formPanel) formPanel.style.display = show ? 'block' : 'none';
    if (show && categoriasPanel) categoriasPanel.style.display = 'none';
    if (show && formPanel) {
      setTimeout(function () {
        formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        scheduleMapInit(mapLat, mapLng);
      }, 50);
    } else if (!show && listPanel) {
      listPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function updateCoordsLabel(lat, lng) {
    var label = document.getElementById('ev-coords-label');
    if (!label) return;
    if (lat && lng) {
      label.textContent = 'Coordenadas: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
    } else {
      label.textContent = 'Sin ubicación en mapa.';
    }
  }

  function setLatLng(lat, lng) {
    var latEl = document.getElementById('ev-lat');
    var lngEl = document.getElementById('ev-lng');
    if (latEl) latEl.value = lat !== null && lat !== undefined && lat !== '' ? String(lat) : '';
    if (lngEl) lngEl.value = lng !== null && lng !== undefined && lng !== '' ? String(lng) : '';
    updateCoordsLabel(lat, lng);
  }

  function markMapActualizado() {
    var el = document.getElementById('ev-map-actualizado');
    if (el) el.value = '1';
  }

  function resetMapState() {
    mapInteracted = false;
    var el = document.getElementById('ev-map-actualizado');
    if (el) el.value = '0';
  }

  function onMapIdle() {
    if (!map || !mapInteracted) return;
    var c = map.getCenter();
    if (!c) return;
    setLatLng(c.lat(), c.lng());
    markMapActualizado();
  }

  function setupGoogleMap() {
    if (map) return true;
    var mapEl = document.getElementById('ev-admin-map');
    if (!mapEl || !window.google || !window.google.maps) return false;

    map = new google.maps.Map(mapEl, {
      center: CHINCHA,
      zoom: 14,
      streetViewControl: false,
      mapTypeControl: false,
      fullscreenControl: true,
      gestureHandling: 'greedy',
      scrollwheel: true,
    });

    map.addListener('dragstart', function () { mapInteracted = true; });
    map.addListener('zoom_changed', function () { mapInteracted = true; });
    map.addListener('idle', onMapIdle);
    return true;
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
      if (!setupGoogleMap()) return;
      google.maps.event.trigger(map, 'resize');

      var la = Number(lat);
      var ln = Number(lng);
      if (la && ln) {
        mapInteracted = false;
        centerMapAt(la, ln, 16);
        return;
      }

      mapInteracted = false;
      map.setCenter(CHINCHA);
      map.setZoom(14);
      setLatLng('', '');
    }, 120);
  }

  window._onEvAdminMapReady = function () {
    if (formPanel && formPanel.style.display !== 'none') {
      var lat = document.getElementById('ev-lat');
      var lng = document.getElementById('ev-lng');
      scheduleMapInit(lat ? lat.value : '', lng ? lng.value : '');
    }
  };

  function leerFiltros() {
    return {
      q: (document.getElementById('ev-busqueda') || {}).value || '',
      estado: (document.getElementById('ev-f-estado') || {}).value || '',
      tipo: (document.getElementById('ev-f-tipo') || {}).value || '',
    };
  }

  function listQuery() {
    var params = new URLSearchParams({
      action: 'listar',
      page: String(evPage),
      per_page: String(evPerPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (evFiltros.q.trim()) params.set('q', evFiltros.q.trim());
    if (evFiltros.estado) params.set('estado', evFiltros.estado);
    if (evFiltros.tipo) params.set('tipo', evFiltros.tipo);
    return '?' + params.toString();
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-ev th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintEventosPagination(pag) {
    var container = document.getElementById('pagination-ev-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? evPage,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? evPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        evPage = p;
        loadEventos();
      },
      onPerPageChange: function (n) {
        evPerPage = n;
        evPage = 1;
        loadEventos();
      },
    });
  }

  function loadEventos() {
    var tbody = document.querySelector('#tabla-ev tbody');
    if (!tbody) return;

    var pagBox = document.getElementById('pagination-ev-container');
    if (pagBox) pagBox.innerHTML = '';

    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';

    fetchJSON(API + listQuery())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', d.msg || 'Error al cargar');
          return;
        }

        actualizarIconosOrden();

        if (d.pagination) {
          evPerPage = d.pagination.per_page || evPerPage;
          evPage = d.pagination.page || evPage;
        }

        var rows = d.data || [];
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(6, 'fas fa-calendar-week', 'No hay eventos publicados.');
          paintEventosPagination(d.pagination);
          return;
        }

        tbody.innerHTML = rows.map(function (e) {
          var estado = String(e.estado || '');
          var suspendBtn = estado === 'cancelado'
            ? '<button type="button" class="btn small secondary btn-reactivar-evento" data-id="' + esc(e.id_evento) + '" title="Reactivar" aria-label="Reactivar"><i class="fas fa-play" aria-hidden="true"></i></button>'
            : '<button type="button" class="btn small secondary btn-suspender-evento" data-id="' + esc(e.id_evento) + '" title="Suspender" aria-label="Suspender"><i class="fas fa-pause" aria-hidden="true"></i></button>';
          var esFest = Number(e.es_festividad) === 1;
          var festBadge = esFest ? ' <span class="ev-fest-badge">Festividades</span>' : '';
          var fechaTxt = esFest
            ? festFechaCorta(e)
            : esc(e.fecha_evento || e.fecha_inicio || '');

          return (
            '<tr data-id-evento="' + esc(e.id_evento) + '">' +
              '<td>' + esc(e.titulo) + festBadge + '</td>' +
              '<td>' + esc(e.categoria_nombre || '—') + '</td>' +
              '<td>' + fechaTxt + '</td>' +
              '<td>' + (Number(e.visitas) || 0) + '</td>' +
              '<td>' + estadoBadge(estado) + '</td>' +
              '<td class="admin-table__actions">' +
                '<button type="button" class="btn small secondary btn-editar-evento" data-id="' + esc(e.id_evento) + '" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
                suspendBtn +
                '<button type="button" class="btn small danger btn-eliminar-evento" data-id="' + esc(e.id_evento) + '" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
        paintEventosPagination(d.pagination);
      })
      .catch(function () {
        showMsg('No se pudo cargar el listado de eventos.', true);
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', 'Error al cargar eventos.');
      });
  }

  function festFechaCorta(e) {
    var mes = Number(e.mes || 0);
    var dia = Number(e.dia || 0);
    if (!mes || !dia) {
      var raw = String(e.fecha_inicio || '');
      var m = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
      if (m) {
        dia = Number(m[3]);
        mes = Number(m[2]);
      }
    }
    if (!mes || !dia) return esc(e.fecha_inicio || '');
    var pad = function (n) { return String(n).padStart(2, '0'); };
    return pad(dia) + '/' + pad(mes) + ' (cada año)';
  }

  function setFestividadCheck(on) {
    var el = document.getElementById('ev-es-festividad');
    if (el) el.checked = !!on;
  }

  function setMostrarMapaCheck(on) {
    var el = document.getElementById('ev-mostrar-mapa');
    if (el) el.checked = !!on;
  }

  function setPermitirComentariosCheck(on) {
    var el = document.getElementById('ev-permitir-comentarios');
    if (el) el.checked = !!on;
  }

  function setMostrarPublicadorCheck(on) {
    var el = document.getElementById('ev-mostrar-publicador');
    if (el) el.checked = !!on;
  }

  function nuevoEvento() {
    if (form) form.reset();
    document.getElementById('ev-id').value = '0';
    setFestividadCheck(false);
    setMostrarMapaCheck(true);
    setPermitirComentariosCheck(false);
    setMostrarPublicadorCheck(false);
    var title = document.getElementById('ev-form-title');
    if (title) title.textContent = 'Registrar evento';
    clearEvBanner();
    clearEvBannerPub();
    resetMapState();
    setLatLng('', '');
    showForm(true, '', '');
  }

  function editarEvento(id) {
    if (!id) return;
    fetchJSON(API + '?action=obtener&id_evento=' + encodeURIComponent(id))
      .then(function (d) {
        if (!d.ok || !d.data) {
          showMsg(d.msg || 'No se pudo cargar el evento.', true);
          return;
        }
        var e = d.data;
        document.getElementById('ev-id').value = e.id_evento || 0;
        document.getElementById('ev-titulo').value = e.titulo || '';
        document.getElementById('ev-categoria').value = e.id_categoria || '';
        document.getElementById('ev-descripcion').value = e.descripcion || '';
        document.getElementById('ev-fecha-inicio').value = toDatetimeLocal(e.fecha_inicio);
        document.getElementById('ev-fecha-fin').value = toDatetimeLocal(e.fecha_fin);
        var fechaEventoEl = document.getElementById('ev-fecha-evento');
        if (fechaEventoEl) fechaEventoEl.value = toDatetimeLocal(e.fecha_evento || e.fecha_inicio);
        document.getElementById('ev-estado').value = e.estado || 'publicado';
        document.getElementById('ev-lugar').value = e.lugar || '';
        document.getElementById('ev-organizador').value = e.organizador || '';
        setFestividadCheck(Number(e.es_festividad) === 1);
        setMostrarMapaCheck(e.mostrar_mapa === undefined || e.mostrar_mapa === null || Number(e.mostrar_mapa) === 1);
        setPermitirComentariosCheck(Number(e.permitir_comentarios) === 1);
        setMostrarPublicadorCheck(Number(e.mostrar_publicador) === 1);
        var formTitle = document.getElementById('ev-form-title');
        if (formTitle) formTitle.textContent = Number(e.es_festividad) === 1 ? 'Editar Festividades' : 'Editar evento';
        setEvBanner(e.url_imagen || '');
        setEvBannerPub(e.url_banner_publicidad || '');
        resetMapState();
        var lat = e.latitud !== null && e.latitud !== undefined && e.latitud !== '' ? Number(e.latitud) : '';
        var lng = e.longitud !== null && e.longitud !== undefined && e.longitud !== '' ? Number(e.longitud) : '';
        setLatLng(lat, lng);
        showForm(true, lat, lng);
      })
      .catch(function () {
        showMsg('Error de conexión al cargar el evento.', true);
      });
  }

  function postAction(action, id, confirmMsg, btn) {
    if (!id || !confirm(confirmMsg)) return;
    if (btn) btn.disabled = true;
    var fd = new FormData();
    fd.append('action', action);
    fd.append('id_evento', id);
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo completar la acción.', true);
          if (btn) btn.disabled = false;
          return;
        }
        showMsg(d.msg || 'Acción completada.', false);
        loadEventos();
      })
      .catch(function () {
        showMsg('Error de conexión.', true);
        if (btn) btn.disabled = false;
      });
  }

  function eliminarEvento(id, btn) {
    postAction('eliminar', id, '¿Eliminar este evento de forma permanente? Esta acción no se puede deshacer.', btn);
  }

  function toggleCategoriasPanel(show) {
    if (categoriasPanel) categoriasPanel.style.display = show ? 'block' : 'none';
    if (listPanel) listPanel.style.display = 'block';
    if (show && formPanel) formPanel.style.display = 'none';
    if (show) {
      closeCategoriaForm();
      loadCategorias();
      categoriasPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (listPanel) {
      listPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function closeCategoriaForm() {
    var formPanelCat = document.getElementById('panel-ev-categoria-form');
    if (formPanelCat) formPanelCat.style.display = 'none';
    document.getElementById('form-ev-categoria')?.reset();
    var idInput = document.getElementById('ev-categoria-id');
    if (idInput) idInput.value = '';
    var slugInput = document.getElementById('ev-categoria-slug');
    if (slugInput) slugInput.disabled = false;
  }

  function openCategoriaForm(row) {
    var formPanelCat = document.getElementById('panel-ev-categoria-form');
    var title = document.getElementById('ev-categoria-form-title');
    if (!formPanelCat) return;

    document.getElementById('form-ev-categoria')?.reset();
    var slugInput = document.getElementById('ev-categoria-slug');

    if (row) {
      if (title) title.textContent = 'Editar tipo';
      document.getElementById('ev-categoria-id').value = String(row.id_categoria);
      document.getElementById('ev-categoria-nombre').value = row.nombre || '';
      if (slugInput) {
        slugInput.value = row.slug || '';
        slugInput.disabled = true;
      }
      document.getElementById('ev-categoria-estado').value = row.estado || 'activo';
    } else {
      if (title) title.textContent = 'Nuevo tipo';
      document.getElementById('ev-categoria-id').value = '';
      if (slugInput) slugInput.disabled = false;
      document.getElementById('ev-categoria-estado').value = 'activo';
    }

    formPanelCat.style.display = 'block';
    formPanelCat.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function refreshCategoriaSelect() {
    var select = document.getElementById('ev-categoria');
    if (!select) return;
    var current = select.value;
    fetchJSON(API + '?action=categorias')
      .then(function (d) {
        if (!d.ok) return;
        var rows = d.data || [];
        select.innerHTML = '<option value="">Seleccione</option>' + rows.map(function (row) {
          return '<option value="' + esc(row.id_categoria) + '">' + esc(row.nombre) + '</option>';
        }).join('');
        if (current && rows.some(function (row) { return String(row.id_categoria) === String(current); })) {
          select.value = current;
        }
      })
      .catch(function () {});
  }

  function loadCategorias() {
    var tbody = document.querySelector('#tabla-ev-categorias tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Cargando...</td></tr>';

    fetchJSON(API + '?action=listar_categorias')
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(5, 'fas fa-circle-exclamation', d.msg || 'Error al cargar');
          return;
        }
        categoriasCache = d.data || [];
        if (!categoriasCache.length) {
          tbody.innerHTML = adminEmptyRow(5, 'fas fa-tags', 'No hay tipos registrados.');
          return;
        }
        tbody.innerHTML = categoriasCache.map(function (row) {
          var estado = row.estado === 'activo' ? 'Activo' : 'Inactivo';
          return (
            '<tr data-id-categoria="' + esc(row.id_categoria) + '">' +
              '<td>' + esc(row.nombre) + '</td>' +
              '<td><code>' + esc(row.slug) + '</code></td>' +
              '<td>' + (Number(row.total_eventos) || 0) + '</td>' +
              '<td>' + esc(estado) + '</td>' +
              '<td class="admin-table__actions" style="justify-content:center;">' +
                '<button type="button" class="btn small secondary btn-ev-categoria-edit" data-id="' + esc(row.id_categoria) + '" title="Editar"><i class="fas fa-edit"></i></button>' +
                '<button type="button" class="btn small danger btn-ev-categoria-delete" data-id="' + esc(row.id_categoria) + '" title="Eliminar"><i class="fas fa-trash"></i></button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
      })
      .catch(function () {
        tbody.innerHTML = adminEmptyRow(5, 'fas fa-wifi', 'Error al cargar tipos.');
      });
  }

  function postCategoriaAction(action, payload) {
    var fd = new FormData();
    fd.append('action', action);
    Object.keys(payload).forEach(function (key) {
      fd.append(key, payload[key]);
    });
    return fetchJSON(API, { method: 'POST', body: fd });
  }

  function eliminarCategoria(id) {
    if (!id || !window.confirm('¿Eliminar este tipo de evento? Si tiene eventos asociados se desactivará.')) return;
    postCategoriaAction('eliminar_categoria', { id_categoria: String(id) })
      .then(function (d) {
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo eliminar el tipo.', true);
          return;
        }
        showMsg(d.msg || 'Tipo eliminado.', false);
        closeCategoriaForm();
        loadCategorias();
        refreshCategoriaSelect();
      })
      .catch(function () {
        showMsg('Error de conexión.', true);
      });
  }

  if (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (map && mapInteracted) {
        var c = map.getCenter();
        if (c) {
          setLatLng(c.lat(), c.lng());
          markMapActualizado();
        }
      }
      var fd = new FormData(form);
      fd.append('action', 'guardar');
      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo guardar el evento.', true);
            return;
          }
          showMsg(d.msg || 'Evento actualizado.', false);
          clearEvBanner();
          clearEvBannerPub();
          showForm(false);
          loadEventos();
        })
        .catch(function () {
          showMsg('Error de conexión al guardar.', true);
        });
    });
  }

  var btnCancelar = document.getElementById('btn-ev-cancelar');
  if (btnCancelar) {
    btnCancelar.addEventListener('click', function () {
      showForm(false);
      resetMapState();
    });
  }

  var btnMapClear = document.getElementById('ev-map-clear');
  if (btnMapClear) {
    btnMapClear.addEventListener('click', function () {
      mapInteracted = true;
      setLatLng('', '');
      markMapActualizado();
      if (map) {
        map.setCenter(CHINCHA);
        map.setZoom(14);
      }
    });
  }

  document.addEventListener('click', function (ev) {
    var btnEditar = ev.target.closest('.btn-editar-evento');
    if (btnEditar) {
      editarEvento(btnEditar.getAttribute('data-id'));
      return;
    }

    var btnSuspender = ev.target.closest('.btn-suspender-evento');
    if (btnSuspender) {
      postAction('suspender', btnSuspender.getAttribute('data-id'), '¿Suspender este evento? Dejará de mostrarse en la portada.', btnSuspender);
      return;
    }

    var btnReactivar = ev.target.closest('.btn-reactivar-evento');
    if (btnReactivar) {
      postAction('reactivar', btnReactivar.getAttribute('data-id'), '¿Reactivar este evento y volver a publicarlo?', btnReactivar);
      return;
    }

    var btnEliminar = ev.target.closest('.btn-eliminar-evento');
    if (btnEliminar) {
      eliminarEvento(btnEliminar.getAttribute('data-id'), btnEliminar);
      return;
    }

    var btnPublicar = ev.target.closest('.btn-publicar');
    if (!btnPublicar) return;

    var idSol = btnPublicar.getAttribute('data-id');
    if (!idSol || !confirm('¿Publicar este evento en el directorio?')) return;

    btnPublicar.disabled = true;
    var fd = new FormData();
    fd.append('action', 'aprobar_solicitud');
    fd.append('id_solicitud', idSol);

    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo publicar el evento.', true);
          btnPublicar.disabled = false;
          return;
        }
        showMsg(d.msg || 'Evento publicado correctamente.', false);
        var row = btnPublicar.closest('tr');
        if (row) row.remove();
        loadEventos();
      })
      .catch(function () {
        showMsg('Error de conexión al publicar.', true);
        btnPublicar.disabled = false;
      });
  });

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    evFiltros = leerFiltros();

    document.getElementById('ev-btn-filtrar')?.addEventListener('click', function () {
      evFiltros = leerFiltros();
      evPage = 1;
      loadEventos();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('ev-btn-limpiar')?.addEventListener('click', function () {
      var busqueda = document.getElementById('ev-busqueda');
      var estado = document.getElementById('ev-f-estado');
      var tipo = document.getElementById('ev-f-tipo');
      if (busqueda) busqueda.value = '';
      if (estado) estado.value = '';
      if (tipo) tipo.value = '';
      evFiltros = leerFiltros();
      evPage = 1;
      loadEventos();
      moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-ev th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        evPage = 1;
        loadEventos();
      });
    });

    document.getElementById('btn-ev-categorias')?.addEventListener('click', function () {
      toggleCategoriasPanel(true);
    });
    document.getElementById('btn-ev-nuevo')?.addEventListener('click', function () {
      toggleCategoriasPanel(false);
      nuevoEvento();
    });
    document.getElementById('btn-ev-categorias-cerrar')?.addEventListener('click', function () {
      toggleCategoriasPanel(false);
    });
    document.getElementById('btn-ev-categoria-nuevo')?.addEventListener('click', function () {
      openCategoriaForm(null);
    });
    document.getElementById('btn-ev-categoria-cancelar')?.addEventListener('click', function () {
      closeCategoriaForm();
    });

    document.getElementById('form-ev-categoria')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      postCategoriaAction('guardar_categoria', {
        id_categoria: fd.get('id_categoria') || '',
        nombre: fd.get('nombre') || '',
        slug: fd.get('slug') || '',
        estado: fd.get('estado') || 'activo',
      })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo guardar el tipo.', true);
            return;
          }
          showMsg(d.msg || 'Tipo guardado.', false);
          closeCategoriaForm();
          loadCategorias();
          refreshCategoriaSelect();
        })
        .catch(function () {
          showMsg('Error de conexión al guardar.', true);
        });
    });

    document.getElementById('panel-ev-categorias')?.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var id = Number(btn.getAttribute('data-id') || 0);
      if (!id) return;
      if (btn.classList.contains('btn-ev-categoria-edit')) {
        var row = categoriasCache.find(function (item) { return Number(item.id_categoria) === id; });
        if (row) openCategoriaForm(row);
      } else if (btn.classList.contains('btn-ev-categoria-delete')) {
        eliminarCategoria(id);
      }
    });

    loadEventos();

    var bannerMedia = getEvBannerMedia();
    if (bannerMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.bind(bannerMedia, {
        onChange: function (file, input, container) {
          if (file && file.size > 5 * 1024 * 1024) {
            showMsg('La imagen no debe superar 5 MB.', true);
            AdminMediaTile.clear(container);
            var urlInput = document.getElementById('ev-url-imagen');
            if (urlInput) urlInput.value = '';
          }
        },
        onClear: function () {
          var urlInput = document.getElementById('ev-url-imagen');
          if (urlInput) urlInput.value = '';
        },
      });
    }
    var bannerPubMedia = getEvBannerPubMedia();
    if (bannerPubMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.bind(bannerPubMedia, {
        onChange: function (file, input, container) {
          if (file && file.size > 5 * 1024 * 1024) {
            showMsg('La imagen no debe superar 5 MB.', true);
            AdminMediaTile.clear(container);
            var urlInput = document.getElementById('ev-url-banner-pub');
            if (urlInput) urlInput.value = '';
          }
        },
        onClear: function () {
          var urlInput = document.getElementById('ev-url-banner-pub');
          if (urlInput) urlInput.value = '';
        },
      });
    }
  });
})();
