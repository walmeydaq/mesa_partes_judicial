(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/menus_cuenta_model.php')
        : 'models/menus_cuenta_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let mcPage = 1;
    let mcPerPage = 15;
    let mcFiltros = { estado: 'activo', rol: '' };
    let ordenActual = { col: 'orden', dir: 'ASC' };
    let moduleFilters = null;
    let mcIconPicker = null;

    const ROL_LABELS = window.MC_ROL_LABELS || {
        cliente: 'Cliente',
        afiliado: 'Afiliado',
        admin: 'Administrador',
        asociado: 'Asociado',
        repartidor: 'Repartidor',
        paciente: 'Paciente',
    };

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

    function mostrarMsg(texto, esError) {
        const msg = document.getElementById('mc-msg');
        if (!msg) return;
        msg.textContent = texto;
        msg.className = 'admin-message' + (esError ? ' error' : ' success');
        msg.style.display = 'block';
    }

    function leerFiltros() {
        return {
            estado: document.getElementById('mc-f-estado')?.value ?? '',
            rol: document.getElementById('mc-f-rol')?.value ?? '',
        };
    }

    function rolesActivosTexto(roles) {
        if (!Array.isArray(roles) || roles.length === 0) {
            return '<span style="color:#6b7280;">Ninguno</span>';
        }
        return roles.map((r) => esc(ROL_LABELS[r] || r)).join(', ');
    }

    function paintMcPagination(res) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;

        AdminPagination.render(container, {
            currentPage: res.page ?? res.current ?? mcPage,
            totalPages: res.total_pages ?? res.pages ?? 1,
            totalItems: res.total_items ?? 0,
            perPage: res.per_page ?? mcPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => {
                mcPage = p;
                cargarMenus();
            },
            onPerPageChange: (n) => {
                mcPerPage = n;
                mcPage = 1;
                cargarMenus();
            },
        });
    }

    async function cargarMenus() {
        const tbody = document.querySelector('#tabla-menus-cuenta tbody');
        const pagBox = document.getElementById('pagination-container');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        const params = new URLSearchParams({
            action: 'list',
            page: String(mcPage),
            per_page: String(mcPerPage),
        });
        if (mcFiltros.estado) params.set('estado', mcFiltros.estado);
        if (mcFiltros.rol) params.set('rol', mcFiltros.rol);
        params.set('sort', ordenActual.col);
        params.set('dir', ordenActual.dir);

        try {
            const resp = await fetch(API + '?' + params.toString(), { credentials: 'same-origin' });
            const res = await resp.json();
            if (!res.ok) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', res.msg || 'Error al cargar');
                return;
            }

            mcPerPage = res.per_page ?? mcPerPage;
            actualizarIconosOrden();
            const rows = res.data || [];

            if (rows.length === 0) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-list', 'Sin resultados con los filtros actuales.');
            } else {
                tbody.innerHTML = rows.map((row) => {
                    const estado = row.estado === 'activo'
                        ? '<span class="badge-status bg-aprob">Activo</span>'
                        : '<span class="badge-status bg-pend-red">Inactivo</span>';
                    const icono = esc(row.icono || 'fa-circle');
                    const esActivo = row.estado === 'activo';
                    const ordenBtns = esActivo
                        ? `<button type="button" class="btn small secondary" data-mc-action="move-up" data-id="${esc(row.id_menu)}" title="Subir"><i class="fas fa-arrow-up"></i></button>
                                <button type="button" class="btn small secondary" data-mc-action="move-down" data-id="${esc(row.id_menu)}" title="Bajar"><i class="fas fa-arrow-down"></i></button>`
                        : '';
                    return `<tr>
                        <td>
                            <div style="display:flex; gap:5px; align-items:center; flex-wrap:nowrap;">
                                <span style="min-width:24px; font-weight:600;">${esc(row.orden)}</span>
                                ${ordenBtns}
                            </div>
                        </td>
                        <td><i class="fas ${icono}" aria-hidden="true"></i> ${esc(row.nombre)}</td>
                        <td><code>${esc(row.slug)}</code></td>
                        <td>${estado}</td>
                        <td>${rolesActivosTexto(row.roles_activos)}</td>
                        <td>
                            <button type="button" class="btn small secondary" data-mc-action="edit" data-id="${esc(row.id_menu)}" title="Editar"><i class="fas fa-edit"></i></button>
                        </td>
                    </tr>`;
                }).join('');
            }

            paintMcPagination(res);
        } catch (err) {
            console.error(err);
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', 'Error de conexión');
        }
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-menus-cuenta th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    async function moverMenuOrden(idMenu, direction) {
        const fd = new FormData();
        fd.append('action', 'move_orden');
        fd.append('id_menu', String(idMenu));
        fd.append('direction', direction);
        if (mcFiltros.estado) fd.append('estado', mcFiltros.estado);
        if (mcFiltros.rol) fd.append('rol', mcFiltros.rol);

        try {
            const resp = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
            const res = await resp.json();
            if (!res.ok) {
                mostrarMsg(res.msg || 'No se pudo cambiar el orden.', true);
                return;
            }
            cargarMenus();
        } catch (err) {
            console.error(err);
            mostrarMsg('Error de conexión al cambiar el orden.', true);
        }
    }

    function syncOrdenCampoEstado() {
        const estadoEl = document.getElementById('mc-estado');
        const ordenEl = document.getElementById('mc-orden');
        if (!estadoEl || !ordenEl) return;
        const inactivo = estadoEl.value === 'inactivo';
        if (inactivo) {
            ordenEl.value = '0';
            ordenEl.readOnly = true;
        } else {
            ordenEl.readOnly = false;
            if (Number(ordenEl.value) < 1) {
                ordenEl.value = '1';
            }
        }
    }

    async function abrirFormulario(idMenu) {
        const panelForm = document.getElementById('panel-form');
        if (!panelForm) return;

        try {
            const resp = await fetch(API + '?action=get&id_menu=' + encodeURIComponent(idMenu), { credentials: 'same-origin' });
            const res = await resp.json();
            if (!res.ok || !res.data) {
                mostrarMsg(res.msg || 'No se pudo cargar el módulo.', true);
                return;
            }

            const d = res.data;
            document.getElementById('mc-id-menu').value = d.id_menu;
            document.getElementById('mc-slug').value = d.slug || '';
            document.getElementById('mc-nombre').value = d.nombre || '';
            document.getElementById('mc-icono').value = d.icono || '';
            mcIconPicker?.refreshPreview();
            document.getElementById('mc-orden').value = d.orden ?? 0;
            document.getElementById('mc-estado').value = d.estado || 'activo';
            syncOrdenCampoEstado();
            document.getElementById('mc-form-title').textContent = 'Editar: ' + (d.nombre || d.slug);

            document.querySelectorAll('#mc-roles-checkboxes input[type="checkbox"]').forEach((cb) => {
                const rol = cb.value;
                cb.checked = !!(d.roles && d.roles[rol]);
                cb.disabled = d.slug === 'mi_panel';
            });

            panelForm.style.display = 'block';
            panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            console.error(err);
            mostrarMsg('Error de conexión al cargar.', true);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof AdminIconPicker !== 'undefined') {
            mcIconPicker = AdminIconPicker.bind({
                input: 'mc-icono',
                preview: 'mc-icono-preview',
                trigger: 'mc-btn-icono-picker',
                fallback: 'fa-circle',
            });
        }

        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        mcFiltros = leerFiltros();
        cargarMenus();

        document.getElementById('mc-btn-filtrar')?.addEventListener('click', () => {
            mcFiltros = leerFiltros();
            mcPage = 1;
            cargarMenus();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('mc-btn-limpiar')?.addEventListener('click', () => {
            const fEstado = document.getElementById('mc-f-estado');
            const fRol = document.getElementById('mc-f-rol');
            if (fEstado) fEstado.value = 'activo';
            if (fRol) fRol.value = '';
            mcFiltros = leerFiltros();
            mcPage = 1;
            cargarMenus();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('mc-btn-cancelar')?.addEventListener('click', () => {
            document.getElementById('panel-form').style.display = 'none';
            document.getElementById('panel-listado')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        document.querySelector('#tabla-menus-cuenta tbody')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-mc-action]');
            if (!btn) return;

            const action = btn.getAttribute('data-mc-action');
            const id = parseInt(btn.getAttribute('data-id') || '0', 10);
            if (!id) return;

            if (action === 'edit') {
                abrirFormulario(id);
            } else if (action === 'move-up') {
                moverMenuOrden(id, 'up');
            } else if (action === 'move-down') {
                moverMenuOrden(id, 'down');
            }
        });

        document.querySelectorAll('#tabla-menus-cuenta th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (!col) return;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                mcPage = 1;
                cargarMenus();
            });
        });

        document.getElementById('mc-estado')?.addEventListener('change', syncOrdenCampoEstado);

        document.getElementById('form-menus-cuenta')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'save');
            try {
                const resp = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
                const res = await resp.json();
                if (res.ok) {
                    mostrarMsg(res.msg || 'Guardado.', false);
                    document.getElementById('panel-form').style.display = 'none';
                    document.getElementById('panel-listado')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    cargarMenus();
                } else {
                    mostrarMsg(res.msg || 'No se pudo guardar.', true);
                }
            } catch (err) {
                console.error(err);
                mostrarMsg('Error de conexión al guardar.', true);
            }
        });
    });
})();
