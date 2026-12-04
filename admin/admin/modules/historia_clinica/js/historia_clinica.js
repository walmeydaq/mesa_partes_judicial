(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_HC = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/historia_clinica_model.php')
    : 'models/historia_clinica_model.php';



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

const HC_PER_PAGE_OPTIONS = [15, 25, 50, 100];

let hcCurrentPage = 1;
let hcPerPage = 15;
let ordenActual = { col: 'fecha_alta', dir: 'DESC' };
let moduleFilters = null;

function actualizarIconosOrden() {
    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

const paintPagination = (res) => {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: res.page ?? res.current ?? 1,
        totalPages: res.total_pages ?? res.pages ?? 1,
        totalItems: res.total_items ?? 0,
        perPage: res.per_page ?? hcPerPage,
        allowedPerPage: HC_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            hcCurrentPage = p;
            cargarHistorias(p);
        },
        onPerPageChange: (n) => {
            hcPerPage = n;
            hcCurrentPage = 1;
            cargarHistorias(1);
        },
    });
};

const cargarHistorias = async (page = 1) => {
    const busq = document.getElementById('f-paciente-busq').value;
    const tbody = document.getElementById('lista-hc-body');
    const pagBox = document.getElementById('pagination-container');

    hcCurrentPage = page;

    try {
        tbody.innerHTML = '<tr><td colspan="7" align="center">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        const resp = await fetch(
            `${API_HC}?action=list&busqueda=${encodeURIComponent(busq)}&page=${page}&per_page=${hcPerPage}&sort=${encodeURIComponent(ordenActual.col)}&dir=${encodeURIComponent(ordenActual.dir)}`,
            { credentials: 'same-origin' }
        );
        const res = await resp.json();

        tbody.innerHTML = '';
        if (!res.ok) {
            tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', res.msg || 'Error de carga.');
            if (pagBox) pagBox.innerHTML = '';
            return;
        }

        hcPerPage = res.per_page ?? hcPerPage;
        actualizarIconosOrden();

        if (res.data.length > 0) {
            res.data.forEach((p) => {
                tbody.innerHTML += `
                    <tr>
                        <td><strong>${esc(p.codigo_historia)}</strong></td>
                        <td>${esc(p.dni)}</td>
                        <td>${esc(p.nombres)} ${esc(p.apellidos)}</td>
                        <td>${esc(p.celular || '-')}</td>
                        <td>${esc(p.fecha_nacimiento || '-')}</td>
                        <td>${esc(p.fecha_alta)}</td> <td>
                            <div style="display:flex; gap:5px;">
                                <a href="../pacientes/pacientes.php?edit=${p.id_paciente}" class="btn small secondary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn small" style="background:#6c757d; color:white;" data-action="print-hc" data-id="${p.id_paciente}" title="Imprimir Opciones">
                                    <i class="fas fa-print"></i>
                                </button>
                                <a href="hc_paciente.php?id=${p.id_paciente}" class="btn small primary" title="Ver Historial Clínico">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>`;
            });
        } else {
            tbody.innerHTML =
                adminEmptyRow(7, 'fas fa-stethoscope', 'No se encontraron historias clínicas en este rango.')
        }

        paintPagination(res);
    } catch (e) {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error de carga.');
        if (pagBox) pagBox.innerHTML = '';
    }
};

// FUNCIONES DE IMPRESIÓN
function openPrintModalHC(id) {
    document.getElementById('print_id_hc').value = id;
    document.getElementById('modal-impresion-hc').style.display = 'flex';
}

window.ejecutarImpresionHC = (formato) => {
    const id = document.getElementById('print_id_hc').value;
    if (id) {
        if (formato === 'ficha') {
            window.open(`imprimir/imprimir_ficha.php?id=${id}`, '_blank');
        } else {
            window.open(`imprimir/imprimir_hc.php?id=${id}&formato=${formato}`, '_blank');
        }
        document.getElementById('modal-impresion-hc').style.display = 'none';
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    document.getElementById('btn-filtrar-pac').onclick = () => {
        hcCurrentPage = 1;
        cargarHistorias(1);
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
            hcCurrentPage = 1;
            cargarHistorias(1);
        });
    });

    document.querySelectorAll('[data-print-format]').forEach((btn) => {
        btn.addEventListener('click', () => ejecutarImpresionHC(btn.getAttribute('data-print-format')));
    });

    document.getElementById('lista-hc-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        if (btn.dataset.action === 'print-hc') {
            openPrintModalHC(parseInt(btn.dataset.id, 10));
        }
    });

    cargarHistorias(1);
});

})();
