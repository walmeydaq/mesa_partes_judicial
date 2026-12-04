(function () {
'use strict';

const API_EST = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/establecimientos_model.php')
  : 'models/establecimientos_model.php';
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
let estPage = 1;
let estPerPage = 15;
let estCache = {};
let ordenActual = { col: 'id_establecimiento', dir: 'ASC' };
let estFiltros = { q: '', estado: '' };
let moduleFilters = null;

function esc(s) {
  if (typeof escapeHtml === 'function') return escapeHtml(s);
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-establecimientos th.sortable').forEach(function (th) {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function leerFiltrosEst() {
  return {
    q: (document.getElementById('est-f-q') || {}).value || '',
    estado: (document.getElementById('est-f-estado') || {}).value || '',
  };
}

const panelListado = document.getElementById('panel-listado');
const panelForm = document.getElementById('panel-form-establecimiento'); 
const btnNuevo = document.getElementById('btn-nuevo');
const btnCancelar = document.getElementById('btn-cancelar');
const form = document.getElementById('form-establecimiento');
const tbody = document.querySelector('#tabla-establecimientos tbody');
const formNuevaSerie = document.getElementById('form-nueva-serie');

const closeModal = (id) => document.getElementById(id).style.display = 'none';

async function fetchJSON(url, options = {}) {
    const res = await fetch(url, options);
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch (e) {
        console.error('Error Servidor:', text);
        throw new Error('Respuesta inválida');
    }
}

function paintEstablecimientosPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? estPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? estPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            estPage = p;
            cargarEstablecimientos();
        },
        onPerPageChange: (n) => {
            estPerPage = n;
            estPage = 1;
            cargarEstablecimientos();
        },
    });
}

