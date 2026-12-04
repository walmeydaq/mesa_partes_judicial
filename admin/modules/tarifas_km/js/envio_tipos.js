(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/envio_tipos_model.php')
        : 'models/envio_tipos_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let envioTiposPage = 1;
    let envioTiposPerPage = 15;
    let envioTiposFiltros = { q: '', estado: '', inmediato: '' };
    let ordenActual = { col: 'minutos_envio', dir: 'ASC' };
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

    function formatoTiempoRef(minutos) {
        const m = parseInt(minutos, 10);
        if (!Number.isFinite(m) || m < 0) return '-';
        if (m < 60) return `${m} min`;
        if (m < 1440) {
            const h = Math.round((m / 60) * 10) / 10;
            return h % 1 === 0 ? `${h} h` : `${h} h`;
        }
        const d = Math.round((m / 1440) * 10) / 10;
        return d % 1 === 0 ? `${d} día(s)` : `${d} día(s)`;
    }

    function mostrarMensaje(texto, esError = false) {
        const el = document.getElementById('envio-tipos-message');
        if (!el) return;
        el.textContent = texto;
        el.className = esError ? 'admin-message error' : 'admin-message success';
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 4000);
    }

    function leerFiltros() {
        return {
            q: document.getElementById('et-f-q')?.value?.trim() ?? '',
            estado: document.getElementById('et-f-estado')?.value ?? '',
            inmediato: document.getElementById('et-f-inmediato')?.value ?? '',
        };
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-envio-tipos th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    function paintEnvioTiposPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? envioTiposPage,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? envioTiposPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { envioTiposPage = p; cargarTiposEnvio(); },
            onPerPageChange: (n) => { envioTiposPerPage = n; envioTiposPage = 1; cargarTiposEnvio(); },
        });
    }

    async function fetchJson(url, options = {}) {
        const res = await fetch(url, { credentials: 'same-origin', ...options });
        const data = await res.json();
        if (!data.ok) throw new Error(data.msg || 'Error en la operación');
        return data;
    }

    function mostrarFormulario(mostrar, limpiar = true) {
        const panelForm = document.getElementById('panel-form-envio-tipo');
        const panelList = document.getElementById('panel-listado-envio-tipos');
        const form = document.getElementById('form-envio-tipo');

        if (mostrar) {
            if (limpiar) {
                form.reset();
                document.getElementById('envio-tipo-id').value = '';
                document.getElementById('envio-tipo-form-title').textContent = 'Nuevo tipo de envío';
                document.getElementById('et-inmediato').value = '0';
                document.getElementById('et-estado').value = 'activo';
            }
            panelForm.style.display = 'block';
            panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            panelForm.style.display = 'none';
            if (panelList) panelList.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    async function cargarTiposEnvio() {
        const tbody = document.querySelector('#tabla-envio-tipos tbody');
        const pagBox = document.getElementById('pagination-container');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: String(envioTiposPage),
                per_page: String(envioTiposPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            if (envioTiposFiltros.q) params.set('q', envioTiposFiltros.q);
            if (envioTiposFiltros.estado) params.set('estado', envioTiposFiltros.estado);
            if (envioTiposFiltros.inmediato !== '') params.set('inmediato', envioTiposFiltros.inmediato);

            const data = await fetchJson(`${API}?${params}`);
            envioTiposPerPage = data.per_page ?? envioTiposPerPage;
            envioTiposPage = data.page ?? envioTiposPage;
            actualizarIconosOrden();

            const tipos = Array.isArray(data.tipos) ? data.tipos : [];
            if (tipos.length === 0) {
                tbody.innerHTML = adminEmptyRow(8, 'fas fa-folder-open', 'No hay tipos de envío en este rango.');
                paintEnvioTiposPagination(data);
                return;
            }

            tbody.innerHTML = tipos.map((t) => {
                const estadoBadge = t.estado === 'activo'
                    ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:4px;font-size:0.75rem;">Activo</span>'
                    : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';
                const inmediatoTxt = Number(t.inmediato) === 1 ? 'Sí' : 'No';
                const isActivo = String(t.estado).toLowerCase() === 'activo';
                const toggleIcon = isActivo ? 'fa-toggle-on' : 'fa-toggle-off';
                const toggleTitle = isActivo ? 'Desactivar' : 'Activar';
                const desc = t.descripcion_envio
                    ? esc(t.descripcion_envio).slice(0, 80) + (t.descripcion_envio.length > 80 ? '…' : '')
                    : '<span style="color:#9ca3af;">—</span>';

                return `
                    <tr data-id="${esc(t.id_envio_tipo)}">
                        <td>${esc(t.id_envio_tipo)}</td>
                        <td><strong>${esc(t.nombre)}</strong></td>
                        <td>${esc(t.minutos_envio)}</td>
                        <td>${esc(formatoTiempoRef(t.minutos_envio))}</td>
                        <td>${desc}</td>
                        <td style="text-align:center;">${esc(inmediatoTxt)}</td>
                        <td>${estadoBadge}</td>
                        <td>
                            <div style="display:flex;gap:5px;">
                                <button type="button" class="btn small secondary" data-accion="editar" data-id="${esc(t.id_envio_tipo)}" title="Editar"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn small secondary" data-accion="toggle-estado" data-id="${esc(t.id_envio_tipo)}" data-estado="${esc(t.estado)}" title="${esc(toggleTitle)}"><i class="fas ${toggleIcon}"></i></button>
                                <button type="button" class="btn small danger" data-accion="eliminar" data-id="${esc(t.id_envio_tipo)}" title="Eliminar"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            paintEnvioTiposPagination(data);
        } catch (err) {
            tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', err.message || 'Error');
        }
    }

    async function editarTipo(id) {
        try {
            const data = await fetchJson(`${API}?action=get&id=${encodeURIComponent(id)}`);
            const t = data.tipo;
            document.getElementById('envio-tipo-id').value = t.id_envio_tipo;
            document.getElementById('et-nombre').value = t.nombre;
            document.getElementById('et-minutos').value = t.minutos_envio;
            document.getElementById('et-descripcion').value = t.descripcion_envio || '';
            document.getElementById('et-inmediato').value = Number(t.inmediato) === 1 ? '1' : '0';
            document.getElementById('et-estado').value = t.estado;
            document.getElementById('envio-tipo-form-title').textContent = 'Editar tipo de envío';
            mostrarFormulario(true, false);
        } catch (err) {
            alert(err.message || 'No se pudo cargar el registro');
        }
    }

    async function cambiarEstadoTipo(id, estadoActual) {
        const actual = String(estadoActual || 'activo').toLowerCase();
        const nuevo = actual === 'activo' ? 'inactivo' : 'activo';
        if (!confirm(`¿Cambiar estado a "${nuevo}"?`)) return;

        const fd = new FormData();
        fd.append('action', 'cambiar_estado');
        fd.append('id_envio_tipo', id);
        fd.append('estado', nuevo);
        try {
            const data = await fetchJson(API, { method: 'POST', body: fd });
            mostrarMensaje(data.msg);
            cargarTiposEnvio();
        } catch (err) {
            alert(err.message || 'No se pudo cambiar el estado');
        }
    }

    async function eliminarTipo(id) {
        if (!confirm('¿Eliminar este tipo de envío? Solo es posible si no tiene tarifas, asociados ni pedidos vinculados.')) {
            return;
        }
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id_envio_tipo', id);
        try {
            const data = await fetchJson(API, { method: 'POST', body: fd });
            mostrarMensaje(data.msg);
            cargarTiposEnvio();
        } catch (err) {
            alert(err.message || 'No se pudo eliminar');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        envioTiposFiltros = leerFiltros();
        cargarTiposEnvio();

        document.getElementById('btn-nuevo-envio-tipo')?.addEventListener('click', () => {
            mostrarFormulario(true, true);
        });

        document.getElementById('btn-cancelar-envio-tipo')?.addEventListener('click', () => {
            mostrarFormulario(false);
        });

        document.getElementById('et-btn-filtrar')?.addEventListener('click', () => {
            envioTiposFiltros = leerFiltros();
            envioTiposPage = 1;
            cargarTiposEnvio();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('et-btn-limpiar')?.addEventListener('click', () => {
            ['et-f-q', 'et-f-estado', 'et-f-inmediato'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            envioTiposFiltros = leerFiltros();
            envioTiposPage = 1;
            cargarTiposEnvio();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('form-envio-tipo')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'save');
            try {
                const data = await fetchJson(API, { method: 'POST', body: fd });
                mostrarMensaje(data.msg);
                mostrarFormulario(false);
                cargarTiposEnvio();
            } catch (err) {
                alert(err.message || 'Error al guardar');
            }
        });

        document.querySelector('#tabla-envio-tipos tbody')?.addEventListener('click', (ev) => {
            const btn = ev.target.closest('button');
            if (!btn) return;
            const id = btn.dataset.id;
            const accion = btn.dataset.accion;
            if (accion === 'editar') editarTipo(id);
            if (accion === 'toggle-estado') cambiarEstadoTipo(id, btn.dataset.estado);
            if (accion === 'eliminar') eliminarTipo(id);
        });

        document.querySelectorAll('#tabla-envio-tipos th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                envioTiposPage = 1;
                cargarTiposEnvio();
            });
        });
    });
})();
