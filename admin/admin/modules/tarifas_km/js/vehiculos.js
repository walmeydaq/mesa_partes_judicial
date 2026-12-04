(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/vehiculos_model.php')
        : 'models/vehiculos_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let vehiculosPage = 1;
    let vehiculosPerPage = 15;
    let vehiculosFiltros = { q: '', estado: '' };
    let ordenActual = { col: 'orden', dir: 'ASC' };
    let moduleFilters = null;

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
            ? AdminEmptyState.tableRow(cols, { icon, message })
            : `<tr><td colspan="${cols}" style="text-align:center;">${esc(message)}</td></tr>`;
    }

    function mostrarMensaje(texto, esError = false) {
        const el = document.getElementById('vehiculos-message');
        if (!el) return;
        el.textContent = texto;
        el.className = esError ? 'admin-message error' : 'admin-message success';
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 4000);
    }

    function leerFiltros() {
        return {
            q: document.getElementById('veh-f-q')?.value?.trim() ?? '',
            estado: document.getElementById('veh-f-estado')?.value ?? '',
        };
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-vehiculos th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    function paintVehiculosPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? vehiculosPage,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? vehiculosPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { vehiculosPage = p; cargarVehiculos(); },
            onPerPageChange: (n) => { vehiculosPerPage = n; vehiculosPage = 1; cargarVehiculos(); },
        });
    }

    async function fetchJson(url, options = {}) {
        const res = await fetch(url, { credentials: 'same-origin', ...options });
        const data = await res.json();
        if (!data.ok) throw new Error(data.msg || 'Error en la operación');
        return data;
    }

    async function cargarVehiculos() {
        const tbody = document.querySelector('#tabla-vehiculos tbody');
        const pagBox = document.getElementById('pagination-container');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: String(vehiculosPage),
                per_page: String(vehiculosPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            if (vehiculosFiltros.q) params.set('q', vehiculosFiltros.q);
            if (vehiculosFiltros.estado) params.set('estado', vehiculosFiltros.estado);

            const data = await fetchJson(`${API}?${params}`);
            vehiculosPerPage = data.per_page ?? vehiculosPerPage;
            vehiculosPage = data.page ?? vehiculosPage;
            actualizarIconosOrden();

            const vehiculos = Array.isArray(data.vehiculos) ? data.vehiculos : [];
            if (vehiculos.length === 0) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-folder-open', 'No hay vehículos en este rango.');
                paintVehiculosPagination(data);
                return;
            }

            tbody.innerHTML = vehiculos.map((v) => {
                const estadoBadge = v.estado === 'activo'
                    ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:4px;font-size:0.75rem;">Activo</span>'
                    : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';
                const esProg = Number(v.predeterminado_prog) === 1;
                const progBadge = esProg
                    ? '<span class="badge" style="background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:4px;font-size:0.75rem;"><i class="fas fa-star"></i> Sí</span>'
                    : '<span style="color:#9ca3af;">No</span>';
                const btnProg = v.estado === 'activo' && !esProg
                    ? `<button type="button" class="btn small secondary" data-accion="pred-prog" data-id="${esc(v.id_vehiculo)}" title="Marcar como predeterminado programado"><i class="fas fa-star"></i></button>`
                    : '';

                return `
                    <tr data-id="${esc(v.id_vehiculo)}">
                        <td>${esc(v.id_vehiculo)}</td>
                        <td><strong>${esc(v.nombre)}</strong></td>
                        <td>
                            <div style="display:flex; gap:5px; align-items:center; flex-wrap:nowrap;">
                                <span style="min-width:24px; font-weight:600;">${esc(v.orden)}</span>
                                <button type="button" class="btn small secondary" data-accion="move-up" data-id="${esc(v.id_vehiculo)}" title="Subir"><i class="fas fa-arrow-up"></i></button>
                                <button type="button" class="btn small secondary" data-accion="move-down" data-id="${esc(v.id_vehiculo)}" title="Bajar"><i class="fas fa-arrow-down"></i></button>
                            </div>
                        </td>
                        <td style="text-align:center;">${progBadge}</td>
                        <td>${estadoBadge}</td>
                        <td>
                            <div style="display:flex;gap:5px;">
                                ${btnProg}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            paintVehiculosPagination(data);
        } catch (err) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', err.message || 'Error');
        }
    }

    async function moverOrden(id, direction) {
        const fd = new FormData();
        fd.append('action', 'move_orden');
        fd.append('id_vehiculo', String(id));
        fd.append('direction', direction);
        if (vehiculosFiltros.q) fd.append('q', vehiculosFiltros.q);
        if (vehiculosFiltros.estado) fd.append('estado', vehiculosFiltros.estado);
        try {
            const data = await fetchJson(API, { method: 'POST', body: fd });
            mostrarMensaje(data.msg);
            cargarVehiculos();
        } catch (err) {
            alert(err.message || 'No se pudo cambiar el orden');
        }
    }

    async function marcarPredeterminadoProg(id) {
        if (!confirm('¿Marcar este vehículo como predeterminado para envíos programados?')) return;
        const fd = new FormData();
        fd.append('action', 'set_predeterminado_prog');
        fd.append('id_vehiculo', id);
        try {
            const data = await fetchJson(API, { method: 'POST', body: fd });
            mostrarMensaje(data.msg);
            cargarVehiculos();
        } catch (err) {
            alert(err.message || 'No se pudo actualizar');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        vehiculosFiltros = leerFiltros();
        cargarVehiculos();

        document.getElementById('veh-btn-filtrar')?.addEventListener('click', () => {
            vehiculosFiltros = leerFiltros();
            vehiculosPage = 1;
            cargarVehiculos();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('veh-btn-limpiar')?.addEventListener('click', () => {
            const fQ = document.getElementById('veh-f-q');
            const fEst = document.getElementById('veh-f-estado');
            if (fQ) fQ.value = '';
            if (fEst) fEst.value = '';
            vehiculosFiltros = leerFiltros();
            vehiculosPage = 1;
            cargarVehiculos();
            moduleFilters?.refreshBadge();
        });

        document.querySelector('#tabla-vehiculos tbody')?.addEventListener('click', (ev) => {
            const btn = ev.target.closest('button');
            if (!btn) return;
            const id = btn.dataset.id;
            const accion = btn.dataset.accion;
            if (accion === 'pred-prog') marcarPredeterminadoProg(id);
            if (accion === 'move-up') moverOrden(id, 'up');
            if (accion === 'move-down') moverOrden(id, 'down');
        });

        document.querySelectorAll('#tabla-vehiculos th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                vehiculosPage = 1;
                cargarVehiculos();
            });
        });
    });
})();
