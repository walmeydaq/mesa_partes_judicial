(function () {
    'use strict';

    const API_KM = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/tarifas_km_model.php')
        : 'models/tarifas_km_model.php';
    const API_ENVIO_TIPOS = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/envio_tipos_model.php')
        : 'models/envio_tipos_model.php';
    const TARIFAS_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let map, marker, directionsService, directionsRenderer;
    let ultimaDistanciaKm = null;
    let precioFetchSeq = 0;
    let tarifasData = [];
    let catalogos = { vehiculos: [], envios: [] };
    let tarifasCurrentPage = 1;
    let tarifasPerPage = 15;
    let tarifasFiltros = { idVehiculo: '', idEnvio: '', km: '', precioMin: '', precioMax: '', estado: '' };
    let ordenActual = { col: 'vehiculo_nombre', dir: 'ASC' };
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
        if (opts.defaultValue !== undefined) {
            el.value = String(opts.defaultValue);
        }
    }

    function leerFiltrosTarifas() {
        return {
            idVehiculo: document.getElementById('f-vehiculo')?.value ?? '',
            idEnvio: document.getElementById('f-envio')?.value ?? '',
            km: document.getElementById('f-km')?.value ?? '',
            precioMin: document.getElementById('f-precio-min')?.value ?? '',
            precioMax: document.getElementById('f-precio-max')?.value ?? '',
            estado: document.getElementById('f-estado')?.value ?? '',
        };
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-tarifas-km th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    async function cargarCatalogos() {
        const res = await fetch(`${API_KM}?action=catalogos`, { cache: 'no-store', credentials: 'same-origin' });
        const data = await res.json();
        if (!data.ok) throw new Error(data.msg || 'No se pudieron cargar catalogos');
        catalogos = {
            vehiculos: Array.isArray(data.vehiculos) ? data.vehiculos : [],
            envios: Array.isArray(data.envios) ? data.envios : [],
        };

        const primerVeh = catalogos.vehiculos[0]?.id_vehiculo ?? '';
        const envioEstandar = catalogos.envios.find((e) => /estandar|standard/i.test(e.nombre))
            ?? catalogos.envios[0];
        const defaultEnvio = envioEstandar?.id_envio_tipo ?? '';

        poblarSelect(document.getElementById('sim-vehiculo'), catalogos.vehiculos, 'id_vehiculo', 'nombre', { defaultValue: primerVeh });
        poblarSelect(document.getElementById('sim-envio'), catalogos.envios, 'id_envio_tipo', 'nombre', { defaultValue: defaultEnvio });
        poblarSelect(document.getElementById('tarifa-vehiculo'), catalogos.vehiculos, 'id_vehiculo', 'nombre');
        poblarSelect(document.getElementById('tarifa-envio'), catalogos.envios, 'id_envio_tipo', 'nombre');
        poblarSelect(document.getElementById('f-vehiculo'), catalogos.vehiculos, 'id_vehiculo', 'nombre', { placeholder: 'Todos' });
        poblarSelect(document.getElementById('f-envio'), catalogos.envios, 'id_envio_tipo', 'nombre', { placeholder: 'Todos' });
    }

    function obtenerVehiculoSimulador() {
        const sel = document.getElementById('sim-vehiculo');
        const val = sel ? parseInt(sel.value, 10) : NaN;
        return Number.isFinite(val) ? val : null;
    }

    function obtenerEnvioSimulador() {
        const sel = document.getElementById('sim-envio');
        const val = sel ? parseInt(sel.value, 10) : NaN;
        return Number.isFinite(val) ? val : null;
    }

    function obtenerKmParaPrecio() {
        if (ultimaDistanciaKm !== null && !Number.isNaN(ultimaDistanciaKm)) {
            return ultimaDistanciaKm;
        }
        const raw = document.getElementById('info-distancia')?.value ?? '';
        const num = parseFloat(String(raw).replace(/,/g, '.').replace(/[^\d.+-]/g, ''));
        return Number.isNaN(num) ? null : num;
    }

    function nombreVehiculo(id) {
        return catalogos.vehiculos.find((v) => Number(v.id_vehiculo) === Number(id))?.nombre ?? `#${id}`;
    }

    function nombreEnvio(id) {
        return catalogos.envios.find((e) => Number(e.id_envio_tipo) === Number(id))?.nombre ?? `#${id}`;
    }

    function actualizarPrecioSimulador(kmOpt) {
        const km = kmOpt !== undefined && kmOpt !== null && !Number.isNaN(kmOpt)
            ? kmOpt
            : obtenerKmParaPrecio();
        const precioEl = document.getElementById('info-precio');
        if (!precioEl) return;
        if (km === null || Number.isNaN(km)) {
            precioEl.value = '';
            precioEl.title = 'Marca un destino en el mapa';
            return;
        }
        const idVehiculo = obtenerVehiculoSimulador();
        const idEnvio = obtenerEnvioSimulador();
        if (!idVehiculo || !idEnvio) {
            precioEl.value = 'Selecciona vehículo/envío';
            precioEl.title = '';
            return;
        }
        const seq = ++precioFetchSeq;
        precioEl.value = 'Calculando…';

        const params = new URLSearchParams({
            action: 'calcular_precio',
            km: String(km),
            id_vehiculo: String(idVehiculo),
            id_envio_tipo: String(idEnvio),
        });
        fetch(`${API_KM}?${params.toString()}`, { cache: 'no-store', credentials: 'same-origin' })
            .then((r) => r.json())
            .then((d) => {
                if (seq !== precioFetchSeq) return;
                if (!d.ok) {
                    precioEl.value = 'No disponible';
                    precioEl.title = d.msg || 'Error al consultar tarifa';
                    return;
                }
                const vNom = nombreVehiculo(idVehiculo);
                const eNom = nombreEnvio(idEnvio);
                if (d.match === false) {
                    precioEl.value = `Sin tarifa (${vNom} / ${eNom})`;
                    precioEl.title = `No hay rango activo para ${vNom} con envío ${eNom} a ${Number(km).toFixed(2)} km`;
                    return;
                }
                const precioFinal = Number.isNaN(parseFloat(d.total)) ? '0.00' : d.total;
                precioEl.value = 'S/ ' + precioFinal;
                precioEl.title = `${vNom} · ${eNom} · ${Number(km).toFixed(2)} km`;
            })
            .catch(() => {
                if (seq !== precioFetchSeq) return;
                precioEl.value = 'Error';
                precioEl.title = 'Fallo de red al consultar tarifa';
            });
    }

    function enCambioSimulador() {
        actualizarPrecioSimulador();
    }

    function mostrarFormulario(mostrar, titulo = 'Nueva Configuración') {
        const pForm = document.getElementById('panel-form-tarifa');
        const pList = document.getElementById('panel-listado');
        document.getElementById('tarifa-form-title').textContent = titulo;

        if (mostrar) {
            pForm.style.display = 'block';
            pForm.scrollIntoView({ behavior: 'smooth' });
        } else {
            pForm.style.display = 'none';
            document.getElementById('form-tarifa-km').reset();
            document.getElementById('tarifa-id').value = '';
            pList.scrollIntoView({ behavior: 'smooth' });
        }
    }

    function paintTarifasPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? tarifasCurrentPage,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? tarifasPerPage,
            allowedPerPage: TARIFAS_PER_PAGE_OPTIONS,
            onPageChange: (p) => {
                tarifasCurrentPage = p;
                cargarTabla();
            },
            onPerPageChange: (n) => {
                tarifasPerPage = n;
                tarifasCurrentPage = 1;
                cargarTabla();
            },
        });
    }

    function renderTablaTarifas(lista) {
        const tbody = document.querySelector('#tabla-tarifas-km tbody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!lista || lista.length === 0) {
            tbody.innerHTML = adminEmptyRow(7, 'fas fa-folder-open', 'No se encontraron tarifas con los filtros aplicados.');
            return;
        }

        lista.forEach((t) => {
            const tr = document.createElement('tr');
            tr.dataset.json = JSON.stringify(t);
            const estado = String(t.estado || '').toLowerCase();
            const badgeStyle = estado === 'activo'
                ? 'background:#d1fae5; color:#065f46;'
                : 'background:#fee2e2; color:#991b1b;';
            const vehNom = t.vehiculo_nombre || nombreVehiculo(t.id_vehiculo);
            const envNom = t.envio_nombre || nombreEnvio(t.id_envio_tipo);
            const precio = parseFloat(t.precio_rango ?? 0).toFixed(2);
            const recargo = parseFloat(t.recargo ?? 0).toFixed(2);

            const isActivo = estado === 'activo';
            const toggleIcon = isActivo ? 'fa-toggle-on' : 'fa-toggle-off';
            const toggleTitle = isActivo ? 'Desactivar tarifa' : 'Activar tarifa';

            const envEstado = String(t.envio_estado || 'activo').toLowerCase();
            const envActivo = envEstado === 'activo';
            const envToggleIcon = envActivo ? 'fa-shipping-fast' : 'fa-ban';
            const envToggleTitle = envActivo
                ? `Desactivar tipo de envío: ${envNom}`
                : `Activar tipo de envío: ${envNom}`;

            tr.innerHTML = `
                <td><strong>${esc(String(vehNom).toUpperCase())}</strong></td>
                <td>${esc(envNom)}</td>
                <td>De ${esc(t.km_desde)} a ${esc(t.km_hasta)} KM</td>
                <td>S/ ${esc(precio)}</td>
                <td>S/ ${esc(recargo)}</td>
                <td><span class="badge" style="${badgeStyle} padding:2px 8px; border-radius:4px; font-size:0.75rem;">${esc(estado)}</span></td>
                <td>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="btn small secondary btn-editar-tarifa" title="Editar"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn small secondary btn-toggle-tarifa" title="${esc(toggleTitle)}"><i class="fas ${toggleIcon}"></i></button>
                        <button type="button" class="btn small secondary btn-toggle-envio-tipo" title="${esc(envToggleTitle)}" data-id-envio="${esc(t.id_envio_tipo)}"><i class="fas ${envToggleIcon}"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function cargarTabla() {
        const tbody = document.querySelector('#tabla-tarifas-km tbody');
        const pagBox = document.getElementById('pagination-container');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:18px;">Cargando...</td></tr>';
        }
        if (pagBox) pagBox.innerHTML = '';

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: String(tarifasCurrentPage),
                per_page: String(tarifasPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            if (tarifasFiltros.idVehiculo) params.set('id_vehiculo', tarifasFiltros.idVehiculo);
            if (tarifasFiltros.idEnvio) params.set('id_envio_tipo', tarifasFiltros.idEnvio);
            if (tarifasFiltros.km !== '') params.set('km', tarifasFiltros.km);
            if (tarifasFiltros.precioMin !== '') params.set('precio_min', tarifasFiltros.precioMin);
            if (tarifasFiltros.precioMax !== '') params.set('precio_max', tarifasFiltros.precioMax);
            if (tarifasFiltros.estado) params.set('estado', tarifasFiltros.estado);

            const res = await fetch(`${API_KM}?${params}`, { cache: 'no-store', credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) throw new Error(data.msg || 'Error al cargar tarifas');

            tarifasPerPage = data.per_page ?? tarifasPerPage;
            tarifasCurrentPage = data.page ?? tarifasCurrentPage;
            actualizarIconosOrden();

            tarifasData = Array.isArray(data.tarifas) ? data.tarifas : [];
            renderTablaTarifas(tarifasData);
            paintTarifasPagination(data);
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error al cargar tarifas.');
            }
            console.error(err);
        }
    }

    function limpiarFiltrosTarifas() {
        ['f-vehiculo', 'f-envio', 'f-estado'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        ['f-km', 'f-precio-min', 'f-precio-max'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        tarifasFiltros = leerFiltrosTarifas();
        tarifasCurrentPage = 1;
        cargarTabla();
        moduleFilters?.refreshBadge();
    }

    function abrirModalCopiar() {
        const modal = document.getElementById('modal-copiar-tarifa');
        if (!modal) return;

        poblarSelect(document.getElementById('cop-origen-vehiculo'), catalogos.vehiculos, 'id_vehiculo', 'nombre');
        poblarSelect(document.getElementById('cop-origen-envio'), catalogos.envios, 'id_envio_tipo', 'nombre');
        poblarSelect(document.getElementById('cop-destino-vehiculo'), catalogos.vehiculos, 'id_vehiculo', 'nombre');
        poblarSelect(document.getElementById('cop-destino-envio'), catalogos.envios, 'id_envio_tipo', 'nombre');

        if (tarifasFiltros.idVehiculo) {
            document.getElementById('cop-origen-vehiculo').value = String(tarifasFiltros.idVehiculo);
        }
        if (tarifasFiltros.idEnvio) {
            document.getElementById('cop-origen-envio').value = String(tarifasFiltros.idEnvio);
        }

        document.getElementById('cop-ajuste').value = '0';
        document.getElementById('cop-conflicto').value = 'skip';

        actualizarResumenOrigen();
        modal.style.display = 'flex';
    }

    async function actualizarResumenOrigen() {
        const cont = document.getElementById('cop-resumen-origen');
        if (!cont) return;
        const idVeh = parseInt(document.getElementById('cop-origen-vehiculo')?.value || '0', 10);
        const idEnv = parseInt(document.getElementById('cop-origen-envio')?.value || '0', 10);
        if (!idVeh || !idEnv) {
            cont.textContent = '';
            return;
        }

        const vNom = nombreVehiculo(idVeh);
        const eNom = nombreEnvio(idEnv);

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: '1',
                per_page: '1',
                id_vehiculo: String(idVeh),
                id_envio_tipo: String(idEnv),
                estado: 'activo',
            });
            const res = await fetch(`${API_KM}?${params}`, { cache: 'no-store', credentials: 'same-origin' });
            const data = await res.json();
            const total = data.ok ? (data.total_items ?? 0) : 0;
            cont.textContent = total === 0
                ? `Sin rangos activos en ${vNom} / ${eNom}.`
                : `${total} rango${total === 1 ? '' : 's'} activo${total === 1 ? '' : 's'} en ${vNom} / ${eNom} se copiará${total === 1 ? '' : 'n'}.`;
        } catch (err) {
            cont.textContent = '';
        }
    }

    async function enviarCopiaTarifas(ev) {
        ev.preventDefault();
        const idVehOri = parseInt(document.getElementById('cop-origen-vehiculo').value || '0', 10);
        const idEnvOri = parseInt(document.getElementById('cop-origen-envio').value || '0', 10);
        const idVehDes = parseInt(document.getElementById('cop-destino-vehiculo').value || '0', 10);
        const idEnvDes = parseInt(document.getElementById('cop-destino-envio').value || '0', 10);
        const ajuste = parseFloat(document.getElementById('cop-ajuste').value || '0');
        const conflic = document.getElementById('cop-conflicto').value || 'skip';

        if (!idVehOri || !idEnvOri || !idVehDes || !idEnvDes) {
            alert('Selecciona vehículo y tipo de envío para origen y destino.');
            return;
        }
        if (idVehOri === idVehDes && idEnvOri === idEnvDes) {
            alert('El origen y el destino deben ser diferentes.');
            return;
        }
        if (conflic === 'replace') {
            const ok = confirm('Esto eliminará TODOS los rangos actuales del destino antes de copiar. ¿Continuar?');
            if (!ok) return;
        }

        const fd = new FormData();
        fd.append('action', 'copiar');
        fd.append('id_vehiculo_origen', String(idVehOri));
        fd.append('id_envio_tipo_origen', String(idEnvOri));
        fd.append('id_vehiculo_destino', String(idVehDes));
        fd.append('id_envio_tipo_destino', String(idEnvDes));
        fd.append('ajuste_monto', String(Number.isFinite(ajuste) ? ajuste : 0));
        fd.append('conflicto', conflic);

        const btnOk = document.querySelector('#form-copiar-tarifa button[type="submit"]');
        if (btnOk) { btnOk.disabled = true; btnOk.textContent = 'Copiando…'; }

        try {
            const res = await fetch(API_KM, { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) {
                alert(data.msg || 'No se pudo copiar.');
                return;
            }
            const partes = [];
            if (typeof data.copiadas === 'number') partes.push(`${data.copiadas} copiada${data.copiadas === 1 ? '' : 's'}`);
            if (typeof data.omitidas === 'number' && data.omitidas > 0) partes.push(`${data.omitidas} omitida${data.omitidas === 1 ? '' : 's'} por traslape`);
            if (typeof data.reemplazadas === 'number' && data.reemplazadas > 0) partes.push(`${data.reemplazadas} reemplazada${data.reemplazadas === 1 ? '' : 's'} del destino`);
            alert(`Copia completada: ${partes.join(', ') || 'sin cambios'}.`);
            document.getElementById('modal-copiar-tarifa').style.display = 'none';
            await cargarTabla();
        } catch (err) {
            console.error(err);
            alert('Error de red al copiar.');
        } finally {
            if (btnOk) { btnOk.disabled = false; btnOk.innerHTML = '<i class="fas fa-copy"></i> Copiar'; }
        }
    }

    function calcularRuta(destino) {
        directionsService.route({
            origin: { lat: -13.4209529, lng: -76.1388387 },
            destination: destino,
            travelMode: 'DRIVING',
        }, (res, status) => {
            if (status === 'OK') {
                directionsRenderer.setDirections(res);
                const km = parseFloat(res.routes[0].legs[0].distance.value / 1000);
                if (!Number.isNaN(km)) {
                    ultimaDistanciaKm = km;
                    document.getElementById('info-distancia').value = km.toFixed(2) + ' km';
                    actualizarPrecioSimulador(km);
                }
            }
        });
    }

    function initMap() {
        map = new google.maps.Map(document.getElementById('map'), {
            zoom: 14, center: { lat: -13.417, lng: -76.132 },
        });
        directionsService = new google.maps.DirectionsService();
        directionsRenderer = new google.maps.DirectionsRenderer({ map });
        map.addListener('click', (e) => {
            if (marker) marker.setMap(null);
            marker = new google.maps.Marker({ position: e.latLng, map });
            calcularRuta(e.latLng);
        });
    }

    document.addEventListener('DOMContentLoaded', async () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        initMap();
        try {
            await cargarCatalogos();
        } catch (err) {
            console.error('Error cargando catalogos', err);
        }

        tarifasFiltros = leerFiltrosTarifas();
        await cargarTabla();

        document.getElementById('sim-vehiculo')?.addEventListener('change', enCambioSimulador);
        document.getElementById('sim-envio')?.addEventListener('change', enCambioSimulador);

        document.getElementById('btn-nueva-tarifa')?.addEventListener('click', () => mostrarFormulario(true));
        document.getElementById('btn-cancelar-tarifa')?.addEventListener('click', () => mostrarFormulario(false));

        document.getElementById('btn-copiar-tarifa')?.addEventListener('click', abrirModalCopiar);
        document.getElementById('cop-origen-vehiculo')?.addEventListener('change', actualizarResumenOrigen);
        document.getElementById('cop-origen-envio')?.addEventListener('change', actualizarResumenOrigen);
        document.getElementById('form-copiar-tarifa')?.addEventListener('submit', enviarCopiaTarifas);
        document.getElementById('modal-copiar-tarifa')?.addEventListener('click', (ev) => {
            if (ev.target.id === 'modal-copiar-tarifa') {
                ev.currentTarget.style.display = 'none';
            }
        });

        document.getElementById('btn-filtrar-tarifas')?.addEventListener('click', () => {
            tarifasFiltros = leerFiltrosTarifas();
            tarifasCurrentPage = 1;
            cargarTabla();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('btn-limpiar-tarifas')?.addEventListener('click', (ev) => {
            ev.preventDefault();
            limpiarFiltrosTarifas();
        });

        document.querySelectorAll('#tabla-tarifas-km th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                tarifasCurrentPage = 1;
                cargarTabla();
            });
        });

        document.querySelector('#tabla-tarifas-km tbody')?.addEventListener('click', async (e) => {
            const btnEdit = e.target.closest('.btn-editar-tarifa');
            const btnTog = e.target.closest('.btn-toggle-tarifa');
            const btnEnvTog = e.target.closest('.btn-toggle-envio-tipo');
            const tr = (btnEdit || btnTog || btnEnvTog)?.closest('tr');
            if (!tr || !tr.dataset.json) return;
            const rowData = JSON.parse(tr.dataset.json);

            if (btnEnvTog) {
                const envEstadoActual = String(rowData.envio_estado || 'activo').toLowerCase();
                const nuevoEnv = envEstadoActual === 'activo' ? 'inactivo' : 'activo';
                const envNom = rowData.envio_nombre || nombreEnvio(rowData.id_envio_tipo);
                if (!confirm(`¿Cambiar el tipo de envío "${envNom}" a "${nuevoEnv}"? Afecta todas las tarifas de ese tipo.`)) {
                    return;
                }

                btnEnvTog.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('action', 'cambiar_estado');
                    fd.append('id_envio_tipo', String(rowData.id_envio_tipo));
                    fd.append('estado', nuevoEnv);
                    const res = await fetch(API_ENVIO_TIPOS, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.ok) {
                        alert(json.msg || 'No se pudo cambiar el estado del tipo de envío.');
                        return;
                    }
                    await cargarCatalogos();
                    await cargarTabla();
                } catch (err) {
                    console.error(err);
                    alert('Error de red al cambiar estado del tipo de envío.');
                } finally {
                    btnEnvTog.disabled = false;
                }
                return;
            }

            if (btnEdit) {
                document.getElementById('tarifa-id').value = rowData.id_tarifa_km;
                document.getElementById('tarifa-vehiculo').value = rowData.id_vehiculo;
                document.getElementById('tarifa-envio').value = rowData.id_envio_tipo;
                document.getElementById('tarifa-desde').value = rowData.km_desde;
                document.getElementById('tarifa-hasta').value = rowData.km_hasta;
                document.getElementById('tarifa-precio').value = rowData.precio_rango;
                document.getElementById('tarifa-recargo').value = rowData.recargo ?? '0.00';
                document.getElementById('tarifa-estado').value = rowData.estado || 'activo';
                mostrarFormulario(true, 'Editar Rango de Tarifa');
                return;
            }

            if (btnTog) {
                const nuevo = (String(rowData.estado).toLowerCase() === 'activo') ? 'inactivo' : 'activo';
                if (!confirm(`¿Cambiar estado de esta tarifa a "${nuevo}"?`)) return;

                btnTog.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('action', 'cambiar_estado');
                    fd.append('id_tarifa_km', String(rowData.id_tarifa_km));
                    fd.append('estado', nuevo);
                    const res = await fetch(API_KM, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.ok) {
                        alert(json.msg || 'No se pudo cambiar el estado.');
                        return;
                    }
                    await cargarTabla();
                } catch (err) {
                    console.error(err);
                    alert('Error de red al cambiar estado.');
                } finally {
                    btnTog.disabled = false;
                }
            }
        });

        document.getElementById('form-tarifa-km')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'save');
            const res = await fetch(API_KM, { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (data.ok) {
                alert(data.msg);
                mostrarFormulario(false);
                cargarTabla();
            } else {
                alert(data.msg || 'No se pudo guardar.');
            }
        });
    });
})();
