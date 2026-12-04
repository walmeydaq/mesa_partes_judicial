(function () {
  'use strict';

  var api = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/trabaja_con_nosotros_model.php')
    : 'models/trabaja_con_nosotros_model.php';
  var cvUrlBase = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/trabaja_cv_download.php')
    : 'models/trabaja_cv_download.php';

  var postPage = 1;
  var postPerPage = 15;
  var postOrden = { col: 'fecha_registro', dir: 'DESC' };
  var puestoPage = 1;
  var puestoPerPage = 15;
  var allPuestos = [];

  function csrf() {
    return window.ADMIN_CSRF || document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  function msg(text, ok) {
    var el = document.getElementById('tcn-msg');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    setTimeout(function () { el.style.display = 'none'; }, 5000);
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

  function fdBase() {
    var fd = new FormData();
    fd.append('csrf_token', csrf());
    return fd;
  }

  function showTab(tab) {
    var post = document.getElementById('tcn-panel-postulaciones');
    var puestos = document.getElementById('tcn-panel-puestos');
    var btnPost = document.getElementById('tcn-tab-postulaciones');
    var btnPuestos = document.getElementById('tcn-tab-puestos');
    if (tab === 'puestos') {
      if (post) post.style.display = 'none';
      if (puestos) puestos.style.display = '';
      if (btnPost) { btnPost.classList.remove('active'); }
      if (btnPuestos) { btnPuestos.classList.add('active'); }
      loadPuestosList();
    } else {
      if (post) post.style.display = '';
      if (puestos) puestos.style.display = 'none';
      if (btnPost) { btnPost.classList.add('active'); }
      if (btnPuestos) { btnPuestos.classList.remove('active'); }
      showPostList();
      loadPostulaciones();
    }
  }

  function showPostList() {
    document.getElementById('tcn-list-post').style.display = '';
    document.getElementById('tcn-form-post').style.display = 'none';
  }

  function showPostForm() {
    document.getElementById('tcn-list-post').style.display = 'none';
    document.getElementById('tcn-form-post').style.display = '';
  }

  function showPuestoList() {
    document.getElementById('tcn-list-puestos').style.display = '';
    document.getElementById('tcn-form-puestos').style.display = 'none';
    document.getElementById('tcn-list-puestos').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function showPuestoForm() {
    document.getElementById('tcn-list-puestos').style.display = '';
    var panelForm = document.getElementById('tcn-form-puestos');
    panelForm.style.display = '';
    setTimeout(function () { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
  }

  function loadPuestosOpciones() {
    return fetchJSON(api + '?action=puestos_opciones').then(function (d) {
      if (!d.ok) return;
      allPuestos = d.data || [];
      var sel = document.getElementById('tcn-f-puesto');
      if (sel) {
        var cur = sel.value;
        sel.innerHTML = '<option value="">Todos</option>' + allPuestos.map(function (p) {
          return '<option value="' + p.id_puesto + '">' + esc(p.nombre) + (p.estado === 'inactivo' ? ' (inactivo)' : '') + '</option>';
        }).join('');
        sel.value = cur;
      }
    });
  }

  function paintPostPuestos(selectedIds) {
    selectedIds = (selectedIds || []).map(Number);
    var box = document.getElementById('tcn-post-puestos');
    if (!box) return;
    box.innerHTML = allPuestos.map(function (p) {
      var checked = selectedIds.indexOf(Number(p.id_puesto)) >= 0 ? ' checked' : '';
      return (
        '<label style="display:flex;gap:8px;align-items:center;margin:0;">' +
          '<input type="checkbox" name="puestos[]" value="' + p.id_puesto + '"' + checked + '>' +
          '<span>' + esc(p.nombre) + (p.estado === 'inactivo' ? ' <em>(inactivo)</em>' : '') + '</span>' +
        '</label>'
      );
    }).join('') || (typeof AdminEmptyState !== 'undefined'
      ? AdminEmptyState.html({ icon: 'fas fa-briefcase', message: 'No hay puestos registrados.' })
      : '<p style="text-align:center;">No hay puestos registrados.</p>');
  }

  function paintPagination(containerId, pag, onPage, onPerPage, pageVar) {
    var container = document.getElementById(containerId);
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? pageVar,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? 15,
      allowedPerPage: [15, 25, 50, 100],
      onPageChange: onPage,
      onPerPageChange: onPerPage,
    });
  }

  function loadPostulaciones() {
    var params = new URLSearchParams({
      action: 'postulaciones_listar',
      page: String(postPage),
      per_page: String(postPerPage),
      sort: postOrden.col,
      dir: postOrden.dir,
      q: document.getElementById('tcn-f-q')?.value || '',
      estado: document.getElementById('tcn-f-estado')?.value || '',
      id_puesto: document.getElementById('tcn-f-puesto')?.value || '',
      desde: document.getElementById('tcn-f-desde')?.value || '',
      hasta: document.getElementById('tcn-f-hasta')?.value || '',
    });
    var tbody = document.querySelector('#tcn-tabla-post tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="7">Cargando…</td></tr>';

    fetchJSON(api + '?' + params.toString()).then(function (d) {
      if (!d.ok) {
        msg(d.msg || 'Error al listar', false);
        return;
      }
      var rows = d.data || [];
      if (!tbody) return;
      if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-user-tie', 'Sin postulaciones.');
      } else {
        tbody.innerHTML = rows.map(function (r) {
          return (
            '<tr>' +
              '<td>' + esc(r.fecha_registro || '') + '</td>' +
              '<td>' + esc((r.nombres || '') + ' ' + (r.apellidos || '')) + '<br><small>' + esc(r.email || '') + '</small></td>' +
              '<td>' + esc(r.dni || '') + '</td>' +
              '<td>' + esc(r.puestos_texto || '—') + '</td>' +
              '<td>' + esc(r.estado_revision || '') + '</td>' +
              '<td>' + esc(r.nota || '—') + '</td>' +
              '<td><button type="button" class="btn secondary small tcn-ver-post" data-id="' + r.id_postulacion + '" title="Ver" aria-label="Ver"><i class="fas fa-eye" aria-hidden="true"></i></button></td>' +
            '</tr>'
          );
        }).join('');
      }
      paintPagination('tcn-pagination-post', d.pagination, function (p) {
        postPage = p;
        loadPostulaciones();
      }, function (n) {
        postPerPage = n;
        postPage = 1;
        loadPostulaciones();
      }, postPage);
    }).catch(function (e) {
      msg(e.message || 'Error', false);
    });
  }

  function openPostulacion(id) {
    fetchJSON(api + '?action=postulacion_obtener&id_postulacion=' + encodeURIComponent(id)).then(function (d) {
      if (!d.ok || !d.data) {
        msg(d.msg || 'No se pudo cargar', false);
        return;
      }
      var r = d.data;
      document.getElementById('tcn-post-id').value = r.id_postulacion;
      document.getElementById('tcn-post-nombres').value = r.nombres || '';
      document.getElementById('tcn-post-apellidos').value = r.apellidos || '';
      document.getElementById('tcn-post-dni').value = r.dni || '';
      document.getElementById('tcn-post-email').value = r.email || '';
      document.getElementById('tcn-post-telefono').value = r.telefono || '';
      document.getElementById('tcn-post-fecha').value = r.fecha_registro || '';
      document.getElementById('tcn-post-mensaje').value = r.mensaje || '';
      document.getElementById('tcn-post-estado').value = r.estado_revision || 'nuevo';
      document.getElementById('tcn-post-nota').value = r.nota || '';
      document.getElementById('tcn-post-obs').value = r.observacion || '';
      document.getElementById('tcn-post-cv-nombre').textContent = r.cv_nombre_original || '';
      var link = document.getElementById('tcn-post-cv-link');
      if (link) {
        if (r.cv_disponible) {
          link.href = cvUrlBase + '?id_postulacion=' + encodeURIComponent(r.id_postulacion);
          link.style.display = '';
        } else {
          link.href = '#';
          link.style.display = 'none';
        }
      }
      paintPostPuestos(r.puestos_ids || []);
      showPostForm();
    });
  }

  function loadPuestosList() {
    var params = new URLSearchParams({
      action: 'puestos_listar',
      page: String(puestoPage),
      per_page: String(puestoPerPage),
      q: document.getElementById('tcn-pf-q')?.value || '',
      estado: document.getElementById('tcn-pf-estado')?.value || '',
    });
    var tbody = document.querySelector('#tcn-tabla-puestos tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="4">Cargando…</td></tr>';
    fetchJSON(api + '?' + params.toString()).then(function (d) {
      if (!d.ok) {
        msg(d.msg || 'Error', false);
        return;
      }
      var rows = d.data || [];
      if (!tbody) return;
      if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(4, 'fas fa-briefcase', 'Sin puestos.');
      } else {
        tbody.innerHTML = rows.map(function (r) {
          return (
            '<tr>' +
              '<td>' + esc(r.id_puesto) + '</td>' +
              '<td>' + esc(r.nombre) + '</td>' +
              '<td>' + esc(r.estado) + '</td>' +
              '<td>' +
                '<button type="button" class="btn secondary small tcn-edit-puesto" data-id="' + r.id_puesto + '" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button> ' +
                '<button type="button" class="btn danger small tcn-del-puesto" data-id="' + r.id_puesto + '" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
      }
      paintPagination('tcn-pagination-puestos', d.pagination, function (p) {
        puestoPage = p;
        loadPuestosList();
      }, function (n) {
        puestoPerPage = n;
        puestoPage = 1;
        loadPuestosList();
      }, puestoPage);
      loadPuestosOpciones();
    });
  }

  function resetPuestoForm() {
    document.getElementById('tcn-puesto-id').value = '0';
    document.getElementById('tcn-puesto-nombre').value = '';
    document.getElementById('tcn-puesto-estado').value = 'vigente';
    document.getElementById('tcn-puesto-desc').value = '';
    document.getElementById('tcn-puesto-form-title').textContent = 'Nuevo puesto';
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadPuestosOpciones().then(function () {
      loadPostulaciones();
    });

    document.getElementById('tcn-tab-postulaciones')?.addEventListener('click', function () { showTab('postulaciones'); });
    document.getElementById('tcn-tab-puestos')?.addEventListener('click', function () { showTab('puestos'); });

    document.getElementById('tcn-btn-filtrar-post')?.addEventListener('click', function () {
      postPage = 1;
      loadPostulaciones();
    });
    document.getElementById('tcn-btn-limpiar-post')?.addEventListener('click', function () {
      ['tcn-f-q', 'tcn-f-puesto', 'tcn-f-estado', 'tcn-f-desde', 'tcn-f-hasta'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = '';
      });
      postPage = 1;
      loadPostulaciones();
    });
    document.getElementById('tcn-btn-refresh-post')?.addEventListener('click', loadPostulaciones);
    document.getElementById('tcn-btn-volver-post')?.addEventListener('click', function () {
      showPostList();
      loadPostulaciones();
    });

    document.querySelector('#tcn-tabla-post')?.addEventListener('click', function (e) {
      var btn = e.target.closest('.tcn-ver-post');
      if (btn) openPostulacion(btn.getAttribute('data-id'));
    });

    document.querySelectorAll('#tcn-tabla-post th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (!col) return;
        if (postOrden.col === col) {
          postOrden.dir = postOrden.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          postOrden.col = col;
          postOrden.dir = 'DESC';
        }
        loadPostulaciones();
      });
    });

    document.getElementById('form-tcn-post')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = fdBase();
      fd.append('action', 'postulacion_guardar');
      fd.append('id_postulacion', document.getElementById('tcn-post-id').value);
      fd.append('estado_revision', document.getElementById('tcn-post-estado').value);
      fd.append('nota', document.getElementById('tcn-post-nota').value);
      fd.append('observacion', document.getElementById('tcn-post-obs').value);
      document.querySelectorAll('#tcn-post-puestos input[name="puestos[]"]:checked').forEach(function (el) {
        fd.append('puestos[]', el.value);
      });
      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {
        msg(d.msg || (d.ok ? 'Guardado' : 'Error'), !!d.ok);
        if (d.ok) {
          showPostList();
          loadPostulaciones();
        }
      }).catch(function (err) {
        msg(err.message || 'Error', false);
      });
    });

    document.getElementById('tcn-btn-filtrar-puestos')?.addEventListener('click', function () {
      puestoPage = 1;
      loadPuestosList();
    });
    document.getElementById('tcn-btn-nuevo-puesto')?.addEventListener('click', function () {
      resetPuestoForm();
      showPuestoForm();
    });
    document.getElementById('tcn-btn-volver-puesto')?.addEventListener('click', function () {
      showPuestoList();
      loadPuestosList();
    });

    document.querySelector('#tcn-tabla-puestos')?.addEventListener('click', function (e) {
      var edit = e.target.closest('.tcn-edit-puesto');
      var del = e.target.closest('.tcn-del-puesto');
      if (edit) {
        fetchJSON(api + '?action=puesto_obtener&id_puesto=' + encodeURIComponent(edit.getAttribute('data-id'))).then(function (d) {
          if (!d.ok || !d.data) {
            msg(d.msg || 'Error', false);
            return;
          }
          document.getElementById('tcn-puesto-id').value = d.data.id_puesto;
          document.getElementById('tcn-puesto-nombre').value = d.data.nombre || '';
          document.getElementById('tcn-puesto-estado').value = d.data.estado || 'vigente';
          document.getElementById('tcn-puesto-desc').value = d.data.descripcion || '';
          document.getElementById('tcn-puesto-form-title').textContent = 'Editar puesto';
          showPuestoForm();
        });
      }
      if (del) {
        if (!confirm('¿Eliminar o desactivar este puesto?')) return;
        var fd = fdBase();
        fd.append('action', 'puesto_eliminar');
        fd.append('id_puesto', del.getAttribute('data-id'));
        fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {
          msg(d.msg || (d.ok ? 'Listo' : 'Error'), !!d.ok);
          if (d.ok) loadPuestosList();
        });
      }
    });

    document.getElementById('form-tcn-puesto')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = fdBase();
      fd.append('action', 'puesto_guardar');
      fd.append('id_puesto', document.getElementById('tcn-puesto-id').value);
      fd.append('nombre', document.getElementById('tcn-puesto-nombre').value);
      fd.append('estado', document.getElementById('tcn-puesto-estado').value);
      fd.append('descripcion', document.getElementById('tcn-puesto-desc').value);
      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {
        msg(d.msg || (d.ok ? 'Guardado' : 'Error'), !!d.ok);
        if (d.ok) {
          showPuestoList();
          loadPuestosList();
        }
      });
    });
  });
})();
