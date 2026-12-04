(function () {
'use strict';

const API_MENSAJES = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/contacto.php')
    : 'models/contacto.php';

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
let contactoPage = 1;
let contactoPerPage = 15;
let contactoCache = {};
let contactoFiltros = { busqueda: '', fecha_desde: '', fecha_hasta: '' };
let ordenActual = { col: 'fecha_envio', dir: 'DESC' };
let moduleFilters = null;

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
    busqueda: document.getElementById('contacto-f-busqueda')?.value?.trim() ?? '',
    fecha_desde: document.getElementById('contacto-f-desde')?.value ?? '',
    fecha_hasta: document.getElementById('contacto-f-hasta')?.value ?? '',
  };
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-mensajes th.sortable').forEach((th) => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function paintContactoPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') {
    return;
  }
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? contactoPage,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? 0,
    perPage: data.per_page ?? data.limit ?? contactoPerPage,
    allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
    onPageChange: (p) => {
      contactoPage = p;
      cargarMensajes();
    },
    onPerPageChange: (n) => {
      contactoPerPage = n;
      contactoPage = 1;
      cargarMensajes();
    },
  });
}

async function cargarMensajes() {
  const tbody = document.querySelector('#tabla-mensajes tbody');
  const pagBox = document.getElementById('pagination-container');
  tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando mensajes...</td></tr>';
  if (pagBox) {
    pagBox.innerHTML = '';
  }

  try {
    const params = new URLSearchParams({
      action: 'list',
      page: String(contactoPage),
      per_page: String(contactoPerPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (contactoFiltros.busqueda) params.set('busqueda', contactoFiltros.busqueda);
    if (contactoFiltros.fecha_desde) params.set('fecha_desde', contactoFiltros.fecha_desde);
    if (contactoFiltros.fecha_hasta) params.set('fecha_hasta', contactoFiltros.fecha_hasta);

    const data = await fetchJSON(API_MENSAJES + '?' + params.toString());

    if (!data.ok) throw new Error(data.msg || 'Error al cargar mensajes');

    contactoPerPage = data.per_page ?? data.limit ?? contactoPerPage;
    actualizarIconosOrden();

    tbody.innerHTML = '';
    contactoCache = {};

    if (!data.mensajes || data.mensajes.length === 0) {
      tbody.innerHTML = adminEmptyRow(7, 'fas fa-inbox', 'No hay mensajes de contacto.');
      paintContactoPagination(data);
      return;
    }

    data.mensajes.forEach(m => {
      contactoCache[m.id_contacto] = m;
      const tr = document.createElement('tr');
      
      const fecha = new Date(m.fecha_envio).toLocaleString('es-PE');
      const mensajeCortoRaw = m.mensaje.length > 40 ? m.mensaje.substring(0, 40) + '...' : m.mensaje;
      const mensajeCorto = esc(mensajeCortoRaw);
      const asuntoRaw = m.asunto || '—';
      const asuntoCorto = asuntoRaw.length > 36 ? asuntoRaw.substring(0, 36) + '...' : asuntoRaw;
      
      const tel = m.celular || '';
      const cleanTel = tel.replace(/\D/g, ''); 
      let linkWsp = '#';
      let styleWsp = 'opacity:0.45; pointer-events:none; cursor:not-allowed; background:#e5e7eb; color:#9ca3af; border:none; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;';
      let titleWsp = 'Sin teléfono';

      if (cleanTel.length >= 9) {
          const numeroFinal = cleanTel.startsWith('51') ? cleanTel : '51' + cleanTel;
          const texto = encodeURIComponent(`Hola ${m.nombre}, recibimos tu consulta desde la web.`);
          linkWsp = `https://wa.me/${numeroFinal}?text=${texto}`;
          styleWsp = 'background:#25D366; color:white; border:none; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;';
          titleWsp = 'Enviar a WhatsApp';
      }

      tr.innerHTML = `
        <td style="font-size:0.85rem; color:#666;">${esc(fecha)}</td>
        <td>
            <strong>${esc(m.nombre)}</strong><br>
            <small style="color:#888;">${esc(m.email)}</small>
        </td>
        <td>${esc(m.dni || '-')}</td>
        <td>${esc(m.celular || '-')}</td>
        <td style="color:#374151; max-width:180px;">${esc(asuntoCorto)}</td>
        <td style="color:#4b5563;">${mensajeCorto}</td>
        <td>
          <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap; justify-content:center;">
            <button type="button" class="btn small primary" title="Ver mensaje" data-contacto-action="ver" data-id="${esc(m.id_contacto)}"><i class="fas fa-eye"></i></button>
            <a href="${linkWsp}" target="_blank" rel="noopener noreferrer" class="btn small" title="${esc(titleWsp)}" style="${styleWsp}"><i class="fab fa-whatsapp"></i></a>
            <button type="button" class="btn small danger" title="Eliminar mensaje" data-contacto-action="eliminar" data-id="${esc(m.id_contacto)}"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      `;
      
      tbody.appendChild(tr);
    });

    paintContactoPagination(data);

  } catch (err) {
    console.error(err);
    tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error al cargar datos');
    if (pagBox) {
      pagBox.innerHTML = '';
    }
  }
}

function verMensaje(id) {
    const data = contactoCache[id];
    if (data) abrirModal(data);
}

function abrirModal(m) {
    const modal = document.getElementById('modal-mensaje');
    const content = document.getElementById('modal-body-content');
    const btnWsp = document.getElementById('btn-whatsapp-modal');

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
                <span class="msg-label">DNI:</span>
                <span class="msg-value">${esc(m.dni || '-')}</span>
            </div>
            <div class="msg-row-full">
                <span class="msg-label">Asunto:</span>
                <span class="msg-value">${esc(m.asunto || '—')}</span>
            </div>
            <div class="msg-row-full">
                <span class="msg-label">Mensaje Completo:</span>
                <div class="msg-body-text">${esc(m.mensaje)}</div>
            </div>
        </div>
    `;

    const cleanTel = (m.celular || '').replace(/\D/g, '');
    if (cleanTel.length >= 9) {
        const numeroFinal = cleanTel.startsWith('51') ? cleanTel : '51' + cleanTel;
        const texto = encodeURIComponent(`Hola ${m.nombre}, recibimos tu consulta.`);
        btnWsp.href = `https://wa.me/${numeroFinal}?text=${texto}`;
        btnWsp.style.display = 'inline-flex';
    } else {
        btnWsp.style.display = 'none';
    }

    modal.style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modal-mensaje').style.display = 'none';
}

async function eliminarMensaje(id) {
    if (!confirm('¿Estás seguro de eliminar este mensaje permanentemente?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id_contacto', id);

    try {
        const data = await fetchJSON(API_MENSAJES, { method: 'POST', body: formData });
        if(data.ok) {
            cargarMensajes();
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

    contactoFiltros = leerFiltros();
    cargarMensajes();

    document.getElementById('btn-actualizar-mensajes')?.addEventListener('click', () => {
        contactoPage = 1;
        cargarMensajes();
    });

    document.getElementById('contacto-btn-filtrar')?.addEventListener('click', () => {
        contactoFiltros = leerFiltros();
        contactoPage = 1;
        cargarMensajes();
        moduleFilters?.refreshBadge();
    });

    document.getElementById('contacto-btn-limpiar')?.addEventListener('click', () => {
        const fBusq = document.getElementById('contacto-f-busqueda');
        const fDesde = document.getElementById('contacto-f-desde');
        const fHasta = document.getElementById('contacto-f-hasta');
        if (fBusq) fBusq.value = '';
        if (fDesde) fDesde.value = '';
        if (fHasta) fHasta.value = '';
        contactoFiltros = leerFiltros();
        contactoPage = 1;
        cargarMensajes();
        moduleFilters?.refreshBadge();
    });

    document.querySelector('#tabla-mensajes tbody')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-contacto-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-contacto-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'ver') {
            verMensaje(id);
        } else if (action === 'eliminar') {
            eliminarMensaje(id);
        }
    });

    document.getElementById('btn-close-modal').addEventListener('click', cerrarModal);
    document.getElementById('btn-cerrar-modal-action').addEventListener('click', cerrarModal);

    window.onclick = function(event) {
        const modal = document.getElementById('modal-mensaje');
        if (event.target === modal) cerrarModal();
    };

    document.querySelectorAll('#tabla-mensajes th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = col === 'fecha_envio' ? 'DESC' : 'ASC';
            }
            contactoPage = 1;
            cargarMensajes();
        });
    });
});
})();
