(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/copias_seguridad_model.php')
    : 'models/copias_seguridad_model.php';

  var TIPO_LABEL = { bd: 'Base de datos', archivos: 'Archivos', completo: 'Completo' };
  var ESTADO_LABEL = { ok: 'Correcta', error: 'Error' };
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var page = 1;
  var perPage = 15;
  var filtros = { tipo: '', estado: '' };
  var ordenActual = { col: 'fecha_creacion', dir: 'DESC' };
  var msgEl = document.getElementById('cs-msg');
  var restoreTarget = null;

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
  }

  function showMsg(text, isError) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'admin-message' + (isError ? ' error' : ' success');
    msgEl.style.display = 'block';
    msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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

  function formatFecha(value) {
    if (!value) return '';
    var d = new Date(String(value).replace(' ', 'T'));
    if (isNaN(d.getTime())) return esc(value);
    var pad = function (n) { return String(n).padStart(2, '0'); };
    return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() +
      ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }

  function downloadUrl(id, parte) {
    return API + '?action=descargar&id_copia=' + encodeURIComponent(id) + '&parte=' + encodeURIComponent(parte);
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-cs th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintPagination(meta) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: meta.page ?? page,
      totalPages: meta.total_pages ?? 1,
      totalItems: meta.total_items ?? 0,
      perPage: meta.per_page ?? perPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        cargar();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        cargar();
      },
    });
  }

  function accionesHtml(row) {
    var html = '<div style="display:flex;gap:4px;justify-content:center;flex-wrap:wrap;">';
    if (row.tiene_bd) {
      html += '<a class="btn small" href="' + esc(downloadUrl(row.id_copia, 'bd')) + '" title="Descargar base de datos"><i class="fas fa-database" aria-hidden="true"></i></a>';
    }
    if (row.tiene_archivos) {
      html += '<a class="btn small" href="' + esc(downloadUrl(row.id_copia, 'archivos')) + '" title="Descargar archivos"><i class="fas fa-file-zipper" aria-hidden="true"></i></a>';
    }
    if (row.estado === 'ok' && (row.tiene_bd || row.tiene_archivos)) {
      html += '<button type="button" class="btn small" data-cs-restore="' + esc(row.id_copia) +
        '" data-cs-bd="' + (row.tiene_bd ? '1' : '0') +
        '" data-cs-archivos="' + (row.tiene_archivos ? '1' : '0') +
        '" title="Restaurar"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i></button>';
    }
    html += '<button type="button" class="btn small" data-cs-del="' + esc(row.id_copia) + '" title="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>';
    html += '</div>';
    return html;
  }

  function cargar() {
    var tbody = document.querySelector('#tabla-cs tbody');
    var pagBox = document.getElementById('pagination-container');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams({
      action: 'listar',
      page: String(page),
      per_page: String(perPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (filtros.tipo) params.set('tipo', filtros.tipo);
    if (filtros.estado) params.set('estado', filtros.estado);

    fetchJSON(API + '?' + params.toString())
      .then(function (data) {
        if (!data.ok) throw new Error(data.msg || 'Error al cargar');
        var rows = data.data || [];
        var meta = data.pagination || {};
        perPage = meta.per_page || perPage;
        actualizarIconosOrden();
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(7, 'fa-hard-drive', 'No hay copias de seguridad.');
          paintPagination(meta);
          return;
        }
        tbody.innerHTML = rows.map(function (row) {
          var tipo = TIPO_LABEL[row.tipo] || row.tipo;
          var estado = ESTADO_LABEL[row.estado] || row.estado;
          var user = row.usuario_nombre || '—';
          return '<tr>' +
            '<td>' + esc(formatFecha(row.fecha_creacion)) + '</td>' +
            '<td>' + esc(tipo) + '</td>' +
            '<td>' + esc(row.tamano_label || '') + '</td>' +
            '<td>' + esc(user) + '</td>' +
            '<td>' + esc(estado) + '</td>' +
            '<td>' + esc(row.mensaje || '') + '</td>' +
            '<td>' + accionesHtml(row) + '</td>' +
            '</tr>';
        }).join('');
        paintPagination(meta);
      })
      .catch(function (err) {
        tbody.innerHTML = adminEmptyRow(7, 'fa-triangle-exclamation', err.message || 'Error al cargar');
      });
  }

  function setBusy(on, label) {
    var prog = document.getElementById('cs-progress');
    var btn = document.getElementById('btn-cs-generar');
    var btnRst = document.getElementById('btn-cs-restaurar');
    if (prog) {
      prog.hidden = !on;
      prog.textContent = label || 'Procesando, espere…';
    }
    if (btn) btn.disabled = !!on;
    if (btnRst) btnRst.disabled = !!on;
  }

  document.getElementById('form-cs-generar')?.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var bd = document.getElementById('cs-incluir-bd')?.checked;
    var arch = document.getElementById('cs-incluir-archivos')?.checked;
    if (!bd && !arch) {
      showMsg('Marque base de datos y/o archivos.', true);
      return;
    }
    var fd = new FormData();
    fd.append('action', 'generar');
    fd.append('incluir_bd', bd ? '1' : '0');
    fd.append('incluir_archivos', arch ? '1' : '0');
    setBusy(true, 'Generando copia, espere…');
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        setBusy(false);
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo generar la copia.', true);
          return;
        }
        showMsg(d.msg || 'Copia generada.', false);
        page = 1;
        cargar();
      })
      .catch(function () {
        setBusy(false);
        showMsg('Error de conexión al generar la copia.', true);
      });
  });

  var tabla = document.getElementById('tabla-cs');
  tabla?.addEventListener('click', function (ev) {
    var del = ev.target.closest('[data-cs-del]');
    if (del) {
      var idDel = del.getAttribute('data-cs-del');
      if (!idDel || !confirm('¿Eliminar esta copia del servidor?')) return;
      var fd = new FormData();
      fd.append('action', 'eliminar');
      fd.append('id_copia', idDel);
      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo eliminar.', true);
            return;
          }
          showMsg(d.msg || 'Copia eliminada.', false);
          cargar();
        })
        .catch(function () {
          showMsg('Error de conexión.', true);
        });
      return;
    }
    var rst = ev.target.closest('[data-cs-restore]');
    if (rst) {
      var id = rst.getAttribute('data-cs-restore');
      var rowBtn = rst;
      openRestore(id, rowBtn);
    }
  });

  function findRowDataFromButton(btn) {
    return {
      bd: String(btn.getAttribute('data-cs-bd') || '') === '1',
      archivos: String(btn.getAttribute('data-cs-archivos') || '') === '1',
    };
  }

  function openRestore(id, btn) {
    restoreTarget = { id: id, flags: findRowDataFromButton(btn) };
    var modal = document.getElementById('modal-cs-restaurar');
    var idInput = document.getElementById('cs-restore-id');
    var bd = document.getElementById('cs-restore-bd');
    var arch = document.getElementById('cs-restore-archivos');
    var conf = document.getElementById('cs-restore-confirm');
    if (idInput) idInput.value = id;
    if (bd) {
      bd.checked = !!restoreTarget.flags.bd;
      bd.disabled = !restoreTarget.flags.bd;
    }
    if (arch) {
      arch.checked = !!restoreTarget.flags.archivos;
      arch.disabled = !restoreTarget.flags.archivos;
    }
    if (conf) conf.value = '';
    if (modal) modal.style.display = 'block';
  }

  function closeRestore() {
    var modal = document.getElementById('modal-cs-restaurar');
    if (modal) modal.style.display = 'none';
    restoreTarget = null;
  }

  document.getElementById('cs-restore-cerrar')?.addEventListener('click', closeRestore);
  document.getElementById('cs-restore-cancelar')?.addEventListener('click', closeRestore);

  document.getElementById('form-cs-restaurar')?.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var id = document.getElementById('cs-restore-id')?.value;
    var conf = document.getElementById('cs-restore-confirm')?.value || '';
    var bd = document.getElementById('cs-restore-bd')?.checked;
    var arch = document.getElementById('cs-restore-archivos')?.checked;
    if (!id) return;
    var fd = new FormData();
    fd.append('action', 'restaurar');
    fd.append('id_copia', id);
    fd.append('restaurar_bd', bd ? '1' : '0');
    fd.append('restaurar_archivos', arch ? '1' : '0');
    fd.append('confirmacion', conf);
    setBusy(true, 'Restaurando, espere…');
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        setBusy(false);
        if (!d.ok) {
          showMsg(d.msg || 'No se pudo restaurar.', true);
          return;
        }
        closeRestore();
        showMsg(d.msg || 'Restauración completada.', false);
        cargar();
      })
      .catch(function () {
        setBusy(false);
        showMsg('Error de conexión al restaurar.', true);
      });
  });

  document.querySelectorAll('#tabla-cs th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort;
      if (!col) return;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'DESC';
      }
      cargar();
    });
  });

  document.getElementById('btn-cs-actualizar')?.addEventListener('click', cargar);

  document.querySelector('[data-filters-apply]')?.addEventListener('click', function () {
    filtros.tipo = document.getElementById('cs-f-tipo')?.value || '';
    filtros.estado = document.getElementById('cs-f-estado')?.value || '';
    page = 1;
    cargar();
  });

  document.getElementById('cs-btn-limpiar')?.addEventListener('click', function () {
    var t = document.getElementById('cs-f-tipo');
    var e = document.getElementById('cs-f-estado');
    if (t) t.value = '';
    if (e) e.value = '';
    filtros = { tipo: '', estado: '' };
    page = 1;
    cargar();
  });

  cargar();
})();
