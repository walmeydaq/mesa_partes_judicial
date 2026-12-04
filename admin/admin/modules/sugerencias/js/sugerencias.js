(function () {
'use strict';

const API = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/sugerencias_model.php')
  : 'models/sugerencias_model.php';

const TIPO_LABEL = {
  sugerencia: 'Sugerencia',
  recomendacion: 'Recomendación',
  mejora: 'Mejora',
};
const ESTADO_LABEL = {
  pendiente: 'Pendiente',
  leida: 'Leída',
  archivada: 'Archivada',
};

function esc(str) {
  if (typeof escapeHtml === 'function') return escapeHtml(str);
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
}

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let page = 1;
let perPage = 15;
let cache = {};
let filtros = { busqueda: '', tipo: '', estado: '', fecha_desde: '', fecha_hasta: '' };
let ordenActual = { col: 'fecha_envio', dir: 'DESC' };
let moduleFilters = null;
let modalId = 0;

async function fetchJSON(url, options = {}) {
  const res = await fetch(url, { credentials: 'same-origin', ...options });
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch (err) {
    console.error('Respuesta no JSON:', text);
    throw new Error('Respuesta inválida del servidor');
  }
}

function leerFiltros() {
  return {
    busqueda: document.getElementById('sug-f-busqueda')?.value?.trim() ?? '',
    tipo: document.getElementById('sug-f-tipo')?.value ?? '',
    estado: document.getElementById('sug-f-estado')?.value ?? '',
    fecha_desde: document.getElementById('sug-f-desde')?.value ?? '',
    fecha_hasta: document.getElementById('sug-f-hasta')?.value ?? '',
  };
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-sugerencias th.sortable').forEach((th) => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function paintPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') return;
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? page,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? 0,
    perPage: data.per_page ?? data.limit ?? perPage,
    allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
    onPageChange: (p) => {
      page = p;
      cargar();
    },
    onPerPageChange: (n) => {
      perPage = n;
      page = 1;
      cargar();
    },
  });
}

