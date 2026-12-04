(function () {
'use strict';

const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/asociados_model.php')
    : 'models/asociados_model.php';

function esc(str) {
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
    : '<div style="text-align:center;">' + esc(message) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + esc(message) + '</div>';
}

const LOGO_BASE = '../../../img/asociados/';
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

let asocPage = 1;
let asocPerPage = 15;
let asocBusqueda = '';
let ordenActual = { col: 'id_asociado', dir: 'DESC' };
let moduleFilters = null;
let map, marker;

function asocBadgeLogistico(estado) {
    const color = estado === 'stand-by' ? '#22c55e'
                : estado === 'en-ruta'  ? '#3b82f6'
                : estado === 'descanso' ? '#f59e0b'
                : '#64748b';
    return `<span class="badge" style="background:${color}; color:#fff; padding:4px 8px; border-radius:4px; font-size:0.72rem;">${esc(String(estado || 'offline').toUpperCase())}</span>`;
}

function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-asoc th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

// Espera a que Google Maps cargue antes de usar map/marker.
// Resuelve la promesa SIEMPRE (aunque Maps no llegue) para que la UI nunca
// se quede bloqueada al editar / crear.
function setupGoogleMap() {
    if (map) return true; // ya inicializado
    const mapElement = document.getElementById('map-asoc');
    if (!mapElement) return false;
    if (!window.google || !window.google.maps) return false;

    const defaultCoords = { lat: -13.4172, lng: -76.1321 };
    map = new google.maps.Map(mapElement, { zoom: 15, center: defaultCoords });
    marker = new google.maps.Marker({ position: defaultCoords, map, draggable: true });

    marker.addListener('dragend', () => {
        const pos = marker.getPosition();
        document.getElementById('asoc-lat').value = pos.lat();
        document.getElementById('asoc-lng').value = pos.lng();
    });
    map.addListener('click', (e) => {
        marker.setPosition(e.latLng);
        document.getElementById('asoc-lat').value = e.latLng.lat();
        document.getElementById('asoc-lng').value = e.latLng.lng();
    });
    return true;
}

const mapLoadPromise = new Promise((resolve) => {
    // Caso 1: Google Maps cargó ANTES de este script (race condition con async).
    if (window.google && window.google.maps) {
        setupGoogleMap();
        resolve();
        return;
    }
    // Caso 2: Google Maps invocará window.initMap cuando termine.
    const previo = typeof window.initMap === 'function' ? window.initMap : null;
    window.initMap = () => {
        try { if (previo) previo(); } catch (e) { /* noop */ }
        setupGoogleMap();
        resolve();
    };
    // Caso 3: red bloqueada / key inválida / Maps nunca llega.
    // Resolvemos igual a los 6s para no bloquear nunca la edición.
    setTimeout(() => {
        if (!map) console.warn('[asociados] Google Maps no cargó en 6s, continuando sin mapa');
        resolve();
    }, 6000);
});

function paintAsociadosPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page ?? asocPage,
        totalPages: data.total_pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage:    data.per_page ?? asocPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => { asocPage = p; cargarAsociados(); },
        onPerPageChange: (n) => { asocPerPage = n; asocPage = 1; cargarAsociados(); },
    });
}

