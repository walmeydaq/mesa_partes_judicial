(function () {
'use strict';

const API_TURNOS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/prog_turnos_model.php')
    : 'models/prog_turnos_model.php';
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

function esc(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
}

let turnosPage = 1, turnosPerPage = 15;
let medicosPage = 1, medicosPerPage = 15;
let espePage = 1, espePerPage = 15;
let areasPage = 1, areasPerPage = 15;

const filtros = {
    turnos: { fecha_desde: '', fecha_hasta: '' },
    medicos: { busqueda: '' },
    espe: { busqueda: '' },
    areas: { busqueda: '' },
};

const orden = {
    turnos: { col: 'fecha_turno', dir: 'ASC' },
    medicos: { col: 'apellidos', dir: 'ASC' },
    espe: { col: 'nombre_especialidad', dir: 'ASC' },
    areas: { col: 'nombre_area', dir: 'ASC' },
};

const filtersInstances = {};

function paintTurnosPagination(data, containerId, pageKey, perPageKey, onPageChange, onPerPageChange) {
    const container = document.getElementById(containerId);
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page ?? pageKey(),
        totalPages: data.total_pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? perPageKey(),
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange,
        onPerPageChange,
    });
}

function actualizarIconosOrden(tableId, sortState) {
    document.querySelectorAll('#' + tableId + ' th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === sortState.col) {
            th.classList.add(sortState.dir.toLowerCase());
        }
    });
}

function bindSortable(tableId, tabKey, reloadFn) {
    document.querySelectorAll('#' + tableId + ' th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            const st = orden[tabKey];
            if (st.col === col) {
                st.dir = st.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                st.col = col;
                st.dir = 'ASC';
            }
            reloadFn(1);
        });
    });
}

function appendSortParams(params, tabKey) {
    params.set('sort', orden[tabKey].col);
    params.set('dir', orden[tabKey].dir);
}

function initTabFilters() {
    document.querySelectorAll('[data-admin-filters]').forEach((root) => {
        const key = root.dataset.tabFilters || 'default';
        filtersInstances[key] = (root._adminFiltersInstance)
            ? root._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(root) : null);
    });
}

function toggleForm(panelListId, panelFormId, show) {
    const form = document.getElementById(panelFormId);
    if (form) {
        form.style.display = show ? 'block' : 'none';
        if (show) form.scrollIntoView({ behavior: 'smooth' });
    }
}

async function cargarCatalogos() {
    const resE = await (await fetch(`${API_TURNOS}?action=list_especialidades&all=1`, { credentials: 'same-origin' })).json();
    if (resE.ok) {
        document.getElementById('select-espe-medico').innerHTML = '<option value="">Especialidad...</option>' +
            resE.data.map(e => `<option value="${e.id_especialidad}">${esc(e.nombre_especialidad)}</option>`).join('');
    }
    const resU = await (await fetch(`${API_TURNOS}?action=list_usuarios`, { credentials: 'same-origin' })).json();
    if (resU.ok) {
        document.getElementById('select-user-medico').innerHTML = '<option value="">Vincular Usuario...</option>' +
            resU.data.map(u => `<option value="${u.id_usuario}">${esc(u.nombres)} (${esc(u.email)})</option>`).join('');
    }
}

