(function () {
'use strict';

const API_COT = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/cotizacion_sm_model.php')
    : 'models/cotizacion_sm_model.php';

function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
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

const closeModal = (id) => document.getElementById(id).style.display = 'none';

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let cotPage = 1;
let cotPerPage = 15;
let ordenActual = { col: 'fecha', dir: 'DESC' };

let itemsCotizacion = [];
let moduleFilters = null;

function actualizarIconosOrdenCot() {
    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

function paintCotizacionesPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page ?? cotPage,
        totalPages: data.total_pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? cotPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => { cotPage = p; cargarCotizaciones(); },
        onPerPageChange: (n) => { cotPerPage = n; cotPage = 1; cargarCotizaciones(); },
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    const listBody = document.getElementById('lista-cotizaciones');
    const formCot = document.getElementById('form-cotizacion');

    const cargarCotizaciones = async () => {
        const query = document.getElementById('f-busqueda').value;
        const pagBox = document.getElementById('pagination-container');
        listBody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        try {
            const params = new URLSearchParams({
                action: 'list',
                search: query,
                page: String(cotPage),
                per_page: String(cotPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            const resp = await fetch(`${API_COT}?${params}`, { credentials: 'same-origin' });
            const res = await resp.json();
            if (res.ok) {
                cotPerPage = res.per_page ?? cotPerPage;
                cotPage = res.page ?? cotPage;
                actualizarIconosOrdenCot();
                const rows = Array.isArray(res.data) ? res.data : [];

                if (rows.length === 0) {
                    listBody.innerHTML = adminEmptyRow(6, 'fas fa-folder-open', 'No hay cotizaciones en este rango.');
                    paintCotizacionesPagination(res);
                    return;
                }

                listBody.innerHTML = rows.map(c => {

                    const numeroFormateado = String(c.num_doc).padStart(8, '0');
                    const codigoVisual = `${c.id_tipo_doc}/${c.serie_doc}-${c.num_doc}`;

                    return `
                    <tr>
                        <td><strong>${codigoVisual}</strong></td>
                        <td><small>${c.fecha_emision}</small></td>
                        <td>${c.cliente_nombre}<br><small>DNI: ${c.cliente_dni || '-'}</small></td>
                        <td>S/ ${parseFloat(c.total).toFixed(2)}</td>
                        <td><small>${c.servicios_list || ''}</small></td>
                        <td>
                            <button type="button" class="btn small primary" data-action="print" data-id="${c.id_cotizacion}" data-formato="a4" title="Imprimir A4">
                                <i class="fas fa-file-pdf"></i>
                            </button>
                            <button type="button" class="btn small secondary" data-action="print" data-id="${c.id_cotizacion}" data-formato="ticket" title="Imprimir Ticket" style="background:#333; color:#fff;">
                                <i class="fas fa-receipt"></i>
                            </button>
                        </td>
                    </tr>
                `;
                }).join('');
                paintCotizacionesPagination(res);
            }
        } catch (e) { console.error(e); }
    };

    window.openNuevaCotizacion = () => {
        itemsCotizacion = [];
        actualizarTablaItems();
        formCot.reset();
        document.getElementById('modal-cotizacion').style.display = 'flex';
    };

    document.getElementById('sel-serv').onchange = (e) => {
        const opt = e.target.selectedOptions[0];
        if(opt.value){
            document.getElementById('temp-precio').value = opt.dataset.precio;
            document.getElementById('temp-sesiones').value = opt.dataset.sesiones;
        }
    };

    window.agregarServicioTabla = () => {
        const sel = document.getElementById('sel-serv');
        const opt = sel.selectedOptions[0];
        const precio = parseFloat(document.getElementById('temp-precio').value);
        const sesiones = parseInt(document.getElementById('temp-sesiones').value);
        const indicaciones = document.getElementById('temp-indicaciones').value.trim();

        if(!opt.value || isNaN(precio)) return alert("Complete los datos del servicio");

        itemsCotizacion.push({
            id_servicio: opt.value,
            nombre: opt.dataset.nombre,
            precio: precio,
            sesiones: sesiones,
            indicaciones: indicaciones
        });

        document.getElementById('temp-indicaciones').value = '';
        actualizarTablaItems();
    };

    const actualizarTablaItems = () => {
        const body = document.getElementById('tabla-items-cotizacion');
        let total = 0;
        body.innerHTML = itemsCotizacion.map((item, index) => {
            total += item.precio;
            return `
                <tr>
                    <td>
                        <strong>${item.nombre}</strong>
                        ${item.indicaciones ? `<br><small style="color: #666; font-style: italic;">Nota: ${item.indicaciones}</small>` : ''}
                    </td>
                    <td style="text-align:center;">${item.sesiones}</td>
                    <td style="text-align:right;">S/ ${item.precio.toFixed(2)}</td>
                    <td style="text-align:center;"><button type="button" class="btn small danger" data-action="remove-item" data-index="${index}">&times;</button></td>
                </tr>
            `;
        }).join('');
        document.getElementById('txt-total-cot').textContent = `S/ ${total.toFixed(2)}`;
    };

    const removeItem = (index) => {
        itemsCotizacion.splice(index, 1);
        actualizarTablaItems();
    };

    listBody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        if (btn.dataset.action === 'print') {
            imprimirCotizacion(parseInt(btn.dataset.id, 10), btn.dataset.formato);
        }
    });

    document.getElementById('tabla-items-cotizacion')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        if (btn.dataset.action === 'remove-item') {
            removeItem(parseInt(btn.dataset.index, 10));
        }
    });

    formCot.onsubmit = async (e) => {
        e.preventDefault();
        if(itemsCotizacion.length === 0) return alert("Agregue al menos un servicio");

        const fd = new FormData(formCot);
        fd.append('action', 'save');
        fd.append('items', JSON.stringify(itemsCotizacion));

        try {
            const resp = await fetch(API_COT, { method: 'POST', body: fd });
            const res = await resp.json();
            if(res.ok) {
                alert("Cotización guardada");
                closeModal('modal-cotizacion');
                cargarCotizaciones();
                imprimirCotizacion(res.id_cotizacion, 'a4');
            } else {
                alert(res.msg);
            }
        } catch (e) { alert("Error al guardar"); }
    };

    window.imprimirCotizacion = (id, formato) => {
        window.open(`imprimir/imprimir_cotizacion_sm.php?id=${id}&formato=${formato}`, '_blank');
    };

    document.getElementById('btn-filtrar').onclick = () => {
        cotPage = 1;
        cargarCotizaciones();
        moduleFilters?.refreshBadge();
    };

    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (!col) return;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            cotPage = 1;
            cargarCotizaciones();
        });
    });

    document.getElementById('btn-nueva-cotizacion')?.addEventListener('click', openNuevaCotizacion);
    document.getElementById('btn-agregar-servicio-cot')?.addEventListener('click', agregarServicioTabla);
    cargarCotizaciones();
});

})(); 