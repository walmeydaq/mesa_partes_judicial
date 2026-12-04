(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/subcategorias_model.php')
    : 'models/subcategorias_model.php';
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var subcatPage = 1;
  var subcatPerPage = 15;
  var ordenActual = { col: 'orden', dir: 'ASC' };
  var subcatFiltros = { q: '', estado: '', id_categoria: '' };
  var moduleFilters = null;
  var subcatCache = {};

  var subcatSlugWrap = document.getElementById('subcat-slug-wrap');
  var subcatSlugInput = document.getElementById('subcat-slug');
  var subcatNombreInput = document.getElementById('subcat-nombre');
  var subcatImagenMedia = null;

  function getSubcatImagenMedia() {
    return document.getElementById('subcat-imagen-media');
  }

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function adminEmptyRow(cols, icon, message) {
    return (typeof AdminEmptyState !== 'undefined')
      ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
      : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
  }

  function showMsg(text, ok) {
    var el = document.getElementById('subcat-message');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.style.display = 'block';
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    return fetch(url, options).then(function (r) {
      return r.text().then(function (text) {
        try { return JSON.parse(text); }
        catch (e) { throw new Error('Respuesta inválida del servidor'); }
      });
    });
  }

  function slugify(valor) {
    return String(valor || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-subcategorias th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function leerFiltros() {
    return {
      q: (document.getElementById('subcat-f-q') || {}).value || '',
      estado: (document.getElementById('subcat-f-estado') || {}).value || '',
      id_categoria: (document.getElementById('subcat-f-categoria') || {}).value || '',
    };
  }

  function paintSubcategoriasPagination(data) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? subcatPage,
      totalPages: data.total_pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? subcatPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) { subcatPage = p; cargarSubcategorias(); },
      onPerPageChange: function (n) { subcatPerPage = n; subcatPage = 1; cargarSubcategorias(); },
    });
  }

  function cargarCategoriasSelect(idSeleccionar, incluirVacio, targetId) {
    return fetchJSON(API + '?action=get_categorias').then(function (res) {
      var select = document.getElementById(targetId || 'subcat-id-categoria');
      if (!select) return;
      var html = incluirVacio ? '<option value="">-- Seleccione una categoría --</option>' : '';
      (res.categorias || []).forEach(function (c) {
        html += '<option value="' + esc(c.id_categoria) + '"' + (idSeleccionar == c.id_categoria ? ' selected' : '') + '>' + esc(c.nombre) + '</option>';
      });
      select.innerHTML = html;
    });
  }

  function cargarCategoriasFiltro() {
    return fetchJSON(API + '?action=get_categorias').then(function (res) {
      var select = document.getElementById('subcat-f-categoria');
      if (!select) return;
      var html = '<option value="">Todas</option>';
      (res.categorias || []).forEach(function (c) {
        html += '<option value="' + esc(c.id_categoria) + '">' + esc(c.nombre) + '</option>';
      });
      select.innerHTML = html;
    });
  }

  function mostrarFormulario(mostrar, limpiar) {
    var panelForm = document.getElementById('panel-form-subcategoria');
    var formEl = document.getElementById('form-subcategoria');
    if (mostrar) {
      if (limpiar) {
        formEl.reset();
        document.getElementById('subcat-id').value = '';
        if (subcatSlugInput) subcatSlugInput.value = '';
        if (subcatSlugWrap) subcatSlugWrap.style.display = 'none';
        if (subcatImagenMedia && typeof AdminMediaTile !== 'undefined') {
          AdminMediaTile.clear(subcatImagenMedia);
        }
        document.getElementById('subcat-form-title').textContent = 'Registrar subcategoría';
      }
      return cargarCategoriasSelect(null, true).then(function () {
        panelForm.style.display = 'block';
        panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }
    panelForm.style.display = 'none';
    document.getElementById('panel-listado')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function cargarSubcategorias() {
    var tbody = document.querySelector('#tabla-subcategorias tbody');
    var pagBox = document.getElementById('pagination-container');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams({
      action: 'list',
      sort: ordenActual.col,
      dir: ordenActual.dir,
      page: String(subcatPage),
      per_page: String(subcatPerPage),
    });
    if (subcatFiltros.q.trim()) params.set('q', subcatFiltros.q.trim());
    if (subcatFiltros.estado) params.set('estado', subcatFiltros.estado);
    if (subcatFiltros.id_categoria) params.set('id_categoria', subcatFiltros.id_categoria);

    fetchJSON(API + '?' + params.toString())
      .then(function (data) {
        if (!data.ok) throw new Error(data.msg || 'Error al cargar');
        actualizarIconosOrden();
        subcatPerPage = data.per_page ?? subcatPerPage;
        subcatPage = data.page ?? subcatPage;
        subcatCache = {};
        var rows = Array.isArray(data.subcategorias) ? data.subcategorias : [];

        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(7, 'fas fa-folder-open', 'No hay subcategorías en este rango.');
          paintSubcategoriasPagination(data);
          return;
        }

        tbody.innerHTML = rows.map(function (s) {
          subcatCache[s.id_subcategoria] = s;
          var img = s.url_imagen
            ? '<img src="../../../' + esc(s.url_imagen) + '" alt="" class="tabla-img" style="width:50px;">'
            : '<span style="color:#9ca3af;font-size:0.75rem;">Sin imagen</span>';
          var estadoBadge = s.estado === 'activo'
            ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Activo</span>'
            : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';

          return '<tr>' +
            '<td>' + esc(s.id_subcategoria) + '</td>' +
            '<td>' + img + '</td>' +
            '<td>' + esc(s.nombre) + '</td>' +
            '<td>' + esc(s.categoria_nombre) + '</td>' +
            '<td><div style="display:flex;gap:5px;align-items:center;flex-wrap:nowrap;">' +
              '<span style="min-width:24px;font-weight:600;">' + esc(s.orden) + '</span>' +
              '<button type="button" class="btn small secondary" data-sub-action="move-up" data-id="' + esc(s.id_subcategoria) + '" title="Subir"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small secondary" data-sub-action="move-down" data-id="' + esc(s.id_subcategoria) + '" title="Bajar"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>' +
            '</div></td>' +
            '<td>' + estadoBadge + '</td>' +
            '<td class="admin-table__actions">' +
              '<button type="button" class="btn small secondary" data-sub-action="editar" data-id="' + esc(s.id_subcategoria) + '" title="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small danger" data-sub-action="eliminar" data-id="' + esc(s.id_subcategoria) + '" title="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
            '</td></tr>';
        }).join('');
        paintSubcategoriasPagination(data);
      })
      .catch(function () {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error al cargar.');
      });
  }

  function moverOrden(id, direction) {
    var fd = new FormData();
    fd.append('action', 'move_orden');
    fd.append('id_subcategoria', String(id));
    fd.append('direction', direction);
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (res) {
        if (!res.ok) { showMsg(res.msg || 'No se pudo cambiar el orden.', false); return; }
        cargarSubcategorias();
      })
      .catch(function () { showMsg('Error al cambiar el orden.', false); });
  }

  function editarSubcategoria(id) {
    var data = subcatCache[id];
    if (!data) return;
    cargarCategoriasSelect(data.id_categoria, false).then(function () {
      document.getElementById('panel-form-subcategoria').style.display = 'block';
      document.getElementById('subcat-id').value = data.id_subcategoria;
      document.getElementById('subcat-nombre').value = data.nombre;
      document.getElementById('subcat-descripcion').value = data.descripcion || '';
      document.getElementById('subcat-orden').value = data.orden;
      if (subcatSlugInput) subcatSlugInput.value = data.slug || '';
      if (subcatSlugWrap) subcatSlugWrap.style.display = 'block';
      document.getElementById('subcat-estado').value = data.estado;
      if (subcatImagenMedia && typeof AdminMediaTile !== 'undefined') {
        var imgPath = (data.url_imagen && !data.url_imagen.includes('no-image')) ? data.url_imagen : '';
        AdminMediaTile.update(subcatImagenMedia, imgPath);
      }
      document.getElementById('subcat-form-title').textContent = 'Editar subcategoría';
      document.getElementById('panel-form-subcategoria').scrollIntoView({ behavior: 'smooth' });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    cargarCategoriasFiltro().then(function () {
      subcatFiltros = leerFiltros();
      cargarSubcategorias();
    });

    document.getElementById('subcat-btn-filtrar')?.addEventListener('click', function () {
      subcatFiltros = leerFiltros();
      subcatPage = 1;
      cargarSubcategorias();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('subcat-btn-limpiar')?.addEventListener('click', function () {
      var q = document.getElementById('subcat-f-q');
      var est = document.getElementById('subcat-f-estado');
      var cat = document.getElementById('subcat-f-categoria');
      if (q) q.value = '';
      if (est) est.value = '';
      if (cat) cat.value = '';
      subcatFiltros = leerFiltros();
      subcatPage = 1;
      cargarSubcategorias();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('btn-nueva-subcategoria')?.addEventListener('click', function () {
      mostrarFormulario(true, true);
    });

    document.getElementById('btn-subcat-cancelar')?.addEventListener('click', function () {
      mostrarFormulario(false);
    });

    document.getElementById('form-subcategoria')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var formData = new FormData(e.target);
      if (subcatSlugInput && !document.getElementById('subcat-id').value) {
        formData.set('slug', slugify(subcatNombreInput ? subcatNombreInput.value : ''));
      }
      formData.append('action', 'save');
      fetchJSON(API, { method: 'POST', body: formData })
        .then(function (res) {
          if (!res.ok) throw new Error(res.msg || 'Error al guardar');
          showMsg(res.msg || 'Guardado', true);
          mostrarFormulario(false);
          cargarSubcategorias();
        })
        .catch(function (err) { showMsg(err.message, false); });
    });

    if (subcatNombreInput && subcatSlugInput) {
      subcatNombreInput.addEventListener('input', function () {
        if (!document.getElementById('subcat-id').value) {
          subcatSlugInput.value = slugify(subcatNombreInput.value);
        }
      });
    }

    document.querySelectorAll('#tabla-subcategorias th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        subcatPage = 1;
        cargarSubcategorias();
      });
    });

    subcatImagenMedia = getSubcatImagenMedia();
    if (subcatImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.bind(subcatImagenMedia);
    }

    document.querySelector('#tabla-subcategorias tbody')?.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-sub-action]');
      if (!btn) return;
      var id = parseInt(btn.getAttribute('data-id') || '0', 10);
      var accion = btn.getAttribute('data-sub-action');
      if (accion === 'editar') editarSubcategoria(id);
      else if (accion === 'eliminar' && confirm('¿Eliminar esta subcategoría?')) {
        var fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id_subcategoria', String(id));
        fetchJSON(API, { method: 'POST', body: fd }).then(function (res) {
          if (res.ok) cargarSubcategorias();
          else showMsg(res.msg || 'Error al eliminar', false);
        });
      } else if (accion === 'move-up') moverOrden(id, 'up');
      else if (accion === 'move-down') moverOrden(id, 'down');
    });
  });
})();
