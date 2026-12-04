(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/tarifas_comparacion_model.php')
        : 'models/tarifas_comparacion_model.php';
    const CMP_KMS_DEFAULT = '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let cmpTarifas = [];
    let cmpCatalogos = { vehiculos: [], envios: [] };
    let cmpCombos = [];
    let cmpTarifasPage = 1;
    let cmpTarifasPerPage = 15;
    let cmpListaFiltros = { q: '', idVehiculo: '', idEnvio: '' };
    let ordenLista = { col: 'vehiculo_nombre', dir: 'ASC' };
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

    function poblarSelect(el, items, valueKey, labelKey, opts = {}) {
        if (!el) return;
        const placeholder = opts.placeholder ?? null;
        el.innerHTML = '';
        if (placeholder !== null) {
            const o = document.createElement('option');
            o.value = '';
            o.textContent = placeholder;
            el.appendChild(o);
        }
        items.forEach((it) => {
            const o = document.createElement('option');
            o.value = String(it[valueKey]);
            o.textContent = it[labelKey];
            el.appendChild(o);
        });
        if (opts.defaultValue !== undefined) el.value = String(opts.defaultValue);
    }

    function nombreVehiculo(id) {
        return cmpCatalogos.vehiculos.find((v) => Number(v.id_vehiculo) === Number(id))?.nombre ?? `#${id}`;
    }

    function nombreEnvio(id) {
        return cmpCatalogos.envios.find((e) => Number(e.id_envio_tipo) === Number(id))?.nombre ?? `#${id}`;
    }

    function leerFiltrosLista() {
        return {
            q: document.getElementById('cmp-f-q')?.value?.trim() ?? '',
            idVehiculo: document.getElementById('cmp-f-vehiculo')?.value ?? '',
            idEnvio: document.getElementById('cmp-f-envio')?.value ?? '',
        };
    }

    function actualizarIconosOrdenLista() {
        document.querySelectorAll('#tabla-lista-tarifas-cmp th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenLista.col) {
                th.classList.add(ordenLista.dir.toLowerCase());
            }
        });
    }

    function obtenerTarifa(idVehiculo, idEnvio, km) {
        return cmpTarifas.find(
            (t) => Number(t.id_vehiculo) === Number(idVehiculo)
                && Number(t.id_envio_tipo) === Number(idEnvio)
                && km >= parseFloat(t.km_desde)
                && km <= parseFloat(t.km_hasta)
        ) || null;
    }

    function parseListaKm(raw) {
        return String(raw || '')
            .split(/[,;\s]+/)
            .map((s) => parseFloat(s.replace(',', '.')))
            .filter((n) => Number.isFinite(n) && n >= 0)
            .sort((a, b) => a - b)
            .filter((n, i, arr) => i === 0 || n !== arr[i - 1]);
    }

    async function cargarDatos() {
        const [catRes, tarRes] = await Promise.all([
            fetch(`${API}?action=catalogos`, { cache: 'no-store', credentials: 'same-origin' }).then((r) => r.json()),
            fetch(`${API}?action=tarifas_activas&all=1`, { cache: 'no-store', credentials: 'same-origin' }).then((r) => r.json()),
        ]);
        if (!catRes.ok) throw new Error(catRes.msg || 'Catálogos no disponibles');
        if (!tarRes.ok) throw new Error(tarRes.msg || 'Tarifas no disponibles');

        cmpCatalogos = {
            vehiculos: Array.isArray(catRes.vehiculos) ? catRes.vehiculos : [],
            envios: Array.isArray(catRes.envios) ? catRes.envios : [],
        };
        cmpTarifas = Array.isArray(tarRes.tarifas) ? tarRes.tarifas : [];
    }

    function paintCmpTarifasPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? cmpTarifasPage,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? cmpTarifasPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { cmpTarifasPage = p; cargarListaTarifas(); },
            onPerPageChange: (n) => { cmpTarifasPerPage = n; cmpTarifasPage = 1; cargarListaTarifas(); },
        });
    }

    async function cargarListaTarifas() {
        const tbody = document.querySelector('#tabla-lista-tarifas-cmp tbody');
        const pagBox = document.getElementById('pagination-container');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        try {
            const params = new URLSearchParams({
                action: 'tarifas_activas',
                page: String(cmpTarifasPage),
                per_page: String(cmpTarifasPerPage),
                sort: ordenLista.col,
                dir: ordenLista.dir,
            });
            if (cmpListaFiltros.q) params.set('q', cmpListaFiltros.q);
            if (cmpListaFiltros.idVehiculo) params.set('id_vehiculo', cmpListaFiltros.idVehiculo);
            if (cmpListaFiltros.idEnvio) params.set('id_envio_tipo', cmpListaFiltros.idEnvio);

            const res = await fetch(`${API}?${params}`, { cache: 'no-store', credentials: 'same-origin' }).then((r) => r.json());
            if (!res.ok) throw new Error(res.msg || 'No se pudo cargar el listado');

            cmpTarifasPage = res.page ?? cmpTarifasPage;
            cmpTarifasPerPage = res.per_page ?? cmpTarifasPerPage;
            actualizarIconosOrdenLista();

            const rows = Array.isArray(res.tarifas) ? res.tarifas : [];
            if (rows.length === 0) {
                tbody.innerHTML = adminEmptyRow(5, 'fas fa-folder-open', 'No hay tarifas en este rango.');
                paintCmpTarifasPagination(res);
                return;
            }

            tbody.innerHTML = rows.map((t) => `
                <tr>
                    <td>${esc(t.id_tarifa_km)}</td>
                    <td>${esc(t.vehiculo_nombre || nombreVehiculo(t.id_vehiculo))}</td>
                    <td>${esc(t.envio_nombre || nombreEnvio(t.id_envio_tipo))}</td>
                    <td>${esc(parseFloat(t.km_desde).toFixed(2))} – ${esc(parseFloat(t.km_hasta).toFixed(2))}</td>
                    <td>S/ ${esc(parseFloat(t.precio_rango).toFixed(2))}</td>
                </tr>
            `).join('');
            paintCmpTarifasPagination(res);
        } catch (err) {
            tbody.innerHTML = adminEmptyRow(5, 'fas fa-circle-exclamation', err.message || 'Error');
        }
    }

    function renderChips() {
        const cont = document.getElementById('cmp-chips');
        if (!cont) return;
        if (cmpCombos.length === 0) {
            cont.innerHTML = '<span style="color:#94a3b8; font-size:0.85rem;">Agrega al menos una combinación para empezar.</span>';
            return;
        }
        cont.innerHTML = cmpCombos.map((c, idx) => {
            const vNom = nombreVehiculo(c.idVehiculo);
            const eNom = nombreEnvio(c.idEnvio);
            return `
                <span class="cmp-chip" style="display:inline-flex; align-items:center; gap:6px; background:#eef2ff; color:#3730a3; padding:4px 10px; border-radius:999px; font-size:0.82rem; font-weight:600;">
                    ${esc(vNom)} &middot; ${esc(eNom)}
                    <button type="button" data-idx="${idx}" class="cmp-chip-x" title="Quitar" style="background:none; border:none; color:#3730a3; cursor:pointer; font-size:1rem; line-height:1;">&times;</button>
                </span>`;
        }).join('');
    }

    function renderMatriz() {
        const tabla = document.getElementById('cmp-matriz');
        const resumen = document.getElementById('cmp-resumen');
        if (!tabla) return;
        const thead = tabla.querySelector('thead');
        const tbody = tabla.querySelector('tbody');
        thead.innerHTML = '';
        tbody.innerHTML = '';

        if (cmpCombos.length === 0) {
            tbody.innerHTML = adminEmptyRow(1, 'fas fa-folder-open', 'Sin combinaciones seleccionadas.');
            if (resumen) resumen.textContent = '';
            return;
        }

        const kms = parseListaKm(document.getElementById('cmp-kms')?.value || '');
        if (kms.length === 0) {
            tbody.innerHTML = adminEmptyRow(1, 'fas fa-folder-open', 'Indica al menos un KM válido.');
            if (resumen) resumen.textContent = '';
            return;
        }

        if (resumen) {
            resumen.textContent = `${cmpCombos.length} combinación${cmpCombos.length === 1 ? '' : 'es'} · ${kms.length} KM evaluado${kms.length === 1 ? '' : 's'}`;
        }

        const trHead = document.createElement('tr');
        trHead.innerHTML = '<th>KM</th>' + cmpCombos.map((c) => {
            const vNom = nombreVehiculo(c.idVehiculo);
            const eNom = nombreEnvio(c.idEnvio);
            return `<th>${esc(vNom)}<br><small style="font-weight:400; color:#64748b;">${esc(eNom)}</small></th>`;
        }).join('');
        if (cmpCombos.length >= 2) trHead.innerHTML += '<th title="Variación promedio vs primera combinación">Δ% prom.</th>';
        thead.appendChild(trHead);

        kms.forEach((km) => {
            const tarifas = cmpCombos.map((c) => obtenerTarifa(c.idVehiculo, c.idEnvio, km));
            const precios = tarifas.map((t) => (t ? parseFloat(t.precio_rango) : null));
            const validos = precios.filter((p) => p !== null && !Number.isNaN(p));
            const minP = validos.length ? Math.min(...validos) : null;
            const maxP = validos.length ? Math.max(...validos) : null;
            const base = precios[0];

            const tr = document.createElement('tr');
            const celdas = precios.map((p, i) => {
                if (p === null || Number.isNaN(p)) {
                    return '<td style="color:#94a3b8;">—</td>';
                }
                let bg = '';
                if (minP !== maxP) {
                    if (p === minP) bg = 'background:#d1fae5; color:#065f46; font-weight:600;';
                    else if (p === maxP) bg = 'background:#fee2e2; color:#991b1b; font-weight:600;';
                }
                let extra = '';
                if (i > 0 && base !== null && !Number.isNaN(base) && base > 0) {
                    const delta = ((p - base) / base) * 100;
                    const color = delta > 0 ? '#dc2626' : (delta < 0 ? '#16a34a' : '#64748b');
                    extra = `<br><small style="color:${color};">${delta > 0 ? '+' : ''}${delta.toFixed(1)}%</small>`;
                }
                const idTarifa = tarifas[i]?.id_tarifa_km ?? '';
                const editBtn = idTarifa
                    ? `<button type="button" class="btn small secondary cmp-cell-edit" data-id="${esc(idTarifa)}" data-km="${esc(km)}" title="Editar precio del rango" style="position:absolute; top:4px; right:4px;"><i class="fas fa-pen"></i></button>`
                    : '';
                return `<td style="position:relative; ${bg}">${editBtn}S/ ${p.toFixed(2)}${extra}</td>`;
            });

            let deltaProm = '';
            if (cmpCombos.length >= 2) {
                const otros = precios.slice(1).filter((p) => p !== null && !Number.isNaN(p));
                if (base !== null && base > 0 && otros.length > 0) {
                    const proms = otros.map((p) => ((p - base) / base) * 100);
                    const avg = proms.reduce((a, b) => a + b, 0) / proms.length;
                    const color = avg > 0 ? '#dc2626' : (avg < 0 ? '#16a34a' : '#64748b');
                    deltaProm = `<td style="color:${color}; font-weight:600;">${avg > 0 ? '+' : ''}${avg.toFixed(1)}%</td>`;
                } else {
                    deltaProm = '<td style="color:#94a3b8;">—</td>';
                }
            }

            tr.innerHTML = `<td><strong>${km.toFixed(2)}</strong></td>` + celdas.join('') + deltaProm;
            tbody.appendChild(tr);
        });
    }

    function refrescar() {
        renderChips();
        renderMatriz();
    }

    function abrirModalEditarPrecio(idTarifa, kmEval) {
        const tarifa = cmpTarifas.find((t) => Number(t.id_tarifa_km) === Number(idTarifa));
        if (!tarifa) {
            alert('No se encontró la tarifa a editar. Recarga la página.');
            return;
        }
        document.getElementById('ep-id').value = String(tarifa.id_tarifa_km);
        document.getElementById('ep-vehiculo').value = tarifa.vehiculo_nombre || nombreVehiculo(tarifa.id_vehiculo);
        document.getElementById('ep-envio').value = tarifa.envio_nombre || nombreEnvio(tarifa.id_envio_tipo);
        document.getElementById('ep-rango').value = `${parseFloat(tarifa.km_desde).toFixed(2)} – ${parseFloat(tarifa.km_hasta).toFixed(2)} km`;
        document.getElementById('ep-km').value = `${parseFloat(kmEval).toFixed(2)} km`;
        document.getElementById('ep-precio').value = parseFloat(tarifa.precio_rango).toFixed(2);
        document.getElementById('modal-edit-precio').style.display = 'flex';
        setTimeout(() => document.getElementById('ep-precio')?.focus(), 50);
    }

    async function enviarEditarPrecio(ev) {
        ev.preventDefault();
        const id = parseInt(document.getElementById('ep-id').value || '0', 10);
        const precio = parseFloat(document.getElementById('ep-precio').value || '');

        if (!id) { alert('ID inválido.'); return; }
        if (!Number.isFinite(precio) || precio < 0) { alert('Precio inválido.'); return; }

        const fd = new FormData();
        fd.append('action', 'actualizar_precio');
        fd.append('id_tarifa_km', String(id));
        fd.append('precio_rango', String(precio.toFixed(2)));

        const btnOk = document.querySelector('#form-edit-precio button[type="submit"]');
        if (btnOk) { btnOk.disabled = true; btnOk.textContent = 'Guardando…'; }

        try {
            const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) {
                alert(data.msg || 'No se pudo actualizar.');
                return;
            }
            if (data.tarifa) {
                const idx = cmpTarifas.findIndex((t) => Number(t.id_tarifa_km) === Number(data.tarifa.id_tarifa_km));
                if (idx >= 0) cmpTarifas[idx] = data.tarifa;
                else cmpTarifas.push(data.tarifa);
            }
            document.getElementById('modal-edit-precio').style.display = 'none';
            await cargarDatos();
            refrescar();
            cargarListaTarifas();
        } catch (err) {
            console.error(err);
            alert('Error de red al guardar.');
        } finally {
            if (btnOk) { btnOk.disabled = false; btnOk.innerHTML = '<i class="fas fa-save"></i> Guardar'; }
        }
    }

    function agregarCombinacion() {
        const idVeh = parseInt(document.getElementById('cmp-add-vehiculo')?.value || '0', 10);
        const idEnv = parseInt(document.getElementById('cmp-add-envio')?.value || '0', 10);
        if (!idVeh || !idEnv) {
            alert('Selecciona vehículo y tipo de envío para agregar.');
            return;
        }
        if (cmpCombos.some((c) => c.idVehiculo === idVeh && c.idEnvio === idEnv)) {
            alert('Esta combinación ya está en la comparación.');
            return;
        }
        if (cmpCombos.length >= 8) {
            alert('Máximo 8 combinaciones en pantalla.');
            return;
        }
        cmpCombos.push({ idVehiculo: idVeh, idEnvio: idEnv });
        refrescar();
    }

    document.addEventListener('DOMContentLoaded', async () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        try {
            await cargarDatos();
        } catch (err) {
            console.error('Error cargando datos de comparación', err);
            alert('No se pudieron cargar los datos de comparación: ' + err.message);
        }

        poblarSelect(document.getElementById('cmp-add-vehiculo'), cmpCatalogos.vehiculos, 'id_vehiculo', 'nombre');
        poblarSelect(document.getElementById('cmp-add-envio'), cmpCatalogos.envios, 'id_envio_tipo', 'nombre');
        poblarSelect(document.getElementById('cmp-f-vehiculo'), cmpCatalogos.vehiculos, 'id_vehiculo', 'nombre', { placeholder: 'Todos' });
        poblarSelect(document.getElementById('cmp-f-envio'), cmpCatalogos.envios, 'id_envio_tipo', 'nombre', { placeholder: 'Todos' });

        cmpListaFiltros = leerFiltrosLista();
        cargarListaTarifas();

        if (cmpCombos.length === 0 && cmpCatalogos.vehiculos.length && cmpCatalogos.envios.length) {
            const idVeh = cmpCatalogos.vehiculos[0]?.id_vehiculo;
            const envEst = cmpCatalogos.envios.find((e) => /estandar|standard/i.test(e.nombre)) ?? cmpCatalogos.envios[0];
            const idEnv = envEst?.id_envio_tipo;
            if (idVeh && idEnv) cmpCombos.push({ idVehiculo: Number(idVeh), idEnvio: Number(idEnv) });
        }

        refrescar();

        document.getElementById('cmp-btn-filtrar-lista')?.addEventListener('click', () => {
            cmpListaFiltros = leerFiltrosLista();
            cmpTarifasPage = 1;
            cargarListaTarifas();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('cmp-btn-limpiar-lista')?.addEventListener('click', () => {
            ['cmp-f-q', 'cmp-f-vehiculo', 'cmp-f-envio'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            cmpListaFiltros = leerFiltrosLista();
            cmpTarifasPage = 1;
            cargarListaTarifas();
            moduleFilters?.refreshBadge();
        });

        document.querySelectorAll('#tabla-lista-tarifas-cmp th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenLista.col === col) {
                    ordenLista.dir = ordenLista.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenLista.col = col;
                    ordenLista.dir = 'ASC';
                }
                cmpTarifasPage = 1;
                cargarListaTarifas();
            });
        });

        document.getElementById('cmp-btn-add')?.addEventListener('click', agregarCombinacion);
        document.getElementById('cmp-btn-clear')?.addEventListener('click', () => {
            if (cmpCombos.length === 0) return;
            cmpCombos = [];
            refrescar();
        });
        document.getElementById('cmp-btn-reset-kms')?.addEventListener('click', () => {
            const inp = document.getElementById('cmp-kms');
            if (inp) { inp.value = CMP_KMS_DEFAULT; refrescar(); }
        });
        document.getElementById('cmp-kms')?.addEventListener('input', refrescar);
        document.getElementById('cmp-chips')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.cmp-chip-x');
            if (!btn) return;
            const idx = parseInt(btn.dataset.idx || '-1', 10);
            if (idx >= 0 && idx < cmpCombos.length) {
                cmpCombos.splice(idx, 1);
                refrescar();
            }
        });

        document.getElementById('cmp-matriz')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.cmp-cell-edit');
            if (!btn) return;
            const idTarifa = parseInt(btn.dataset.id || '0', 10);
            const kmEval = parseFloat(btn.dataset.km || '0');
            if (idTarifa > 0) abrirModalEditarPrecio(idTarifa, kmEval);
        });

        document.getElementById('form-edit-precio')?.addEventListener('submit', enviarEditarPrecio);
        document.getElementById('modal-edit-precio')?.addEventListener('click', (ev) => {
            if (ev.target.id === 'modal-edit-precio') ev.currentTarget.style.display = 'none';
        });
    });
})();
