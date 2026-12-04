(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/transito_model.php')
        : 'models/transito_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let paginaActual = 1;
    let transitoPerPage = 15;
    let filtrosTransito = { q: '' };
    let ordenActual = { col: 'fecha_creacion', dir: 'DESC' };
    let moduleFilters = null;

    function esc(s) {
        if (typeof escapeHtml === 'function') return escapeHtml(s);
        return String(s == null ? '' : s)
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

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-transito th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    function paintTransitoPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? paginaActual,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? transitoPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { paginaActual = p; cargarTransito(p); },
            onPerPageChange: (n) => { transitoPerPage = n; paginaActual = 1; cargarTransito(1); },
        });
    }

    async function cargarTransito(pagina = paginaActual) {
        const tbody = document.getElementById('tbody-transito');
        const pagBox = document.getElementById('pagination-container');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        const params = new URLSearchParams({
            action: 'list_transito',
            page: String(pagina),
            per_page: String(transitoPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (filtrosTransito.q) params.set('q', filtrosTransito.q);

        try {
            const resp = await fetch(API + '?' + params.toString(), { credentials: 'same-origin' });
            const res = await resp.json();
            if (!res.ok) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', res.msg || 'Error al cargar');
                return;
            }

            transitoPerPage = res.per_page ?? transitoPerPage;
            paginaActual = res.page ?? pagina;
            actualizarIconosOrden();

            if (!res.data || res.data.length === 0) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-layer-group', 'No hay carga en camino hacia esta sede.');
                paintTransitoPagination(res);
                return;
            }

            tbody.innerHTML = res.data.map((d) => `
                <tr>
                    <td><strong>${esc(d.serie_doc)}-${esc(d.num_doc)}</strong></td>
                    <td>${esc(d.agencia_origen)}</td>
                    <td><span class="badge-status bg-info">${esc(d.vehiculo_placa)}</span></td>
                    <td>${esc(d.conductor_nombre)}</td>
                    <td>${esc(d.fecha_fmt)}</td>
                    <td>
                        <a href="../recepcion/recepcion.php?id_despacho=${encodeURIComponent(d.id_despacho)}" class="btn small primary" title="Recepcionar">
                            <i class="fas fa-dolly"></i>
                        </a>
                    </td>
                </tr>
            `).join('');
            paintTransitoPagination(res);
        } catch (e) {
            console.error(e);
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-wifi', 'Error de conexión.');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        document.getElementById('btn-transito-filtrar')?.addEventListener('click', () => {
            filtrosTransito.q = String(document.getElementById('f-transito-q')?.value || '').trim();
            paginaActual = 1;
            cargarTransito(1);
            moduleFilters?.refreshBadge();
        });

        document.getElementById('btn-transito-limpiar')?.addEventListener('click', () => {
            const input = document.getElementById('f-transito-q');
            if (input) input.value = '';
            filtrosTransito.q = '';
            paginaActual = 1;
            cargarTransito(1);
            moduleFilters?.refreshBadge();
        });

        document.querySelectorAll('#tabla-transito th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (!col) return;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                paginaActual = 1;
                cargarTransito(1);
            });
        });

        cargarTransito(1);
    });
})();
