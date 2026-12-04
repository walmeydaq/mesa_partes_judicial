(function () {
'use strict';

const API_CAJA_MOT = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/caja_motivo_model.php')
  : 'models/caja_motivo_model.php';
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
let motivoPage = 1;
let motivoPerPage = 15;
let motivoCache = {};
let ordenActual = { col: 'id_movimiento_tipo', dir: 'DESC' };
let motFiltros = { q: '', tipo: '' };
let moduleFilters = null;

function esc(s) {
  if (typeof escapeHtml === 'function') return escapeHtml(s);
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}

function actualizarIconosOrden() {
  document.querySelectorAll('#tabla-motivos th.sortable').forEach((th) => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function leerFiltrosMot() {
  return {
    q: (document.getElementById('mot-f-q') || {}).value || '',
    tipo: (document.getElementById('mot-f-tipo') || {}).value || '',
  };
}

function paintMotivosPagination(data) {
    const container = document.getElementById('pagination-motivos');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page ?? motivoPage,
        totalPages: data.total_pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? motivoPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => { motivoPage = p; listarMotivos(); },
        onPerPageChange: (n) => { motivoPerPage = n; motivoPage = 1; listarMotivos(); },
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.getElementById('motivos-filters-root');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    motFiltros = leerFiltrosMot();
    listarMotivos();

    document.getElementById('mot-btn-filtrar')?.addEventListener('click', () => {
        motFiltros = leerFiltrosMot();
        motivoPage = 1;
        listarMotivos();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('mot-btn-limpiar')?.addEventListener('click', () => {
        const q = document.getElementById('mot-f-q');
        const t = document.getElementById('mot-f-tipo');
        if (q) q.value = '';
        if (t) t.value = '';
        motFiltros = leerFiltrosMot();
        motivoPage = 1;
        listarMotivos();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-motivos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            motivoPage = 1;
            listarMotivos();
        });
    });

    document.getElementById('btn-nuevo-motivo')?.addEventListener('click', abrirModalMotivo);
    document.getElementById('btn-cancelar-motivo')?.addEventListener('click', cerrarModalMotivo);

    document.getElementById('lista-motivos-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-motivo-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-motivo-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'edit') {
            const m = motivoCache[id];
            if (m) editarMotivo(m);
        } else if (action === 'eliminar') {
            eliminarMotivo(id);
        }
    });

    const formGestion = document.getElementById('form-gestion-motivo');
    if(formGestion) {
        formGestion.onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const action = fd.get('id_movimiento_tipo') ? 'update_tipo_mov' : 'save_tipo_mov';
            
            try {
                const res = await fetch(`${API_CAJA_MOT}?action=${action}`, { 
                    method: 'POST', 
                    body: fd 
                }).then(r => r.json());

                if(res.ok){
                    cerrarModalMotivo();
                    listarMotivos();
                } else {
                    alert(res.msg || "Error en la operación");
                }
            } catch (error) {
                console.error("Error:", error);
                alert("Error de conexión");
            }
        };
    }
});

async function listarMotivos() {
    const tbody = document.getElementById('lista-motivos-body');
    const pagBox = document.getElementById('pagination-motivos');
    if(!tbody) return;

    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    try {
        const params = new URLSearchParams({
            action: 'get_maestros',
            page: String(motivoPage),
            per_page: String(motivoPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (motFiltros.q.trim()) params.set('q', motFiltros.q.trim());
        if (motFiltros.tipo) params.set('tipo', motFiltros.tipo);
        const res = await fetch(`${API_CAJA_MOT}?${params}`).then(r => r.json());
        tbody.innerHTML = '';
        motivoCache = {};

        if(res.ok && res.motivos){
            actualizarIconosOrden();
            motivoPerPage = res.per_page ?? motivoPerPage;
            motivoPage = res.page ?? motivoPage;

            if (res.motivos.length === 0) {
                tbody.innerHTML = adminEmptyRow(4, 'fas fa-receipt', 'No hay motivos en este rango.');
                paintMotivosPagination(res);
                return;
            }

            res.motivos.forEach(m => {
                motivoCache[m.id_movimiento_tipo] = m;
                const badgeClass = m.tipo === 'ingreso' ? 'bg-success' : 'bg-danger';
                tbody.innerHTML += `
                    <tr>
                        <td>${esc(m.id_movimiento_tipo)}</td>
                        <td>${esc(m.nombre)}</td>
                        <td><span class="badge-status ${badgeClass}">${esc(m.tipo.toUpperCase())}</span></td>
                        <td class="admin-table__actions" style="text-align:right">
                            <button type="button" class="btn small secondary" data-motivo-action="edit" data-id="${esc(m.id_movimiento_tipo)}" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>
                            <button type="button" class="btn small danger" data-motivo-action="eliminar" data-id="${esc(m.id_movimiento_tipo)}" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </td>
                    </tr>`;
            });
            paintMotivosPagination(res);
        }
    } catch (e) {
        console.error("Error al listar:", e);
    }
}

window.abrirModalMotivo = function() {
    const panel = document.getElementById('panel-motivo-gestion');
    document.getElementById('form-gestion-motivo').reset();
    document.getElementById('motivo_id').value = '';
    document.getElementById('modal-titulo').innerText = 'Nuevo Motivo';
    if (panel) {
        panel.style.display = 'block';
        setTimeout(function () { panel.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
    }
};

window.cerrarModalMotivo = function() {
    const panel = document.getElementById('panel-motivo-gestion');
    if (panel) panel.style.display = 'none';
    const target = document.getElementById('panel-motivos-list')
        || document.querySelector('.admin-content .admin-panel');
    target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

function editarMotivo(m) {
    abrirModalMotivo();
    document.getElementById('modal-titulo').innerText = 'Editar Motivo';
    document.getElementById('motivo_id').value = m.id_movimiento_tipo;
    document.getElementById('motivo_nombre').value = m.nombre;
    document.getElementById('motivo_tipo').value = m.tipo;
}

async function eliminarMotivo(id) {
    if(!confirm("¿Está seguro de eliminar este motivo?")) return;
    
    const fd = new FormData();
    fd.append('id', id);

    try {
        const res = await fetch(`${API_CAJA_MOT}?action=delete_tipo_mov`, { 
            method: 'POST', 
            body: fd 
        }).then(r => r.json());

        if(res.ok) {
            listarMotivos();
        } else {
            alert(res.msg);
        }
    } catch (e) {
        alert("Error al procesar la eliminación");
    }
}
})();
