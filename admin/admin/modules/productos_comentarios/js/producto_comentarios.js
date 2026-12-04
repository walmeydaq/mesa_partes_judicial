(function () {
'use strict';

const API_COMENTARIOS = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/producto_comentarios_model.php')
  : 'models/producto_comentarios_model.php';
const panelListado = document.getElementById('panel-listado');
const panelResponder = document.getElementById('panel-responder');
const msgBox = document.getElementById('coment-msg');

let paginaActual = 1;
let perPage = 15;
let filtros = { estado: '', q: '' };
let ordenActual = { col: 'fecha_comentario', dir: 'DESC' };
let moduleFilters = null;

function esc(str) {
  if (typeof escapeHtml === 'function') return escapeHtml(str);
  if (str == null) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-comentarios th.sortable').forEach((th) => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function adminEmptyHtml(icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.html({ icon: icon, message: message })
    : '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}



function truncar(texto, max) {
  const t = String(texto || '').trim();
  if (t.length <= max) return t;
  return t.slice(0, max) + '…';
}

function showMsg(text, ok) {
  if (!msgBox) return;
  msgBox.textContent = text;
  msgBox.className = 'admin-message ' + (ok ? 'success' : 'error');
  msgBox.style.display = 'block';
  setTimeout(() => { msgBox.style.display = 'none'; }, 4000);
}

function mostrarListado() {
  if (panelListado) panelListado.style.display = 'block';
  if (panelResponder) panelResponder.style.display = 'none';
}

function mostrarResponder() {
  if (panelListado) panelListado.style.display = 'none';
  if (panelResponder) {
    panelResponder.style.display = 'block';
    panelResponder.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

async function fetchJSON(url, options) {
  const res = await fetch(url, options);
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch (e) {
    console.error('JSON inválido:', text);
    throw new Error('Respuesta inválida del servidor');
  }
}

function paintPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') return;
  AdminPagination.render(container, {
    currentPage: data.page || paginaActual,
    totalPages: data.total_pages || 1,
    totalItems: data.total_items || 0,
    perPage: data.per_page || perPage,
    allowedPerPage: [15, 25, 50, 100],
    onPageChange: (p) => {
      paginaActual = p;
      cargarComentarios(p);
    },
    onPerPageChange: (n) => {
      perPage = n;
      paginaActual = 1;
      cargarComentarios(1);
    },
  });
}

async function cargarComentarios(page) {
  paginaActual = page || 1;
  const params = new URLSearchParams({
    action: 'list',
    page: String(paginaActual),
    per_page: String(perPage),
    sort: ordenActual.col,
    dir: ordenActual.dir,
  });
  if (filtros.estado) params.set('estado', filtros.estado);
  if (filtros.q) params.set('q', filtros.q);

  const tbody = document.querySelector('#tabla-comentarios tbody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="6">Cargando...</td></tr>';

  try {
    const data = await fetchJSON(`${API_COMENTARIOS}?${params.toString()}`);
    if (!data.ok) throw new Error(data.msg || 'Error al cargar');

    actualizarIconosOrden();
    if (!tbody) return;
    tbody.innerHTML = '';

    const items = data.items || [];
    if (!items.length) {
      tbody.innerHTML = adminEmptyRow(6, 'fas fa-inbox', 'No hay comentarios.');
    } else {
      items.forEach((c) => {
        const tr = document.createElement('tr');
        const badgeClass = c.estado === 'respondido' ? 'badge-success' : 'badge-warning';
        tr.innerHTML = `
          <td>${esc(c.fecha_comentario || '—')}</td>
          <td>${esc((c.usuario || '').trim() || '—')}<br><small style="color:#888;">${esc(c.usuario_email || '')}</small></td>
          <td>${esc(c.producto || '—')}</td>
          <td title="${esc(c.comentario || '')}">${esc(truncar(c.comentario, 80))}</td>
          <td><span class="badge ${badgeClass}">${esc(c.estado || '—')}</span></td>
          <td class="admin-table__actions">
            <button type="button" class="btn secondary small btn-responder" data-id="${esc(c.id_comentario)}" title="Responder" aria-label="Responder"><i class="fas fa-reply" aria-hidden="true"></i></button>
          </td>`;
        tbody.appendChild(tr);
      });
    }

    paintPagination(data);
  } catch (e) {
    console.error(e);
    if (tbody) tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', 'Error al cargar comentarios.');
  }
}

async function abrirResponder(id) {
  const idNum = parseInt(id, 10);
  if (!idNum) return;

  try {
    const data = await fetchJSON(`${API_COMENTARIOS}?action=get&id=${idNum}`);
    if (!data.ok || !data.item) throw new Error(data.msg || 'No encontrado');

    const c = data.item;
    document.getElementById('resp-id').value = c.id_comentario;
    document.getElementById('resp-texto').value = c.respuesta_admin || '';

    const det = document.getElementById('responder-detalle');
    if (det) {
      det.innerHTML = `
        <p><strong>Producto:</strong> ${esc(c.producto)}</p>
        <p><strong>Usuario:</strong> ${esc((c.usuario || '').trim())} (${esc(c.usuario_email || '')})</p>
        <p><strong>Fecha:</strong> ${esc(c.fecha_comentario || '—')}</p>
        <p><strong>Comentario:</strong></p>
        <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:12px;white-space:pre-wrap;">${esc(c.comentario || '')}</div>
        ${c.respuesta_admin ? `<p style="margin-top:12px;"><strong>Respuesta actual:</strong></p><div style="background:#ecfdf5;border:1px solid #bbf7d0;border-radius:8px;padding:12px;white-space:pre-wrap;">${esc(c.respuesta_admin)}</div>` : ''}
      `;
    }

    mostrarResponder();
  } catch (e) {
    showMsg(e.message || 'No se pudo cargar el comentario', false);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const filtersRoot = document.querySelector('[data-admin-filters]');
  moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
    ? filtersRoot._adminFiltersInstance
    : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

  document.getElementById('btn-filtrar')?.addEventListener('click', () => {
    filtros.estado = document.getElementById('f-estado')?.value || '';
    filtros.q = document.getElementById('f-busqueda')?.value.trim() || '';
    cargarComentarios(1);
    moduleFilters?.refreshBadge();
  });

  document.getElementById('btn-limpiar')?.addEventListener('click', () => {
    filtros = { estado: '', q: '' };
    const fEst = document.getElementById('f-estado');
    const fBus = document.getElementById('f-busqueda');
    if (fEst) fEst.value = '';
    if (fBus) fBus.value = '';
    cargarComentarios(1);
    moduleFilters?.refreshBadge();
  });

  document.getElementById('btn-volver-listado')?.addEventListener('click', mostrarListado);
  document.getElementById('btn-cancelar-responder')?.addEventListener('click', mostrarListado);

  document.querySelectorAll('#tabla-comentarios th.sortable').forEach((th) => {
    th.addEventListener('click', () => {
      const col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'ASC';
      }
      paginaActual = 1;
      cargarComentarios(1);
    });
  });

  document.querySelector('#tabla-comentarios tbody')?.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-responder');
    if (!btn) return;
    abrirResponder(btn.getAttribute('data-id'));
  });

  document.getElementById('form-responder')?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    fd.append('action', 'respond');
    if (window.ADMIN_CSRF) fd.set('csrf_token', window.ADMIN_CSRF);

    try {
      const data = await fetchJSON(API_COMENTARIOS, { method: 'POST', body: fd });
      if (!data.ok) throw new Error(data.msg || 'Error al guardar');
      showMsg(data.msg || 'Respuesta guardada', true);
      mostrarListado();
      cargarComentarios(paginaActual);
    } catch (e) {
      showMsg(e.message || 'Error al guardar', false);
    }
  });

  const params = new URLSearchParams(window.location.search);
  const responderId = params.get('responder');
  cargarComentarios(1).then(() => {
    if (responderId) abrirResponder(responderId);
  });
});
})();