async function cargar() {
  const tbody = document.querySelector('#tabla-sugerencias tbody');
  const pagBox = document.getElementById('pagination-container');
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
  if (pagBox) pagBox.innerHTML = '';

  try {
    const params = new URLSearchParams({
      action: 'list',
      page: String(page),
      per_page: String(perPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (filtros.busqueda) params.set('busqueda', filtros.busqueda);
    if (filtros.tipo) params.set('tipo', filtros.tipo);
    if (filtros.estado) params.set('estado', filtros.estado);
    if (filtros.fecha_desde) params.set('fecha_desde', filtros.fecha_desde);
    if (filtros.fecha_hasta) params.set('fecha_hasta', filtros.fecha_hasta);

    const data = await fetchJSON(API + '?' + params.toString());
    if (!data.ok) throw new Error(data.msg || 'Error al cargar');

    perPage = data.per_page ?? data.limit ?? perPage;
    actualizarIconosOrden();
    tbody.innerHTML = '';
    cache = {};

    if (!data.items || data.items.length === 0) {
      tbody.innerHTML = adminEmptyRow(6, 'fas fa-lightbulb', 'No hay sugerencias.');
      paintPagination(data);
      return;
    }

    data.items.forEach((m) => {
      cache[m.id_sugerencia] = m;
      const tr = document.createElement('tr');
      const fecha = new Date(m.fecha_envio).toLocaleString('es-PE');
      const previewSrc = (m.titulo && String(m.titulo).trim()) ? m.titulo : m.mensaje;
      const preview = previewSrc.length > 48 ? previewSrc.substring(0, 48) + '...' : previewSrc;
      const tipoLabel = TIPO_LABEL[m.tipo] || m.tipo;
      const estadoLabel = ESTADO_LABEL[m.estado] || m.estado;

      tr.innerHTML = `
        <td style="font-size:0.85rem; color:#666;">${esc(fecha)}</td>
        <td>${esc(tipoLabel)}</td>
        <td>
          <strong>${esc(m.nombre)}</strong><br>
          <small style="color:#888;">${esc(m.email)}</small>
        </td>
        <td style="color:#4b5563; max-width:220px;">
          ${esc(preview)}${m.url_imagen ? ' <i class="fas fa-image" title="Con imagen" style="color:#B9984B;"></i>' : ''}
        </td>
        <td>${esc(estadoLabel)}</td>
        <td>
          <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap; justify-content:center;">
            <button type="button" class="btn small primary" title="Ver" data-sug-action="ver" data-id="${esc(m.id_sugerencia)}"><i class="fas fa-eye"></i></button>
            <button type="button" class="btn small danger" title="Eliminar" data-sug-action="eliminar" data-id="${esc(m.id_sugerencia)}"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });

    paintPagination(data);
  } catch (err) {
    console.error(err);
    tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', 'Error al cargar datos');
    if (pagBox) pagBox.innerHTML = '';
  }
}

function abrirModal(m) {
  modalId = parseInt(m.id_sugerencia, 10) || 0;
  const modal = document.getElementById('modal-sugerencia');
  const content = document.getElementById('modal-body-content');
  const btnWsp = document.getElementById('btn-whatsapp-modal');
  const selEstado = document.getElementById('modal-estado');
  if (selEstado) selEstado.value = m.estado || 'pendiente';

  content.innerHTML = `
    <div class="msg-detail-grid">
      <div>
        <span class="msg-label">Remitente:</span>
        <span class="msg-value">${esc(m.nombre)}</span>
      </div>
      <div>
        <span class="msg-label">Fecha:</span>
        <span class="msg-value">${esc(new Date(m.fecha_envio).toLocaleString('es-PE'))}</span>
      </div>
      <div>
        <span class="msg-label">Email:</span>
        <span class="msg-value">${esc(m.email)}</span>
      </div>
      <div>
        <span class="msg-label">Celular:</span>
        <span class="msg-value">${esc(m.celular || '-')}</span>
      </div>
      <div>
        <span class="msg-label">Tipo:</span>
        <span class="msg-value">${esc(TIPO_LABEL[m.tipo] || m.tipo)}</span>
      </div>
      <div class="msg-row-full">
        <span class="msg-label">Título:</span>
        <span class="msg-value">${esc(m.titulo || '—')}</span>
      </div>
      <div class="msg-row-full">
        <span class="msg-label">Mensaje:</span>
        <div class="msg-body-text">${esc(m.mensaje)}</div>
      </div>
      ${m.url_imagen ? `
      <div class="msg-row-full">
        <span class="msg-label">Imagen:</span>
        <div style="margin-top:8px;">
          <a href="/${esc(String(m.url_imagen).replace(/^\/+/, ''))}" target="_blank" rel="noopener noreferrer">
            <img src="/${esc(String(m.url_imagen).replace(/^\/+/, ''))}" alt="Adjunto" style="max-width:100%; max-height:280px; border-radius:8px; border:1px solid #e5e7eb;">
          </a>
        </div>
      </div>` : ''}
    </div>
  `;

  const cleanTel = (m.celular || '').replace(/\D/g, '');
  if (cleanTel.length >= 9) {
    const numeroFinal = cleanTel.startsWith('51') ? cleanTel : '51' + cleanTel;
    const texto = encodeURIComponent(`Hola ${m.nombre}, recibimos tu sugerencia en Chincha.pe.`);
    btnWsp.href = `https://wa.me/${numeroFinal}?text=${texto}`;
    btnWsp.style.display = 'inline-flex';
  } else {
    btnWsp.style.display = 'none';
  }

  modal.style.display = 'flex';

  if (m.estado === 'pendiente') {
    guardarEstado(modalId, 'leida', false).then(() => {
      if (cache[modalId]) cache[modalId].estado = 'leida';
      if (selEstado) selEstado.value = 'leida';
      cargar();
    }).catch(() => {});
  }
}

function cerrarModal() {
  document.getElementById('modal-sugerencia').style.display = 'none';
  modalId = 0;
}

async function guardarEstado(id, estado, reload = true) {
  const formData = new FormData();
  formData.append('action', 'estado');
  formData.append('id_sugerencia', String(id));
  formData.append('estado', estado);
  const data = await fetchJSON(API, { method: 'POST', body: formData });
  if (!data.ok) throw new Error(data.msg || 'No se pudo actualizar');
  if (reload) cargar();
  return data;
}

async function eliminar(id) {
  if (!confirm('¿Eliminar esta sugerencia de forma permanente?')) return;
  const formData = new FormData();
  formData.append('action', 'delete');
  formData.append('id_sugerencia', String(id));
  try {
    const data = await fetchJSON(API, { method: 'POST', body: formData });
    if (data.ok) {
      if (modalId === id) cerrarModal();
      cargar();
    } else {
      alert(data.msg || 'Error al eliminar');
    }
  } catch (err) {
    alert(err.message);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const filtersRoot = document.querySelector('[data-admin-filters]');
  moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
    ? filtersRoot._adminFiltersInstance
    : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

  filtros = leerFiltros();
  cargar();

  document.getElementById('btn-actualizar-sugerencias')?.addEventListener('click', () => {
    page = 1;
    cargar();
  });

  document.getElementById('sug-btn-filtrar')?.addEventListener('click', () => {
    filtros = leerFiltros();
    page = 1;
    cargar();
    moduleFilters?.refreshBadge();
  });

  document.getElementById('sug-btn-limpiar')?.addEventListener('click', () => {
    ['sug-f-busqueda', 'sug-f-tipo', 'sug-f-estado', 'sug-f-desde', 'sug-f-hasta'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    filtros = leerFiltros();
    page = 1;
    cargar();
    moduleFilters?.refreshBadge();
  });

  document.querySelector('#tabla-sugerencias tbody')?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-sug-action]');
    if (!btn) return;
    const action = btn.getAttribute('data-sug-action');
    const id = parseInt(btn.getAttribute('data-id') || '0', 10);
    if (!id) return;
    if (action === 'ver') {
      const row = cache[id];
      if (row) abrirModal(row);
    } else if (action === 'eliminar') {
      eliminar(id);
    }
  });

  document.getElementById('btn-close-modal')?.addEventListener('click', cerrarModal);
  document.getElementById('btn-cerrar-modal-action')?.addEventListener('click', cerrarModal);
  document.getElementById('btn-guardar-estado')?.addEventListener('click', async () => {
    if (!modalId) return;
    const estado = document.getElementById('modal-estado')?.value || 'pendiente';
    try {
      await guardarEstado(modalId, estado, true);
      if (cache[modalId]) cache[modalId].estado = estado;
      alert('Estado actualizado.');
    } catch (err) {
      alert(err.message);
    }
  });

  window.onclick = function (event) {
    const modal = document.getElementById('modal-sugerencia');
    if (event.target === modal) cerrarModal();
  };

  document.querySelectorAll('#tabla-sugerencias th.sortable').forEach((th) => {
    th.addEventListener('click', () => {
      const col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = col === 'fecha_envio' ? 'DESC' : 'ASC';
      }
      page = 1;
      cargar();
    });
  });
});
})();
