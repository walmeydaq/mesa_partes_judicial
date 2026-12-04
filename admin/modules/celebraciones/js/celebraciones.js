(function () {
'use strict';

const API_CELEBRACIONES = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/celebraciones_model.php')
  : 'models/celebraciones_model.php';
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

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let eventosPage = 1;
let eventosPerPage = 15;
let ordenActual = { col: 'fecha_evento', dir: 'DESC' };
let celFiltros = { q: '', estado: '' };
let moduleFilters = null;

function esc(s) {
  if (typeof escapeHtml === 'function') return escapeHtml(s);
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-eventos th.sortable').forEach((th) => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function leerFiltrosCel() {
  return {
    q: (document.getElementById('cel-f-q') || {}).value || '',
    estado: (document.getElementById('cel-f-estado') || {}).value || '',
  };
}

async function fetchJSON(url, options = {}) {
  const res = await fetch(url, options);
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch (err) {
    console.error('Respuesta no JSON:', text);
    throw new Error('Respuesta inválida del servidor');
  }
}

function paintEventosPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') {
    return;
  }
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? eventosPage,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? 0,
    perPage: data.per_page ?? data.limit ?? eventosPerPage,
    allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
    onPageChange: (p) => {
      eventosPage = p;
      cargarEventos();
    },
    onPerPageChange: (n) => {
      eventosPerPage = n;
      eventosPage = 1;
      cargarEventos();
    },
  });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    const viewDetail = document.getElementById('view-detail');
    if (viewDetail) {
        cargarDetalleEvento(viewDetail.dataset.id);
    } else {
        celFiltros = leerFiltrosCel();
        cargarEventos();
    }

    document.getElementById('btn-actualizar-eventos')?.addEventListener('click', () => {
        eventosPage = 1;
        cargarEventos();
    });

    document.getElementById('cel-btn-filtrar')?.addEventListener('click', () => {
        celFiltros = leerFiltrosCel();
        eventosPage = 1;
        cargarEventos();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('cel-btn-limpiar')?.addEventListener('click', () => {
        const q = document.getElementById('cel-f-q');
        const est = document.getElementById('cel-f-estado');
        if (q) q.value = '';
        if (est) est.value = '';
        celFiltros = leerFiltrosCel();
        eventosPage = 1;
        cargarEventos();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-eventos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            eventosPage = 1;
            cargarEventos();
        });
    });

    document.body.addEventListener('change', (e) => {
        const selEvento = e.target.closest('[data-evento-estado]');
        if (selEvento) {
            cambiarEstadoEvento(parseInt(selEvento.getAttribute('data-id') || '0', 10), selEvento.value);
            return;
        }
        const selReserva = e.target.closest('[data-reserva-estado]');
        if (selReserva) {
            cambiarEstadoReserva(
                parseInt(selReserva.getAttribute('data-id') || '0', 10),
                selReserva.value,
                parseInt(selReserva.getAttribute('data-evento-id') || '0', 10)
            );
        }
    });
});

