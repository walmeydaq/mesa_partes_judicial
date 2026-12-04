(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/ofertas_trabajo_model.php')
    : 'models/ofertas_trabajo_model.php';
  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'fecha_registro', dir: 'DESC' };
  var otFiltros = { q: '', estado: '', id_categoria: '', id_afiliado: '' };
  var moduleFilters = null;
  var otImagenMedia = null;

  function getOtImagenMedia() {
    return document.getElementById('ot-imagen-media');
  }

  function csrf() {
    return window.ADMIN_CSRF || document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  function msg(text, ok) {
    var el = document.getElementById('ot-msg');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.style.display = 'block';
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  }

  function fetchJSON(url, opts) {
    return fetch(url, opts || {}).then(function (r) { return r.text(); }).then(function (t) {
      try { return JSON.parse(t); } catch (e) { throw new Error(t || 'Error de servidor'); }
    });
  }

  function esc(s) {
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

  function trunc(s, n) {
    s = String(s || '');
    return s.length > n ? s.slice(0, n) + '…' : s;
  }

  function showList() {
    document.getElementById('panel-ot-list').style.display = '';
    document.getElementById('panel-ot-form').style.display = 'none';
    document.getElementById('panel-ot-list').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function showForm() {
    document.getElementById('panel-ot-list').style.display = '';
    var panelForm = document.getElementById('panel-ot-form');
    panelForm.style.display = '';
    setTimeout(function () { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
  }

  function loadSelects() {
    fetchJSON(api + '?action=categorias_listar').then(function (d) {
      if (!d.ok) return;
      var html = '<option value="">Todas</option>';
      var htmlForm = '<option value="">Sin categoría</option>';
      (d.data || []).forEach(function (c) {
        html += '<option value="' + c.id_categoria + '">' + esc(c.nombre) + '</option>';
        htmlForm += '<option value="' + c.id_categoria + '">' + esc(c.nombre) + '</option>';
      });
      var f = document.getElementById('ot-categoria');
      var ff = document.getElementById('ot-form-categoria');
      if (f) f.innerHTML = html;
      if (ff) ff.innerHTML = htmlForm;
    });
    fetchJSON(api + '?action=afiliados_opciones').then(function (d) {
      if (!d.ok) return;
      var html = '<option value="">Todos</option>';
      var htmlForm = '<option value="">Seleccione…</option>';
      (d.data || []).forEach(function (a) {
        html += '<option value="' + a.id_afiliado + '">' + esc(a.nombre_comercial) + '</option>';
        htmlForm += '<option value="' + a.id_afiliado + '">' + esc(a.nombre_comercial) + '</option>';
      });
      var f = document.getElementById('ot-afiliado');
      var ff = document.getElementById('ot-form-afiliado');
      if (f) f.innerHTML = html;
      if (ff) ff.innerHTML = htmlForm;
    });
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-ot th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function leerFiltros() {
    return {
      q: document.getElementById('ot-busqueda')?.value || '',
      estado: document.getElementById('ot-estado')?.value || '',
      id_categoria: document.getElementById('ot-categoria')?.value || '',
      id_afiliado: document.getElementById('ot-afiliado')?.value || '',
    };
  }

  function paintPagination(pag) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? page,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPage,
      allowedPerPage: [15, 25, 50, 100],
      onPageChange: function (p) { page = p; loadList(); },
      onPerPageChange: function (n) { perPage = n; page = 1; loadList(); },
    });
  }

  function loadList() {
    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams({
      action: 'listar', page: String(page), per_page: String(perPage),
      sort: ordenActual.col, dir: ordenActual.dir,
      q: otFiltros.q, estado: otFiltros.estado,
      id_categoria: otFiltros.id_categoria, id_afiliado: otFiltros.id_afiliado,
    });
    fetchJSON(api + '?' + params.toString()).then(function (d) {
      var tbody = document.querySelector('#tabla-ot tbody');
      if (!tbody) return;
      if (!d.ok) {
        msg(d.msg || 'Error al listar', false);
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', d.msg || 'Error al listar');
        return;
      }
      actualizarIconosOrden();
      if (d.pagination) {
        perPage = d.pagination.per_page || perPage;
        page = d.pagination.page || page;
      }
      var rows = d.data || [];
      if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-briefcase', 'No hay ofertas registradas.');
        paintPagination(d.pagination);
        return;
      }
      tbody.innerHTML = rows.map(function (o) {
        return '<tr>' +
          '<td>' + o.id_oferta + '</td>' +
          '<td>' + esc(trunc(o.titulo, 50)) + '</td>' +
          '<td>' + esc(o.empresa_nombre) + '</td>' +
          '<td>' + esc(o.afiliado_slug || '') + '</td>' +
          '<td>' + esc(o.categoria_nombre || '—') + '</td>' +
          '<td>' + esc(o.estado) + '</td>' +
          '<td>' + (o.visitas || 0) + '</td>' +
          '<td>' + esc((o.fecha_registro || '').slice(0, 10)) + '</td>' +
          '<td class="admin-table__actions">' +
          '<button type="button" class="btn secondary small btn-edit-ot" data-id="' + esc(o.id_oferta) + '" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button> ' +
          '<button type="button" class="btn danger small btn-del-ot" data-id="' + esc(o.id_oferta) + '" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button></td>' +
          '</tr>';
      }).join('');
      paintPagination(d.pagination);
    }).catch(function (e) {
      msg(e.message, false);
      var tbodyErr = document.querySelector('#tabla-ot tbody');
      if (tbodyErr) tbodyErr.innerHTML = adminEmptyRow(9, 'fas fa-wifi', e.message || 'Error al cargar');
    });
  }

  function toggleSalarioFields() {
    var tipo = document.getElementById('ot-form-salario-tipo')?.value || 'a_convenir';
    var minG = document.getElementById('ot-grupo-salario-min');
    var maxG = document.getElementById('ot-grupo-salario-max');
    if (!minG || !maxG) return;
    if (tipo === 'fijo') {
      minG.hidden = false;
      maxG.hidden = true;
    } else if (tipo === 'rango') {
      minG.hidden = false;
      maxG.hidden = false;
    } else {
      minG.hidden = true;
      maxG.hidden = true;
    }
  }

  function resetForm() {
    var form = document.getElementById('form-ot');
    if (!form) return;
    form.reset();
    document.getElementById('ot-id').value = '0';
    document.getElementById('ot-imagen-actual').value = '';
    if (otImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.clear(otImagenMedia);
    }
    document.getElementById('ot-form-title').textContent = 'Nueva oferta';
    toggleSalarioFields();
  }

  function fillForm(o) {
    document.getElementById('ot-id').value = o.id_oferta;
    document.getElementById('ot-form-afiliado').value = o.id_afiliado || '';
    document.getElementById('ot-form-estado').value = o.estado || 'publicado';
    document.getElementById('ot-form-titulo').value = o.titulo || '';
    document.getElementById('ot-form-empresa').value = o.empresa_nombre || '';
    document.getElementById('ot-form-categoria').value = o.id_categoria || '';
    document.getElementById('ot-form-modalidad').value = o.modalidad || 'presencial';
    document.getElementById('ot-form-contrato').value = o.tipo_contrato || 'tiempo_completo';
    document.getElementById('ot-form-salario-tipo').value = o.salario_tipo || 'a_convenir';
    document.getElementById('ot-form-salario-min').value = o.salario_min ?? '';
    document.getElementById('ot-form-salario-max').value = o.salario_max ?? '';
    document.getElementById('ot-form-ubicacion').value = o.ubicacion || '';
    document.getElementById('ot-form-descripcion').value = o.descripcion || '';
    document.getElementById('ot-form-requisitos').value = o.requisitos || '';
    document.getElementById('ot-form-email').value = o.contacto_email || '';
    document.getElementById('ot-form-telefono').value = o.contacto_telefono || '';
    document.getElementById('ot-form-whatsapp').value = o.contacto_whatsapp || '';
    document.getElementById('ot-form-cierre').value = (o.fecha_cierre || '').slice(0, 10);
    document.getElementById('ot-imagen-actual').value = o.url_imagen_path || '';
    if (otImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.update(otImagenMedia, o.url_imagen_path || o.url_imagen || '');
    }
    document.getElementById('ot-form-title').textContent = 'Editar oferta #' + o.id_oferta;
    toggleSalarioFields();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    otFiltros = leerFiltros();
    loadSelects();
    loadList();

    document.querySelectorAll('#tabla-ot th.sortable').forEach(function (th) {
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

    document.getElementById('btn-nuevo-ot')?.addEventListener('click', function () {
      resetForm();
      showForm();
    });
    document.getElementById('btn-volver-ot')?.addEventListener('click', showList);
    document.getElementById('btn-buscar-ot')?.addEventListener('click', function () {
      otFiltros = leerFiltros();
      page = 1;
      loadList();
      moduleFilters?.refreshBadge();
    });
    document.getElementById('ot-form-salario-tipo')?.addEventListener('change', toggleSalarioFields);
    toggleSalarioFields();

    otImagenMedia = getOtImagenMedia();
    if (otImagenMedia && typeof AdminMediaTile !== 'undefined') {
      AdminMediaTile.bind(otImagenMedia, {
        onClear: function (result) {
          if (result && result.hadSaved) {
            var actual = document.getElementById('ot-imagen-actual');
            if (actual) actual.value = '';
          }
        },
      });
    }

    document.querySelector('#tabla-ot')?.addEventListener('click', function (e) {
      var edit = e.target.closest('.btn-edit-ot');
      var del = e.target.closest('.btn-del-ot');
      if (edit) {
        fetchJSON(api + '?action=obtener&id_oferta=' + edit.dataset.id).then(function (d) {
          if (!d.ok) { msg(d.msg || 'Error', false); return; }
          fillForm(d.data);
          showForm();
        });
      }
      if (del && confirm('¿Eliminar esta oferta?')) {
        var fd = new FormData();
        fd.append('action', 'eliminar');
        fd.append('id_oferta', del.dataset.id);
        fd.append('csrf_token', csrf());
        fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {
          msg(d.msg || (d.ok ? 'Eliminado' : 'Error'), !!d.ok);
          if (d.ok) loadList();
        });
      }
    });

    document.getElementById('form-ot')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      fd.append('csrf_token', csrf());
      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {
        msg(d.msg || (d.ok ? 'Guardado' : 'Error'), !!d.ok);
        if (d.ok) { showList(); loadList(); }
      }).catch(function (err) { msg(err.message, false); });
    });
  });
})();
