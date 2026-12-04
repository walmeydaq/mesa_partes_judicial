(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/catalogo_afiliados_model.php')
    : '/admin/modules/catalogo_afiliados/models/catalogo_afiliados_model.php';
  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'nombre_comercial', dir: 'ASC' };

  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s ?? '');
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
  }

  function msg(text, ok) {
    var el = document.getElementById('cat-af-msg');
    if (!el) return;
    el.textContent = text;
    el.style.display = 'block';
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  }

  function filtersQuery() {
    var q = (document.getElementById('cat-af-q') || {}).value || '';
    var act = (document.getElementById('cat-af-activo') || {}).value || '';
    var p = '?action=listar&page=' + page + '&per_page=' + perPage;
    if (q.trim()) p += '&q=' + encodeURIComponent(q.trim());
    if (act !== '') p += '&catalogo_activo=' + encodeURIComponent(act);
    p += '&sort=' + encodeURIComponent(ordenActual.col) + '&dir=' + encodeURIComponent(ordenActual.dir);
    return p;
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-cat-af th.sortable').forEach(function (th) {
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
      currentPage: pag.page ?? page,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPage,
      onPageChange: function (p) {
        page = p;
        loadList();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        loadList();
      }
    });
  }

  function loadList() {
    var tbody = document.querySelector('#tabla-cat-af tbody');
    if (!tbody) return;

    fetch(api + filtersQuery(), { credentials: 'same-origin' })
      .then(function (r) {
        return r.json().then(function (d) {
          if (!r.ok) {
            throw new Error(d && d.msg ? d.msg : ('Error HTTP ' + r.status));
          }
          return d;
        });
      })
      .then(function (d) {
        if (!d.ok) {
          msg(d.msg || 'No se pudo cargar el listado.', false);
          tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', d.msg || 'No se pudo cargar el listado.');
          return;
        }
        actualizarIconosOrden();
        var rows = d.data || [];
        tbody.innerHTML = rows.length
          ? rows.map(function (row) {
          var activo = row.catalogo_activo ? 'Sí' : 'No';
          var plan = row.plan_catalogo ? '' : ' <span class="text-muted">(plan sin catálogo)</span>';
          return '<tr>' +
            '<td><strong>' + esc(row.nombre_comercial) + '</strong><br><small>' + esc(row.slug) + '</small></td>' +
            '<td>' + esc(row.rubro_nombre || '—') + '</td>' +
            '<td>' + esc(row.items_activos) + '</td>' +
            '<td>' + esc(row.catalogo_visitas ?? 0) + '</td>' +
            '<td>' + activo + plan + '</td>' +
            '<td class="actions">' +
              (row.plan_catalogo && row.catalogo_activo
                ? '<a class="btn secondary small" href="' + esc(row.catalogo_url) + '" target="_blank" rel="noopener" title="Ver catálogo público"><i class="fas fa-external-link-alt"></i></a> '
                : '') +
              (row.catalogo_activo
                ? '<a class="btn primary small" href="/admin/catalogo_afiliados/catalogo_afiliado_detalle?id=' + row.id_afiliado + '" title="Gestionar catálogo"><i class="fas fa-edit"></i></a>'
                : '') +
            '</td></tr>';
        }).join('')
          : adminEmptyRow(6, 'fas fa-book-open', 'Sin resultados.');

        paintPagination(d.pagination);
      })
      .catch(function (err) {
        msg(err && err.message ? err.message : 'Error de conexión al cargar catálogos.', false);
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', err && err.message ? err.message : 'Error de conexión al cargar catálogos.');
      });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var btnFiltrar = document.getElementById('cat-af-filtrar');
    var btnLimpiar = document.getElementById('cat-af-limpiar');
    if (btnFiltrar) {
      btnFiltrar.addEventListener('click', function () { page = 1; loadList(); });
    }
    if (btnLimpiar) {
      btnLimpiar.addEventListener('click', function () {
        var q = document.getElementById('cat-af-q');
        var act = document.getElementById('cat-af-activo');
        if (q) q.value = '';
        if (act) act.value = '';
        page = 1;
        loadList();
      });
    }
    document.querySelectorAll('#tabla-cat-af th.sortable').forEach(function (th) {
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
        loadList();
      });
    });
    loadList();
  });
})();
