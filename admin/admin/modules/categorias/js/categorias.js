(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/categorias_model.php')
    : 'models/categorias_model.php';
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var ordenActual = { col: 'orden', dir: 'ASC' };
  var catPage = 1;
  var catPerPage = 15;
  var catFiltros = { q: '', estado: '' };
  var moduleFilters = null;
  var categoriasCache = {};

  var panelListado = document.getElementById('panel-listado');
  var panelForm = document.getElementById('panel-form-categoria');
  var btnNuevo = document.getElementById('btn-nueva-categoria');
  var btnCancelar = document.getElementById('btn-cat-cancelar');
  var form = document.getElementById('form-categoria');
  var slugWrap = document.getElementById('cat-slug-wrap');
  var slugInput = document.getElementById('cat-slug');
  var nombreInput = document.getElementById('cat-nombre');
  var catImagenMedia = null;

  function getCatImagenMedia() {
    return document.getElementById('cat-imagen-media');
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

  function showMsg(text, isError) {
    var msg = document.getElementById('cat-message');
    if (!msg) return;
    msg.textContent = text;
    msg.className = 'admin-message' + (isError ? ' error' : ' success');
    msg.style.display = 'block';
    if (!isError) {
      setTimeout(function () { msg.style.display = 'none'; }, 4000);
    }
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    return fetch(url, options).then(function (r) {
      return r.text().then(function (text) {
        try {
          return JSON.parse(text);
        } catch (err) {
          console.error('Respuesta no válida:', text);
          throw new Error('Respuesta no válida del servidor');
        }
      });
    });
  }

  function leerFiltros() {
    return {
      q: (document.getElementById('cat-f-q') || {}).value || '',
      estado: (document.getElementById('cat-f-estado') || {}).value || '',
    };
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-categorias th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintCategoriasPagination(data) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? data.current ?? catPage,
      totalPages: data.total_pages ?? data.pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? data.limit ?? catPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        catPage = p;
        cargarCategorias();
      },
      onPerPageChange: function (n) {
        catPerPage = n;
        catPage = 1;
        cargarCategorias();
      },
    });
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
      resetFormCategoria();
    }
  }

  function resetFormCategoria() {
    form.reset();
    document.getElementById('cat-id').value = '';
    document.getElementById('cat-estado').value = 'activo';
    document.getElementById('cat-orden').value = '0';
    document.getElementById('cat-destacado').value = '0';
    document.getElementById('cat-form-title').textContent = 'Registrar categoría';
    if (slugInput) slugInput.value = '';
    if (slugWrap) slugWrap.style.display = 'none';
    if (catImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.clear(catImagenMedia);
    }
    var msg = document.getElementById('cat-message');
    if (msg) msg.style.display = 'none';
  }

  function slugify(valor) {
    return String(valor || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function cargarCategorias() {
    var tbody = document.querySelector('#tabla-categorias tbody');
    var pagBox = document.getElementById('pagination-container');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams({
      action: 'list',
      sort: ordenActual.col,
      dir: ordenActual.dir,
      page: String(catPage),
      per_page: String(catPerPage),
    });
    if (catFiltros.q.trim()) params.set('q', catFiltros.q.trim());
    if (catFiltros.estado) params.set('estado', catFiltros.estado);

    fetchJSON(API + '?' + params.toString())
      .then(function (data) {
        if (!data.ok) throw new Error(data.msg || 'Error al cargar categorías');

        catPerPage = data.per_page ?? data.limit ?? catPerPage;
        actualizarIconosOrden();
        categoriasCache = {};
        tbody.innerHTML = '';

        if (!data.categorias || data.categorias.length === 0) {
          tbody.innerHTML = adminEmptyRow(9, 'fas fa-folder-open', 'No hay categorías registradas.');
          paintCategoriasPagination(data);
          return;
        }

        data.categorias.forEach(function (cat) {
          categoriasCache[cat.id_categoria] = cat;
          var tr = document.createElement('tr');

          var imgHtml = '';
          if (cat.url_imagen && !cat.url_imagen.includes('no-image')) {
            var thumbUrl = cat.url_imagen.replace(/(\.[\w\d]+)$/i, '_small$1');
            imgHtml = '<img src="../../../' + esc(thumbUrl) + '" alt="" class="tabla-img" loading="lazy" onerror="this.onerror=null;this.src=\'../../../' + esc(cat.url_imagen) + '\';">';
          } else {
            imgHtml = '<div class="tabla-img" style="background:#f3f4f6;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:0.7rem;">IMG</div>';
          }

          var destacadoHtml = cat.destacado == 1
            ? '<span style="background:#fef08a;color:#854d0e;padding:3px 8px;border-radius:12px;font-size:0.75rem;font-weight:bold;">★ Sí</span>'
            : '<span style="color:#9ca3af;font-size:0.8rem;">No</span>';

          var estadoHtml = cat.estado === 'activo'
            ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Activo</span>'
            : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';

          var fecha = cat.fecha_creacion ? new Date(cat.fecha_creacion).toLocaleDateString() : '—';

          tr.innerHTML =
            '<td>' + esc(cat.id_categoria) + '</td>' +
            '<td>' + imgHtml + '</td>' +
            '<td><div style="display:flex;gap:5px;align-items:center;flex-wrap:nowrap;">' +
              '<span style="min-width:24px;font-weight:600;">' + esc(cat.orden) + '</span>' +
              '<button type="button" class="btn small secondary" data-cat-action="move-up" data-id="' + esc(cat.id_categoria) + '" title="Subir"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small secondary" data-cat-action="move-down" data-id="' + esc(cat.id_categoria) + '" title="Bajar"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>' +
            '</div></td>' +
            '<td>' + esc(cat.nombre) + '</td>' +
            '<td>' + esc(cat.descripcion || '—') + '</td>' +
            '<td style="text-align:center;">' + destacadoHtml + '</td>' +
            '<td>' + estadoHtml + '</td>' +
            '<td style="font-size:0.85rem;color:#6b7280;">' + esc(fecha) + '</td>' +
            '<td class="admin-table__actions">' +
              '<button type="button" class="btn small secondary" data-cat-action="editar" data-id="' + esc(cat.id_categoria) + '" title="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small danger" data-cat-action="eliminar" data-id="' + esc(cat.id_categoria) + '" title="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
            '</td>';

          tbody.appendChild(tr);
        });
        paintCategoriasPagination(data);
      })
      .catch(function (err) {
        console.error(err);
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error al cargar categorías');
      });
  }

  function moverOrden(id, direction) {
    var fd = new FormData();
    fd.append('action', 'move_orden');
    fd.append('id_categoria', String(id));
    fd.append('direction', direction);
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (res) {
        if (!res.ok) {
          showMsg(res.msg || 'No se pudo cambiar el orden.', true);
          return;
        }
        cargarCategorias();
      })
      .catch(function () {
        showMsg('Error al cambiar el orden.', true);
      });
  }

  function guardarCategoria(ev) {
    ev.preventDefault();
    var formData = new FormData(form);
    if (slugInput && !document.getElementById('cat-id').value) {
      formData.set('slug', slugify(nombreInput ? nombreInput.value : ''));
    }
    formData.append('action', 'save');

    fetchJSON(API, { method: 'POST', body: formData })
      .then(function (data) {
        if (!data.ok) throw new Error(data.msg || 'No se pudo guardar');
        showMsg(data.msg || 'Categoría guardada correctamente', false);
        mostrarFormulario(false);
        cargarCategorias();
      })
      .catch(function (err) {
        showMsg(err.message, true);
      });
  }

  function eliminarCategoria(id) {
    if (!confirm('¿Seguro que deseas eliminar/desactivar esta categoría?')) return;
    var formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id_categoria', id);
    fetchJSON(API, { method: 'POST', body: formData })
      .then(function (data) {
        if (!data.ok) throw new Error(data.msg || 'No se pudo eliminar');
        showMsg(data.msg || 'Categoría eliminada', false);
        cargarCategorias();
      })
      .catch(function (err) {
        alert(err.message);
      });
  }

  function editarCategoria(id) {
    var cat = categoriasCache[id];
    if (!cat) return;
    document.getElementById('cat-id').value = cat.id_categoria;
    document.getElementById('cat-nombre').value = cat.nombre;
    document.getElementById('cat-descripcion').value = cat.descripcion || '';
    document.getElementById('cat-orden').value = cat.orden || 0;
    document.getElementById('cat-estado').value = cat.estado;
    document.getElementById('cat-destacado').value = cat.destacado ?? 0;
    document.getElementById('cat-form-title').textContent = 'Editar categoría';
    if (slugInput) slugInput.value = cat.slug || '';
    if (slugWrap) slugWrap.style.display = 'block';
    if (catImagenMedia && typeof AdminMediaTile !== 'undefined') {
      var imgPath = (cat.url_imagen && !cat.url_imagen.includes('no-image')) ? cat.url_imagen : '';
      AdminMediaTile.update(catImagenMedia, imgPath);
    }
    mostrarFormulario(true);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    catFiltros = leerFiltros();
    cargarCategorias();

    document.getElementById('cat-btn-filtrar')?.addEventListener('click', function () {
      catFiltros = leerFiltros();
      catPage = 1;
      cargarCategorias();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('cat-btn-limpiar')?.addEventListener('click', function () {
      var q = document.getElementById('cat-f-q');
      var est = document.getElementById('cat-f-estado');
      if (q) q.value = '';
      if (est) est.value = '';
      catFiltros = leerFiltros();
      catPage = 1;
      cargarCategorias();
      moduleFilters?.refreshBadge();
    });

    btnNuevo?.addEventListener('click', function () {
      resetFormCategoria();
      mostrarFormulario(true);
      setTimeout(function () { nombreInput?.focus(); }, 100);
    });

    btnCancelar?.addEventListener('click', function () {
      mostrarFormulario(false);
    });

    form?.addEventListener('submit', guardarCategoria);

    if (nombreInput && slugInput) {
      nombreInput.addEventListener('input', function () {
        if (!document.getElementById('cat-id').value) {
          slugInput.value = slugify(nombreInput.value);
        }
      });
    }

    document.querySelectorAll('#tabla-categorias th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        catPage = 1;
        cargarCategorias();
      });
    });

    catImagenMedia = getCatImagenMedia();
    if (catImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.bind(catImagenMedia);
    }

    document.querySelector('#tabla-categorias tbody')?.addEventListener('click', function (ev) {
      var btn = ev.target.closest('button[data-cat-action]');
      if (!btn) return;
      var id = parseInt(btn.getAttribute('data-id') || '0', 10);
      var accion = btn.getAttribute('data-cat-action');
      if (accion === 'editar') editarCategoria(id);
      else if (accion === 'eliminar') eliminarCategoria(id);
      else if (accion === 'move-up') moverOrden(id, 'up');
      else if (accion === 'move-down') moverOrden(id, 'down');
    });
  });
})();
