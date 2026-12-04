(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_ATENCIONES = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/atenciones_model.php')
    : 'models/atenciones_model.php';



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

const ATENCIONES_PER_PAGE_OPTIONS = [15, 25, 50, 100];
const closeModal = (id) => document.getElementById(id).style.display = 'none';
let moduleFilters = null;
let ordenActual = { col: 'fecha_atencion', dir: 'DESC' };

function actualizarIconosOrden() {
    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    const listBody = document.getElementById('lista-atenciones');
    const inputBusqueda = document.getElementById('f-busqueda');
    let atnCurrentPage = 1;
    let atnPerPage = 15;

    const paintPaginationAtenciones = (res) => {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') {
            return;
        }
        AdminPagination.render(container, {
            currentPage: res.page ?? res.current ?? 1,
            totalPages: res.total_pages ?? res.pages ?? 1,
            totalItems: res.total_items ?? 0,
            perPage: res.per_page ?? atnPerPage,
            allowedPerPage: ATENCIONES_PER_PAGE_OPTIONS,
            onPageChange: (p) => {
                atnCurrentPage = p;
                cargarAtenciones(p);
            },
            onPerPageChange: (n) => {
                atnPerPage = n;
                atnCurrentPage = 1;
                cargarAtenciones(1);
            },
        });
    };

    const cargarAtenciones = async (page = 1) => {
        const fDesde = document.getElementById('f-desde').value;
        const fHasta = document.getElementById('f-hasta').value;
        const query = inputBusqueda.value.trim();
        const pagBox = document.getElementById('pagination-container');

        atnCurrentPage = page;

        try {
            listBody.innerHTML =
                '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';
            if (pagBox) pagBox.innerHTML = '';

            const resp = await fetch(
                `${API_ATENCIONES}?action=list&desde=${encodeURIComponent(fDesde)}&hasta=${encodeURIComponent(
                    fHasta
                )}&search=${encodeURIComponent(query)}&page=${page}&per_page=${atnPerPage}&sort=${encodeURIComponent(ordenActual.col)}&dir=${encodeURIComponent(ordenActual.dir)}`,
                { credentials: 'same-origin' }
            );
            const res = await resp.json();

            if (!res.ok) {
                listBody.innerHTML =
                    adminEmptyRow(8, 'fas fa-circle-exclamation', 'Error al cargar la lista.')
                if (pagBox) pagBox.innerHTML = '';
                return;
            }

            atnPerPage = res.per_page ?? atnPerPage;
            actualizarIconosOrden();

            if (res.data.length === 0) {
                listBody.innerHTML =
                    adminEmptyRow(8, 'fas fa-stethoscope', 'No se encontraron atenciones en este rango.')
                paintPaginationAtenciones(res);
                return;
            }

            listBody.innerHTML = res.data
                .map((at) => {
                    const tieneServicios = at.servicios && at.servicios.trim() !== '';
                    const saldoNum = parseFloat(at.saldo || 0);
                    const totalNum = parseFloat(at.total || 0);

                    const puedeQuitar =
                        saldoNum.toFixed(2) === totalNum.toFixed(2) && tieneServicios;

                    return `
                    <tr>
                        <td><strong>${at.codigo_atencion}</strong></td>
                        <td><small>${at.fecha_atencion_fmt}</small></td>
                        <td>${at.nombres} ${at.apellidos}<br><small>DNI: ${at.dni}</small></td>
                        <td><small>${at.servicios || '<i>Sin servicios</i>'}</small></td>
                        <td>S/ ${totalNum.toFixed(2)}</td>
                        <td style="color: ${saldoNum > 0 ? '#e63946' : '#2a9d8f'}; font-weight: bold;">S/ ${saldoNum.toFixed(2)}</td>
                        <td><span class="badge-status ${at.estado_pago === 'pagado' ? 'bg-success' : 'bg-pend'}">${at.estado_pago.toUpperCase()}</span></td>
                        <td>
                            <div style="display:flex; gap:5px;">
                                <button type="button" class="btn small primary" data-action="add-servicio" data-id="${at.id_atencion}" title="Agregar Servicio"><i class="fas fa-plus"></i></button>
                                
                                ${puedeQuitar ? `
                                    <button type="button" class="btn small" style="background:#e63946; color:white;"
                                            data-action="quitar-servicio" data-id="${at.id_atencion}" title="Quitar Servicio">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                ` : ''}

                                ${
                                    tieneServicios
                                        ? `
                                    <button type="button" class="btn small" style="background:#6c757d; color:white;" data-action="print" data-id="${at.id_atencion}" title="Imprimir Ticket/A4">
                                        <i class="fas fa-print"></i>
                                    </button>
                                `
                                        : ''
                                }

                                ${
                                    saldoNum > 0
                                        ? `
                                    <button type="button" class="btn small" style="background:#ffc107; color:black;" data-action="pagar" data-id="${at.id_atencion}" data-saldo="${saldoNum}" title="Cobrar">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </button>
                                `
                                        : ''
                                }

                                ${
                                    tieneServicios
                                        ? `
                                    <a href="../sesiones/sesiones.php?id=${at.id_atencion}" class="btn small secondary" title="Ver Sesiones">
                                        <i class="fas fa-calendar-alt"></i>
                                    </a>
                                `
                                        : ''
                                }
                            </div>
                        </td>
                    </tr>`;
                })
                .join('');

            paintPaginationAtenciones(res);
        } catch (e) {
            console.error('Error al cargar lista:', e);
            listBody.innerHTML =
                adminEmptyRow(8, 'fas fa-wifi', 'Error de conexión.')
            if (pagBox) pagBox.innerHTML = '';
        }
    };

    inputBusqueda.addEventListener('input', () => {
        cargarAtenciones(1);
    });

    document.getElementById('btn-filtrar').onclick = () => {
        cargarAtenciones(1);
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
            atnCurrentPage = 1;
            cargarAtenciones(1);
        });
    });

    listBody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const id = parseInt(btn.dataset.id, 10);
        if (!id) return;

        if (action === 'add-servicio') {
            openAddServicio(id);
        } else if (action === 'quitar-servicio') {
            openModalQuitarServicio(id);
        } else if (action === 'print') {
            openPrintModal(id);
        } else if (action === 'pagar') {
            openPagar(id, parseFloat(btn.dataset.saldo || 0));
        }
    });

    const openAddServicio = (id) => {
        document.getElementById('serv_id_atencion').value = id;
        document.getElementById('form-servicio').reset();
        document.getElementById('modal-servicio').style.display = 'flex';
    };

    const openRemoveServicio = (serviciosData) => {
        const select = document.getElementById('sel-quitar-servicio');
        select.innerHTML = '<option value="">Seleccione el servicio a eliminar...</option>';

        const lista = serviciosData.split('||');
        lista.forEach((item) => {
            const idMatch = item.match(/\(ID:(\d+)\)/);
            if (idMatch) {
                const idDetalle = idMatch[1];
                const nombre = item.replace(idMatch[0], '').trim();
                const opt = document.createElement('option');
                opt.value = idDetalle;
                opt.textContent = nombre;
                select.appendChild(opt);
            }
        });
        document.getElementById('modal-quitar-servicio').style.display = 'flex';
    };

    window.ejecutarQuitarServicio = async () => {
        const idDetalle = document.getElementById('sel-quitar-servicio').value;
        if (!idDetalle) return alert('Seleccione un servicio');

        if (!confirm('¿Está seguro de eliminar este servicio? Se borrarán sus sesiones y se ajustará el saldo.'))
            return;

        const fd = new FormData();
        fd.append('action', 'delete_servicio');
        fd.append('id_detalle', idDetalle);

        try {
            const resp = await fetch(API_ATENCIONES, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                closeModal('modal-quitar-servicio');
                cargarAtenciones(atnCurrentPage);
            } else {
                alert(res.msg);
            }
        } catch (e) {
            alert('Error de conexión');
        }
    };

    const openPagar = (id, saldo) => {
        document.getElementById('form-pago').reset();
        document.getElementById('pago_id_atencion').value = id;
        document.getElementById('monto_pago').value = saldo;
        document.getElementById('modal-pago').style.display = 'flex';
    };

    const openPrintModal = (id) => {
        document.getElementById('print_id_atencion').value = id;
        document.getElementById('modal-impresion').style.display = 'flex';
    };

    window.ejecutarImpresion = (formato) => {
        const id = document.getElementById('print_id_atencion').value;
        if (id) {
            window.open(`imprimir/imprimir_atencion.php?id=${id}&formato=${formato}`, '_blank');
            closeModal('modal-impresion');
        }
    };

    document.querySelectorAll('[data-print-format]').forEach((btn) => {
        btn.addEventListener('click', () => ejecutarImpresion(btn.getAttribute('data-print-format')));
    });

    document.querySelector('[data-action="ejecutar-quitar-servicio"]')?.addEventListener('click', ejecutarQuitarServicio);

    const openModalQuitarServicio = async (idAtencion) => {
        try {
            const resp = await fetch(
                `${API_ATENCIONES}?action=get_servicios_atencion&id_atencion=${idAtencion}`
            );
            const res = await resp.json();

            const select = document.getElementById('sel-quitar-servicio');
            select.innerHTML = '<option value="">Seleccione el servicio a eliminar...</option>';

            if (res.ok && res.data.length > 0) {
                res.data.forEach((s) => {
                    const opt = document.createElement('option');
                    opt.value = s.id_detalle;
                    opt.textContent = `${s.servicio_nombre} - S/ ${parseFloat(s.precio_unitario).toFixed(2)}`;
                    select.appendChild(opt);
                });

                select.dataset.idAtencion = idAtencion;
                document.getElementById('modal-quitar-servicio').style.display = 'flex';
            } else {
                alert('Esta atención no tiene servicios registrados.');
            }
        } catch (e) {
            console.error('Error al cargar servicios:', e);
            alert('No se pudieron cargar los servicios.');
        }
    };

    document.getElementById('sel-servicio-base').onchange = (e) => {
        const opt = e.target.selectedOptions[0];
        if (opt.value) {
            document.getElementById('serv-precio').value = opt.dataset.precio || '';
            document.getElementById('serv-sesiones').value = opt.dataset.sesiones || '';
        }
    };

    document.getElementById('form-servicio').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const resp = await fetch(`${API_ATENCIONES}?action=add_servicio`, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                closeModal('modal-servicio');
                cargarAtenciones(atnCurrentPage);
            } else {
                alert('Error: ' + res.msg);
            }
        } catch (e) {
            alert('Error de conexión.');
        }
    };

    document.getElementById('form-pago').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const resp = await fetch(`${API_ATENCIONES}?action=registrar_pago`, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                closeModal('modal-pago');
                cargarAtenciones(atnCurrentPage);
            } else {
                alert(res.msg);
            }
        } catch (e) {
            alert('Error al procesar el pago.');
        }
    };

    cargarAtenciones(1);
});

})();
