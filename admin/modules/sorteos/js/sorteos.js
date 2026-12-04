(function () {
'use strict';

const API_SORTEOS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/sorteos_model.php')
    : 'models/sorteos_model.php';

function esc(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function adminEmptyHtml(icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.html({ icon: icon, message: message })
    : '<div style="text-align:center;">' + esc(message) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + esc(message) + '</div>';
}

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let sorteosPage = 1;
let sorteosPerPage = 15;
let sorteosFiltros = { busqueda: '', estado: '' };
let ordenActual = { col: 'fecha_fin', dir: 'DESC' };
let moduleFilters = null;

// Referencias
const panelListado = document.getElementById('panel-listado-sorteos');
const panelForm = document.getElementById('panel-form-sorteo');
const panelParticipantes = document.getElementById('panel-participantes');
const formSorteo = document.getElementById('form-sorteo');
const btnNuevo = document.getElementById('btn-nuevo-sorteo');
const btnCancelar = document.getElementById('btn-cancelar-sorteo');
const btnVolver = document.getElementById('btn-volver-listado');
const modalEvidencia = document.getElementById('modal-evidencia');
const modalTickets = document.getElementById('modal-tickets-fisicos');

let idSorteoActual = null;
let premiosItems = [];
let asociadosLista = [];
const sorteosCache = {};
let ordenParticipantes = { col: 'fecha_registro', dir: 'DESC' };
let sorteoBannerMedia = null;

function getSorteoBannerMedia() {
    return document.getElementById('sorteo-banner-media');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    sorteosFiltros = {
        busqueda: document.getElementById('sorteos-f-busqueda')?.value?.trim() || '',
        estado: document.getElementById('sorteos-f-estado')?.value || '',
    };

    cargarSorteos();
    cargarAsociadosSelect();

    btnNuevo.addEventListener('click', () => mostrarFormulario(true));
    btnCancelar.addEventListener('click', () => mostrarFormulario(false));
    btnVolver.addEventListener('click', () => {
        panelParticipantes.style.display = 'none';
        panelListado.style.display = 'block';
    });

    formSorteo.addEventListener('submit', guardarSorteo);
    document.getElementById('btn-add-premio')?.addEventListener('click', () => {
        premiosItems.push({ nombre: '' });
        renderPremios();
    });
    document.getElementById('tipo-calculo-ticket')?.addEventListener('change', syncEsAcumulableHidden);

    sorteoBannerMedia = getSorteoBannerMedia();
    if (sorteoBannerMedia && typeof AdminMediaTile !== 'undefined') {
        AdminMediaTile.bind(sorteoBannerMedia);
    }

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.getAttribute('data-modal-close')));
    });

    window.addEventListener('click', (e) => {
        if (e.target === modalEvidencia) closeModal('modal-evidencia');
        if (e.target === modalTickets) closeModal('modal-tickets-fisicos');
    });

    document.querySelector('#tabla-sorteos tbody')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;
        const id = parseInt(btn.dataset.id || '0', 10);
        if (!id) return;

        if (action === 'editar') {
            editarSorteo(sorteosCache[id]);
        } else if (action === 'ver-participantes') {
            ordenParticipantes = { col: 'fecha_registro', dir: 'DESC' };
            verParticipantes(id, sorteosCache[id]?.titulo || '');
        } else if (action === 'sorteo-live') {
            irSorteoLive(id);
        } else if (action === 'ganadores') {
            irAGanadores(id);
        } else if (action === 'aprobar') {
            aprobarSorteoAfiliado(id);
        } else if (action === 'rechazar') {
            rechazarSorteoAfiliado(id);
        } else if (action === 'eliminar') {
            eliminarSorteo(id);
        }
    });

    document.querySelector('#tabla-participantes tbody')?.addEventListener('click', (e) => {
        const img = e.target.closest('[data-action="ver-imagen"]');
        if (img) {
            verImagenGrande(img.dataset.url || img.src);
            return;
        }
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const id = parseInt(btn.dataset.id || '0', 10);
        if (!id) return;

        if (btn.dataset.action === 'validar-participacion') {
            validarParticipacion(id, btn.dataset.estado);
        } else if (btn.dataset.action === 'gestionar-tickets') {
            gestionarTicketsFisicos(id);
        }
    });

    document.getElementById('tbody-tickets-fisicos')?.addEventListener('click', (e) => {
        const img = e.target.closest('[data-action="ver-imagen"]');
        if (img) verImagenGrande(img.dataset.url || img.src);
    });

    document.getElementById('tbody-tickets-fisicos')?.addEventListener('change', (e) => {
        const input = e.target.closest('input[type="file"][data-action="subir-foto-ticket"]');
        if (!input) return;
        const idTicket = parseInt(input.dataset.idTicket || '0', 10);
        const idParticipacion = parseInt(input.dataset.idParticipacion || '0', 10);
        if (!idTicket || !idParticipacion) return;
        subirFotoTicket(input, idTicket, idParticipacion);
    });

    document.getElementById('sorteos-btn-filtrar')?.addEventListener('click', () => {
        sorteosFiltros = {
            busqueda: document.getElementById('sorteos-f-busqueda')?.value?.trim() || '',
            estado: document.getElementById('sorteos-f-estado')?.value || '',
        };
        sorteosPage = 1;
        cargarSorteos();
        moduleFilters?.refreshBadge();
    });

    document.getElementById('sorteos-btn-limpiar')?.addEventListener('click', () => {
        const fBusq = document.getElementById('sorteos-f-busqueda');
        const fEst = document.getElementById('sorteos-f-estado');
        if (fBusq) fBusq.value = '';
        if (fEst) fEst.value = '';
        sorteosFiltros = { busqueda: '', estado: '' };
        sorteosPage = 1;
        cargarSorteos();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-sorteos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = col === 'fecha_fin' ? 'DESC' : 'ASC';
            }
            sorteosPage = 1;
            cargarSorteos();
        });
    });

    document.querySelectorAll('#tabla-participantes th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (!col || !idSorteoActual) return;
            if (ordenParticipantes.col === col) {
                ordenParticipantes.dir = ordenParticipantes.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenParticipantes.col = col;
                ordenParticipantes.dir = col === 'fecha_registro' ? 'DESC' : 'ASC';
            }
            const titulo = document.getElementById('titulo-participantes')?.textContent?.replace(/^Participantes:\s*/, '') || '';
            verParticipantes(idSorteoActual, titulo);
        });
    });
});

function paintSorteosPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? sorteosPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? sorteosPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            sorteosPage = p;
            cargarSorteos();
        },
        onPerPageChange: (n) => {
            sorteosPerPage = n;
            sorteosPage = 1;
            cargarSorteos();
        },
    });
}

function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-sorteos th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

async function cargarSorteos() {
    const tbody = document.querySelector('#tabla-sorteos tbody');
    const pagBox = document.getElementById('pagination-container');
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) {
        pagBox.innerHTML = '';
    }

    try {
        const params = new URLSearchParams({
            action: 'list',
            page: String(sorteosPage),
            per_page: String(sorteosPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (sorteosFiltros.busqueda) params.set('busqueda', sorteosFiltros.busqueda);
        if (sorteosFiltros.estado) params.set('estado', sorteosFiltros.estado);
        const res = await fetch(`${API_SORTEOS}?${params.toString()}`, { credentials: 'same-origin' });

        if (!res.ok) throw new Error(`HTTP Error: ${res.status}`);

        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        sorteosPerPage = json.per_page ?? json.limit ?? sorteosPerPage;
        actualizarIconosOrden();

        tbody.innerHTML = '';
        if (json.data.length === 0) {
            tbody.innerHTML = adminEmptyRow(9, 'fas fa-folder-open', 'No se encontraron sorteos en este rango.');
            paintSorteosPagination(json);
            return;
        }

        json.data.forEach(s => {
            sorteosCache[s.id_sorteo] = s;
            const tr = document.createElement('tr');
            let estadoColor = '#6b7280';
            let estadoIcon = '<i class="fas fa-ban"></i>';
            if (s.estado === 'activo') {
                estadoColor = '#10b981';
                estadoIcon = '<i class="fas fa-check-circle"></i>';
            } else if (s.estado === 'finalizado') {
                estadoColor = '#ef4444';
                estadoIcon = '<i class="fas fa-flag-checkered"></i>';
            } else if (s.estado === 'pendiente') {
                estadoColor = '#d97706';
                estadoIcon = '<i class="fas fa-clock"></i>';
            } else if (s.estado === 'rechazado') {
                estadoColor = '#b91c1c';
                estadoIcon = '<i class="fas fa-times-circle"></i>';
            }
            const ini = new Date(s.fecha_inicio).toLocaleDateString();
            const fin = new Date(s.fecha_fin).toLocaleDateString();

            let badgePendientes = s.total_pendientes > 0 
                ? `<span class="badge-status bg-pend" style="font-size:0.9em; font-weight:bold; background:#fff7ed; color:#c2410c; border:1px solid #ffedd5; padding:2px 8px; border-radius:10px;">${s.total_pendientes}</span>` 
                : `<span style="color:#aaa;">0</span>`;

            // === LÓGICA DE BADGES ===
            let minBoleta = parseFloat(s.monto_min_boleta);
            let precioTicket = parseFloat(s.precio_ticket);
            
            let configHtml = `<div style="display:flex; flex-direction:column; gap:2px;">`;

            if (minBoleta > 0) {
                configHtml += `<span class="config-badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;">
                    <i class="fas fa-receipt"></i> Min: S/${minBoleta.toFixed(2)}
                </span>`;
            }

            if (precioTicket === 0 || parseInt(s.mod_gratis, 10) === 1) {
                configHtml += `<span class="config-badge" style="background:#dcfce7; color:#166534; border:1px solid #bbf7d0;">
                    <i class="fas fa-ticket-alt"></i> Gratis
                </span>`;
            } else {
                configHtml += `<span class="config-badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;">
                    <i class="fas fa-ticket-alt"></i> Tkt: S/${precioTicket.toFixed(2)}
                </span>`;
            }
            
            if (minBoleta > 0) {
                if(parseInt(s.es_acumulable) === 1) {
                    configHtml += `<span class="config-badge badge-acumulable" style="background:#eff6ff; color:#1d4ed8; border:1px solid #dbeafe;"><i class="fas fa-layer-group"></i> Acumulable</span>`;
                } else {
                    configHtml += `<span class="config-badge badge-unico" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;"><i class="fas fa-1"></i> 1 Ticket Fijo</span>`;
                }
            }
            if (s.afiliado_nombre || s.id_afiliado) {
                configHtml += `<span class="config-badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
                    <i class="fas fa-store"></i> ${esc(s.afiliado_nombre || 'Afiliado')}
                </span>`;
            }
            configHtml += `</div>`;

            const pubNombre = String(s.publicador_nombre || '').trim();
            const afiNombre = String(s.afiliado_nombre || '').trim();
            let responsableHtml = '<span style="color:#94a3b8;">—</span>';
            if (pubNombre || afiNombre) {
                responsableHtml = '<div style="display:flex;flex-direction:column;gap:2px;font-size:0.9em;">';
                if (pubNombre) {
                    responsableHtml += `<span><i class="fas fa-user" style="color:#64748b;width:1em;"></i> ${esc(pubNombre)}</span>`;
                }
                if (afiNombre) {
                    responsableHtml += `<span style="color:#92400e;"><i class="fas fa-store" style="width:1em;"></i> ${esc(afiNombre)}</span>`;
                }
                responsableHtml += '</div>';
            }

            const btnGanadores = `
                <button type="button" class="btn small success" data-action="ganadores" data-id="${esc(s.id_sorteo)}" title="Subir Ganadores">
                    <i class="fas fa-trophy"></i>
                </button>
            `;
            const btnModeracion = s.estado === 'pendiente'
                ? `<button type="button" class="btn small success" data-action="aprobar" data-id="${esc(s.id_sorteo)}" title="Aprobar y enviar tickets a la comunidad"><i class="fas fa-check"></i></button>
                   <button type="button" class="btn small danger" data-action="rechazar" data-id="${esc(s.id_sorteo)}" title="Rechazar"><i class="fas fa-times"></i></button>`
                : '';

            tr.innerHTML = `
                <td><img src="../../../${esc(s.url_imagen_banner || '')}" class="tabla-img" style="width:50px; height:50px; object-fit:cover; border-radius:6px;" alt=""></td>
                <td><strong>${esc(s.titulo || '')}</strong><br><small style="color:#666;">ID: ${esc(s.id_sorteo)}</small></td>
                <td>${responsableHtml}</td>
                <td><small>${ini}<br>${fin}</small></td>
                <td>${configHtml}</td>
                
                <td style="text-align:center; font-weight:bold; font-size:1.1em;">${s.total_participantes}</td>
                <td style="text-align:center;">${badgePendientes}</td>
                
                <td><span style="color:${estadoColor}; font-weight:bold; font-size:0.85em;">${estadoIcon} ${esc(String(s.estado || '').toUpperCase())}</span></td>
                <td>
                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                        ${btnModeracion}
                        <button type="button" class="btn small primary" data-action="editar" data-id="${esc(s.id_sorteo)}" title="Editar"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn small secondary" data-action="ver-participantes" data-id="${esc(s.id_sorteo)}" title="Participantes"><i class="fas fa-users"></i></button>
                        <button type="button" class="btn small" style="background:#7c3aed;color:#fff;" data-action="sorteo-live" data-id="${esc(s.id_sorteo)}" title="Sortear en vivo"><i class="fas fa-dice"></i></button>
                        ${btnGanadores}
                        <button type="button" class="btn small danger" data-action="eliminar" data-id="${esc(s.id_sorteo)}" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        paintSorteosPagination(json);
    } catch (e) { 
        console.error(e);
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error al cargar: ' + (e.message || 'Error')); 
        if (pagBox) {
            pagBox.innerHTML = '';
        }
    }
}

function mostrarFormulario(show) {
    if(show) {
        panelForm.style.display = 'block';
        panelForm.scrollIntoView({ behavior: 'smooth' });
    } else {
        panelForm.style.display = 'none';
        formSorteo.reset();
        if (sorteoBannerMedia && typeof AdminMediaTile !== 'undefined') {
            AdminMediaTile.clear(sorteoBannerMedia);
        }
        document.getElementById('form-title-sorteo').textContent = 'Crear Nuevo Sorteo';
        document.getElementById('input-id-sorteo').value = '';
        premiosItems = [];
        renderPremios();
        syncEsAcumulableHidden();
    }
}

function syncEsAcumulableHidden() {
    const sel = document.getElementById('tipo-calculo-ticket');
    const hid = document.getElementById('input-es-acumulable');
    if (sel && hid) hid.value = sel.value === 'por_acumulado_monto' ? '1' : '0';
}

async function cargarAsociadosSelect() {
    try {
        const res = await fetch(`${API_SORTEOS}?action=asociados_list`, { credentials: 'same-origin' });
        const json = await res.json();
        if (json.ok) asociadosLista = json.data || [];
        const sel = document.getElementById('select-asociados');
        if (!sel) return;
        sel.innerHTML = asociadosLista.map(a =>
            `<option value="${esc(a.id_asociado)}">${esc(a.nombre_comercial)}</option>`
        ).join('');
    } catch (e) { console.error(e); }
}

function renderPremios() {
    const box = document.getElementById('lista-premios');
    if (!box) return;
    box.innerHTML = premiosItems.map((p, i) => `
        <div style="display:flex;gap:8px;margin-bottom:8px;">
            <input type="text" class="premio-nombre" data-idx="${i}" value="${esc(p.nombre || '')}" placeholder="Ej: ARROZ" style="flex:1;">
            <button type="button" class="btn small danger" data-del-premio="${i}"><i class="fas fa-trash"></i></button>
        </div>
    `).join('');
    box.querySelectorAll('.premio-nombre').forEach(inp => {
        inp.addEventListener('input', (e) => {
            premiosItems[+e.target.dataset.idx].nombre = e.target.value;
            document.getElementById('premios-json').value = JSON.stringify(premiosItems.filter(x => x.nombre.trim()));
        });
    });
    box.querySelectorAll('[data-del-premio]').forEach(btn => {
        btn.addEventListener('click', () => {
            premiosItems.splice(+btn.dataset.delPremio, 1);
            renderPremios();
            document.getElementById('premios-json').value = JSON.stringify(premiosItems.filter(x => x.nombre.trim()));
        });
    });
    document.getElementById('premios-json').value = JSON.stringify(premiosItems.filter(x => x.nombre.trim()));
}

async function editarSorteo(s) {
    if (!s || !s.id_sorteo) return;
    mostrarFormulario(true);
    let data = s;
    try {
        const res = await fetch(`${API_SORTEOS}?action=get&id_sorteo=${s.id_sorteo}`, { credentials: 'same-origin' });
        const json = await res.json();
        if (json.ok) data = { ...s, ...json.sorteo, premios: json.sorteo.premios, asociados_ids: json.sorteo.asociados_ids };
    } catch (e) { console.warn(e); }

    document.getElementById('form-title-sorteo').textContent = 'Editar Sorteo #' + data.id_sorteo;
    document.getElementById('input-id-sorteo').value = data.id_sorteo;
    document.getElementById('input-titulo').value = data.titulo;
    document.getElementById('input-descripcion').value = data.descripcion || '';
    document.getElementById('input-fecha-inicio').value = data.fecha_inicio.replace(' ', 'T').substring(0, 16);
    document.getElementById('input-fecha-fin').value = data.fecha_fin.replace(' ', 'T').substring(0, 16);
    document.getElementById('input-precio').value = data.precio_ticket;
    document.getElementById('input-monto-min').value = data.monto_min_boleta;
    document.getElementById('input-numero-inicial').value = data.numero_incial || 1;
    document.getElementById('input-estado').value = data.estado;
    document.getElementById('mod-pedido-tienda').checked = +data.mod_pedido_tienda === 1;
    document.getElementById('mod-compra-tickets').checked = +data.mod_compra_tickets === 1;
    document.getElementById('mod-pedido-delivery').checked = +data.mod_pedido_delivery === 1;
    document.getElementById('mod-gratis').checked = +data.mod_gratis === 1;
    document.getElementById('mod-productos-asociado').checked = +data.mod_productos_asociado === 1;
    document.getElementById('gratis-max-tickets').value = data.gratis_max_tickets_usuario || 1;
    document.getElementById('gratis-aprobacion-auto').checked = +data.gratis_aprobacion_auto !== 0;
    document.getElementById('tipo-calculo-ticket').value = data.tipo_calculo_ticket || 'por_acumulado_monto';
    document.getElementById('incluye-delivery').checked = +data.incluye_delivery === 1;
    document.getElementById('requiere-confirmacion-ticket').checked = +data.requiere_confirmacion_ticket === 1;
    document.getElementById('mensaje-whatsapp').value = data.mensaje_whatsapp_confirmacion || '';
    syncEsAcumulableHidden();
    const selA = document.getElementById('select-asociados');
    if (selA && data.asociados_ids) {
        Array.from(selA.options).forEach(o => { o.selected = data.asociados_ids.includes(+o.value); });
    }
    premiosItems = (data.premios || []).map(p => ({ nombre: p.nombre }));
    renderPremios();
    if (sorteoBannerMedia && typeof AdminMediaTile !== 'undefined') {
        AdminMediaTile.update(sorteoBannerMedia, data.url_imagen_banner || '');
    }
}

async function guardarSorteo(e) {
    e.preventDefault();
    syncEsAcumulableHidden();
    document.getElementById('premios-json').value = JSON.stringify(premiosItems.filter(x => (x.nombre || '').trim()));
    const formData = new FormData(formSorteo);
    formData.append('action', 'save');
    
    try {
        const res = await fetch(API_SORTEOS, { method: 'POST', body: formData, credentials: 'same-origin' });
        const json = await res.json();
        if(json.ok) {
            alert(json.msg);
            mostrarFormulario(false);
            cargarSorteos();
        } else { alert(json.msg); }
    } catch(err) { alert('Error al guardar'); }
}

async function eliminarSorteo(id) {
    if(!confirm('¿Eliminar sorteo?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id_sorteo', id);
    try {
        const res = await fetch(API_SORTEOS, { method:'POST', body:fd, credentials: 'same-origin' });
        const json = await res.json();
        if(json.ok) { alert(json.msg); cargarSorteos(); } else alert(json.msg);
    } catch(e) { alert('Error conexión'); }
}

async function aprobarSorteoAfiliado(id) {
    if (!confirm('¿Aprobar este sorteo y enviar un ticket a cada miembro de la comunidad?')) return;
    const fd = new FormData();
    fd.append('action', 'aprobar');
    fd.append('id_sorteo', String(id));
    try {
        const res = await fetch(API_SORTEOS, { method: 'POST', body: fd, credentials: 'same-origin' });
        const json = await res.json();
        if (json.ok) {
            alert(json.msg || 'Sorteo aprobado');
            cargarSorteos();
        } else {
            alert(json.msg || 'No se pudo aprobar');
        }
    } catch (e) {
        alert('Error de conexión');
    }
}

async function rechazarSorteoAfiliado(id) {
    const motivo = window.prompt('Motivo del rechazo (opcional):', '') || '';
    if (!confirm('¿Rechazar este sorteo?')) return;
    const fd = new FormData();
    fd.append('action', 'rechazar');
    fd.append('id_sorteo', String(id));
    fd.append('motivo', motivo);
    try {
        const res = await fetch(API_SORTEOS, { method: 'POST', body: fd, credentials: 'same-origin' });
        const json = await res.json();
        if (json.ok) {
            alert(json.msg || 'Sorteo rechazado');
            cargarSorteos();
        } else {
            alert(json.msg || 'No se pudo rechazar');
        }
    } catch (e) {
        alert('Error de conexión');
    }
}

async function verParticipantes(idSorteo, titulo) {
    idSorteoActual = idSorteo;
    panelListado.style.display = 'none';
    panelForm.style.display = 'none';
    panelParticipantes.style.display = 'block';
    
    document.getElementById('titulo-participantes').textContent = `Participantes: ${titulo || ''}`;
    const tbody = document.querySelector('#tabla-participantes tbody');
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';

    document.querySelectorAll('#tabla-participantes th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenParticipantes.col) {
            th.classList.add(ordenParticipantes.dir.toLowerCase());
        }
    });

    try {
        const params = new URLSearchParams({
            action: 'list_participants',
            id: String(idSorteo),
            sort: ordenParticipantes.col,
            dir: ordenParticipantes.dir,
        });
        const res = await fetch(`${API_SORTEOS}?${params.toString()}`, { credentials: 'same-origin' });
        const json = await res.json();
        if(!json.ok) throw new Error(json.msg);

        tbody.innerHTML = '';
        if(json.data.length === 0) {
            tbody.innerHTML = adminEmptyRow(8, 'fas fa-folder-open', 'Sin participantes.');
            return;
        }

        const labelsMod = {
            boleta: 'Boleta', compra: 'Compra', gratis: 'Gratis',
            pedido_tienda: 'Pedido tienda', pedido_delivery: 'Pedido delivery',
            productos_asociado: 'Prod. asociado', none: 'Otro'
        };

        json.data.forEach(p => {
            const tr = document.createElement('tr');
            let badge = p.estado === 'pendiente' ? '<span class="badge-status bg-pend">Pendiente</span>' : (p.estado === 'aprobado' ? '<span class="badge-status bg-aprob">Aprobado</span>' : '<span class="badge-status bg-rech">Rechazado</span>');
            let modalidad = labelsMod[p.modalidad] || p.modalidad;
            const confBadge = p.tickets_total > 0
                ? `<span style="font-size:0.85em;">${p.tickets_confirmados || 0}/${p.tickets_total} confirmados</span>`
                : '-';
            
            let btnValidar = '';
            if(p.estado === 'pendiente') {
                btnValidar = `<button type="button" class="btn small primary" data-action="validar-participacion" data-id="${esc(p.id_participacion)}" data-estado="aprobado" title="Aprobar"><i class="fas fa-check"></i></button>
                              <button type="button" class="btn small danger" data-action="validar-participacion" data-id="${esc(p.id_participacion)}" data-estado="rechazado" title="Rechazar"><i class="fas fa-times"></i></button>`;
            }

            let btnTickets = '';
            if(p.estado === 'aprobado') {
                btnTickets = `<button type="button" class="btn small secondary" data-action="gestionar-tickets" data-id="${esc(p.id_participacion)}" title="Subir fotos tickets"><i class="fas fa-camera"></i></button>`;
            }

            let btnWsp = p.whatsapp_url
                ? `<a href="${p.whatsapp_url}" target="_blank" rel="noopener" class="btn small" style="background:#25D366;color:#fff;" title="Recordar confirmación"><i class="fab fa-whatsapp"></i></a>`
                : '';

            let dniText = p.dni ? `<strong>DNI:</strong> ${esc(p.dni)}` : '';
            let celText = p.telefono ? `<strong>Cel:</strong> ${esc(p.telefono)}` : '';
            let extraInfo = (dniText || celText) ? `<div style="font-size:0.85em; color:#555; margin-top:3px;">${dniText} <br> ${celText}</div>` : '';

            tr.innerHTML = `
                <td>
                    <strong>${esc(p.nombres || '')} ${esc(p.apellidos || '')}</strong><br>
                    <small style="color:#666;">${esc(p.email || '')}</small>
                    ${extraInfo}
                </td>
                <td>${esc(modalidad)}</td>
                <td>S/ ${parseFloat(p.monto_declarado).toFixed(2)}</td>
                <td><img src="../../../${p.url_imagen_evidencia}" class="evidencia-img" data-action="ver-imagen" data-url="../../../${esc(p.url_imagen_evidencia || '')}" alt="Evidencia"></td>
                <td style="font-size:0.8rem;">${p.tickets_str || '-'}</td>
                <td>${confBadge}</td>
                <td>${badge}</td>
                <td><div style="display:flex; gap:5px;">${btnWsp} ${btnValidar} ${btnTickets}</div></td>
            `;
            tbody.appendChild(tr);
        });
    } catch(e) { tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', 'Error: ' + (e.message || 'Error')); }
}

function irSorteoLive(id) {
    window.open(
        '/admin/sorteos/sorteo_live?id_sorteo=' + encodeURIComponent(String(id)),
        '_blank',
        'noopener,noreferrer'
    );
}

function verImagenGrande(url) {
    document.getElementById('img-evidencia-full').src = url;
    openModal('modal-evidencia');
}

async function validarParticipacion(idPart, estado) {
    if(!confirm(`¿Marcar como ${estado}?`)) return;
    const fd = new FormData();
    fd.append('action', 'validate');
    fd.append('id_participacion', idPart);
    fd.append('estado', estado);
    try {
        const res = await fetch(API_SORTEOS, { method:'POST', body:fd, credentials: 'same-origin' });
        const json = await res.json();
        if(json.ok) {
            alert(json.msg);
            verParticipantes(idSorteoActual, document.getElementById('titulo-participantes').textContent.split(': ')[1]);
        } else alert(json.msg);
    } catch(e) { alert('Error conexión'); }
}

async function gestionarTicketsFisicos(idParticipacion) {
    const tbody = document.getElementById('tbody-tickets-fisicos');
    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">Cargando tickets...</td></tr>';
    openModal('modal-tickets-fisicos');

    try {
        const res = await fetch(`${API_SORTEOS}?action=get_tickets_detail&id_participacion=${idParticipacion}`, { credentials: 'same-origin' });
        const json = await res.json();
        
        if(!json.ok) throw new Error(json.msg);
        
        tbody.innerHTML = '';
        json.data.forEach(t => {
            const tr = document.createElement('tr');
            let imgHtml = '<span style="color:#999;font-size:0.8rem;">Sin foto</span>';
            if(t.url_foto_fisica) {
                const fotoUrl = `../../../${t.url_foto_fisica}?t=${Date.now()}`;
                imgHtml = `<img src="${fotoUrl}" class="ticket-thumb" data-action="ver-imagen" data-url="${fotoUrl}" alt="Ticket">`;
            }

            tr.innerHTML = `
                <td><strong>${esc(t.codigo_ticket || '')}</strong><br><small>Cod. Seg: ${esc(t.codigo_seguridad || '')}</small></td>
                <td style="text-align:center;">${imgHtml}</td>
                <td>
                    <div class="upload-btn-wrapper">
                        <button type="button" class="btn small secondary" title="Subir foto del ticket"><i class="fas fa-upload"></i></button>
                        <input type="file" data-action="subir-foto-ticket" data-id-ticket="${t.id_ticket}" data-id-participacion="${idParticipacion}" accept="image/*">
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });

    } catch(e) {
        tbody.innerHTML = adminEmptyRow(3, 'fas fa-circle-exclamation', 'Error: ' + (e.message || 'Error'));
    }
}

async function subirFotoTicket(input, idTicket, idParticipacion) {
    if(!input.files || !input.files[0]) return;
    
    const file = input.files[0];
    const formData = new FormData();
    formData.append('action', 'upload_ticket_photo');
    formData.append('id_ticket', idTicket);
    formData.append('foto_ticket', file);

    const btn = input.previousElementSibling;
    const txtOriginal = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...';
    btn.disabled = true;

    try {
        const res = await fetch(API_SORTEOS, { method:'POST', body: formData, credentials: 'same-origin' });
        const json = await res.json();
        
        if(json.ok) {
            gestionarTicketsFisicos(idParticipacion);
        } else {
            alert('Error: ' + json.msg);
            btn.innerHTML = txtOriginal;
            btn.disabled = false;
        }
    } catch(e) {
        alert('Error de conexión al subir imagen');
        btn.innerHTML = txtOriginal;
        btn.disabled = false;
    }
}

function irAGanadores(id) {
    window.location.href = '/admin/sorteos/sorteos_ganadores?id=' + encodeURIComponent(String(id));
}
})();