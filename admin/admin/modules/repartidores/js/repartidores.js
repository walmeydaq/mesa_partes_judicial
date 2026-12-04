(function () {
    'use strict';

    const API_REP = 'models/repartidores_model.php';
    const REP_IMG_BASE = '../../../img/repartidores/';
    const REP_PER_PAGE_OPTIONS = [15, 25, 50, 100];
    const REP_MAX_FILE_MB = 5;
    const REP_TYPES_OK = ['image/jpeg', 'image/png', 'image/webp'];

    let repPage = 1;
    let repPerPage = 15;
    let repFiltros = { busqueda: '', id_vehiculo: '', estado: '', estado_logistico: '' };
    let ordenActual = { col: 'id_repartidor', dir: 'DESC' };
    let moduleFilters = null;
    let repFotosEliminadas = new Set();
    let repGaleriaNuevasFiles = [];
    let repGaleriaExistentes = [];

    function repUpdateMediaTile(wrapperId, path) {
        const container = document.getElementById(wrapperId);
        if (container && typeof AdminMediaTile !== 'undefined') {
            AdminMediaTile.update(container, path || '', { urlPrefix: REP_IMG_BASE });
        }
    }

    function repClearMediaTile(wrapperId) {
        const container = document.getElementById(wrapperId);
        if (container && typeof AdminMediaTile !== 'undefined') {
            AdminMediaTile.clear(container);
        }
    }

    function bindRepMediaTiles() {
        function bindOne(wrapperId) {
            const container = document.getElementById(wrapperId);
            if (!container || typeof AdminMediaTile === 'undefined') return;
            AdminMediaTile.bind(container, {
                onChange(file, input) {
                    if (!REP_TYPES_OK.includes(file.type)) {
                        repShowMsg('Formato no permitido. Usa JPG, PNG o WEBP.', false);
                        input.value = '';
                        AdminMediaTile.clear(container);
                        return;
                    }
                    if (file.size > REP_MAX_FILE_MB * 1024 * 1024) {
                        repShowMsg(`El archivo supera ${REP_MAX_FILE_MB} MB.`, false);
                        input.value = '';
                        AdminMediaTile.clear(container);
                    }
                },
            });
        }

        bindOne('rep-media-personal');
        bindOne('rep-media-licencia');
        bindOne('rep-media-soat');
        if (typeof AdminMediaTile !== 'undefined') {
            AdminMediaTile.wireGaleriaAdd('rep-galeria-add', 'rep-galeria-input');
        }
    }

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

    function repShowMsg(msg, ok = true) {
        const box = document.getElementById('rep-message');
        if (!box) return;
        box.textContent = msg;
        box.className = 'admin-message' + (ok ? ' success' : ' error');
        box.style.display = 'block';
        setTimeout(() => { box.style.display = 'none'; }, 3500);
    }

    function leerFiltrosRep() {
        return {
            busqueda: document.getElementById('rep-f-busqueda')?.value.trim() ?? '',
            id_vehiculo: document.getElementById('rep-f-vehiculo')?.value ?? '',
            estado: document.getElementById('rep-f-estado')?.value ?? '',
            estado_logistico: document.getElementById('rep-f-estado-log')?.value ?? '',
        };
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-repartidores th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    function repBadgeLogistico(estado) {
        const color = estado === 'stand-by' ? '#22c55e'
            : estado === 'en-ruta' ? '#3b82f6'
            : estado === 'descanso' ? '#f59e0b'
            : '#64748b';
        return `<span class="badge" style="background:${color}; color:#fff; padding:4px 8px; border-radius:4px;">${esc(String(estado || '').toUpperCase())}</span>`;
    }

    function repBadgeEstado(estado) {
        const map = {
            activo: { bg: '#22c55e', label: 'ACTIVO' },
            en_proceso: { bg: '#f59e0b', label: 'EN PROCESO' },
            inactivo: { bg: '#94a3b8', label: 'INACTIVO' },
        };
        const e = map[estado] || map.activo;
        return `<span class="badge" style="background:${e.bg}; color:#fff; padding:4px 8px; border-radius:4px;">${e.label}</span>`;
    }

    function repToggleBtn(estado) {
        const map = {
            en_proceso: { icon: 'fa-hourglass-half', color: '#f59e0b', title: 'Pasar a Activo' },
            activo: { icon: 'fa-toggle-on', color: '#22c55e', title: 'Pasar a Inactivo' },
            inactivo: { icon: 'fa-toggle-off', color: '#94a3b8', title: 'Pasar a En proceso' },
        };
        const e = map[estado] || map.en_proceso;
        return `<button type="button" class="btn small btn-toggle" style="background:${e.color}; color:#fff;" title="${esc(e.title)}"><i class="fas ${e.icon}"></i></button>`;
    }

    function repThumb(url, nombre) {
        if (url) {
            return `<img src="${REP_IMG_BASE}${esc(url)}" class="rep-thumb" alt="${esc(nombre || '')}">`;
        }
        const inicial = esc((nombre || '?').trim().charAt(0).toUpperCase());
        return `<span class="rep-placeholder">${inicial}</span>`;
    }

    function paintRepartidoresPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? data.current ?? repPage,
            totalPages: data.total_pages ?? data.pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? data.limit ?? repPerPage,
            allowedPerPage: REP_PER_PAGE_OPTIONS,
            onPageChange: (p) => { repPage = p; cargarRepartidores(); },
            onPerPageChange: (n) => { repPerPage = n; repPage = 1; cargarRepartidores(); },
        });
    }

    async function cargarRepartidores() {
        const pagBox = document.getElementById('pagination-container');
        if (pagBox) pagBox.innerHTML = '';
        const params = new URLSearchParams({
            action: 'list',
            page: String(repPage),
            per_page: String(repPerPage),
            sort: ordenActual.col,
            dir: ordenActual.dir,
        });
        if (repFiltros.busqueda) params.append('busqueda', repFiltros.busqueda);
        if (repFiltros.id_vehiculo) params.append('id_vehiculo', repFiltros.id_vehiculo);
        if (repFiltros.estado) params.append('estado', repFiltros.estado);
        if (repFiltros.estado_logistico) params.append('estado_logistico', repFiltros.estado_logistico);

        const res = await fetch(`${API_REP}?${params}`).then((r) => r.json());
        const tbody = document.querySelector('#tabla-repartidores tbody');
        actualizarIconosOrden();
        if (!res.ok) {
            tbody.innerHTML = adminEmptyRow(11, 'fas fa-circle-exclamation', 'Error al cargar repartidores.');
            return;
        }
        repPerPage = res.per_page ?? res.limit ?? repPerPage;
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = adminEmptyRow(11, 'fas fa-motorcycle', 'No hay repartidores en esta página.');
            paintRepartidoresPagination(res);
            return;
        }
        tbody.innerHTML = '';
        res.data.forEach((r) => {
            const tr = document.createElement('tr');
            tr.dataset.json = JSON.stringify(r);
            const comision = parseFloat(r.porcentaje_comision || 0).toFixed(2);
            tr.innerHTML = `
                <td>${repThumb(r.foto_personal, r.nombre_u)}</td>
                <td>${esc(r.id_repartidor)}</td>
                <td><strong>${esc(r.nombre_u || '')}</strong></td>
                <td style="text-transform:capitalize;">${esc(r.vehiculo_nombre || '---')}</td>
                <td>${esc(r.placa || '---')}</td>
                <td>${esc(r.color_vehiculo || '---')}</td>
                <td>${comision}%</td>
                <td style="text-align:center;">${esc(r.fotos_vehiculo_count || 0)}</td>
                <td>${repBadgeLogistico(r.estado_logistico)}</td>
                <td>${repBadgeEstado(r.estado)}</td>
                <td>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="btn small secondary btn-edit" title="Editar"><i class="fas fa-edit"></i></button>
                        ${repToggleBtn(r.estado)}
                        <button type="button" class="btn small danger btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        paintRepartidoresPagination(res);
    }

    async function cargarUsuarios(idActual = 0) {
        const params = new URLSearchParams({ action: 'get_usuarios' });
        if (idActual > 0) params.append('editando', String(idActual));
        const res = await fetch(`${API_REP}?${params}`).then((r) => r.json());
        if (!res.ok) return;
        const sel = document.getElementById('rep-usuario');
        sel.innerHTML = res.data.length === 0
            ? '<option value="">(No hay usuarios disponibles)</option>'
            : '<option value="">— Selecciona un usuario —</option>' +
              res.data.map((u) => `<option value="${esc(u.id_usuario)}">${esc(u.nombres)} ${esc(u.apellidos)}${u.dni ? ' — DNI ' + esc(u.dni) : ''}</option>`).join('');
    }

    async function cargarVehiculos() {
        const res = await fetch(`${API_REP}?action=get_vehiculos`).then((r) => r.json());
        if (!res.ok) return;
        const opts = res.data.map((v) => `<option value="${esc(v.id_vehiculo)}">${esc(v.nombre)}</option>`).join('');
        document.getElementById('rep-vehiculo').innerHTML = opts;
        const fSel = document.getElementById('rep-f-vehiculo');
        if (fSel) {
            const val = fSel.value;
            fSel.innerHTML = '<option value="">Todos</option>' + opts;
            if (val) fSel.value = val;
        }
    }

    function repPintarGaleria(existentes) {
        if (existentes !== undefined) {
            repGaleriaExistentes = Array.isArray(existentes) ? existentes : [];
        }

        const grid = document.getElementById('rep-galeria-grid');
        if (!grid) return;
        grid.innerHTML = '';

        repGaleriaExistentes.forEach((f) => {
            if (repFotosEliminadas.has(f.id_foto)) return;
            const card = document.createElement('div');
            card.className = 'admin-galeria__thumb';
            card.dataset.idFoto = f.id_foto;
            card.innerHTML = `
                <img src="${REP_IMG_BASE}${esc(f.url_imagen)}" alt="vehículo">
                <button type="button" class="admin-media-clear" aria-label="Eliminar" title="Quitar">&times;</button>
            `;
            card.querySelector('.admin-media-clear').addEventListener('click', () => {
                repFotosEliminadas.add(parseInt(f.id_foto, 10));
                card.remove();
            });
            grid.appendChild(card);
        });

        repGaleriaNuevasFiles.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'admin-galeria__thumb';
            const url = URL.createObjectURL(file);
            card.innerHTML = `
                <img src="${url}" alt="nuevo">
                <button type="button" class="admin-media-clear" aria-label="Quitar" title="Quitar">&times;</button>
            `;
            card.querySelector('.admin-media-clear').addEventListener('click', () => {
                repGaleriaNuevasFiles.splice(idx, 1);
                repPintarGaleria();
            });
            grid.appendChild(card);
        });
    }

    async function cargarGaleria(idRepartidor) {
        if (!idRepartidor || idRepartidor <= 0) {
            repPintarGaleria([]);
            return;
        }
        const res = await fetch(`${API_REP}?action=get_fotos_vehiculo&id_repartidor=${idRepartidor}`).then((r) => r.json());
        if (!res.ok) { repPintarGaleria([]); return; }
        repPintarGaleria(res.data || []);
    }

    function repResetForm() {
        document.getElementById('form-repartidor').reset();
        document.getElementById('rep-id').value = '';
        repClearMediaTile('rep-media-personal');
        repClearMediaTile('rep-media-licencia');
        repClearMediaTile('rep-media-soat');
        repFotosEliminadas = new Set();
        repGaleriaNuevasFiles = [];
        repGaleriaExistentes = [];
        repPintarGaleria([]);
    }

    async function abrirNuevo() {
        repResetForm();
        document.getElementById('form-title').textContent = 'Nuevo Repartidor';
        await cargarUsuarios(0);
        document.getElementById('panel-listado').style.display = 'none';
        const panelForm = document.getElementById('panel-form');
        panelForm.style.display = 'block';
        setTimeout(() => panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
    }

    async function abrirEdicion(r) {
        repResetForm();
        document.getElementById('form-title').textContent = `Editar Repartidor #${r.id_repartidor}`;
        document.getElementById('rep-id').value = r.id_repartidor;
        document.getElementById('rep-placa').value = r.placa || '';
        document.getElementById('rep-color').value = r.color_vehiculo || '';
        document.getElementById('rep-comision').value = r.porcentaje_comision ?? 0;
        document.getElementById('rep-soat').value = r.soat_vence ? String(r.soat_vence).substring(0, 10) : '';
        document.getElementById('rep-estado-log').value = r.estado_logistico || 'offline';
        document.getElementById('rep-estado').value = r.estado || 'activo';
        if (r.foto_personal) repUpdateMediaTile('rep-media-personal', r.foto_personal);
        else repClearMediaTile('rep-media-personal');
        if (r.foto_licencia) repUpdateMediaTile('rep-media-licencia', r.foto_licencia);
        else repClearMediaTile('rep-media-licencia');
        if (r.foto_soat) repUpdateMediaTile('rep-media-soat', r.foto_soat);
        else repClearMediaTile('rep-media-soat');
        await Promise.all([
            cargarUsuarios(parseInt(r.id_usuario, 10) || 0),
            cargarGaleria(parseInt(r.id_repartidor, 10) || 0),
        ]);
        document.getElementById('rep-usuario').value = r.id_usuario || '';
        document.getElementById('rep-vehiculo').value = r.id_vehiculo || '';
        document.getElementById('panel-listado').style.display = 'none';
        const panelForm = document.getElementById('panel-form');
        panelForm.style.display = 'block';
        setTimeout(() => panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
    }

    async function cambiarEstadoRep(r, btn) {
        if (btn) btn.disabled = true;
        const fd = new FormData();
        fd.append('action', 'cambiar_estado');
        fd.append('id_repartidor', r.id_repartidor);
        try {
            const res = await fetch(API_REP, { method: 'POST', body: fd }).then((rr) => rr.json());
            if (res.ok) {
                repShowMsg(res.msg || 'Estado actualizado');
                cargarRepartidores();
            } else {
                repShowMsg(res.msg || 'No se pudo cambiar el estado', false);
            }
        } catch {
            repShowMsg('Error de red', false);
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function eliminarRep(r, btn) {
        if (!confirm(`¿Eliminar al repartidor "${r.nombre_u || r.id_repartidor}"? Esta acción borra también sus fotos.`)) return;
        if (btn) btn.disabled = true;
        const fd = new FormData();
        fd.append('action', 'eliminar');
        fd.append('id_repartidor', r.id_repartidor);
        try {
            const res = await fetch(API_REP, { method: 'POST', body: fd }).then((rr) => rr.json());
            if (res.ok) {
                repShowMsg(res.msg || 'Repartidor eliminado');
                cargarRepartidores();
            } else {
                repShowMsg(res.msg || 'No se pudo eliminar', false);
            }
        } catch {
            repShowMsg('Error de red', false);
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        repFiltros = leerFiltrosRep();
        cargarVehiculos();
        cargarUsuarios();
        cargarRepartidores();

        bindRepMediaTiles();

        document.getElementById('btn-nuevo')?.addEventListener('click', abrirNuevo);
        document.getElementById('btn-cancelar')?.addEventListener('click', () => {
            document.getElementById('panel-form').style.display = 'none';
            document.getElementById('panel-listado').style.display = 'block';
        });

        document.getElementById('rep-btn-filtrar')?.addEventListener('click', () => {
            repFiltros = leerFiltrosRep();
            repPage = 1;
            cargarRepartidores();
            moduleFilters?.refreshBadge();
        });
        document.getElementById('rep-btn-limpiar')?.addEventListener('click', () => {
            ['rep-f-busqueda', 'rep-f-vehiculo', 'rep-f-estado', 'rep-f-estado-log'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            repFiltros = leerFiltrosRep();
            repPage = 1;
            cargarRepartidores();
            moduleFilters?.refreshBadge();
        });

        document.querySelectorAll('#tabla-repartidores th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (!col) return;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                repPage = 1;
                cargarRepartidores();
            });
        });

        document.getElementById('rep-galeria-input')?.addEventListener('change', (ev) => {
            const files = Array.from(ev.target.files || []);
            for (const f of files) {
                if (!REP_TYPES_OK.includes(f.type)) {
                    repShowMsg(`"${f.name}": formato no permitido`, false);
                    continue;
                }
                if (f.size > REP_MAX_FILE_MB * 1024 * 1024) {
                    repShowMsg(`"${f.name}" supera ${REP_MAX_FILE_MB} MB`, false);
                    continue;
                }
                repGaleriaNuevasFiles.push(f);
            }
            ev.target.value = '';
            repPintarGaleria();
        });

        document.getElementById('form-repartidor')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'save');
            repFotosEliminadas.forEach((id) => fd.append('fotos_eliminadas[]', id));
            repGaleriaNuevasFiles.forEach((file) => fd.append('galeria_vehiculo[]', file));
            const btn = e.target.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(API_REP, { method: 'POST', body: fd }).then((r) => r.json());
                if (res.ok) {
                    repShowMsg(res.msg || 'Guardado');
                    document.getElementById('panel-form').style.display = 'none';
                    document.getElementById('panel-listado').style.display = 'block';
                    cargarRepartidores();
                } else {
                    repShowMsg(res.msg || 'No se pudo guardar', false);
                }
            } catch {
                repShowMsg('Error de red', false);
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        document.querySelector('#tabla-repartidores tbody')?.addEventListener('click', (ev) => {
            const tr = ev.target.closest('tr');
            if (!tr || !tr.dataset.json) return;
            let data;
            try { data = JSON.parse(tr.dataset.json); } catch { return; }
            if (ev.target.closest('.btn-edit')) abrirEdicion(data);
            else if (ev.target.closest('.btn-toggle')) cambiarEstadoRep(data, ev.target.closest('.btn-toggle'));
            else if (ev.target.closest('.btn-delete')) eliminarRep(data, ev.target.closest('.btn-delete'));
        });
    });
})();
