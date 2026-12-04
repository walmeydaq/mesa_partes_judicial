(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/contenido_pagina_model.php')
    : 'models/contenido_pagina_model.php';
  var page = 1;
  var perPage = 15;
  var contFiltros = { q: '', estado: '', seccion: '' };
  var ordenActual = { col: 'orden', dir: 'ASC' };
  var moduleFilters = null;
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var panelListado = document.getElementById('panel-listado');
  var panelForm = document.getElementById('panel-form-cont');
  var form = document.getElementById('form-cont');
  var msgEl = document.getElementById('cont-msg');
  var galeriaGrid = document.getElementById('c-galeria-grid');
  var galeriaPanel = document.getElementById('c-galeria-panel');
  var galeriaHint = document.getElementById('c-galeria-hint');

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function showMsg(text, isError) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'admin-message' + (isError ? ' error' : ' success');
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
          console.error('Respuesta inválida:', text);
          throw new Error('Respuesta inválida del servidor');
        }
      });
    });
  }

  function getId() {
    return parseInt(document.getElementById('c-id').value || '0', 10) || 0;
  }

  function setGaleriaEnabled(enabled) {
    if (galeriaPanel) galeriaPanel.hidden = !enabled;
    if (galeriaHint) {
      galeriaHint.textContent = enabled
        ? 'Puedes agregar fotos ilimitadas (JPG, PNG o WebP → WebP).'
        : 'Guarda la página primero para subir fotos ilimitadas (JPG, PNG o WebP → WebP).';
    }
  }

  function cargarGaleria(id) {
    if (!galeriaGrid) return Promise.resolve();
    if (id <= 0) {
      galeriaGrid.innerHTML = '';
      setGaleriaEnabled(false);
      return Promise.resolve();
    }
    setGaleriaEnabled(true);
    return fetchJSON(API + '?action=galeria_listar&id_contenido=' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok) return;
      galeriaGrid.innerHTML = (res.data || []).map(function (g) {
        var url = g.url || g.url_imagen || '';
        return '<div class="admin-galeria__thumb" data-id="' + esc(g.id_imagen) + '">' +
          '<img src="' + esc(url) + '" alt="">' +
          '<button type="button" class="admin-media-clear cont-galeria-thumb__del" data-id="' + esc(g.id_imagen) + '" aria-label="Eliminar" title="Quitar">&times;</button>' +
        '</div>';
      }).join('');
      galeriaGrid.querySelectorAll('.cont-galeria-thumb__del').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!confirm('¿Eliminar esta imagen?')) return;
          var fd = new FormData();
          fd.append('action', 'galeria_eliminar');
          fd.append('id_contenido', String(id));
          fd.append('id_imagen', btn.getAttribute('data-id'));
          fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
            if (!x.ok) {
              showMsg(x.msg || 'No se pudo eliminar la imagen.', true);
              return;
            }
            showMsg(x.msg || 'Imagen eliminada.', false);
            cargarGaleria(id);
            loadListado();
          });
        });
      });
    });
  }

  function resetForm() {
    form.reset();
    document.getElementById('c-id').value = '';
    document.getElementById('c-estado').value = 'activo';
    document.getElementById('c-orden').value = '0';
    document.getElementById('c-seccion').value = 'conoce_chincha';
    document.getElementById('cont-form-title').textContent = 'Registrar página';
    if (galeriaGrid) galeriaGrid.innerHTML = '';
    setGaleriaEnabled(false);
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
    document.getElementById('c-id').value = c.id_contenido || '';
    document.getElementById('c-seccion').value = c.seccion || '';
    document.getElementById('c-slug').value = c.slug || '';
    document.getElementById('c-titulo').value = c.titulo || '';
    document.getElementById('c-estado').value = c.estado || 'activo';
    document.getElementById('c-orden').value = String(c.orden != null ? c.orden : 0);
    document.getElementById('c-html').value = c.contenido_html || '';
    document.getElementById('c-meta-titulo').value = c.meta_titulo || '';
    document.getElementById('c-meta-desc').value = c.meta_descripcion || '';
    document.getElementById('cont-form-title').textContent = 'Editar página';
    cargarGaleria(parseInt(c.id_contenido, 10) || 0);
  }

  function leerFiltros() {
    return {
      q: (document.getElementById('cont-busqueda') || {}).value || '',
      estado: (document.getElementById('cont-f-estado') || {}).value || '',
      seccion: (document.getElementById('cont-f-seccion') || {}).value || '',
    };
  }

  function listQuery() {
    var params = new URLSearchParams({
      action: 'listar',
      page: String(page),
      per_page: String(perPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (contFiltros.q.trim()) params.set('q', contFiltros.q.trim());
    if (contFiltros.estado) params.set('estado', contFiltros.estado);
    if (contFiltros.seccion.trim()) params.set('seccion', contFiltros.seccion.trim());
    return '?' + params.toString();
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-cont th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintContenidoPagination(pag) {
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
        loadListado();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        loadListado();
      },
    });
  }

  function thumbHtml(c) {
    var url = c.imagen_url || '';
    if (!url) {
      return '<span class="cont-thumb cont-thumb--empty">—</span>';
    }
    return '<img class="cont-thumb" src="' + esc(url) + '" alt="" loading="lazy">';
  }

  function loadListado() {
    var tbody = document.querySelector('#tabla-cont tbody');
    if (!tbody) return;

    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';

    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';

    fetchJSON(API + listQuery())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = '<tr><td colspan="8">' + esc(d.msg || 'Error al cargar') + '</td></tr>';
          return;
        }

        actualizarIconosOrden();

        if (d.pagination) {
          perPage = d.pagination.per_page || perPage;
          page = d.pagination.page || page;
        }

        var rows = d.data || [];
        if (!rows.length) {
          tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No hay páginas registradas.</td></tr>';
          paintContenidoPagination(d.pagination);
          return;
        }

        tbody.innerHTML = rows.map(function (c) {
          var fecha = c.fecha_actualizacion ? String(c.fecha_actualizacion).slice(0, 16).replace('T', ' ') : '—';
          return (
            '<tr data-id-contenido="' + esc(c.id_contenido) + '">' +
              '<td>' + thumbHtml(c) + '</td>' +
              '<td><code>' + esc(c.seccion || '—') + '</code></td>' +
              '<td><code>' + esc(c.slug) + '</code></td>' +
              '<td>' + esc(c.titulo) + '</td>' +
              '<td>' + esc(c.orden != null ? c.orden : 0) + '</td>' +
              '<td>' + esc(c.estado) + '</td>' +
              '<td style="font-size:0.85rem;color:#6b7280;">' + esc(fecha) + '</td>' +
              '<td class="admin-table__actions">' +
                '<button type="button" class="btn small secondary btn-edit-cont" data-id="' + esc(c.id_contenido) + '" title="Editar" aria-label="Editar página">' +
                  '<i class="fas fa-edit" aria-hidden="true"></i>' +
                '</button>' +
                '<button type="button" class="btn small danger btn-delete-cont" data-id="' + esc(c.id_contenido) + '" title="Eliminar" aria-label="Eliminar página">' +
                  '<i class="fas fa-trash" aria-hidden="true"></i>' +
                '</button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
        paintContenidoPagination(d.pagination);
      })
      .catch(function () {
        showMsg('No se pudo cargar el listado.', true);
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Error al cargar páginas.</td></tr>';
      });
  }

  function editarContenido(id) {
    fetchJSON(API + '?action=obtener&id=' + encodeURIComponent(id))
      .then(function (d) {
        if (!d.ok || !d.data) {
          showMsg(d.msg || 'No se pudo cargar la página.', true);
          return;
        }
        fillForm(d.data);
        mostrarFormulario(true);
      })
      .catch(function () {
        showMsg('Error al cargar la página.', true);
      });
  }

  function eliminarContenido(id, btn) {
    if (!id || !confirm('¿Eliminar esta página de forma permanente? Esta acción no se puede deshacer.')) {
      return;
    }

    btn.disabled = true;
    var fd = new FormData();
    fd.append('action', 'eliminar');
    fd.append('id_contenido', id);

    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo eliminar.', true);
          btn.disabled = false;
          return;
        }
        showMsg(d.msg || 'Página eliminada correctamente.', false);
        loadListado();
      })
      .catch(function () {
        showMsg('Error de conexión al eliminar.', true);
        btn.disabled = false;
      });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    contFiltros = leerFiltros();
    loadListado();
    setGaleriaEnabled(false);

    document.getElementById('cont-btn-filtrar')?.addEventListener('click', function () {
      contFiltros = leerFiltros();
      page = 1;
      loadListado();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('cont-btn-limpiar')?.addEventListener('click', function () {
      var busqueda = document.getElementById('cont-busqueda');
      var estado = document.getElementById('cont-f-estado');
      var seccion = document.getElementById('cont-f-seccion');
      if (busqueda) busqueda.value = '';
      if (estado) estado.value = '';
      if (seccion) seccion.value = '';
      contFiltros = leerFiltros();
      page = 1;
      loadListado();
      moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-cont th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        page = 1;
        loadListado();
      });
    });

    document.getElementById('btn-nuevo-cont').addEventListener('click', function () {
      resetForm();
      mostrarFormulario(true);
      setTimeout(function () {
        document.getElementById('c-slug').focus({ preventScroll: true });
      }, 100);
    });

    document.getElementById('btn-cancel-cont').addEventListener('click', function () {
      mostrarFormulario(false);
    });

    document.getElementById('c-galeria-add')?.addEventListener('click', function () {
      var id = getId();
      if (id <= 0) return;
      var input = document.getElementById('c-galeria-files');
      if (input) input.click();
    });

    document.getElementById('c-galeria-files')?.addEventListener('change', function () {
      var id = getId();
      if (id <= 0 || !this.files || !this.files.length) return;
      var fd = new FormData();
      fd.append('action', 'galeria_subir');
      fd.append('id_contenido', String(id));
      for (var i = 0; i < this.files.length; i++) {
        fd.append('galeria[]', this.files[i]);
      }
      var input = this;
      fetchJSON(API, { method: 'POST', body: fd }).then(function (x) {
        if (!x.ok) {
          showMsg(x.msg || 'No se pudieron subir las imágenes.', true);
        } else {
          showMsg(x.msg || 'Imágenes agregadas.', false);
          cargarGaleria(id);
          loadListado();
        }
        input.value = '';
      }).catch(function () {
        showMsg('Error al subir imágenes.', true);
        input.value = '';
      });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      fd.append('action', 'guardar');

      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo guardar.', true);
            return;
          }
          showMsg(d.msg || 'Contenido guardado correctamente.', false);
          var newId = parseInt(d.id_contenido || '0', 10) || 0;
          if (newId > 0) {
            document.getElementById('c-id').value = String(newId);
            document.getElementById('cont-form-title').textContent = 'Editar página';
            cargarGaleria(newId);
          }
          loadListado();
        })
        .catch(function () {
          showMsg('Error al guardar el contenido.', true);
        });
    });

    document.querySelector('#tabla-cont tbody').addEventListener('click', function (ev) {
      var btnEdit = ev.target.closest('.btn-edit-cont');
      if (btnEdit) {
        editarContenido(btnEdit.getAttribute('data-id'));
        return;
      }
      var btnDelete = ev.target.closest('.btn-delete-cont');
      if (btnDelete) {
        eliminarContenido(btnDelete.getAttribute('data-id'), btnDelete);
      }
    });
  });
})();