async function cargarEstablecimientos() {
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    const pagBox = document.getElementById('pagination-container');
    if (pagBox) {
        pagBox.innerHTML = '';
    }

    try {
        const params = new URLSearchParams({
            action: 'list',
            page: String(estPage),
            per_page: String(estPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (estFiltros.q.trim()) params.set('q', estFiltros.q.trim());
        if (estFiltros.estado !== '') params.set('estado', estFiltros.estado);
        const json = await fetchJSON(`${API_EST}?${params.toString()}`);
        if (json.ok) {
            actualizarIconosOrden();
            estPerPage = json.per_page ?? json.limit ?? estPerPage;
            if (!json.data || json.data.length === 0) {
                tbody.innerHTML =
                    adminEmptyRow(9, 'fas fa-store', 'No hay establecimientos en esta página.')
                paintEstablecimientosPagination(json);
                return;
            }
            estCache = {};
            tbody.innerHTML = json.data
                .map((e) => {
                estCache[e.id_establecimiento] = e;
                const principalIcon = e.es_principal == 1 ? '⭐' : '';

                return `
                    <tr>
                        <td>${esc(e.id_establecimiento)}</td>
                        <td>${esc(e.nombre)} ${principalIcon}</td>
                        <td>${esc(e.ubigeo)}</td>
                        <td>${esc(e.direccion)}</td>
                        <td>${esc(e.telefono || '—')}</td>
                        <td>
                            <small>
                                ${e.tiene_tienda_fisica == 1 ? '🏠 Recojo ' : ''}
                                ${e.envio_domicilio == 1 ? '🚚 Delivery' : ''}
                            </small>
                        </td>
                        <td>${e.estado == 1 ? 'Activo' : 'Inactivo'}</td>
                        <td class="admin-table__actions">
                            <button type="button" class="btn small secondary" data-action="abrir-series" data-id="${esc(e.id_establecimiento)}" title="Series" aria-label="Series"><i class="fas fa-list-ol" aria-hidden="true"></i></button>
                            <button type="button" class="btn small secondary" data-action="edit" data-id="${esc(e.id_establecimiento)}" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>
                            <button type="button" class="btn small danger" data-action="delete" data-id="${esc(e.id_establecimiento)}" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </td>
                    </tr>`;
            }).join('');
            paintEstablecimientosPagination(json);
        }
    } catch (error) { 
        console.error(error);
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error al cargar datos.');
    }
}

function mostrarFormulario(mostrar) {
    if (mostrar) {
        if(panelForm) {
            panelForm.style.display = 'block';
            setTimeout(() => { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
        }
    } else {
        if(panelForm) panelForm.style.display = 'none';
        if(panelListado) panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
        resetForm();
    }
}

function resetForm() {
    if(form) form.reset();
    document.getElementById('est-id').value = '';
    document.getElementById('form-title').textContent = 'Registrar Establecimiento';
}

function editar(e) {
    resetForm();
    document.getElementById('est-id').value = e.id_establecimiento;
    document.getElementById('est-nombre').value = e.nombre;
    document.getElementById('est-ubigeo').value = e.ubigeo;
    document.getElementById('est-direccion').value = e.direccion;
    document.getElementById('est-telefono').value = e.telefono || '';
    document.getElementById('est-correo').value = e.correo || '';
    document.getElementById('est-fisica').checked = (e.tiene_tienda_fisica == 1);
    document.getElementById('est-delivery').checked = (e.envio_domicilio == 1);
    document.getElementById('est-sin-registro').checked = (e.permite_checkout_sin_registro == 1);
    document.getElementById('est-monto').value = e.monto_min_delivery;
    document.getElementById('est-principal').value = e.es_principal;
    document.getElementById('est-estado').value = e.estado;
    document.getElementById('form-title').textContent = 'Editar Establecimiento';
    mostrarFormulario(true);
}

async function eliminar(id) {
    if(!confirm('¿Eliminar establecimiento?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id_establecimiento', id);
    const res = await fetchJSON(API_EST, { method: 'POST', body: fd });
    if(res.ok) cargarEstablecimientos();
}

async function guardarEstablecimiento(ev) {
    ev.preventDefault();
    const fd = new FormData(form);
    fd.append('action', 'save');
    const res = await fetchJSON(API_EST, { method: 'POST', body: fd });
    if(res.ok) {
        alert(res.msg);
        mostrarFormulario(false);
        cargarEstablecimientos();
    }
}

// --- GESTIÓN DE SERIES ---
function abrirSeries(id, nombre) {
    document.getElementById('series-title').textContent = `Series: ${nombre}`;
    document.getElementById('serie-est-id').value = id;
    document.getElementById('modal-series').style.display = 'flex';
    cargarSeriesTabla(id);
}

async function cargarSeriesTabla(idEst) {
    const tbodySer = document.querySelector('#tabla-series tbody');
    tbodySer.innerHTML = '<tr><td colspan="4" style="text-align:center;">Cargando...</td></tr>';
    try {
        const json = await fetchJSON(`${API_EST}?action=get_series&id_establecimiento=${idEst}`);
        if(json.ok) {
            if(json.data.length === 0) {
                tbodySer.innerHTML = adminEmptyRow(4, 'fas fa-folder-open', 'No hay series.');
                return;
            }
            tbodySer.innerHTML = json.data.map(s => `
                <tr>
                    <td>${s.tipo_nombre}</td>
                    <td><strong>${s.serie_doc}</strong></td>
                    <td>${String(s.correlativo).padStart(8, '0')}</td>
                    <td><button type="button" class="btn small danger" data-action="delete-serie" data-id="${esc(s.id_serie)}" title="Eliminar" aria-label="Eliminar serie"><i class="fas fa-trash" aria-hidden="true"></i></button></td>
                </tr>`).join('');
        }
    } catch (e) { tbodySer.innerHTML = adminEmptyRow(4, 'fas fa-circle-exclamation', 'Error al cargar series.'); }
}

if(formNuevaSerie) {
    formNuevaSerie.onsubmit = async (e) => {
        e.preventDefault();
        const idEst = document.getElementById('serie-est-id').value;
        const fd = new FormData();
        fd.append('action', 'save_serie');
        fd.append('id_establecimiento', idEst);
        fd.append('id_tipo_doc', document.getElementById('serie-tipo').value);
        fd.append('serie_doc', document.getElementById('serie-val').value);
        fd.append('correlativo', document.getElementById('serie-corr').value);

        try {
            const res = await fetchJSON(API_EST, { method: 'POST', body: fd });
            if(res.ok) {
                formNuevaSerie.reset();
                cargarSeriesTabla(idEst);
                alert(res.msg);
            } else {
                // Aquí se mostrará el mensaje indicando en qué local ya existe la serie
                alert("Atención: " + res.msg); 
            }
        } catch (err) {
            alert("Error al procesar la solicitud.");
        }
    };
}

async function eliminarSerie(idSerie, idEst) {
    if(!confirm('¿Eliminar serie?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_serie');
    fd.append('id_serie', idSerie);
    const res = await fetchJSON(API_EST, { method: 'POST', body: fd });
    if(res.ok) cargarSeriesTabla(idEst);
}

function handleEstablecimientosAction(e) {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;

    const action = btn.dataset.action;
    const id = parseInt(btn.dataset.id, 10);
    if (!id) return;

    if (action === 'abrir-series') {
        const est = estCache[id];
        abrirSeries(id, est ? est.nombre : '');
    } else if (action === 'edit') {
        const est = estCache[id];
        if (est) editar(est);
    } else if (action === 'delete') {
        eliminar(id);
    } else if (action === 'delete-serie') {
        const idEst = document.getElementById('serie-est-id')?.value;
        if (idEst) eliminarSerie(id, idEst);
    }
}

// --- INICIALIZACIÓN ---
document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    estFiltros = leerFiltrosEst();
    cargarEstablecimientos();

    document.getElementById('est-btn-filtrar')?.addEventListener('click', () => {
        estFiltros = leerFiltrosEst();
        estPage = 1;
        cargarEstablecimientos();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('est-btn-limpiar')?.addEventListener('click', () => {
        const q = document.getElementById('est-f-q');
        const est = document.getElementById('est-f-estado');
        if (q) q.value = '';
        if (est) est.value = '';
        estFiltros = leerFiltrosEst();
        estPage = 1;
        cargarEstablecimientos();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-establecimientos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            estPage = 1;
            cargarEstablecimientos();
        });
    });

    if(btnNuevo) btnNuevo.addEventListener('click', () => { resetForm(); mostrarFormulario(true); });
    if(btnCancelar) btnCancelar.addEventListener('click', () => { mostrarFormulario(false); });
    if(form) form.addEventListener('submit', guardarEstablecimiento);
    if(tbody) tbody.addEventListener('click', handleEstablecimientosAction);
    document.querySelector('#tabla-series tbody')?.addEventListener('click', handleEstablecimientosAction);
});
})();