// ===========================================================
// VISTA: LISTADO
// ===========================================================
async function cargarEventos() {
  const tbody = document.querySelector('#tabla-eventos tbody');
  if (!tbody) return;

  const pagBox = document.getElementById('pagination-container');
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px;">Cargando celebraciones...</td></tr>';
  if (pagBox) {
    pagBox.innerHTML = '';
  }

  try {
    const params = new URLSearchParams({
      action: 'list',
      page: String(eventosPage),
      per_page: String(eventosPerPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (celFiltros.q.trim()) params.set('q', celFiltros.q.trim());
    if (celFiltros.estado) params.set('estado', celFiltros.estado);
    const data = await fetchJSON(API_CELEBRACIONES + '?' + params.toString());

    if (!data.ok) throw new Error(data.msg || 'Error al cargar celebraciones');

    actualizarIconosOrden();
    eventosPerPage = data.per_page ?? data.limit ?? eventosPerPage;

    tbody.innerHTML = '';

    if (!data.celebraciones || data.celebraciones.length === 0) {
      tbody.innerHTML = adminEmptyRow(6, 'fas fa-calendar-xmark', 'No se encontraron celebraciones.');
      paintEventosPagination(data);
      return;
    }

    data.celebraciones.forEach(e => {
      const tr = document.createElement('tr');
      
      const fecha = new Date(e.fecha_evento).toLocaleDateString('es-PE');
      const montoFormatted = parseFloat(e.monto_total_soles).toLocaleString('es-PE', { style: 'currency', currency: 'PEN' });
      const isFinalizado = e.estado === 'finalizado';
      
      const selectEstado = `
        <select data-evento-estado data-id="${e.id_celebracion ?? e.id_evento}"
                style="padding:4px 8px; border-radius:4px; border:1px solid #d1d5db; cursor:pointer; font-size:0.9rem;
                       ${isFinalizado ? 'background:#dcfce7; color:#166534; font-weight:600;' : 'background:#fff;'}">
            <option value="activo" ${e.estado === 'activo' ? 'selected' : ''}>Activo</option>
            <option value="finalizado" ${e.estado === 'finalizado' ? 'selected' : ''}>Cerrado / Pagado</option>
        </select>
      `;

      // MÉTRICAS DESGLOSADAS
      tr.innerHTML = `
        <td>${fecha}</td>
        <td>
            <div style="font-weight:600; color:#111827;">${e.titulo}</div>
            <div style="font-size:0.85rem; color:#6b7280;">${e.tipo_evento || 'General'}</div>
        </td>
        <td>
            <div>${e.organizador}</div>
            <div style="font-size:0.85rem; color:#6b7280;">${e.telefono_organizador || 'Sin telf'}</div>
        </td>
        <td>
            <div style="display:flex; flex-direction:column; gap:4px; font-size:0.8rem;">
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span style="color:#6b7280;">Total Items:</span> 
                    <strong>${e.total_items}</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span style="color:#f97316;">Reservado:</span> <strong>${e.cant_reservado}</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span style="color:#eab308;">Contactando:</span> <strong>${e.cant_contactando}</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span style="color:#16a34a;">Regalado:</span> <strong>${e.cant_regalado}</strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:10px;">
                    <span style="color:#2563eb;">Entregado:</span> <strong>${e.cant_entregado}</strong>
                </div>
                <div style="border-top:1px solid #e5e7eb; margin-top:4px; padding-top:4px; font-weight:bold; color:#111827; text-align:right;">
                    ${montoFormatted} (Recaudado)
                </div>
            </div>
        </td>
        <td>${selectEstado}</td>
        <td style="text-align:center;">
            <div style="display:flex; gap:5px; justify-content:center;">
                <a href="celebraciones.php?id=${e.id_celebracion ?? e.id_evento}" class="btn small primary" title="Ver detalle">
                    <i class="fas fa-eye"></i>
                </a>
            </div>
        </td>
      `;
      tbody.appendChild(tr);
    });

    paintEventosPagination(data);

  } catch (err) {
    tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', 'Error: ' + (err.message || ''));
    const pagBox = document.getElementById('pagination-container');
    if (pagBox) {
      pagBox.innerHTML = '';
    }
  }
}

// ===========================================================
// VISTA: DETALLE
// ===========================================================
async function cargarDetalleEvento(idEvento) {
    const tbody = document.querySelector('#tabla-reservas tbody');
    const titleEl = document.getElementById('detail-title');
    const infoEl = document.getElementById('detail-info');
    
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px;">Cargando reservas...</td></tr>';

    try {
        const data = await fetchJSON(API_CELEBRACIONES + `?action=details&id=${idEvento}`);
        if (!data.ok) throw new Error(data.msg);

        const evt = data.celebracion || data.evento;
        titleEl.textContent = evt.titulo;
        
        infoEl.innerHTML = `
            <div><strong>Organizador:</strong> ${evt.organizador}</div>
            <div><strong>Teléfono:</strong> ${evt.telefono_organizador || '-'}</div>
            <div><strong>Email:</strong> ${evt.email_organizador || '-'}</div>
            <div><strong>Fecha:</strong> ${new Date(evt.fecha_evento).toLocaleDateString('es-PE')}</div>
            <div><strong>Código:</strong> ${evt.codigo_corto}</div>
            <div><strong>Estado:</strong> <span style="text-transform:capitalize; font-weight:bold; color:${evt.estado==='activo'?'#2563eb':'#16a34a'}">${evt.estado}</span></div>
        `;

        tbody.innerHTML = '';
        if (!data.reservas || data.reservas.length === 0) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-calendar-xmark', 'No hay reservas para esta celebración.');
            return;
        }

        data.reservas.forEach(r => {
            const tr = document.createElement('tr');
            const precio = parseFloat(r.precio).toLocaleString('es-PE', { style: 'currency', currency: 'PEN' });
            const fechaRes = new Date(r.fecha_reserva).toLocaleDateString('es-PE') + ' ' + new Date(r.fecha_reserva).toLocaleTimeString('es-PE', {hour:'2-digit', minute:'2-digit'});
            
            const celular = r.celular_interesado ? r.celular_interesado.replace(/\D/g, '') : '';
            const nombreInt = r.nombre_interesado || 'Cliente';
            let btnWsp = '<span style="color:#9ca3af; font-size:0.8rem;">-</span>';
            
            if (celular.length >= 9) {
                const mensajeWsp = encodeURIComponent(`Hola ${nombreInt}, le escribimos de Elon Services sobre su reserva del producto: ${r.nombre_producto} (${precio}). Estado actual: ${r.estado.toUpperCase()}. ¿Necesita ayuda?`);
                const numFinal = celular.length === 9 ? '51' + celular : celular;
                btnWsp = `
                    <a href="https://wa.me/${numFinal}?text=${mensajeWsp}" target="_blank" class="btn small" style="background:#25D366; color:white; border:none; display:inline-flex; align-items:center; gap:5px; text-decoration:none; padding:4px 8px;">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                `;
            }

            // ===========================================================
            // CONFIGURACIÓN DE COLORES
            // ===========================================================
            let bgSelect = '#fff';
            let colorSelect = '#374151'; // Gris oscuro por defecto

            switch(r.estado) {
                case 'rechazado':   // NEGRO
                    bgSelect = '#111827'; // Usamos un gris muy oscuro casi negro para elegancia
                    colorSelect = '#ffffff'; // Texto blanco para contraste
                    break;
                case 'regalado':    // VERDE
                    bgSelect = '#dcfce7';
                    colorSelect = '#15803d';
                    break;
                case 'reservado':   // NARANJA
                    bgSelect = '#ffedd5';
                    colorSelect = '#c2410c';
                    break;
                case 'entregado':   // AZUL
                    bgSelect = '#dbeafe';
                    colorSelect = '#1e40af';
                    break;
                case 'contactando': // AMARILLO
                    bgSelect = '#fef9c3';
                    colorSelect = '#a16207';
                    break;
                default:
                    bgSelect = '#f3f4f6';
                    colorSelect = '#374151';
            }

            tr.innerHTML = `
                <td style="font-size:0.85rem;">${fechaRes}</td>
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <img src="../${r.url_imagen}" style="width:35px; height:35px; object-fit:cover; border-radius:4px; border:1px solid #eee;">
                        <div style="line-height:1.2;">
                            <div style="font-weight:600; font-size:0.9rem;">${r.nombre_producto}</div>
                        </div>
                    </div>
                </td>
                <td style="font-weight:bold; color:#16a34a;">${precio}</td>
                <td>
                    <div style="font-weight:600;">${nombreInt} ${r.apellido_interesado || ''}</div>
                    <div style="font-size:0.85rem; color:#6b7280;">${r.celular_interesado || '-'}</div>
                </td>
                <td>
                    <select data-reserva-estado data-id="${r.id_reserva}" data-evento-id="${idEvento}"
                            style="width:100%; padding:4px; border:1px solid #d1d5db; border-radius:4px; 
                                   background:${bgSelect}; color:${colorSelect}; font-weight:600; cursor:pointer; font-size:0.9rem;">
                        <option value="reservado" ${r.estado === 'reservado' ? 'selected' : ''} style="background:#fff; color:#000;">Reservado</option>
                        <option value="contactando" ${r.estado === 'contactando' ? 'selected' : ''} style="background:#fff; color:#000;">Contactando</option>
                        <option value="regalado" ${r.estado === 'regalado' ? 'selected' : ''} style="background:#fff; color:#000;">Regalado</option>
                        <option value="entregado" ${r.estado === 'entregado' ? 'selected' : ''} style="background:#fff; color:#000;">Entregado</option>
                        <option value="rechazado" ${r.estado === 'rechazado' ? 'selected' : ''} style="background:#fff; color:#000;">Rechazado</option>
                    </select>
                </td>
                <td style="text-align:center;">${btnWsp}</td>
            `;
            tbody.appendChild(tr);
        });

    } catch (err) {
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', err.message || 'Error');
    }
}

async function cambiarEstadoEvento(id, nuevoEstado) {
    const texto = nuevoEstado === 'finalizado' ? 'CERRAR y marcar como PAGADO' : 'ACTIVAR';
    if(!confirm(`¿Deseas ${texto} este evento?`)) {
        cargarEventos(); 
        return;
    }

    const formData = new FormData();
    formData.append('action', 'update_event_status');
    formData.append('id_celebracion', id);
    formData.append('estado', nuevoEstado);
    try {
        const data = await fetchJSON(API_CELEBRACIONES, { method: 'POST', body: formData });
        if(data.ok) cargarEventos(); else alert(data.msg);
    } catch(e) { alert(e.message); }
}

async function cambiarEstadoReserva(idReserva, nuevoEstado, idEvento) {
    if(nuevoEstado === 'regalado') {
        if(!confirm('¿Confirmar como REGALADO? Esto registrará la venta.')) {
            cargarDetalleEvento(idEvento); 
            return;
        }
    }
    if(nuevoEstado === 'entregado') {
        if(!confirm('¿Marcar como ENTREGADO?')) {
            cargarDetalleEvento(idEvento); 
            return;
        }
    }
    if(nuevoEstado === 'rechazado') {
        if(!confirm('¿Marcar como RECHAZADO?')) {
            cargarDetalleEvento(idEvento); 
            return;
        }
    }

    const formData = new FormData();
    formData.append('action', 'update_reserva_status');
    formData.append('id_reserva', idReserva);
    formData.append('estado', nuevoEstado);

    try {
        const data = await fetchJSON(API_CELEBRACIONES, { method: 'POST', body: formData });
        if(data.ok) cargarDetalleEvento(idEvento); 
        else alert(data.msg || 'Error al actualizar');
    } catch (err) {
        alert(err.message);
    }
}
})();