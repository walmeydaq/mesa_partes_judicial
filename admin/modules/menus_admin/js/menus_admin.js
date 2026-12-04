(function () {
'use strict';

const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/menus_admin_model.php')
    : 'models/menus_admin_model.php';
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let menusAdminPage = 1;
let menusAdminPerPage = 15;
let filtrosMenusAdmin = { id_giro: '', estado: 'activo' };
let ordenActual = { col: 'orden', dir: 'ASC' };
let moduleFilters = null;
let menusAdminCache = {};

function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escHtml(str) {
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
    : '<div style="text-align:center;">' + (typeof escHtml === 'function' ? escHtml(message) : String(message == null ? '' : message)) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof escHtml === 'function' ? escHtml(message) : String(message == null ? '' : message)) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + (typeof escHtml === 'function' ? escHtml(message) : String(message == null ? '' : message)) + '</div>';
}



function leerFiltrosMenusAdmin() {
    const fGiro = document.getElementById('f-giro');
    const fEstado = document.getElementById('f-estado');
    return {
        id_giro: fGiro ? fGiro.value : '',
        estado: fEstado ? fEstado.value : '',
    };
}

function mostrarMsg(texto, esError) {
    const msg = document.getElementById('msg-admin');
    if (!msg) return;
    msg.textContent = texto;
    msg.className = 'admin-message' + (esError ? ' error' : ' success');
    msg.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    filtrosMenusAdmin = leerFiltrosMenusAdmin();
    cargarMenus();

    document.getElementById('btn-filtrar')?.addEventListener('click', () => {
        filtrosMenusAdmin = leerFiltrosMenusAdmin();
        menusAdminPage = 1;
        cargarMenus();
        moduleFilters?.refreshBadge();
    });

    document.getElementById('btn-limpiar')?.addEventListener('click', () => {
        const fGiro = document.getElementById('f-giro');
        const fEstado = document.getElementById('f-estado');
        if (fGiro) fGiro.value = '';
        if (fEstado) fEstado.value = 'activo';
        filtrosMenusAdmin = leerFiltrosMenusAdmin();
        menusAdminPage = 1;
        cargarMenus();
        moduleFilters?.refreshBadge();
    });

    document.getElementById('btn-reindex-orden')?.addEventListener('click', () => reindexarOrdenMenus());

    document.querySelectorAll('#panel-listado th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (!col) return;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            menusAdminPage = 1;
            cargarMenus();
        });
    });

    const panelForm = document.getElementById('panel-form');
    const panelListado = document.getElementById('panel-listado');

    document.getElementById('btn-nuevo')?.addEventListener('click', () => {
        document.getElementById('form-menu-admin').reset();
        document.getElementById('id_menu').value = '';
        document.getElementById('form-title').innerText = 'Nuevo Menú Administrativo';
        panelForm.style.display = 'block';
        setTimeout(() => panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
    });

    document.getElementById('btn-cancelar')?.addEventListener('click', () => {
        panelForm.style.display = 'none';
        panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('form-menu-admin')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save');
        try {
            const resp = await fetch(API, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                mostrarMsg(res.msg, false);
                panelForm.style.display = 'none';
                panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
                cargarMenus();
            } else {
                mostrarMsg(res.msg || 'No se pudo guardar.', true);
            }
        } catch (err) {
            console.error(err);
            mostrarMsg('Error de conexión al guardar.', true);
        }
    });

    document.getElementById('btn-cancelar-giros')?.addEventListener('click', () => {
        document.getElementById('panel-form-giros').style.display = 'none';
        panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('form-giros-admin')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save_giros');
        try {
            const resp = await fetch(API, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                mostrarMsg(res.msg, false);
                document.getElementById('panel-form-giros').style.display = 'none';
                panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                mostrarMsg(res.msg || 'No se pudieron guardar los giros.', true);
            }
        } catch (err) {
            console.error(err);
            mostrarMsg('Error de conexión.', true);
        }
    });

    document.getElementById('lista-menus-admin')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-menu-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-menu-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'move-up') {
            await moverMenuOrden(id, 'up');
        } else if (action === 'move-down') {
            await moverMenuOrden(id, 'down');
        } else if (action === 'set-inicio') {
            await setInicio(id);
        } else if (action === 'edit') {
            const menu = menusAdminCache[id];
            if (menu) editarMenu(menu);
        } else if (action === 'delete') {
            await eliminarMenu(id);
        } else if (action === 'giros') {
            const menu = menusAdminCache[id];
            if (menu) await asignarGiros(id, menu.nombre || '');
        }
    });
});

function paintMenusAdminPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? menusAdminPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? menusAdminPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            menusAdminPage = p;
            cargarMenus();
        },
        onPerPageChange: (n) => {
            menusAdminPerPage = n;
            menusAdminPage = 1;
            cargarMenus();
        },
    });
}

async function cargarMenus() {
    const tbody = document.getElementById('lista-menus-admin');
    const pagBox = document.getElementById('pagination-container');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="6">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    try {
        const params = new URLSearchParams({
            action: 'list',
            page: String(menusAdminPage),
            per_page: String(menusAdminPerPage),
        });
        if (filtrosMenusAdmin.id_giro) params.append('id_giro', filtrosMenusAdmin.id_giro);
        if (filtrosMenusAdmin.estado) params.append('estado', filtrosMenusAdmin.estado);
        params.set('sort', ordenActual.col);
        params.set('dir', ordenActual.dir);

        const resp = await fetch(`${API}?${params.toString()}`, { credentials: 'same-origin' });
        const res = await resp.json();

        if (!res.ok) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', res.msg || 'Error al cargar menús');
            mostrarMsg(res.msg || 'Error al cargar menús', true);
            return;
        }

        menusAdminPerPage = res.per_page ?? res.limit ?? menusAdminPerPage;
        actualizarIconosOrdenMenus();
        menusAdminCache = {};

        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-list', 'No hay menús en esta página.');
            paintMenusAdminPagination(res);
            return;
        }

        tbody.innerHTML = res.data.map((m) => {
            menusAdminCache[m.id_menu] = m;
            const esInicio = String(m.es_inicio) === '1';
            return `
                <tr>
                    <td>
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:nowrap;">
                            <span style="min-width:24px; font-weight:600;">${escHtml(m.orden)}</span>
                            <button type="button" class="btn small secondary" data-menu-action="move-up" data-id="${m.id_menu}" title="Subir"><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn small secondary" data-menu-action="move-down" data-id="${m.id_menu}" title="Bajar"><i class="fas fa-arrow-down"></i></button>
                        </div>
                    </td>
                    <td><i class="${escHtml(m.icono)}"></i> ${escHtml(m.nombre)}</td>
                    <td><code>${escHtml(m.current_page)}</code></td>
                    <td>
                        <button type="button" data-menu-action="set-inicio" data-id="${m.id_menu}" class="btn small ${esInicio ? 'primary' : 'secondary'}" title="Página de aterrizaje">
                            <i class="fas ${esInicio ? 'fa-house-lock' : 'fa-house'}"></i>
                        </button>
                    </td>
                    <td><span class="badge-status ${m.estado === 'activo' ? 'bg-success' : 'bg-danger'}">${escHtml(m.estado)}</span></td>
                    <td>
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">
                            <button type="button" class="btn small secondary" data-menu-action="edit" data-id="${m.id_menu}" title="Editar menú"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn small danger" data-menu-action="delete" data-id="${m.id_menu}" title="Eliminar menú"><i class="fas fa-trash"></i></button>
                            <button type="button" class="btn small secondary" data-menu-action="giros" data-id="${m.id_menu}" title="Asignar giros"><i class="fas fa-layer-group"></i></button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        paintMenusAdminPagination(res);
    } catch (err) {
        console.error(err);
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', 'Error de conexión.');
        mostrarMsg('Error de conexión al cargar menús.', true);
    }
}

function editarMenu(m) {
    const panelForm = document.getElementById('panel-form');
    document.getElementById('id_menu').value = m.id_menu;
    document.getElementById('nombre').value = m.nombre;
    document.getElementById('url').value = m.url;
    document.getElementById('current_page').value = m.current_page;
    document.getElementById('icono').value = m.icono;
    document.getElementById('orden').value = m.orden;
    document.getElementById('estado').value = m.estado;
    document.getElementById('form-title').innerText = 'Editando: ' + m.nombre;
    panelForm.style.display = 'block';
    setTimeout(() => panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
}

function actualizarIconosOrdenMenus() {
    document.querySelectorAll('#panel-listado th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

async function reindexarOrdenMenus() {
    const idGiro = filtrosMenusAdmin.id_giro || '';
    const msgGiro = idGiro ? 'el giro seleccionado' : 'todos los giros';
    if (!confirm(`¿Renumerar el orden del 1 al último para ${msgGiro}?`)) return;

    const fd = new FormData();
    fd.append('action', 'reindex_orden');
    if (idGiro) fd.append('id_giro', idGiro);
    if (filtrosMenusAdmin.estado) fd.append('estado', filtrosMenusAdmin.estado);

    try {
        const resp = await fetch(API, { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.ok) {
            mostrarMsg(res.msg || 'Orden reindexado.', false);
            cargarMenus();
        } else {
            mostrarMsg(res.msg || 'No se pudo reindexar el orden.', true);
        }
    } catch (err) {
        console.error(err);
        mostrarMsg('Error al reindexar el orden.', true);
    }
}

async function moverMenuOrden(id, direction) {
    const fd = new FormData();
    fd.append('action', 'move_orden');
    fd.append('id_menu', String(id));
    fd.append('direction', direction);
    if (filtrosMenusAdmin.id_giro) fd.append('id_giro', filtrosMenusAdmin.id_giro);
    if (filtrosMenusAdmin.estado) fd.append('estado', filtrosMenusAdmin.estado);
    try {
        const resp = await fetch(API, { method: 'POST', body: fd });
        const res = await resp.json();
        if (!res.ok) {
            mostrarMsg(res.msg || 'No se pudo cambiar el orden.', true);
            return;
        }
        cargarMenus();
    } catch (err) {
        console.error(err);
        mostrarMsg('Error al cambiar el orden.', true);
    }
}

async function setInicio(id) {
    const fd = new FormData();
    fd.append('action', 'set_start');
    fd.append('id', String(id));
    try {
        const resp = await fetch(API, { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.ok) {
            cargarMenus();
        } else {
            mostrarMsg(res.msg || 'No se pudo actualizar la página de inicio.', true);
        }
    } catch (err) {
        console.error(err);
        mostrarMsg('Error al actualizar la página de inicio.', true);
    }
}

async function eliminarMenu(id) {
    if (!confirm('¿Eliminar este acceso?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', String(id));
    try {
        const resp = await fetch(API, { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.ok) {
            cargarMenus();
        } else {
            mostrarMsg(res.msg || 'No se pudo eliminar.', true);
        }
    } catch (err) {
        console.error(err);
        mostrarMsg('Error al eliminar.', true);
    }
}

async function asignarGiros(idMenu, nombreMenu) {
    const panelGiros = document.getElementById('panel-form-giros');
    const container = document.getElementById('giros-container');
    try {
        const resp = await fetch(`${API}?action=get_giros&id_menu=${idMenu}`);
        const res = await resp.json();
        if (!res.ok) {
            mostrarMsg(res.msg || 'No se pudieron cargar los giros.', true);
            return;
        }

        document.getElementById('id_menu_giro').value = idMenu;
        document.getElementById('form-title-giros').innerText = `Asignar Giros a: ${nombreMenu}`;

        const seleccionados = (res.seleccionados || []).map(String);
        container.innerHTML = (res.giros || []).map((g) => `
            <label style="display:block; margin-bottom:8px;">
                <input type="checkbox" name="giros[]" value="${escHtml(g.id_giro)}"
                    ${seleccionados.includes(String(g.id_giro)) ? 'checked' : ''}>
                ${escHtml(g.nombre)}
            </label>
        `).join('');

        panelGiros.style.display = 'block';
        panelGiros.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (err) {
        console.error(err);
        mostrarMsg('Error al cargar giros.', true);
    }
}

})();
