(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/clientes_model.php')
    : 'models/clientes_model.php';

  var page = 1;
  var perPage = 15;
  var filtros = { q: '', tipo: '' };
  var ordenActual = { col: 'nombres_razon', dir: 'ASC' };
  var PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var moduleFilters = null;

  var panelListado = document.getElementById('panel-listado');
  var panelForm = document.getElementById('panel-form');
  var form = document.getElementById('form-cliente');
  var msgEl = document.getElementById('clientes-msg');

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function showMsg(text, ok) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'admin-message ' + (ok ? 'success' : 'error');
    msgEl.style.display = 'block';
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    return fetch(url, options).then(function (r) {
      return r.text().then(function (text) {
        try {
          return JSON.parse(text);
        } catch (err) {
          console.error(text);
          throw new Error('Respuesta inválida del servidor');
        }
      });
    });
  }

  function syncConsultarBtn() {
    var tipo = document.getElementById('c-tipo').value;
    var btn = document.getElementById('btn-consultar-doc');
    var can = tipo === '1' || tipo === '6';
    btn.disabled = !can;
    btn.title = can
      ? (tipo === '6' ? 'Consultar RUC' : 'Consultar DNI')
      : 'Solo disponible para DNI o RUC';
  }

  function resetForm() {
    form.reset();
    document.getElementById('c-id').value = '';
    document.getElementById('c-tipo').value = '1';
    document.getElementById('form-title').textContent = 'Nuevo cliente';
    document.getElementById('c-web-info').style.display = 'none';
    document.getElementById('c-web-id').textContent = '';
    syncConsultarBtn();
    if (msgEl) msgEl.style.display = 'none';
  }

  function mostrarFormulario(mostrar) {
    if (mostrar) {
      panelForm.style.display = 'block';
      setTimeout(function () {
        panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else {
      panelForm.style.display = 'none';
      panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
      resetForm();
    }
  }

  function fillForm(c) {
    document.getElementById('c-id').value = c.id_cliente || '';
    document.getElementById('c-tipo').value = c.tipo_doc || (String(c.dni_ruc || '').length === 11 ? '6' : '1');
    document.getElementById('c-doc').value = c.dni_ruc || '';
    document.getElementById('c-razon').value = c.nombres_razon || '';
    document.getElementById('c-dir').value = c.direccion_frecuente || '';
    document.getElementById('c-celular').value = c.celular || '';
    document.getElementById('c-email').value = c.email || '';
    document.getElementById('form-title').textContent = 'Editar cliente';
    var webInfo = document.getElementById('c-web-info');
    if (c.id_usuario_web) {
      webInfo.style.display = '';
      document.getElementById('c-web-id').textContent = '#' + c.id_usuario_web;
    } else {
      webInfo.style.display = 'none';
    }
    syncConsultarBtn();
  }

  function listQuery() {
    var params = new URLSearchParams({
      action: 'listar',
      page: String(page),
      per_page: String(perPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (filtros.q.trim()) params.set('q', filtros.q.trim());
    if (filtros.tipo) params.set('tipo', filtros.tipo);
    return '?' + params.toString();
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-clientes th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintPagination(pag) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page || page,
      totalPages: pag.total_pages || 1,
      totalItems: pag.total_items || 0,
      perPage: pag.per_page || perPage,
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        loadListado();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        loadListado();
      },
    });
  }

  function labelTipo(doc) {
    var d = String(doc || '');
    if (d.length === 11) return 'RUC';
    if (d.length === 8) return 'DNI';
    return 'Doc';
  }

  function loadListado() {
    var tbody = document.querySelector('#tabla-clientes tbody');
    if (!tbody) return;
    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';

    fetchJSON(API + listQuery())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', d.msg || 'Error al cargar');
          return;
        }
        actualizarIconosOrden();
        if (d.pagination) {
          perPage = d.pagination.per_page || perPage;
          page = d.pagination.page || page;
        }
        var rows = d.data || [];
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(8, 'fas fa-users', 'No hay clientes registrados.');
          paintPagination(d.pagination);
          return;
        }
        tbody.innerHTML = rows.map(function (c) {
          var fecha = c.fecha_registro ? String(c.fecha_registro).slice(0, 16).replace('T', ' ') : '—';
          var webBadge = c.id_usuario_web
            ? '<span class="clientes-badge-web" title="Cuenta web">Web</span>'
            : '';
          var nVentas = Number(c.ventas_count || 0);
          var ventasCell = nVentas > 0
            ? '<a class="clientes-ventas-count" href="/admin/ventas" title="Ir a Ventas">' + esc(nVentas) + '</a>'
            : '<span class="clientes-ventas-count" style="color:#94a3b8;">0</span>';
          var delDisabled = nVentas > 0
            ? ' disabled title="Tiene ventas asociadas"'
            : ' title="Eliminar"';
          return (
            '<tr data-id="' + esc(c.id_cliente) + '">' +
              '<td><small style="color:#64748b;">' + esc(labelTipo(c.dni_ruc)) + '</small> ' + esc(c.dni_ruc) + webBadge + '</td>' +
              '<td>' + esc(c.nombres_razon) + '</td>' +
              '<td>' + esc(c.celular || '—') + '</td>' +
              '<td>' + esc(c.email || '—') + '</td>' +
              '<td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + esc(c.direccion_frecuente || '') + '">' +
                esc(c.direccion_frecuente || '—') +
              '</td>' +
              '<td>' + ventasCell + '</td>' +
              '<td style="font-size:0.85rem;color:#6b7280;">' + esc(fecha) + '</td>' +
              '<td class="admin-table__actions">' +
                '<button type="button" class="btn small secondary btn-edit" data-id="' + esc(c.id_cliente) + '" title="Editar" aria-label="Editar">' +
                  '<i class="fas fa-edit" aria-hidden="true"></i>' +
                '</button>' +
                '<button type="button" class="btn small danger btn-delete" data-id="' + esc(c.id_cliente) + '"' + delDisabled + ' aria-label="Eliminar">' +
                  '<i class="fas fa-trash" aria-hidden="true"></i>' +
                '</button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
        paintPagination(d.pagination);
      })
      .catch(function () {
        showMsg('No se pudo cargar el listado.', false);
        tbody.innerHTML = adminEmptyRow(8, 'fas fa-wifi', 'Error al cargar clientes.');
      });
  }

  function editar(id) {
    fetchJSON(API + '?action=obtener&id=' + encodeURIComponent(id))
      .then(function (d) {
        if (!d.ok || !d.data) {
          showMsg(d.msg || 'No se pudo cargar el cliente.', false);
          return;
        }
        fillForm(d.data);
        mostrarFormulario(true);
      })
      .catch(function () {
        showMsg('Error al cargar el cliente.', false);
      });
  }

  function eliminar(id, btn) {
    if (!id || !confirm('¿Eliminar este cliente? Solo si no tiene ventas asociadas.')) return;
    btn.disabled = true;
    var fd = new FormData();
    fd.append('action', 'eliminar');
    fd.append('id_cliente', id);
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        showMsg(d.msg || (d.ok ? 'Eliminado' : 'Error'), !!d.ok);
        if (d.ok) loadListado();
        else btn.disabled = false;
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al eliminar.', false);
        btn.disabled = false;
      });
  }

  async function consultarDocumento() {
    var tipo = document.getElementById('c-tipo').value;
    var num = String(document.getElementById('c-doc').value || '').replace(/\D+/g, '');
    var btn = document.getElementById('btn-consultar-doc');
    if (tipo !== '1' && tipo !== '6') {
      showMsg('La consulta solo aplica a DNI o RUC.', false);
      return;
    }
    if (tipo === '1' && num.length !== 8) {
      showMsg('Ingrese un DNI de 8 dígitos.', false);
      return;
    }
    if (tipo === '6' && num.length !== 11) {
      showMsg('Ingrese un RUC de 11 dígitos.', false);
      return;
    }
    var label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>';
    try {
      var url = tipo === '6'
        ? '/includes/api_ruc.php?ruc=' + encodeURIComponent(num)
        : '/includes/api_dni.php?dni=' + encodeURIComponent(num);
      var resp = await fetch(url, { credentials: 'same-origin' });
      var res = await resp.json();
      if (!res.success || !res.data) {
        showMsg(res.message || res.msg || 'No se encontró el documento.', false);
        return;
      }
      var d = res.data;
      document.getElementById('c-doc').value = num;
      if (tipo === '6') {
        var razon = d.nombre_o_razon_social || d.razon_social || d.nombre || '';
        var dir = d.direccion_completa || d.direccion || '';
        if (razon) document.getElementById('c-razon').value = String(razon).trim();
        if (dir) document.getElementById('c-dir').value = String(dir).trim();
      } else {
        var nombre = d.nombre_completo
          || [d.nombres, d.apellido_paterno, d.apellido_materno].filter(Boolean).join(' ');
        if (nombre) document.getElementById('c-razon').value = String(nombre).trim();
      }
      showMsg('Datos cargados. Revise y guarde.', true);
    } catch (e) {
      showMsg('Error al consultar el documento.', false);
    } finally {
      btn.disabled = false;
      btn.innerHTML = label;
      syncConsultarBtn();
    }
  }

  document.getElementById('btn-nuevo').addEventListener('click', function () {
    resetForm();
    mostrarFormulario(true);
  });
  document.getElementById('btn-cancelar').addEventListener('click', function () {
    mostrarFormulario(false);
  });
  document.getElementById('c-tipo').addEventListener('change', syncConsultarBtn);
  document.getElementById('btn-consultar-doc').addEventListener('click', consultarDocumento);

  document.getElementById('btn-filtrar').addEventListener('click', function () {
    filtros = {
      q: document.getElementById('f-q').value.trim(),
      tipo: document.getElementById('f-tipo').value,
    };
    page = 1;
    if (moduleFilters && typeof moduleFilters.syncBadge === 'function') moduleFilters.syncBadge();
    loadListado();
  });
  document.getElementById('btn-limpiar').addEventListener('click', function () {
    document.getElementById('f-q').value = '';
    document.getElementById('f-tipo').value = '';
    filtros = { q: '', tipo: '' };
    page = 1;
    if (moduleFilters && typeof moduleFilters.syncBadge === 'function') moduleFilters.syncBadge();
    loadListado();
  });

  document.querySelectorAll('#tabla-clientes th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort;
      if (!col) return;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = col === 'fecha_registro' || col === 'ventas_count' ? 'DESC' : 'ASC';
      }
      loadListado();
    });
  });

  document.querySelector('#tabla-clientes tbody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn-edit');
    if (btn) {
      editar(btn.dataset.id);
      return;
    }
    btn = ev.target.closest('.btn-delete');
    if (btn && !btn.disabled) eliminar(btn.dataset.id, btn);
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var fd = new FormData(form);
    fd.set('action', 'guardar');
    var btn = document.getElementById('btn-guardar');
    btn.disabled = true;
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        showMsg(d.msg || (d.ok ? 'Guardado' : 'Error'), !!d.ok);
        if (d.ok) {
          mostrarFormulario(false);
          loadListado();
        }
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al guardar.', false);
      })
      .finally(function () {
        btn.disabled = false;
      });
  });

  if (typeof AdminFilters !== 'undefined') {
    moduleFilters = AdminFilters.init(document.querySelector('[data-admin-filters]'));
  }

  syncConsultarBtn();
  loadListado();
})();