async function cargarMedicos() {
    const tbody = document.getElementById('lista-medicos-body');
    const pagBox = document.getElementById('pagination-container-medicos');
    const select = document.getElementById('select-medicos-turnos');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list_medicos',
        page: String(medicosPage),
        per_page: String(medicosPerPage),
    });
    if (filtros.medicos.busqueda) params.set('busqueda', filtros.medicos.busqueda);
    appendSortParams(params, 'medicos');

    const res = await (await fetch(`${API_TURNOS}?${params}`, { credentials: 'same-origin' })).json();

    if (res.ok) {
        medicosPerPage = res.per_page ?? medicosPerPage;
        medicosPage = res.page ?? medicosPage;
        actualizarIconosOrden('tabla-medicos', orden.medicos);
        const rows = Array.isArray(res.data) ? res.data : [];

        if (rows.length === 0) {
            tbody.innerHTML = adminEmptyRow(7, 'fas fa-stethoscope', 'No hay médicos en este rango.');
        } else {
            tbody.innerHTML = rows.map(m => `
            <tr>
                <td>${esc(m.dni)}</td>
                <td>${esc(m.nombres)} ${esc(m.apellidos)}</td>
                <td>${esc(m.nombre_especialidad || '-')}</td>
                <td>${esc(m.celular || '-')}</td>
                <td><small>${esc(m.usuario_email || 'No vinculado')}</small></td>
                <td><span class="badge-status ${m.estado === 'activo' ? 'bg-aprob' : 'bg-pend-red'}">${esc(m.estado)}</span></td>
                <td><button type="button" class="btn small danger" data-turno-action="toggle" data-type="medico" data-id="${esc(m.id_medico)}" title="Cambiar estado"><i class="fas fa-sync"></i></button></td>
            </tr>`).join('');
        }

        paintTurnosPagination(res, 'pagination-container-medicos', () => medicosPage, () => medicosPerPage,
            (p) => { medicosPage = p; cargarMedicos(); },
            (n) => { medicosPerPage = n; medicosPage = 1; cargarMedicos(); });
    }

    const resSel = await (await fetch(`${API_TURNOS}?action=list_medicos&all=1`, { credentials: 'same-origin' })).json();
    if (resSel.ok && select) {
        select.innerHTML = '<option value="">Seleccione Médico</option>' +
            resSel.data.filter(m => m.estado === 'activo').map(m => `<option value="${m.id_medico}">${esc(m.nombres)} ${esc(m.apellidos)}</option>`).join('');
    }
}

async function cargarEspecialidades() {
    const tbody = document.getElementById('lista-espe-body');
    const pagBox = document.getElementById('pagination-container-especialidades');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list_especialidades',
        page: String(espePage),
        per_page: String(espePerPage),
    });
    if (filtros.espe.busqueda) params.set('busqueda', filtros.espe.busqueda);
    appendSortParams(params, 'espe');

    const res = await (await fetch(`${API_TURNOS}?${params}`, { credentials: 'same-origin' })).json();

    if (res.ok) {
        espePerPage = res.per_page ?? espePerPage;
        espePage = res.page ?? espePage;
        actualizarIconosOrden('tabla-espe', orden.espe);
        const rows = Array.isArray(res.data) ? res.data : [];

        if (rows.length === 0) {
            tbody.innerHTML = adminEmptyRow(4, 'fas fa-stethoscope', 'No hay especialidades en este rango.');
        } else {
            tbody.innerHTML = rows.map(e => `
            <tr>
                <td>${esc(e.id_especialidad)}</td>
                <td>${esc(e.nombre_especialidad)}</td>
                <td><span class="badge-status ${e.estado === 'activo' ? 'bg-aprob' : 'bg-pend-red'}">${esc(e.estado)}</span></td>
                <td><button type="button" class="btn small danger" data-turno-action="toggle" data-type="espe" data-id="${esc(e.id_especialidad)}" title="Cambiar estado"><i class="fas fa-sync"></i></button></td>
            </tr>`).join('');
        }

        paintTurnosPagination(res, 'pagination-container-especialidades', () => espePage, () => espePerPage,
            (p) => { espePage = p; cargarEspecialidades(); },
            (n) => { espePerPage = n; espePage = 1; cargarEspecialidades(); });
    }
}

