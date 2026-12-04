(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/legajos_model.php')
    : '/admin/modules/legajos/models/legajos_model.php';
  var page = 1;
  var perPage = 15;
  var orden = { col: 'fecha_ing', dir: 'DESC' };
  var idActual = '';

  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s == null ? '' : s);
  }

  function msg(text, ok) {
    var el = document.getElementById('lg-msg');
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.style.display = 'block';
  }

  function fetchJSON(url, opts) {
    return fetch(url, opts || {}).then(function (r) {
      return r.json().then(function (d) {
        if (!r.ok || d.ok === false) throw new Error(d.msg || 'Error');
        return d;
      });
    });
  }

  function cargar() {
    var q = document.getElementById('lg-q').value.trim();
    var tipo = document.getElementById('lg-tipo').value;
    var estado = document.getElementById('lg-estado').value;
    var url = api + '?action=listar&page=' + page + '&per_page=' + perPage +
      '&sort=' + encodeURIComponent(orden.col) + '&dir=' + encodeURIComponent(orden.dir);
    if (q) url += '&q=' + encodeURIComponent(q);
    if (tipo) url += '&tipo=' + encodeURIComponent(tipo);
    if (estado) url += '&estado=' + encodeURIComponent(estado);
    fetchJSON(url).then(function (res) {
      var body = document.querySelector('#tabla-legajos tbody');
      var rows = res.data || [];
      if (!rows.length) {
        body.innerHTML = '<tr><td colspan="7">No hay legajos.</td></tr>';
      } else {
        body.innerHTML = rows.map(function (row) {
          return '<tr><td>' + esc(row.numero || '') + '</td><td>' + esc(row.tipo) + '</td><td>' + esc(row.anio) +
            '</td><td>' + esc(row.estado) + '</td><td>' + esc(row.usuario || '') + '</td><td>' + esc(row.fecha_ing) +
            '</td><td><button type="button" class="btn small secondary lg-estado" data-id="' + esc(row.id) +
            '" data-numero="' + esc(row.numero || '') +
            '" data-estado="' + esc(row.estado_id) + '" title="Cambiar estado"><i class="fas fa-exchange-alt"></i></button></td></tr>';
        }).join('');
      }
      var meta = res.pagination || {};
      AdminPagination.render(document.getElementById('pagination-container'), {
        currentPage: meta.page, totalPages: meta.total_pages, totalItems: meta.total_items, perPage: meta.per_page,
        onPageChange: function (p) { page = p; cargar(); },
        onPerPageChange: function (n) { perPage = n; page = 1; cargar(); }
      });
    }).catch(function (e) { msg(e.message, false); });
  }

  document.getElementById('lg-q').addEventListener('input', function () { page = 1; cargar(); });
  document.getElementById('lg-tipo').addEventListener('change', function () { page = 1; cargar(); });
  document.getElementById('lg-estado').addEventListener('change', function () { page = 1; cargar(); });
  document.querySelectorAll('#tabla-legajos th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.getAttribute('data-sort');
      orden.dir = orden.col === col && orden.dir === 'ASC' ? 'DESC' : 'ASC';
      orden.col = col;
      cargar();
    });
  });
  document.querySelector('#tabla-legajos tbody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('.lg-estado');
    if (!btn) return;
    idActual = btn.getAttribute('data-id');
    document.getElementById('lg-estado-id').textContent = btn.getAttribute('data-numero') || '';
    document.getElementById('lg-nuevo-estado').value = btn.getAttribute('data-estado') || '02';
    document.getElementById('panel-lg-estado').style.display = 'block';
  });
  document.getElementById('lg-cancelar').addEventListener('click', function () {
    document.getElementById('panel-lg-estado').style.display = 'none';
  });
  document.getElementById('form-lg-estado').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var fd = new FormData();
    fd.append('action', 'cambiar_estado');
    fd.append('csrf_token', window.ADMIN_CSRF || '');
    fd.append('id', idActual);
    fd.append('estado_id', document.getElementById('lg-nuevo-estado').value);
    fd.append('motivo', document.getElementById('lg-motivo').value);
    fetchJSON(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (res) {
      msg(res.msg, true);
      document.getElementById('panel-lg-estado').style.display = 'none';
      cargar();
    }).catch(function (e) { msg(e.message, false); });
  });

  cargar();
})();
