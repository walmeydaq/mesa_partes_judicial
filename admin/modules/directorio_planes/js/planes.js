(function () {
  'use strict';
  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/planes_model.php')
    : 'models/planes_model.php';

  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'orden', dir: 'ASC' };
  var filtrosActuales = { estado: '' };
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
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
    var el = document.getElementById('plan-msg');
    if (!el) return;
    el.style.display = 'block';
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-planes th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function toggleGaleriaMaxFotos() {
    var galeria = document.querySelector('[data-feat="galeria"]');
    var maxFotos = document.getElementById('plan-max-fotos');
    var wrap = document.getElementById('plan-max-fotos-wrap');
    if (!maxFotos || !wrap) return;
    var active = !!(galeria && galeria.checked);
    wrap.hidden = !active;
    wrap.style.display = active ? '' : 'none';
    maxFotos.disabled = !active;
    maxFotos.required = active;
    if (active && parseInt(maxFotos.value, 10) < 1) {
      maxFotos.value = '3';
    }
  }

  function togglePerfilPublicoWarning() {
    var perfil = document.querySelector('[data-feat="perfil_publico"]');
    var warn = document.getElementById('plan-perfil-publico-warning');
    if (!warn) return;
    warn.hidden = !perfil || perfil.checked;
  }

  function setCaracteristicas(feats) {
    feats = feats || {};
    document.querySelectorAll('[data-feat]').forEach(function (input) {
      var key = input.getAttribute('data-feat');
      input.checked = input.hasAttribute('data-locked') ? true : !!feats[key];
    });
    toggleGaleriaMaxFotos();
    togglePerfilPublicoWarning();
  }

  function renderOrdenCell(p) {
    return '<div style="display:flex;gap:5px;align-items:center;flex-wrap:nowrap;">' +
      '<span style="min-width:24px;font-weight:600;">' + esc(p.orden) + '</span>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-id="' + esc(p.id_plan) + '" data-direction="up" title="Subir" aria-label="Subir orden"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-id="' + esc(p.id_plan) + '" data-direction="down" title="Bajar" aria-label="Bajar orden"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>' +
    '</div>';
  }

  function renderRow(p) {
    var activas = p.caracteristicas_activas != null ? p.caracteristicas_activas : '—';
    var total = p.caracteristicas_total != null ? p.caracteristicas_total : '';
    var featLabel = total ? activas + '/' + total : activas;
    return (
      '<tr data-id-plan="' + esc(p.id_plan) + '">' +
        '<td>' + esc(p.id_plan) + '</td>' +
        '<td>' + esc(p.nombre) + '</td>' +
        '<td>' + esc(p.slug) + '</td>' +
        '<td>S/ ' + parseFloat(p.precio_mensual || 0).toFixed(2) + '</td>' +
        '<td>S/ ' + parseFloat(p.precio_trimestral || 0).toFixed(2) + '</td>' +
        '<td>S/ ' + parseFloat(p.precio_anual || 0).toFixed(2) + '</td>' +
        '<td>' + renderOrdenCell(p) + '</td>' +
        '<td>' + esc(featLabel) + '</td>' +
        '<td>' + esc(p.estado) + '</td>' +
        '<td class="admin-table__actions">' +
          '<button type="button" class="btn small secondary btn-edit" data-id="' + esc(p.id_plan) + '" title="Editar" aria-label="Editar plan">' +
            '<i class="fas fa-edit" aria-hidden="true"></i>' +
          '</button>' +
          '<button type="button" class="btn small danger btn-delete" data-id="' + esc(p.id_plan) + '" title="Eliminar" aria-label="Eliminar plan">' +
            '<i class="fas fa-trash" aria-hidden="true"></i>' +
          '</button>' +
        '</td>' +
      '</tr>'
    );
  }

  function paintPlanesPagination(pag) {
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
    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';

    var url = api + '?action=listar&page=' + page + '&per_page=' + perPage +
      '&sort=' + encodeURIComponent(ordenActual.col) +
      '&dir=' + encodeURIComponent(ordenActual.dir);
    if (filtrosActuales.estado) {
      url += '&estado=' + encodeURIComponent(filtrosActuales.estado);
    }

    fetchJSON(url)
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar planes', false);
          return;
        }
        if (d.pagination) {
          perPage = d.pagination.per_page || perPage;
          page = d.pagination.page || page;
        }
        var tb = document.querySelector('#tabla-planes tbody');
        var rows = d.data || [];
        actualizarIconosOrden();
        tb.innerHTML = rows.length
          ? rows.map(renderRow).join('')
          : '<tr><td colspan="10" style="text-align:center">No hay planes registrados.</td></tr>';
        paintPlanesPagination(d.pagination);
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar planes', false);
      });
  }

  function moverOrden(id, direction) {
    var fd = new FormData();
    fd.append('action', 'move_orden');
    fd.append('id_plan', String(id));
    fd.append('direction', direction);
    if (filtrosActuales.estado) fd.append('estado', filtrosActuales.estado);
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cambiar el orden.', false);
          return;
        }
        loadList();
      })
      .catch(function (err) {
        msg(err.message || 'Error al cambiar el orden.', false);
      });
  }

  function openForm(id) {
    var panelForm = document.getElementById('panel-plan-form');
    panelForm.style.display = 'block';
    setTimeout(function () { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
    document.getElementById('plan-form-title').textContent = id ? 'Editar plan' : 'Nuevo plan';
    var form = document.getElementById('form-plan');
    if (!id) {
      form.reset();
      document.getElementById('plan-id').value = '';
      document.getElementById('plan-estado').value = 'activo';
      document.getElementById('plan-max-fotos').value = '3';
      setCaracteristicas({
        logotipo: true,
        portada: false,
        mapa: false,
        galeria: false,
        horarios: false,
        perfil: true,
        ubicacion: false,
        rubro: true,
        datos_principales: true,
        whatsapp_celular: true,
        datos_contacto: true,
        perfil_publico: true,
        catalogo: false,
        marketplace: false,
        sorteos: false,
        publicaciones: false,
        eventos: false,
        empleos: false,
        comentarios: false
      });
      return;
    }
    fetchJSON(api + '?action=obtener&id=' + id)
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar el plan', false);
          return;
        }
        var p = d.data;
        document.getElementById('plan-id').value = p.id_plan;
        document.getElementById('plan-nombre').value = p.nombre || '';
        document.getElementById('plan-slug').value = p.slug || '';
        document.getElementById('plan-precio').value = p.precio_mensual || '0';
        document.getElementById('plan-precio-trimestral').value = p.precio_trimestral || '0';
        document.getElementById('plan-precio-anual').value = p.precio_anual || '0';
        document.getElementById('plan-orden').value = p.orden || '0';
        document.getElementById('plan-estado').value = p.estado || 'activo';
        document.getElementById('plan-max-fotos').value = p.max_fotos || '3';
        document.getElementById('plan-destacado').value = String(p.destacado || 0);
        document.getElementById('plan-banner').value = String(p.banner || 0);
        document.getElementById('plan-verificado').value = String(p.verificado || 0);
        setCaracteristicas(p.caracteristicas || {});
      })
      .catch(function (err) {
        msg(err.message || 'Error al cargar plan', false);
      });
  }

  function eliminarPlan(id) {
    var tr = document.querySelector('#tabla-planes tr[data-id-plan="' + id + '"]');
    var nombre = tr && tr.cells[1] ? tr.cells[1].textContent.trim() : '';
    var confirmMsg = nombre
      ? '¿Eliminar el plan "' + nombre + '"? Esta acción no se puede deshacer.'
      : '¿Eliminar este plan? Esta acción no se puede deshacer.';
    if (!window.confirm(confirmMsg)) return;

    var fd = new FormData();
    fd.append('action', 'eliminar');
    fd.append('id_plan', String(id));
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Plan eliminado' : 'No se pudo eliminar'), !!d.ok);
        if (d.ok) {
          if (document.getElementById('plan-id').value === String(id)) {
            document.getElementById('panel-plan-form').style.display = 'none';
          }
          loadList();
        }
      })
      .catch(function (err) {
        msg(err.message || 'Error al eliminar', false);
      });
  }

  function bindTableActions() {
    var tb = document.querySelector('#tabla-planes tbody');
    if (!tb || tb.dataset.actionsBound) return;
    tb.dataset.actionsBound = '1';
    tb.addEventListener('click', function (e) {
      var moveBtn = e.target.closest('.btn-move-orden');
      if (moveBtn) {
        moverOrden(parseInt(moveBtn.dataset.id, 10), moveBtn.dataset.direction);
        return;
      }
      var editBtn = e.target.closest('.btn-edit');
      if (editBtn) {
        openForm(parseInt(editBtn.dataset.id, 10));
        return;
      }
      var delBtn = e.target.closest('.btn-delete');
      if (delBtn) {
        eliminarPlan(parseInt(delBtn.dataset.id, 10));
      }
    });
  }

  function aplicarFiltros() {
    filtrosActuales.estado = (document.getElementById('plan-filtro-estado') || {}).value || '';
    page = 1;
    loadList();
  }

  function limpiarFiltros() {
    var est = document.getElementById('plan-filtro-estado');
    if (est) est.value = '';
    filtrosActuales.estado = '';
    page = 1;
    loadList();
  }

  document.getElementById('btn-nuevo-plan').addEventListener('click', function () { openForm(0); });
  document.getElementById('btn-cancel-plan').addEventListener('click', function () {
    document.getElementById('panel-plan-form').style.display = 'none';
    document.getElementById('panel-plan-list').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  document.getElementById('form-plan').addEventListener('submit', function (e) {
    e.preventDefault();
    toggleGaleriaMaxFotos();
    var fd = new FormData(this);
    var idPlan = document.getElementById('plan-id').value;
    if (idPlan) fd.set('id_plan', String(idPlan));
    fd.append('action', 'guardar');
    var galeriaActiva = document.querySelector('[data-feat="galeria"]');
    var maxFotosEl = document.getElementById('plan-max-fotos');
    if (galeriaActiva && galeriaActiva.checked && maxFotosEl) {
      var limite = parseInt(maxFotosEl.value, 10);
      if (!limite || limite < 1) {
        msg('Indique el límite de fotos en galería (mínimo 1).', false);
        maxFotosEl.focus();
        return;
      }
      fd.set('max_fotos', String(limite));
    } else {
      fd.set('max_fotos', '0');
    }
    fetchJSON(api, { method: 'POST', body: fd })
      .then(function (d) {
        msg(d.msg || (d.ok ? 'Guardado correctamente' : 'No se pudo guardar'), !!d.ok);
        if (d.ok) {
          document.getElementById('panel-plan-form').style.display = 'none';
          document.getElementById('panel-plan-list').scrollIntoView({ behavior: 'smooth', block: 'start' });
          loadList();
        }
      })
      .catch(function (err) {
        msg(err.message || 'Error al guardar', false);
      });
  });

  document.querySelectorAll('[data-feat]').forEach(function (input) {
    input.addEventListener('change', function () {
      if (input.hasAttribute('data-locked') && !input.checked) {
        input.checked = true;
        return;
      }
      toggleGaleriaMaxFotos();
      togglePerfilPublicoWarning();
    });
  });

  document.querySelectorAll('#tabla-planes th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'ASC';
      }
      page = 1;
      loadList();
    });
  });

  var btnFiltrar = document.getElementById('plan-btn-filtrar');
  var btnLimpiar = document.getElementById('plan-btn-limpiar');
  if (btnFiltrar) btnFiltrar.addEventListener('click', aplicarFiltros);
  if (btnLimpiar) btnLimpiar.addEventListener('click', limpiarFiltros);

  var toggle = document.querySelector('[data-admin-filters] .admin-filters__toggle');
  var filtersPanel = document.getElementById('plan-filters-panel');
  if (toggle && filtersPanel) {
    toggle.addEventListener('click', function () {
      var open = filtersPanel.hidden;
      filtersPanel.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  bindTableActions();
  toggleGaleriaMaxFotos();
  loadList();
})();