async function cargarAreas() {
    const tbody = document.getElementById('lista-areas-body');
    const pagBox = document.getElementById('pagination-container-areas');
    const select = document.getElementById('select-areas-turnos');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list_areas',
        page: String(areasPage),
        per_page: String(areasPerPage),
    });
    if (filtros.areas.busqueda) params.set('busqueda', filtros.areas.busqueda);
    appendSortParams(params, 'areas');

    const res = await (await fetch(`${API_TURNOS}?${params}`, { credentials: 'same-origin' })).json();

    if (res.ok) {
        areasPerPage = res.per_page ?? areasPerPage;
        areasPage = res.page ?? areasPage;
        actualizarIconosOrden('tabla-areas', orden.areas);
        const rows = Array.isArray(res.data) ? res.data : [];

        if (rows.length === 0) {
            tbody.innerHTML = adminEmptyRow(4, 'fas fa-map-marker-alt', 'No hay áreas en este rango.');
        } else {
            tbody.innerHTML = rows.map(a => `
            <tr>
                <td>${esc(a.id_area)}</td>
                <td>${esc(a.nombre_area)}</td>
                <td><span class="badge-status ${a.estado === 'activo' ? 'bg-aprob' : 'bg-pend-red'}">${esc(a.estado)}</span></td>
                <td><button type="button" class="btn small danger" data-turno-action="toggle" data-type="area" data-id="${esc(a.id_area)}" title="Cambiar estado"><i class="fas fa-sync"></i></button></td>
            </tr>`).join('');
        }

        paintTurnosPagination(res, 'pagination-container-areas', () => areasPage, () => areasPerPage,
            (p) => { areasPage = p; cargarAreas(); },
            (n) => { areasPerPage = n; areasPage = 1; cargarAreas(); });
    }

    const resSel = await (await fetch(`${API_TURNOS}?action=list_areas&all=1`, { credentials: 'same-origin' })).json();
    if (resSel.ok && select) {
        select.innerHTML = '<option value="">Seleccione Área</option>' +
            resSel.data.filter(a => a.estado === 'activo').map(a => `<option value="${a.id_area}">${esc(a.nombre_area)}</option>`).join('');
    }
}

async function cargarTurnos() {
    const tbody = document.getElementById('lista-turnos-body');
    const pagBox = document.getElementById('pagination-container-turnos');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list_turnos',
        page: String(turnosPage),
        per_page: String(turnosPerPage),
    });
    if (filtros.turnos.fecha_desde) params.set('fecha_desde', filtros.turnos.fecha_desde);
    if (filtros.turnos.fecha_hasta) params.set('fecha_hasta', filtros.turnos.fecha_hasta);
    appendSortParams(params, 'turnos');

    const res = await (await fetch(`${API_TURNOS}?${params}`, { credentials: 'same-origin' })).json();

    if (res.ok) {
        turnosPerPage = res.per_page ?? turnosPerPage;
        turnosPage = res.page ?? turnosPage;
        actualizarIconosOrden('tabla-turnos', orden.turnos);
        const rows = Array.isArray(res.data) ? res.data : [];

        if (rows.length === 0) {
            tbody.innerHTML = adminEmptyRow(7, 'fas fa-calendar-xmark', 'No hay turnos en este rango.');
        } else {
            tbody.innerHTML = rows.map(t => `
            <tr>
                <td>${esc(t.fecha_turno)}</td>
                <td><strong>${esc(t.medico_nom)}</strong></td>
                <td>${esc(t.nombre_area)}</td>
                <td>${esc(t.hora_inicio)} - ${esc(t.hora_fin)}</td>
                <td style="text-align:center;">${esc(t.cupos_max)}</td>
                <td><span class="badge-status bg-aprob">${esc(t.estado)}</span></td>
                <td><button type="button" class="btn small danger" data-turno-action="eliminar" data-id="${esc(t.id_turno)}" title="Eliminar"><i class="fas fa-trash"></i></button></td>
            </tr>`).join('');
        }

        paintTurnosPagination(res, 'pagination-container-turnos', () => turnosPage, () => turnosPerPage,
            (p) => { turnosPage = p; cargarTurnos(); },
            (n) => { turnosPerPage = n; turnosPage = 1; cargarTurnos(); });
    }
}

