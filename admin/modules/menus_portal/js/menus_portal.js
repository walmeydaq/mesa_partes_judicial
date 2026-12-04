(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/menus_portal_model.php')
        : 'models/menus_portal_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let menusPortalPage = 1;
    let menusPortalPerPage = 15;
    let menusPortalCache = {};
    let mpFiltros = { estado: 'activo' };
    let ordenActual = { col: 'orden', dir: 'ASC' };
    let moduleFilters = null;

    const panelListado = document.getElementById('panel-listado');
    const panelForm = document.getElementById('panel-form-menu');
    const formMenu = document.getElementById('form-menu');
    const btnNuevo = document.getElementById('btn-nuevo');
    const btnCancelar = document.getElementById('btn-cancelar');
    const msgBox = document.getElementById('msg-message');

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

    async function fetchJSON(url, options = {}) {
        const res = await fetch(url, { credentials: 'same-origin', ...options });
        if (!res.ok) {
            const text = await res.text();
            throw new Error('Error servidor (' + res.status + '): ' + text);
        }
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (err) {
            console.error('Respuesta no JSON:', text);
            throw new Error('Respuesta inválida del servidor.');
        }
    }

    function leerFiltros() {
        return {
            estado: document.getElementById('mp-f-estado')?.value ?? '',
        };
    }

    function paintMenusPortalPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') {
            return;
        }
        AdminPagination.render(container, {
            currentPage: data.page ?? data.current ?? menusPortalPage,
            totalPages: data.total_pages ?? data.pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? data.limit ?? menusPortalPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => {
                menusPortalPage = p;
                cargarMenus();
            },
            onPerPageChange: (n) => {
                menusPortalPerPage = n;
                menusPortalPage = 1;
                cargarMenus();
            },
        });
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-menus th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    function mostrarFormulario(mostrar) {
        if (mostrar) {
            if (panelForm) {
                panelForm.style.display = 'block';
                setTimeout(() => {
                    panelForm.scrollIntoView({ behavior: 'smooth' });
                }, 100);
            }
        } else {
            if (panelForm) panelForm.style.display = 'none';
            if (panelListado) panelListado.scrollIntoView({ behavior: 'smooth' });
        }
    }

    function resetForm() {
        formMenu.reset();
        document.getElementById('id_menu').value = '';
    }

    async function cargarMenus() {
        const tbody = document.querySelector('#tabla-menus tbody');
        const pagBox = document.getElementById('pagination-container');
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px;">Cargando...</td></tr>';
        if (pagBox) {
            pagBox.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: String(menusPortalPage),
                per_page: String(menusPortalPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            if (mpFiltros.estado) params.set('estado', mpFiltros.estado);

            const data = await fetchJSON(API + '?' + params.toString());

            if (!data.ok) throw new Error(data.msg || 'Error al cargar datos');

            menusPortalPerPage = data.per_page ?? data.limit ?? menusPortalPerPage;
            actualizarIconosOrden();

            tbody.innerHTML = '';
            menusPortalCache = {};

            if (!data.data || data.data.length === 0) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-list', 'No hay menús registrados.');
                paintMenusPortalPagination(data);
                return;
            }

            data.data.forEach((m) => {
                menusPortalCache[m.id_menu] = m;
                const tr = document.createElement('tr');

                const badgeClass = m.estado === 'activo'
                    ? 'background:#dcfce7; color:#166534; padding:4px 8px; border-radius:6px; font-size:0.75rem; font-weight:600;'
                    : 'background:#fee2e2; color:#991b1b; padding:4px 8px; border-radius:6px; font-size:0.75rem; font-weight:600;';

                tr.innerHTML = `
                    <td>
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:nowrap;">
                            <span style="min-width:24px; font-weight:600;">${esc(m.orden)}</span>
                            <button type="button" class="btn small secondary" data-menu-portal-action="move-up" data-id="${esc(m.id_menu)}" title="Subir"><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn small secondary" data-menu-portal-action="move-down" data-id="${esc(m.id_menu)}" title="Bajar"><i class="fas fa-arrow-down"></i></button>
                        </div>
                    </td>
                    <td>${esc(m.nombre)}</td>
                    <td style="color:#4b5563;">${esc(m.url)}</td>
                    <td style="color:#6b7280; font-size:0.9em;">${esc(m.seccion || '-')}</td>
                    <td><span style="${badgeClass}">${esc(String(m.estado).toUpperCase())}</span></td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap; justify-content:center;">
                            <button type="button" class="btn small secondary" data-menu-portal-action="edit" data-id="${esc(m.id_menu)}" title="Editar menú"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn small danger" data-menu-portal-action="delete" data-id="${esc(m.id_menu)}" title="Eliminar menú"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            paintMenusPortalPagination(data);

        } catch (err) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', err.message || 'Error');
            if (pagBox) {
                pagBox.innerHTML = '';
            }
        }
    }

    function editarMenu(menu) {
        resetForm();
        document.getElementById('form-title').innerText = 'Editar Menú';

        document.getElementById('id_menu').value = menu.id_menu;
        document.getElementById('nombre').value = menu.nombre;
        document.getElementById('url').value = menu.url;
        document.getElementById('seccion').value = menu.seccion;
        document.getElementById('orden').value = menu.orden;
        document.getElementById('estado').value = menu.estado;

        mostrarFormulario(true);
    }

    async function moverMenuOrden(id, direction) {
        const formData = new FormData();
        formData.append('action', 'move_orden');
        formData.append('id_menu', String(id));
        formData.append('direction', direction);

        try {
            const data = await fetchJSON(API, { method: 'POST', body: formData });
            if (!data.ok) {
                mostrarMensaje('error', data.msg || 'No se pudo cambiar el orden.');
                return;
            }
            cargarMenus();
        } catch (err) {
            mostrarMensaje('error', err.message);
        }
    }

    async function eliminarMenu(id) {
        if (!confirm('¿Estás seguro de eliminar este menú?')) return;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const data = await fetchJSON(API, { method: 'POST', body: formData });
            if (data.ok) {
                mostrarMensaje('success', 'Menú eliminado correctamente');
                cargarMenus();
            } else {
                mostrarMensaje('error', data.msg || 'Error al eliminar');
            }
        } catch (err) {
            mostrarMensaje('error', err.message);
        }
    }

    function mostrarMensaje(tipo, texto) {
        if (!msgBox) return;
        msgBox.style.display = 'block';
        msgBox.className = 'admin-message ' + (tipo === 'error' ? 'error' : 'success');
        msgBox.innerText = texto;
        setTimeout(() => {
            msgBox.style.display = 'none';
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        mpFiltros = leerFiltros();
        cargarMenus();

        document.getElementById('mp-btn-filtrar')?.addEventListener('click', () => {
            mpFiltros = leerFiltros();
            menusPortalPage = 1;
            cargarMenus();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('mp-btn-limpiar')?.addEventListener('click', () => {
            const fEstado = document.getElementById('mp-f-estado');
            if (fEstado) fEstado.value = 'activo';
            mpFiltros = leerFiltros();
            menusPortalPage = 1;
            cargarMenus();
            moduleFilters?.refreshBadge();
        });

        if (btnNuevo) {
            btnNuevo.addEventListener('click', () => {
                resetForm();
                document.getElementById('form-title').innerText = 'Registrar Menú';
                mostrarFormulario(true);
            });
        }

        if (btnCancelar) {
            btnCancelar.addEventListener('click', () => {
                mostrarFormulario(false);
            });
        }

        if (formMenu) {
            formMenu.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(formMenu);
                formData.append('action', 'save');

                try {
                    const data = await fetchJSON(API, { method: 'POST', body: formData });
                    if (data.ok) {
                        mostrarMensaje('success', data.msg);
                        mostrarFormulario(false);
                        cargarMenus();
                    } else {
                        mostrarMensaje('error', data.msg || 'Error al guardar');
                    }
                } catch (error) {
                    mostrarMensaje('error', error.message);
                }
            });
        }

        document.getElementById('tabla-menus')?.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-menu-portal-action]');
            if (!btn) return;

            const action = btn.getAttribute('data-menu-portal-action');
            const id = parseInt(btn.getAttribute('data-id') || '0', 10);
            if (!id) return;

            if (action === 'edit') {
                const menu = menusPortalCache[id];
                if (menu) editarMenu(menu);
            } else if (action === 'move-up') {
                await moverMenuOrden(id, 'up');
            } else if (action === 'move-down') {
                await moverMenuOrden(id, 'down');
            } else if (action === 'delete') {
                await eliminarMenu(id);
            }
        });

        document.querySelectorAll('#tabla-menus th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                menusPortalPage = 1;
                cargarMenus();
            });
        });
    });
})();
