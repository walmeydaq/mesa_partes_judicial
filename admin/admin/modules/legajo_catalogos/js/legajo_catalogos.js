(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/legajo_catalogos_model.php')
    : '/admin/modules/legajo_catalogos/models/legajo_catalogos_model.php';
  var page = 1;
  var perPage = 15;
  var areas = [];
  var cargos = [];

  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s == null ? '' : s);
  }

  function msg(text, ok) {
    var el = document.getElementById('cat-msg');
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

  function tabla() {
    return document.getElementById('cat-tabla').value;
  }

  function modo() {
    var t = tabla();
    document.getElementById('wrap-desc').hidden = t === 'personal' || t === 'parte';
    document.getElementById('cat-extra-personal').hidden = t !== 'personal';
    document.getElementById('cat-extra-parte').hidden = t !== 'parte';
    document.getElementById('cat-codigo').maxLength = t === 'parte' ? 8 : 12;
  }

  function llenarSelect(id, rows) {
    var html = '<option value="">—</option>';
    rows.forEach(function (r) {
      html += '<option value="' + esc(r.id) + '">' + esc(r.descripcion) + '</option>';
    });
    document.getElementById(id).innerHTML = html;
  }

  function cargar() {
    var t = tabla();
    if (!t) return;
    modo();
    var q = document.getElementById('cat-q').value.trim();
    var url = api + '?action=listar&tabla=' + encodeURIComponent(t) + '&page=' + page + '&per_page=' + perPage;
    if (q) url += '&q=' + encodeURIComponent(q);
    fetchJSON(url).then(function (res) {
      var rows = res.data || [];
      var head = '<th>Código</th>';
      if (t === 'personal') head += '<th>Nombre</th><th>Estado</th><th></th>';
      else if (t === 'parte') head += '<th>Nombre</th><th>Documento</th><th>Estado</th><th></th>';
      else head += '<th>Descripción</th><th>Estado</th><th></th>';
      document.getElementById('cat-head').innerHTML = head;
      var body = document.querySelector('#tabla-cat tbody');
      if (!rows.length) {
        body.innerHTML = '<tr><td colspan="5">Sin registros.</td></tr>';
      } else {
        body.innerHTML = rows.map(function (row) {
          var nombre = row.descripcion || '';
          if (t === 'personal') nombre = (row.apellido_paterno || '') + ' ' + (row.apellido_materno || '') + ' ' + (row.nombres || '');
          if (t === 'parte') nombre = row.razon_social || ((row.ape_paterno || '') + ' ' + (row.nombres || ''));
          var extra = t === 'parte' ? '<td>' + esc(row.numero_doc || '') + '</td>' : '';
          return '<tr><td>' + esc(row.codigo) + '</td><td>' + esc(nombre) + '</td>' + extra +
            '<td>' + esc(row.estado) + '</td><td><button type="button" class="btn small secondary cat-edit" data-row="' +
            esc(JSON.stringify(row)) + '" title="Editar"><i class="fas fa-pen"></i></button></td></tr>';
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

  function abrir(row) {
    document.getElementById('panel-cat-form').style.display = 'block';
    document.getElementById('cat-form-titulo').textContent = row ? 'Editar' : 'Registrar';
    document.getElementById('form-cat').reset();
    document.getElementById('cat-id').value = row ? row.id : '';
    if (!row) return;
    document.getElementById('cat-codigo').value = row.codigo || '';
    document.getElementById('cat-desc').value = row.descripcion || '';
    document.getElementById('cat-estado').value = row.estado || 'activo';
    document.getElementById('cat-nombres').value = row.nombres || '';
    document.getElementById('cat-pat').value = row.apellido_paterno || '';
    document.getElementById('cat-mat').value = row.apellido_materno || '';
    document.getElementById('cat-area').value = row.id_area_trabajo || '';
    document.getElementById('cat-cargo').value = row.id_cargo || '';
    document.getElementById('cat-persona').value = row.tipo_persona || 'natural';
    document.getElementById('cat-doc').value = row.numero_doc || '';
    document.getElementById('cat-razon').value = row.razon_social || '';
    document.getElementById('cat-pnombres').value = row.nombres || '';
    document.getElementById('cat-ppat').value = row.ape_paterno || '';
    document.getElementById('cat-pmat').value = row.ape_materno || '';
    document.getElementById('cat-dir').value = row.direccion || '';
    document.getElementById('cat-tel').value = row.telefono || '';
    document.getElementById('cat-correo').value = row.correo || '';
  }

  fetchJSON(api + '?action=tablas').then(function (res) {
    var sel = document.getElementById('cat-tabla');
    sel.innerHTML = (res.data || []).map(function (t) {
      return '<option value="' + esc(t.id) + '">' + esc(t.nombre) + '</option>';
    }).join('');
    return fetchJSON(api + '?action=opciones&tabla=area_trabajo');
  }).then(function (res) {
    areas = res.areas || [];
    cargos = res.cargos || [];
    llenarSelect('cat-area', areas);
    llenarSelect('cat-cargo', cargos);
    cargar();
  }).catch(function (e) { msg(e.message, false); });

  document.getElementById('cat-tabla').addEventListener('change', function () {
    page = 1;
    document.getElementById('cat-titulo').textContent = this.options[this.selectedIndex].text;
    document.getElementById('panel-cat-form').style.display = 'none';
    cargar();
  });
  document.getElementById('cat-q').addEventListener('input', function () { page = 1; cargar(); });
  document.getElementById('cat-nuevo').addEventListener('click', function () { abrir(null); });
  document.getElementById('cat-cancelar').addEventListener('click', function () {
    document.getElementById('panel-cat-form').style.display = 'none';
  });
  document.querySelector('#tabla-cat tbody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('.cat-edit');
    if (!btn) return;
    abrir(JSON.parse(btn.getAttribute('data-row')));
  });
  document.getElementById('form-cat').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var t = tabla();
    var fd = new FormData();
    fd.append('action', 'guardar');
    fd.append('csrf_token', window.ADMIN_CSRF || '');
    fd.append('tabla', t);
    fd.append('id', document.getElementById('cat-id').value);
    fd.append('codigo', document.getElementById('cat-codigo').value);
    fd.append('descripcion', document.getElementById('cat-desc').value);
    fd.append('estado', document.getElementById('cat-estado').value);
    if (t === 'personal') {
      fd.append('nombres', document.getElementById('cat-nombres').value);
      fd.append('apellido_paterno', document.getElementById('cat-pat').value);
      fd.append('apellido_materno', document.getElementById('cat-mat').value);
      fd.append('id_area_trabajo', document.getElementById('cat-area').value);
      fd.append('id_cargo', document.getElementById('cat-cargo').value);
    }
    if (t === 'parte') {
      fd.append('tipo_persona', document.getElementById('cat-persona').value);
      fd.append('numero_doc', document.getElementById('cat-doc').value);
      fd.append('razon_social', document.getElementById('cat-razon').value);
      fd.append('nombres', document.getElementById('cat-pnombres').value);
      fd.append('ape_paterno', document.getElementById('cat-ppat').value);
      fd.append('ape_materno', document.getElementById('cat-pmat').value);
      fd.append('direccion', document.getElementById('cat-dir').value);
      fd.append('telefono', document.getElementById('cat-tel').value);
      fd.append('correo', document.getElementById('cat-correo').value);
    }
    fetchJSON(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (res) {
      msg(res.msg, true);
      document.getElementById('panel-cat-form').style.display = 'none';
      cargar();
    }).catch(function (e) { msg(e.message, false); });
  });
})();
