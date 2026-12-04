(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/se_busca_model.php')
    : '/admin/modules/se_busca/models/se_busca_model.php';
  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'fecha_registro', dir: 'DESC' };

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
    var el = document.getElementById('sb-msg');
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
    var q = (document.getElementById('sb-busqueda') || {}).value || '';
    var estado = (document.getElementById('sb-f-estado') || {}).value || '';
    var tipo = (document.getElementById('sb-f-tipo') || {}).value || '';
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
    if (row.tiene_documento && row.documento_url) {
      html += '<a class="btn secondary small" href="' + esc(row.documento_url) + '" target="_blank" rel="noopener" title="Documento policial"><i class="fas fa-file-shield"></i></a> ';
    }
    if (row.estado === 'pendiente') {
      html += '<button type="button" class="btn primary small btn-sb-aprobar" data-id="' + row.id_aviso + '" title="Aprobar"><i class="fas fa-check"></i></button> ';
      html += '<button type="button" class="btn secondary small btn-sb-rechazar" data-id="' + row.id_aviso + '" title="Rechazar"><i class="fas fa-times"></i></button>';
    }
    if (row.estado === 'publicado') {
      html += '<button type="button" class="btn primary small btn-sb-encontrado" data-id="' + row.id_aviso + '" title="Encontrado"><i class="fas fa-hand-holding-heart"></i></button> ';
      html += '<button type="button" class="btn secondary small btn-sb-cerrar" data-id="' + row.id_aviso + '" title="Cerrar"><i class="fas fa-ban"></i></button>';
    }
    if (row.estado === 'encontrado') {
      html += '<button type="button" class="btn secondary small btn-sb-cerrar" data-id="' + row.id_aviso + '" title="Cerrar"><i class="fas fa-ban"></i></button>';
    }
    return html || '—';
  }

  function loadList() {
    var tbody = document.querySelector('#tabla-sb tbody');
    if (!tbody) return;
    tbody.innerHTML = adminEmptyRow(6, 'fa-spinner fa-spin', 'Cargando…');

    fetchJSON(api + filtersQuery(), { credentials: 'same-origin' })
      .then(function (json) {
        var rows = json.data || [];
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(6, 'fa-magnifying-glass', 'Sin avisos');
        } else {
          tbody.innerHTML = rows.map(function (row) {
            return '<tr>' +
              '<td>' + esc(row.fecha_registro_fmt || '') + '</td>' +
              '<td><span class="sb-tipo-badge" style="--sb-color:' + esc(row.tipo_color) + '">' + esc(row.tipo_label) + '</span></td>' +
              '<td><strong>' + esc(row.titulo) + '</strong><br><small>' + esc(row.nombre_buscado) + '</small>' +
                (row.tiene_recompensa ? ' <span class="sb-tipo-badge" style="--sb-color:#a16207">Recompensa</span>' : '') +
              '</td>' +
              '<td>' + esc(row.usuario_nombre) + '<br><small>' + esc(row.usuario_email) + '</small></td>' +
              '<td>' + esc(row.estado_label || row.estado) +
                (row.motivo_rechazo ? '<br><small>' + esc(row.motivo_rechazo) + '</small>' : '') +
              '</td>' +
              '<td style="text-align:center;white-space:nowrap;">' + renderActions(row) + '</td>' +
            '</tr>';
          }).join('');
        }

        if (typeof AdminPagination !== 'undefined' && json.pagination) {
          AdminPagination.renderFromResponse(document.getElementById('pagination-container'), json.pagination, {
            fallbackPerPage: perPage,
            onPageChange: function (p) { page = p; loadList(); },
            onPerPageChange: function (n) { perPage = n; page = 1; loadList(); },
          });
        }
      })
      .catch(function (e) {
        tbody.innerHTML = adminEmptyRow(6, 'fa-triangle-exclamation', e.message || 'Error');
      });
  }

  document.addEventListener('click', function (e) {
    var aprobar = e.target.closest('.btn-sb-aprobar');
    var rechazar = e.target.closest('.btn-sb-rechazar');
    var encontrado = e.target.closest('.btn-sb-encontrado');
    var cerrar = e.target.closest('.btn-sb-cerrar');

    if (aprobar) {
      postAction('aprobar', { id_aviso: aprobar.getAttribute('data-id') })
        .then(function (d) { msg(d.msg || 'OK', true); loadList(); })
        .catch(function (err) { msg(err.message, false); });
    }
    if (rechazar) {
      var motivo = window.prompt('Motivo del rechazo (opcional):') || '';
      postAction('rechazar', { id_aviso: rechazar.getAttribute('data-id'), motivo_rechazo: motivo })
        .then(function (d) { msg(d.msg || 'OK', true); loadList(); })
        .catch(function (err) { msg(err.message, false); });
    }
    if (encontrado) {
      postAction('marcar_encontrado', { id_aviso: encontrado.getAttribute('data-id') })
        .then(function (d) { msg(d.msg || 'OK', true); loadList(); })
        .catch(function (err) { msg(err.message, false); });
    }
    if (cerrar) {
      postAction('cerrar', { id_aviso: cerrar.getAttribute('data-id') })
        .then(function (d) { msg(d.msg || 'OK', true); loadList(); })
        .catch(function (err) { msg(err.message, false); });
    }
  });

  document.getElementById('sb-btn-filtrar')?.addEventListener('click', function () {
    page = 1;
    loadList();
  });
  document.getElementById('sb-btn-limpiar')?.addEventListener('click', function () {
    var q = document.getElementById('sb-busqueda');
    var e = document.getElementById('sb-f-estado');
    var t = document.getElementById('sb-f-tipo');
    if (q) q.value = '';
    if (e) e.value = '';
    if (t) t.value = '';
    page = 1;
    loadList();
  });

  document.querySelectorAll('#tabla-sb th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.getAttribute('data-sort');
      if (!col) return;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'DESC';
      }
      loadList();
    });
  });

  document.addEventListener('DOMContentLoaded', loadList);
})();