async function cambiarEstado(tipo, id) {
    if (!confirm('¿Desea cambiar el estado?')) return;
    const fd = new FormData();
    fd.append('action', 'toggle_status');
    fd.append('type', tipo);
    fd.append('id', String(id));
    const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
    if (res.ok) {
        if (tipo === 'medico') cargarMedicos();
        else if (tipo === 'area') cargarAreas();
        else cargarEspecialidades();
    }
}

async function eliminarTurno(id) {
    if (!confirm('¿Eliminar turno?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_turno');
    fd.append('id', String(id));
    const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
    if (res.ok) cargarTurnos();
}

function handleTurnoTableClick(e) {
    const btn = e.target.closest('[data-turno-action]');
    if (!btn) return;
    const action = btn.getAttribute('data-turno-action');
    const id = parseInt(btn.getAttribute('data-id') || '0', 10);
    if (!id) return;
    if (action === 'toggle') {
        cambiarEstado(btn.getAttribute('data-type'), id);
    } else if (action === 'eliminar') {
        eliminarTurno(id);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initTabFilters();

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn, .tab-content').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
        });
    });

    bindSortable('tabla-turnos', 'turnos', () => { turnosPage = 1; cargarTurnos(); });
    bindSortable('tabla-medicos', 'medicos', () => { medicosPage = 1; cargarMedicos(); });
    bindSortable('tabla-espe', 'espe', () => { espePage = 1; cargarEspecialidades(); });
    bindSortable('tabla-areas', 'areas', () => { areasPage = 1; cargarAreas(); });

    cargarCatalogos();
    cargarMedicos();
    cargarAreas();
    cargarTurnos();
    cargarEspecialidades();

    document.getElementById('btn-nuevo-turno')?.addEventListener('click', () => {
        document.getElementById('form-title-turno')?.textContent = 'Programar turno';
        toggleForm('panel-listado-turnos', 'panel-form-turno', true);
    });
    document.getElementById('btn-cancelar-turno')?.addEventListener('click', () => {
        document.getElementById('form-programar-turno')?.reset();
        toggleForm('panel-listado-turnos', 'panel-form-turno', false);
    });

    document.getElementById('btn-nuevo-medico')?.addEventListener('click', () => {
        document.getElementById('form-title-medico')?.textContent = 'Registrar médico';
        toggleForm('panel-listado-medicos', 'panel-form-medico', true);
    });
    document.getElementById('btn-cancelar-medico')?.addEventListener('click', () => {
        document.getElementById('form-medico')?.reset();
        toggleForm('panel-listado-medicos', 'panel-form-medico', false);
    });

    document.getElementById('btn-nueva-espe')?.addEventListener('click', () => {
        document.getElementById('form-title-espe')?.textContent = 'Registrar especialidad';
        toggleForm('panel-listado-espe', 'panel-form-espe', true);
    });
    document.getElementById('btn-cancelar-espe')?.addEventListener('click', () => {
        document.getElementById('form-especialidad')?.reset();
        toggleForm('panel-listado-espe', 'panel-form-espe', false);
    });

    document.getElementById('btn-nueva-area')?.addEventListener('click', () => {
        document.getElementById('form-title-area')?.textContent = 'Registrar área';
        toggleForm('panel-listado-areas', 'panel-form-area', true);
    });
    document.getElementById('btn-cancelar-area')?.addEventListener('click', () => {
        document.getElementById('form-area')?.reset();
        toggleForm('panel-listado-areas', 'panel-form-area', false);
    });

    document.getElementById('turnos-btn-filtrar')?.addEventListener('click', () => {
        filtros.turnos.fecha_desde = document.getElementById('turnos-f-desde')?.value || '';
        filtros.turnos.fecha_hasta = document.getElementById('turnos-f-hasta')?.value || '';
        turnosPage = 1;
        cargarTurnos();
        filtersInstances.turnos?.refreshBadge();
    });
    document.getElementById('turnos-btn-limpiar')?.addEventListener('click', () => {
        const d = document.getElementById('turnos-f-desde');
        const h = document.getElementById('turnos-f-hasta');
        if (d) d.value = '';
        if (h) h.value = '';
        filtros.turnos = { fecha_desde: '', fecha_hasta: '' };
        turnosPage = 1;
        cargarTurnos();
        filtersInstances.turnos?.refreshBadge();
    });

    document.getElementById('medicos-btn-filtrar')?.addEventListener('click', () => {
        filtros.medicos.busqueda = document.getElementById('medicos-f-busqueda')?.value?.trim() || '';
        medicosPage = 1;
        cargarMedicos();
        filtersInstances.medicos?.refreshBadge();
    });
    document.getElementById('medicos-btn-limpiar')?.addEventListener('click', () => {
        const inp = document.getElementById('medicos-f-busqueda');
        if (inp) inp.value = '';
        filtros.medicos.busqueda = '';
        medicosPage = 1;
        cargarMedicos();
        filtersInstances.medicos?.refreshBadge();
    });

    document.getElementById('espe-btn-filtrar')?.addEventListener('click', () => {
        filtros.espe.busqueda = document.getElementById('espe-f-busqueda')?.value?.trim() || '';
        espePage = 1;
        cargarEspecialidades();
        filtersInstances.espe?.refreshBadge();
    });
    document.getElementById('espe-btn-limpiar')?.addEventListener('click', () => {
        const inp = document.getElementById('espe-f-busqueda');
        if (inp) inp.value = '';
        filtros.espe.busqueda = '';
        espePage = 1;
        cargarEspecialidades();
        filtersInstances.espe?.refreshBadge();
    });

    document.getElementById('areas-btn-filtrar')?.addEventListener('click', () => {
        filtros.areas.busqueda = document.getElementById('areas-f-busqueda')?.value?.trim() || '';
        areasPage = 1;
        cargarAreas();
        filtersInstances.areas?.refreshBadge();
    });
    document.getElementById('areas-btn-limpiar')?.addEventListener('click', () => {
        const inp = document.getElementById('areas-f-busqueda');
        if (inp) inp.value = '';
        filtros.areas.busqueda = '';
        areasPage = 1;
        cargarAreas();
        filtersInstances.areas?.refreshBadge();
    });

    document.getElementById('form-medico')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save_medico');
        const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
        if (res.ok) {
            e.target.reset();
            toggleForm('panel-listado-medicos', 'panel-form-medico', false);
            cargarMedicos();
        }
        alert(res.msg);
    });

    document.getElementById('form-area')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save_area');
        const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
        if (res.ok) {
            e.target.reset();
            toggleForm('panel-listado-areas', 'panel-form-area', false);
            cargarAreas();
        }
        alert(res.msg);
    });

    document.getElementById('form-especialidad')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save_especialidad');
        const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
        if (res.ok) {
            e.target.reset();
            toggleForm('panel-listado-espe', 'panel-form-espe', false);
            cargarEspecialidades();
            cargarCatalogos();
        }
        alert(res.msg);
    });

    document.getElementById('form-programar-turno')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save_turno');
        const res = await (await fetch(API_TURNOS, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
        if (res.ok) {
            e.target.reset();
            toggleForm('panel-listado-turnos', 'panel-form-turno', false);
            cargarTurnos();
        }
        alert(res.msg);
    });

    document.getElementById('lista-medicos-body')?.addEventListener('click', handleTurnoTableClick);
    document.getElementById('lista-espe-body')?.addEventListener('click', handleTurnoTableClick);
    document.getElementById('lista-areas-body')?.addEventListener('click', handleTurnoTableClick);
    document.getElementById('lista-turnos-body')?.addEventListener('click', handleTurnoTableClick);
});
})();
