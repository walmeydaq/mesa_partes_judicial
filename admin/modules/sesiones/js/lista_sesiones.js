(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/sesiones_model.php')
    : 'models/sesiones_model.php';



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
let listaSesionesPage = 1;
let listaSesionesPerPage = 15;
let ordenActual = { col: 'fecha_programada', dir: 'ASC' };
let moduleFilters = null;

function paintListaSesionesPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? listaSesionesPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? listaSesionesPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            listaSesionesPage = p;
            if (typeof window._cargarListaSesiones === 'function') {
                window._cargarListaSesiones();
            }
        },
        onPerPageChange: (n) => {
            listaSesionesPerPage = n;
            listaSesionesPage = 1;
            if (typeof window._cargarListaSesiones === 'function') {
                window._cargarListaSesiones();
            }
        },
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    const tbody = document.getElementById('tbody-sesiones');
    const btnBuscar = document.getElementById('btn-buscar');
    const inputBusqueda = document.getElementById('filtro-busqueda');
    const pagBox = document.getElementById('pagination-container');

    const cargarLista = async () => {
        const busq = inputBusqueda ? inputBusqueda.value.trim() : '';
        const desde = document.getElementById('filtro-desde').value;
        const hasta = document.getElementById('filtro-hasta').value;
        const estado = document.getElementById('filtro-estado').value;

        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center">Cargando datos...</td></tr>';
        if (pagBox) {
            pagBox.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                action: 'list_general',
                desde,
                hasta,
                estado,
                busqueda: busq,
                page: String(listaSesionesPage),
                per_page: String(listaSesionesPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            const url = `${API}?${params.toString()}`;
            const resp = await fetch(url, { credentials: 'same-origin' });

            if (!resp.ok) {
                throw new Error('Error en la respuesta del servidor');
            }

            const res = await resp.json();

            if (res.ok) {
                listaSesionesPerPage = res.per_page ?? res.limit ?? listaSesionesPerPage;
                actualizarIconosOrdenSesiones();

                tbody.innerHTML = '';
                if (!res.data || res.data.length === 0) {
                    const msg =
                        busq !== ''
                            ? 'No se encontraron sesiones con ese nombre.'
                            : 'No se encontraron sesiones en este rango.';
                    tbody.innerHTML = adminEmptyRow(9, 'fas fa-calendar-xmark', msg);
                    paintListaSesionesPagination(res);
                    return;
                }

                res.data.forEach((s) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${s.fecha_programada ? s.fecha_programada.substring(0, 16).replace('T', ' ') : '<span style="color:#999">No asig.</span>'}</td>
                        <td><strong>${s.codigo_atencion}</strong></td>
                        <td>
                            ${s.paciente_nombre}<br>
                            <small style="color:#666">DNI: ${s.dni} | HC: ${s.codigo_historia}</small>
                        </td>
                        <td>${s.servicio_nombre}</td>
                        <td style="text-align:center">${s.numero_sesion}</td>
                        <td><span class="badge badge-${s.estado}">${s.estado.toUpperCase()}</span></td>
                        <td><div class="indicaciones-text" title="${(s.indicaciones || '').replace(/"/g, '&quot;')}">${s.indicaciones || '---'}</div></td>
                        <td><small>${s.editor_nombre || '---'}</small></td>
                        <td>
                            <div style="display:flex; gap:5px;">
                                <button type="button" class="btn small secondary" data-action="edit" data-id="${s.id_sesion}" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn small" style="background:#6c757d; color:white;" data-action="print" data-id="${s.id_sesion}" title="Imprimir">
                                    <i class="fas fa-print"></i>
                                </button>
                                <a href="sesiones.php?id=${s.id_atencion}" class="btn small primary" title="Ver Atención">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
                paintListaSesionesPagination(res);
            } else {
                tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error: ' + (res.msg || ''));
                if (pagBox) {
                    pagBox.innerHTML = '';
                }
            }
        } catch (e) {
            console.error('Error en fetch:', e);
            tbody.innerHTML =
                adminEmptyRow(9, 'fas fa-wifi', 'Error de conexión o error interno en el servidor.')
            if (pagBox) {
                pagBox.innerHTML = '';
            }
        }
    };

    window._cargarListaSesiones = cargarLista;

    inputBusqueda.addEventListener('input', () => {
        listaSesionesPage = 1;
        cargarLista();
    });

    inputBusqueda.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            listaSesionesPage = 1;
            cargarLista();
        }
    });
    btnBuscar.addEventListener('click', () => {
        listaSesionesPage = 1;
        cargarLista();
        moduleFilters?.refreshBadge();
    });

    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const id = parseInt(btn.dataset.id, 10);
        if (!id) return;

        if (btn.dataset.action === 'edit') {
            abrirEditar(id);
        } else if (btn.dataset.action === 'print') {
            openPrintModalSesion(id);
        }
    });

    const abrirEditar = async (id) => {
        try {
            const resp = await fetch(`${API}?action=get_sesion&id=${id}`);
            const res = await resp.json();
            if (res.ok) {
                const s = res.data;
                document.getElementById('id_sesion_hidden').value = s.id_sesion;
                document.getElementById('edit-fecha').value = s.fecha_programada
                    ? s.fecha_programada.replace(' ', 'T').substring(0, 16)
                    : '';
                document.getElementById('edit-estado').value = s.estado;
                document.getElementById('edit-indicaciones-modal').value = s.indicaciones || '';
                document.getElementById('modal-editar-sesion-gral').style.display = 'flex';
            }
        } catch (e) {
            console.error(e);
        }
    };

    const openPrintModalSesion = (id) => {
        document.getElementById('print_id_sesion').value = id;
        document.getElementById('modal-impresion-sesion').style.display = 'flex';
    };

    window.ejecutarImpresionSesion = (formato) => {
        const id = document.getElementById('print_id_sesion').value;
        if (id) {
            window.open(`imprimir/imprimir_sesion.php?id=${id}&formato=${formato}`, '_blank');
            document.getElementById('modal-impresion-sesion').style.display = 'none';
        }
    };

    document.querySelectorAll('[data-print-format]').forEach((btn) => {
        btn.addEventListener('click', () => ejecutarImpresionSesion(btn.getAttribute('data-print-format')));
    });

    document.getElementById('form-edit-sesion-gral').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const resp = await fetch(`${API}?action=update_sesion`, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                document.getElementById('modal-editar-sesion-gral').style.display = 'none';
                cargarLista();
            }
        } catch (e) {
            console.error(e);
        }
    };

    document.getElementById('btn-buscar')?.addEventListener('click', () => {
        listaSesionesPage = 1;
        cargarLista();
        moduleFilters?.refreshBadge();
    });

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
            listaSesionesPage = 1;
            cargarLista();
        });
    });

    cargarLista();
});

function actualizarIconosOrdenSesiones() {
    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

})();
