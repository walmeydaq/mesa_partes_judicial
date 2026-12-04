(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_SERVICIOS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/servicios_medicos_model.php')
    : 'models/servicios_medicos_model.php';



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
let serviciosPage = 1;
let serviciosPerPage = 15;
let serviciosFiltros = { q: '', estado: '' };
let ordenActual = { col: 'id_servicio', dir: 'DESC' };
let serviciosCache = {};
let moduleFilters = null;

const modal = document.getElementById('modal-servicio');
const form = document.getElementById('form-servicio');

const closeModal = () => {
    modal.style.display = 'none';
    form.reset();
    document.getElementById('id_servicio_hidden').value = '';
};

function paintServiciosPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? serviciosPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? serviciosPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            serviciosPage = p;
            if (typeof window._cargarServicios === 'function') {
                window._cargarServicios();
            }
        },
        onPerPageChange: (n) => {
            serviciosPerPage = n;
            serviciosPage = 1;
            if (typeof window._cargarServicios === 'function') {
                window._cargarServicios();
            }
        },
    });
}

const cargarServicios = async () => {
    const tbody = document.getElementById('lista-servicios-body');
    const pagBox = document.getElementById('pagination-container');
    if (!tbody) {
        return;
    }

    tbody.innerHTML = '<tr><td colspan="8">Cargando...</td></tr>';
    if (pagBox) {
        pagBox.innerHTML = '';
    }

    try {
        const params = new URLSearchParams({
            action: 'list',
            page: String(serviciosPage),
            per_page: String(serviciosPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (serviciosFiltros.q) params.set('q', serviciosFiltros.q);
        if (serviciosFiltros.estado) params.set('estado', serviciosFiltros.estado);
        const resp = await fetch(`${API_SERVICIOS}?${params.toString()}`, { credentials: 'same-origin' });
        const res = await resp.json();

        if (res.ok) {
            serviciosPerPage = res.per_page ?? res.limit ?? serviciosPerPage;
            actualizarIconosOrdenSm();
            serviciosCache = {};
            if (!res.data || res.data.length === 0) {
                tbody.innerHTML = adminEmptyRow(8, 'fas fa-stethoscope', 'No hay servicios en esta página.');
                paintServiciosPagination(res);
                return;
            }
            tbody.innerHTML = res.data
                .map(
                    (s) => {
                        serviciosCache[s.id_servicio] = s;
                        return `
                <tr>
                    <td>${s.id_servicio}</td>
                    <td><strong>${s.nombre}</strong></td>
                    <td>${s.nombre_area || '<span style="color:red">No asignada</span>'}</td>
                    <td>S/ ${parseFloat(s.precio).toFixed(2)}</td>
                    <td>${s.sesiones} ses.</td>
                    <td>${s.duracion} min.</td>
                    <td><span class="badge-status ${s.estado === 'activo' ? 'bg-aprob' : 'bg-pend-red'}">${s.estado.toUpperCase()}</span></td>
                    <td>
                        <button type="button" class="btn small secondary" data-servicio-action="edit" data-id="${s.id_servicio}" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>`;
                    }
                )
                .join('');
            paintServiciosPagination(res);
        }
    } catch (e) {
        console.error('Error al cargar servicios:', e);
    }
};

window._cargarServicios = cargarServicios;

const editarServicio = async (id) => {
    try {
        const resp = await fetch(`${API_SERVICIOS}?action=get&id=${id}`);
        const res = await resp.json();
        if (res.ok) {
            const s = res.data;
            document.getElementById('modal-titulo').innerText = "Editar Servicio";
            
            // Asignación de valores al formulario
            document.getElementById('id_servicio_hidden').value = s.id_servicio;
            document.getElementById('s-nombre').value = s.nombre;
            document.getElementById('s-area').value = s.id_area || '';
            document.getElementById('s-precio').value = s.precio;
            document.getElementById('s-sesiones').value = s.sesiones;
            document.getElementById('s-duracion').value = s.duracion;
            document.getElementById('s-estado').value = s.estado;
            
            modal.style.display = 'flex';
        } else {
            alert("No se encontraron los datos del servicio.");
        }
    } catch (e) { 
        console.error(e);
        alert("Error al cargar datos del servicio."); 
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    document.getElementById('btn-sm-filtrar')?.addEventListener('click', () => {
        serviciosFiltros.q = String(document.getElementById('f-sm-q')?.value || '').trim();
        serviciosFiltros.estado = String(document.getElementById('f-sm-estado')?.value || '');
        serviciosPage = 1;
        cargarServicios();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('btn-sm-limpiar')?.addEventListener('click', () => {
        const q = document.getElementById('f-sm-q');
        const est = document.getElementById('f-sm-estado');
        if (q) q.value = '';
        if (est) est.value = '';
        serviciosFiltros = { q: '', estado: '' };
        serviciosPage = 1;
        cargarServicios();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-servicios th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (!col) return;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            serviciosPage = 1;
            cargarServicios();
        });
    });

    const btnNuevo = document.getElementById('btn-nuevo-servicio');
    
    if (btnNuevo) {
        btnNuevo.onclick = () => {
            document.getElementById('modal-titulo').innerText = "Registrar Servicio";
            closeModal(); // Limpia campos e ID oculto
            modal.style.display = 'flex';
        };
    }

    if (form) {
        form.onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(form);
            try {
                const resp = await fetch(`${API_SERVICIOS}?action=save`, { method: 'POST', body: fd });
                const res = await resp.json();
                if (res.ok) {
                    alert(res.msg);
                    closeModal();
                    cargarServicios();
                } else {
                    alert("Error: " + res.msg);
                }
            } catch (e) { 
                console.error(e);
                alert("Error crítico al procesar la solicitud."); 
            }
        };
    }

    document.getElementById('lista-servicios-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-servicio-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-servicio-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'edit') {
            editarServicio(id);
        }
    });

    cargarServicios();
});

function actualizarIconosOrdenSm() {
    document.querySelectorAll('#tabla-servicios th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

})();
