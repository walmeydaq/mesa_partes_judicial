(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/alertas_ciudadana_model.php')
    : '/admin/modules/alertas_ciudadanas/models/alertas_ciudadana_model.php';
  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'fecha_registro', dir: 'DESC' };
  var tiposCache = {};

  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s ?? '');
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function msg(text, ok) {
    var el = document.getElementById('ac-msg');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.style.display = 'block';
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  }

  function csrf() {
    return window.ADMIN_CSRF || '';
  }

  function fetchJSON(url, opts) {
    return fetch(url, opts || {}).then(function (r) {
      return r.json().then(function (d) {
        if (!r.ok) throw new Error(d.msg || d.error || ('HTTP ' + r.status));
        return d;
      });
    });
  }

  function filtersQuery() {
    var q = (document.getElementById('ac-busqueda') || {}).value || '';
    var estado = (document.getElementById('ac-f-estado') || {}).value || '';
    var tipo = (document.getElementById('ac-f-tipo') || {}).value || '';
    var p = '?action=listar&page=' + page + '&per_page=' + perPage;
    if (q.trim()) p += '&q=' + encodeURIComponent(q.trim());
    if (estado) p += '&estado=' + encodeURIComponent(estado);
    if (tipo) p += '&tipo=' + encodeURIComponent(tipo);
    p += '&sort=' + encodeURIComponent(ordenActual.col) + '&dir=' + encodeURIComponent(ordenActual.dir);
    return p;
  }

  function postAction(action, data) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', csrf());
    Object.keys(data || {}).forEach(function (k) {
      fd.append(k, data[k]);
    });
    return fetchJSON(api, { method: 'POST', body: fd, credentials: 'same-origin' });
  }

  function renderActions(row) {
    var html = '';
    var imgs = Array.isArray(row.imagenes) && row.imagenes.length ? row.imagenes : (row.url_imagen ? [row.url_imagen] : []);
    imgs.forEach(function (url, idx) {
      html += '<a class="btn secondary small" href="' + esc(url) + '" target="_blank" rel="noopener" title="Ver foto ' + (idx + 1) + '"><i class="fas fa-image"></i>' +
        (imgs.length > 1 ? '<span style="font-size:0.7rem;margin-left:2px;">' + (idx + 1) + '</span>' : '') +
      '</a> ';
    });
    if (row.estado === 'pendiente') {
      html += '<button type="button" class="btn primary small btn-ac-aprobar" data-id="' + row.id_alerta + '" title="Aprobar"><i class="fas fa-check"></i></button> ';
      html += '<button type="button" class="btn secondary small btn-ac-rechazar" data-id="' + row.id_alerta + '" title="Rechazar"><i class="fas fa-times"></i></button>';
    }
    if (row.estado === 'publicado') {
      html += '<button type="button" class="btn secondary small btn-ac-cerrar" data-id="' + row.id_alerta + '" title="Cerrar"><i class="fas fa-ban"></i></button>';
    }
    return html || '—';
  }

  function syncTipoFilterOptions() {
    var select = document.getElementById('ac-f-tipo');
    if (!select) return;
    var current = select.value;
    var html = '<option value="">Todos</option>';
    Object.keys(tiposCache).forEach(function (slug) {
      var row = tiposCache[slug];
      html += '<option value="' + esc(slug) + '">' + esc(row.label || slug) + '</option>';
    });
    select.innerHTML = html;
    if (current && tiposCache[current]) {
      select.value = current;
    }
  }

  function showTiposPanel(show) {
    var panel = document.getElementById('panel-ac-tipos');
    if (!panel) return;
    panel.style.display = show ? 'block' : 'none';
    if (show) {
      loadTipos();
      panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
      hideTipoForm();
    }
  }

  function hideTipoForm() {
    var formPanel = document.getElementById('panel-ac-tipo-form');
    var estabaVisible = formPanel && formPanel.style.display !== 'none';
    if (formPanel) formPanel.style.display = 'none';
    if (estabaVisible) {
      var tiposPanel = document.getElementById('panel-ac-tipos');
      if (tiposPanel) tiposPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.getElementById('form-ac-tipo')?.reset();
    var idInput = document.getElementById('ac-tipo-id');
    if (idInput) idInput.value = '';
    var slugInput = document.getElementById('ac-tipo-slug');
    if (slugInput) {
      slugInput.readOnly = false;
      slugInput.disabled = false;
    }
  }

  function openTipoForm(row) {
    var formPanel = document.getElementById('panel-ac-tipo-form');
    var title = document.getElementById('ac-tipo-form-title');
    if (!formPanel) return;

    document.getElementById('form-ac-tipo')?.reset();
    var slugInput = document.getElementById('ac-tipo-slug');

    if (row) {
      if (title) title.textContent = 'Editar tipo';
      document.getElementById('ac-tipo-id').value = String(row.id_tipo);
      document.getElementById('ac-tipo-label').value = row.label || '';
      if (slugInput) {
        slugInput.value = row.slug || '';
        slugInput.readOnly = true;
        slugInput.disabled = true;
      }
      document.getElementById('ac-tipo-icon').value = row.icon || 'fa-triangle-exclamation';
      document.getElementById('ac-tipo-color').value = row.color || '#6b7280';
      document.getElementById('ac-tipo-estado').value = row.estado || 'activo';
    } else {
      if (title) title.textContent = 'Nuevo tipo';
      document.getElementById('ac-tipo-id').value = '';
      if (slugInput) {
        slugInput.value = '';
        slugInput.readOnly = false;
        slugInput.disabled = false;
      }
      document.getElementById('ac-tipo-color').value = '#6b7280';
      document.getElementById('ac-tipo-estado').value = 'activo';
    }

    formPanel.style.display = 'block';
    setTimeout(function () { formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
  }

  function renderTipoActions(row) {
    return '<div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">' +
      '<button type="button" class="btn small secondary btn-ac-tipo-edit" data-id="' + row.id_tipo + '" title="Editar"><i class="fas fa-edit"></i></button>' +
      '<button type="button" class="btn small danger btn-ac-tipo-delete" data-id="' + row.id_tipo + '" title="Eliminar"><i class="fas fa-trash"></i></button>' +
    '</div>';
  }

  function loadTipos() {
    var tbody = document.querySelector('#tabla-ac-tipos tbody');
    if (!tbody) return;

    fetchJSON(api + '?action=listar_tipos', { credentials: 'same-origin' })
      .then(function (d) {
        var rows = d.data || [];
        tiposCache = {};
        rows.forEach(function (row) {
          tiposCache[row.slug] = row;
        });
        syncTipoFilterOptions();

        tbody.innerHTML = rows.map(function (row) {
          var badge = row.estado === 'activo'
            ? '<span style="background:#dcfce7;color:#166534;padding:4px 8px;border-radius:6px;font-size:0.75rem;font-weight:600;">ACTIVO</span>'
            : '<span style="background:#fee2e2;color:#991b1b;padding:4px 8px;border-radius:6px;font-size:0.75rem;font-weight:600;">INACTIVO</span>';
          return '<tr>' +
            '<td><div style="display:flex;gap:5px;align-items:center;">' +
              '<span style="min-width:20px;font-weight:600;">' + esc(row.orden) + '</span>' +
              '<button type="button" class="btn small secondary btn-ac-tipo-up" data-id="' + row.id_tipo + '" title="Subir"><i class="fas fa-arrow-up"></i></button>' +
              '<button type="button" class="btn small secondary btn-ac-tipo-down" data-id="' + row.id_tipo + '" title="Bajar"><i class="fas fa-arrow-down"></i></button>' +
            '</div></td>' +
            '<td><span class="ac-tipo-badge" style="--ac-color:' + esc(row.color) + '">' + esc(row.label) + '</span></td>' +
            '<td><code>' + esc(row.slug) + '</code></td>' +
            '<td><i class="fa-solid ' + esc(row.icon || 'fa-triangle-exclamation') + '" aria-hidden="true"></i> ' + esc(row.icon || '') + '</td>' +
            '<td><span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:' + esc(row.color) + ';border:1px solid #d1d5db;"></span> ' + esc(row.color) + '</td>' +
            '<td>' + badge + '</td>' +
            '<td style="text-align:center;">' + renderTipoActions(row) + '</td>' +
          '</tr>';
        }).join('') || adminEmptyRow(7, 'fas fa-tags', 'No hay tipos registrados.');
      })
      .catch(function (e) {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', e.message || 'Error al cargar tipos');
      });
  }

  function moverTipoOrden(id, direction) {
    return postAction('move_orden_tipo', { id_tipo: String(id), direction: direction })
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cambiar el orden', false);
          return;
        }
        loadTipos();
      });
  }

  function eliminarTipo(id) {
    if (!window.confirm('¿Eliminar este tipo de alerta? Si tiene reportes asociados se desactivará.')) return;
    postAction('eliminar_tipo', { id_tipo: String(id) })
      .then(function (d) { msg(d.msg || 'Listo', true); loadTipos(); })
      .catch(function (err) { msg(err.message, false); });
  }

  function loadList() {
    var tbody = document.querySelector('#tabla-ac tbody');
    if (!tbody) return;

    fetchJSON(api + filtersQuery(), { credentials: 'same-origin' })
      .then(function (d) {
        tbody.innerHTML = (d.data || []).map(function (row) {
          return '<tr>' +
            '<td>' + esc(row.fecha_registro_fmt || row.fecha_registro) + '</td>' +
            '<td><span class="ac-tipo-badge" style="--ac-color:' + esc(row.tipo_color) + '">' + esc(row.tipo_label) + '</span></td>' +
            '<td>' + esc((row.descripcion || '').slice(0, 120)) + '</td>' +
            '<td>' + esc(row.usuario_nombre || '') +
              (row.es_anonimo ? ' <span class="ac-anon-badge" title="Publicación anónima al público">Anónimo</span>' : '') +
              '<br><small>' + esc(row.usuario_email || '') + '</small></td>' +
            '<td>' + esc(row.estado) + '</td>' +
            '<td class="actions" style="text-align:center;">' + renderActions(row) + '</td>' +
          '</tr>';
        }).join('') || adminEmptyRow(6, 'fas fa-bell', 'Sin resultados.');

        var container = document.getElementById('pagination-container');
        if (container && typeof AdminPagination !== 'undefined' && d.pagination) {
          AdminPagination.render(container, {
            currentPage: d.pagination.page || page,
            totalPages: d.pagination.total_pages || 1,
            totalItems: d.pagination.total_items || 0,
            perPage: d.pagination.per_page || perPage,
            onPageChange: function (p) { page = p; loadList(); },
            onPerPageChange: function (n) { perPage = n; page = 1; loadList(); },
          });
        }
      })
      .catch(function (e) {
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', e.message || 'Error al cargar');
        msg(e.message || 'Error al cargar', false);
      });
  }

  function loadConfig() {
    fetchJSON(api + '?action=obtener_config', { credentials: 'same-origin' })
      .then(function (d) {
        var input = document.getElementById('ac-dias-vigencia');
        if (input && d.data) input.value = String(d.data.dias_vigencia ?? 30);
      })
      .catch(function () {});
  }

  function bindEvents() {
    document.getElementById('ac-btn-filtrar')?.addEventListener('click', function () {
      page = 1;
      loadList();
    });
    document.getElementById('ac-btn-limpiar')?.addEventListener('click', function () {
      var q = document.getElementById('ac-busqueda');
      var est = document.getElementById('ac-f-estado');
      var tipo = document.getElementById('ac-f-tipo');
      if (q) q.value = '';
      if (est) est.value = '';
      if (tipo) tipo.value = '';
      page = 1;
      loadList();
    });

    document.querySelector('#tabla-ac thead')?.addEventListener('click', function (e) {
      var th = e.target.closest('th.sortable');
      if (!th) return;
      var col = th.dataset.sort;
      if (!col) return;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'DESC';
      }
      page = 1;
      loadList();
    });

    document.getElementById('panel-ac-list')?.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var id = Number(btn.getAttribute('data-id'));
      if (!id) return;

      if (btn.classList.contains('btn-ac-aprobar')) {
        if (!window.confirm('¿Publicar esta alerta en el mapa?')) return;
        postAction('aprobar', { id_alerta: String(id) })
          .then(function (d) { msg(d.msg || 'Aprobada', true); loadList(); })
          .catch(function (err) { msg(err.message, false); });
      }
      if (btn.classList.contains('btn-ac-rechazar')) {
        var motivo = window.prompt('Motivo del rechazo (opcional):', '') || '';
        postAction('rechazar', { id_alerta: String(id), motivo_rechazo: motivo })
          .then(function (d) { msg(d.msg || 'Rechazada', true); loadList(); })
          .catch(function (err) { msg(err.message, false); });
      }
      if (btn.classList.contains('btn-ac-cerrar')) {
        if (!window.confirm('¿Cerrar esta alerta publicada?')) return;
        postAction('cerrar', { id_alerta: String(id) })
          .then(function (d) { msg(d.msg || 'Cerrada', true); loadList(); })
          .catch(function (err) { msg(err.message, false); });
      }
    });

    var panelConfigAc = document.getElementById('panel-ac-config');
    var panelListAc = document.getElementById('panel-ac-list');
    function scrollAcList() {
      if (panelListAc) panelListAc.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.getElementById('btn-ac-config')?.addEventListener('click', function () {
      if (!panelConfigAc) return;
      var abierto = panelConfigAc.style.display !== 'none';
      if (abierto) {
        panelConfigAc.style.display = 'none';
        showTiposPanel(false);
        scrollAcList();
      } else {
        panelConfigAc.style.display = 'block';
        setTimeout(function () { panelConfigAc.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
      }
    });
    document.getElementById('btn-ac-config-cerrar')?.addEventListener('click', function () {
      if (panelConfigAc) panelConfigAc.style.display = 'none';
      showTiposPanel(false);
      scrollAcList();
    });

    document.getElementById('form-ac-config')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var dias = document.getElementById('ac-dias-vigencia')?.value || '30';
      postAction('guardar_config', { dias_vigencia: dias })
        .then(function (d) {
          msg(d.msg || 'Guardado', true);
          if (panelConfigAc) panelConfigAc.style.display = 'none';
          showTiposPanel(false);
          scrollAcList();
        })
        .catch(function (err) { msg(err.message, false); });
    });

    document.getElementById('btn-ac-tipos')?.addEventListener('click', function () {
      showTiposPanel(true);
    });
    document.getElementById('btn-ac-tipos-cerrar')?.addEventListener('click', function () {
      showTiposPanel(false);
    });
    document.getElementById('btn-ac-tipo-nuevo')?.addEventListener('click', function () {
      openTipoForm(null);
    });
    document.getElementById('btn-ac-tipo-cancelar')?.addEventListener('click', function () {
      hideTipoForm();
    });

    document.getElementById('form-ac-tipo')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      var payload = {
        id_tipo: fd.get('id_tipo') || '',
        label: fd.get('label') || '',
        slug: fd.get('slug') || '',
        icon: fd.get('icon') || '',
        color: fd.get('color') || '',
        estado: fd.get('estado') || 'activo',
      };
      postAction('guardar_tipo', payload)
        .then(function (d) {
          msg(d.msg || 'Guardado', true);
          hideTipoForm();
          loadTipos();
        })
        .catch(function (err) { msg(err.message, false); });
    });

    document.getElementById('panel-ac-tipos')?.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var id = Number(btn.getAttribute('data-id'));
      if (!id) return;

      if (btn.classList.contains('btn-ac-tipo-up')) {
        moverTipoOrden(id, 'up').catch(function (err) { msg(err.message, false); });
      } else if (btn.classList.contains('btn-ac-tipo-down')) {
        moverTipoOrden(id, 'down').catch(function (err) { msg(err.message, false); });
      } else if (btn.classList.contains('btn-ac-tipo-edit')) {
        var row = Object.values(tiposCache).find(function (item) { return Number(item.id_tipo) === id; });
        if (row) openTipoForm(row);
      } else if (btn.classList.contains('btn-ac-tipo-delete')) {
        eliminarTipo(id);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadConfig();
    bindEvents();
    loadTipos();
    loadList();
  });
})();