async function cargarAsociados() {
    const tbody = document.querySelector('#tabla-asoc tbody');
    const pagBox = document.getElementById('pagination-container');
    if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list',
        page: String(asocPage),
        per_page: String(asocPerPage),
        busqueda: asocBusqueda,
        sort: ordenActual.col,
        dir: ordenActual.dir,
    });

    try {
        const res = await fetch(`${API}?${params.toString()}`, { cache: 'no-store', credentials: 'same-origin' }).then((r) => r.json());
        if (!res.ok) {
            tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', res.msg || 'Error de carga');
            return;
        }
        asocPerPage = res.per_page ?? asocPerPage;
        actualizarIconosOrden();

        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = adminEmptyRow(8, 'fas fa-folder-open', 'No hay asociados que coincidan.');
            paintAsociadosPagination(res);
            return;
        }

        tbody.innerHTML = '';
        res.data.forEach((a) => {
            const tr = document.createElement('tr');
            tr.dataset.json = JSON.stringify(a);

            const isActivo = String(a.estado || '').toLowerCase() === 'activo';
            const badgeStyle = isActivo
                ? 'background:#d1fae5; color:#065f46;'
                : 'background:#fee2e2; color:#991b1b;';
            const toggleStyle = isActivo ? 'background:#16a34a; color:white;' : 'background:#6b7280; color:white;';
            const toggleIcon  = isActivo ? 'fa-toggle-on' : 'fa-toggle-off';
            const toggleTitle = isActivo ? 'Desactivar asociado' : 'Activar asociado';

            const logoHtml = a.logotipo
                ? `<img src="${LOGO_BASE}${encodeURIComponent(a.logotipo)}" alt="" style="width:40px; height:40px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb;" onerror="this.style.display='none'">`
                : '<span style="display:inline-block; width:40px; height:40px; border-radius:6px; background:#f1f5f9; color:#94a3b8; text-align:center; line-height:40px;">—</span>';

            const metodosHtml = a.metodos
                ? a.metodos.split(',').map((m) =>
                    `<span style="display:inline-block; background:#eef2ff; color:#3730a3; padding:2px 6px; border-radius:4px; margin:2px 2px 0 0; font-size:0.7rem;">${esc(m)}</span>`
                ).join('')
                : '<span style="color:#94a3b8;">—</span>';

            tr.innerHTML = `
                <td>${logoHtml}</td>
                <td>${esc(a.id_asociado)}</td>
                <td>
                    <strong>${esc(a.nombre_comercial)}</strong><br>
                    <small style="color:#64748b;">${esc(a.razon_social)}</small>
                    ${a.categoria_nombre ? `<br><small style="color:#475569;">${esc(a.categoria_nombre)}</small>` : ''}
                </td>
                <td>${parseFloat(a.porcentaje_comision || 0).toFixed(2)}%</td>
                <td>${metodosHtml}</td>
                <td><span class="badge" style="${badgeStyle} padding:2px 8px; border-radius:4px; font-size:0.75rem;">${esc(String(a.estado || '').toUpperCase())}</span></td>
                <td>${asocBadgeLogistico(a.estado_logistico)}</td>
                <td>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="btn small secondary btn-edit"    title="Editar"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn small btn-toggle" style="${toggleStyle}" title="${toggleTitle}"><i class="fas ${toggleIcon}"></i></button>
                        <button type="button" class="btn small danger    btn-delete"  title="Eliminar"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        paintAsociadosPagination(res);
    } catch (err) {
        console.error(err);
        if (tbody) tbody.innerHTML = adminEmptyRow(8, 'fas fa-wifi', 'Error de red al cargar asociados.');
    }
}

async function cargarMaestros(idUsuarioEditando = 0) {
    const res = await fetch(`${API}?action=get_maestros&editando=${idUsuarioEditando}`, { cache: 'no-store', credentials: 'same-origin' }).then((r) => r.json());
    if (!res.ok) {
        alert(res.msg || 'No se pudieron cargar los catálogos');
        return;
    }
    document.getElementById('asoc-usuario').innerHTML = '<option value="">Seleccione Usuario...</option>' +
        res.usuarios.map((u) => `<option value="${u.id_usuario}">${esc(u.nombres + ' ' + u.apellidos)}${u.dni ? ' (' + esc(u.dni) + ')' : ''}</option>`).join('');
    document.getElementById('asoc-categoria').innerHTML = '<option value="">Seleccione...</option>' +
        res.categorias.map((c) => `<option value="${c.id_asoc_categoria}">${esc(c.descripcion)}</option>`).join('');
    document.getElementById('asoc-metodo-pago').innerHTML = '<option value="">Seleccione...</option>' +
        res.metodos.map((m) => `<option value="${m.id_metodo_pago}">${esc(m.nombre)}</option>`).join('');
    document.getElementById('asoc-departamento').innerHTML = '<option value="">Seleccione Depto...</option>' +
        res.departamentos.map((d) => `<option value="${d.id_departamento}">${esc(d.nombre)}</option>`).join('');
    document.getElementById('contenedor-envios').innerHTML = res.envios.map((e) => `
        <label style="display:inline-flex; align-items:center; gap:5px;">
            <input type="checkbox" name="envios[]" value="${e.id_envio_tipo}" class="check-envio"> ${esc(e.nombre)}
        </label>
    `).join('');
}

async function abrirEdicion(a) {
    await mapLoadPromise;
    await cargarMaestros(a.id_usuario);
    document.getElementById('form-title').textContent = 'Editar Asociado';
    const panelForm = document.getElementById('panel-form');
    panelForm.style.display = 'block';
    panelForm.scrollIntoView({ behavior: 'smooth' });

    document.getElementById('asoc-id').value         = a.id_asociado;
    document.getElementById('asoc-razon').value      = a.razon_social || '';
    document.getElementById('asoc-comercial').value  = a.nombre_comercial || '';
    document.getElementById('asoc-ruc').value        = a.ruc || '';
    document.getElementById('asoc-direccion').value  = a.direccion || '';
    document.getElementById('asoc-facebook').value   = a.facebook || '';
    document.getElementById('asoc-tiktok').value     = a.tiktok || '';
    document.getElementById('asoc-instagram').value  = a.instagram || '';
    document.getElementById('asoc-youtube').value    = a.youtube || '';
    document.getElementById('asoc-whatsapp').value   = a.whatsapp || '';
    document.getElementById('asoc-categoria').value  = a.id_asoc_categoria ?? '';
    document.getElementById('asoc-correo').value     = a.correo || '';
    document.getElementById('asoc-detalle').value    = a.detalle_negocio || '';
    document.getElementById('asoc-enlace').value     = a.enlace_externo || '';
    document.getElementById('asoc-porcentaje').value = a.porcentaje_comision ?? '';
    document.getElementById('asoc-usuario').value    = a.id_usuario ?? '';
    document.getElementById('asoc-departamento').value = a.id_departamento ?? '';
    document.getElementById('asoc-metodo-pago').value = a.id_metodo_pago ?? '';
    document.getElementById('asoc-numero-pago').value = a.numero_metodo_pago || '';
    document.getElementById('asoc-estado').value     = a.estado || 'activo';
    document.getElementById('asoc-estado-log').value = a.estado_logistico || 'offline';
    document.getElementById('asoc-lat').value        = a.latitud || '';
    document.getElementById('asoc-lng').value        = a.longitud || '';
    document.getElementById('asoc-logo-actual').value = a.logotipo || '';

    if (a.logotipo) {
        asocSetPreview(a.logotipo ? encodeURIComponent(a.logotipo) : '');
    } else {
        asocSetPreview('');
    }

    if (a.id_departamento) {
        const resProv = await fetch(`${API}?action=get_provincias&id_dep=${a.id_departamento}`, { credentials: 'same-origin' }).then((r) => r.json());
        document.getElementById('asoc-provincia').innerHTML = '<option value="">Seleccione Provincia...</option>' +
            (resProv.data || []).map((p) => `<option value="${p.id_provincia}">${esc(p.nombre)}</option>`).join('');
        document.getElementById('asoc-provincia').value = a.id_provincia ?? '';
    }
    if (a.id_provincia) {
        const resDist = await fetch(`${API}?action=get_distritos&id_prov=${a.id_provincia}`, { credentials: 'same-origin' }).then((r) => r.json());
        document.getElementById('asoc-distrito').innerHTML = '<option value="">Seleccione Distrito...</option>' +
            (resDist.data || []).map((d) => `<option value="${d.id_distrito}">${esc(d.nombre)}</option>`).join('');
        document.getElementById('asoc-distrito').value = a.id_distrito ?? '';
    }

    if (a.latitud && a.longitud) {
        const pos = { lat: parseFloat(a.latitud), lng: parseFloat(a.longitud) };
        if (marker) marker.setPosition(pos);
        if (map) map.setCenter(pos);
    }

    // Marcar envíos por ID (no por texto)
    const idsActivos = (a.metodos_ids ? String(a.metodos_ids).split(',').map((s) => parseInt(s.trim(), 10)).filter(Boolean) : []);
    document.querySelectorAll('.check-envio').forEach((cb) => {
        cb.checked = idsActivos.includes(parseInt(cb.value, 10));
    });
}

async function cambiarEstado(a, btn) {
    const nuevo = String(a.estado).toLowerCase() === 'activo' ? 'inactivo' : 'activo';
    if (!confirm(`¿Cambiar estado de "${a.nombre_comercial}" a "${nuevo}"?`)) return;
    btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('action', 'cambiar_estado');
        fd.append('id_asociado', String(a.id_asociado));
        fd.append('estado', nuevo);
        const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then((r) => r.json());
        if (!res.ok) { alert(res.msg || 'No se pudo cambiar el estado'); return; }
        cargarAsociados();
    } catch (err) {
        console.error(err);
        alert('Error de red al cambiar estado.');
    } finally {
        btn.disabled = false;
    }
}

async function eliminarAsociado(a, btn) {
    if (!confirm(`¿Eliminar PERMANENTEMENTE a "${a.nombre_comercial}"?\n\nEsta acción no se puede deshacer.`)) return;
    btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('action', 'eliminar');
        fd.append('id_asociado', String(a.id_asociado));
        const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then((r) => r.json());
        if (!res.ok) { alert(res.msg || 'No se pudo eliminar'); return; }
        cargarAsociados();
    } catch (err) {
        console.error(err);
        alert('Error de red al eliminar.');
    } finally {
        btn.disabled = false;
    }
}

function asocSetPreview(src) {
    const container = document.getElementById('asoc-logo-media');
    if (!container || typeof AdminMediaTile === 'undefined') return;
    if (src) {
        const opts = /^blob:|^data:/i.test(src) ? { isObjectUrl: true } : { urlPrefix: LOGO_BASE };
        AdminMediaTile.update(container, src, opts);
    } else {
        AdminMediaTile.clear(container);
    }
}

function bindAsocLogoMedia() {
    const container = document.getElementById('asoc-logo-media');
    if (!container || typeof AdminMediaTile === 'undefined') return;

    const EXT_OK = ['jpg', 'jpeg', 'png', 'webp'];
    const MIME_OK = ['image/jpeg', 'image/png', 'image/webp'];

    AdminMediaTile.bind(container, {
        onChange(file, input) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const mimeOk = !file.type || MIME_OK.includes(file.type);
            if (!EXT_OK.includes(ext) || !mimeOk) {
                alert('Formato no permitido. Usa JPG, PNG o WEBP.');
                input.value = '';
                AdminMediaTile.clear(container);
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('El logotipo no puede superar 5 MB.');
                input.value = '';
                AdminMediaTile.clear(container);
            }
        },
        onClear() {
            document.getElementById('asoc-logo-actual').value = '';
        },
    });
}

function iniciarLogicaImagen() {
    bindAsocLogoMedia();
}

function cancelarForm() {
    document.getElementById('form-asociado').reset();
    document.getElementById('asoc-id').value = '';
    document.getElementById('asoc-logo-actual').value = '';
    asocSetPreview('');
    document.getElementById('panel-form').style.display = 'none';
}
window.cancelarForm = cancelarForm;

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    iniciarLogicaImagen();
    cargarAsociados();

    document.getElementById('btn-cancelar-form')?.addEventListener('click', cancelarForm);

    document.getElementById('btn-nuevo').onclick = async () => {
        await mapLoadPromise;
        await cargarMaestros(0);
        document.getElementById('form-asociado').reset();
        document.getElementById('form-title').textContent = 'Registrar Asociado';
        document.getElementById('asoc-id').value = '';
        document.getElementById('asoc-logo-actual').value = '';
        asocSetPreview('');
        document.getElementById('asoc-provincia').innerHTML = '<option value="">Seleccione...</option>';
        document.getElementById('asoc-distrito').innerHTML  = '<option value="">Seleccione...</option>';
        const chincha = { lat: -13.4172, lng: -76.1321 };
        if (marker) marker.setPosition(chincha);
        if (map)    map.setCenter(chincha);
        const panelForm = document.getElementById('panel-form');
        panelForm.style.display = 'block';
        panelForm.scrollIntoView({ behavior: 'smooth' });
    };

    document.getElementById('asoc-departamento').addEventListener('change', async (e) => {
        const idDep = e.target.value;
        const res = await fetch(`${API}?action=get_provincias&id_dep=${idDep}`, { credentials: 'same-origin' }).then((r) => r.json());
        document.getElementById('asoc-provincia').innerHTML = '<option value="">Seleccione...</option>' +
            (res.data || []).map((p) => `<option value="${p.id_provincia}">${esc(p.nombre)}</option>`).join('');
        document.getElementById('asoc-distrito').innerHTML = '<option value="">Seleccione...</option>';
    });

    document.getElementById('asoc-provincia').addEventListener('change', async (e) => {
        const idProv = e.target.value;
        const res = await fetch(`${API}?action=get_distritos&id_prov=${idProv}`, { credentials: 'same-origin' }).then((r) => r.json());
        document.getElementById('asoc-distrito').innerHTML = '<option value="">Seleccione...</option>' +
            (res.data || []).map((d) => `<option value="${d.id_distrito}">${esc(d.nombre)}</option>`).join('');
    });

    document.getElementById('form-asociado').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('action', 'save');
        try {
            const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then((r) => r.json());
            if (!res.ok) { alert('Error: ' + (res.msg || 'No se pudo guardar.')); return; }
            alert(res.msg || 'Asociado guardado');
            window.cancelarForm();
            asocPage = 1;
            await cargarAsociados();
        } catch (err) {
            console.error(err);
            alert('Error de conexión.');
        }
    };

    document.querySelector('#tabla-asoc tbody').addEventListener('click', (e) => {
        const tr = e.target.closest('tr');
        if (!tr || !tr.dataset.json) return;
        const a = JSON.parse(tr.dataset.json);
        if (e.target.closest('.btn-edit'))   { abrirEdicion(a); return; }
        if (e.target.closest('.btn-toggle')) { cambiarEstado(a, e.target.closest('.btn-toggle')); return; }
        if (e.target.closest('.btn-delete')) { eliminarAsociado(a, e.target.closest('.btn-delete')); return; }
    });

    const btnBuscar = document.getElementById('btn-buscar-asoc');
    const inpBuscar = document.getElementById('asoc-busqueda');
    btnBuscar?.addEventListener('click', () => {
        asocBusqueda = inpBuscar?.value || '';
        asocPage = 1;
        cargarAsociados();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('btn-limpiar-asoc')?.addEventListener('click', () => {
        if (inpBuscar) inpBuscar.value = '';
        asocBusqueda = '';
        asocPage = 1;
        cargarAsociados();
        moduleFilters?.refreshBadge();
    });
    inpBuscar?.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); btnBuscar?.click(); } });

    document.querySelectorAll('#tabla-asoc th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            asocPage = 1;
            cargarAsociados();
        });
    });
});
})();
