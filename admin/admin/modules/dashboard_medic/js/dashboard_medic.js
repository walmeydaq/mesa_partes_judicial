(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_DASHBOARD = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/dashboard_medic_model.php')
    : 'models/dashboard_medic_model.php';
function adminEmptyHtml(icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.html({ icon: icon, message: message })
    : '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

const pagState = {
    citas_hoy: { page: 1, perPage: 15, action: 'citas_hoy', container: 'pagination-citas-hoy' },
    sesiones_hoy: { page: 1, perPage: 15, action: 'sesiones_hoy', container: 'pagination-sesiones-hoy' },
    citas_registradas: { page: 1, perPage: 15, action: 'citas_registradas_hoy', container: 'pagination-citas-registradas-hoy' },
    cumpleaneros: { page: 1, perPage: 15, action: 'cumpleaneros', container: 'pagination-cumpleaneros' },
};

function paintDashboardMedicPagination(key, data) {
    const cfg = pagState[key];
    const container = document.getElementById(cfg.container);
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? cfg.page,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? data.total ?? 0,
        perPage: data.per_page ?? data.limit ?? cfg.perPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            cfg.page = p;
            cargarTablaDashboard(key);
        },
        onPerPageChange: (n) => {
            cfg.perPage = n;
            cfg.page = 1;
            cargarTablaDashboard(key);
        },
    });
}

async function fetchDashboardJSON(params) {
    const res = await fetch(`${API_DASHBOARD}?${params.toString()}`);
    const data = await res.json();
    if (!data.ok) throw new Error(data.msg || 'Error al cargar datos');
    return data;
}

async function cargarKpisDashboard() {
    const data = await fetchDashboardJSON(new URLSearchParams({ action: 'kpis' }));
    const kpis = {
        'kpi-citas-hoy': data.kpi.citas_hoy,
        'kpi-sesiones-hoy': data.kpi.sesiones_hoy,
        'kpi-citas-pendientes': data.kpi.citas_pendientes,
        'kpi-atenciones-hoy': data.kpi.atenciones_hoy,
        'kpi-atenciones-mes': data.kpi.atenciones_mes,
    };
    for (const [id, valor] of Object.entries(kpis)) {
        const el = document.getElementById(id);
        if (el) el.textContent = valor;
    }
}

function renderCitasHoy(rows) {
    const tbody = document.querySelector('#tabla-citas-hoy tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(5, 'fas fa-calendar-xmark', 'No hay citas pendientes para hoy.');
        return;
    }
    rows.forEach((c) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><strong>#${escapeHtml(c.id_cita)}</strong></td><td>${escapeHtml(c.consultante)}</td><td>${escapeHtml(c.fecha_cita)}</td><td>${escapeHtml(c.celular || '-')}</td><td><span class="badge-status bg-pend-red">${escapeHtml(c.estado)}</span></td>`;
        tbody.appendChild(tr);
    });
}

function renderSesionesHoy(rows) {
    const tbody = document.querySelector('#tabla-sesiones-hoy tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(5, 'fas fa-calendar-xmark', 'No hay sesiones pendientes para hoy.');
        return;
    }
    rows.forEach((s) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><strong>#${escapeHtml(s.id_sesion)}</strong></td><td>${escapeHtml(s.nombres)} ${escapeHtml(s.apellidos)}</td><td>${escapeHtml(s.fecha_programada || '-')}</td><td style="text-align:center;">Sesión ${escapeHtml(s.numero_sesion)}</td><td><span class="badge-status" style="background:#f1c40f; color:#000;">${escapeHtml(String(s.estado).toUpperCase())}</span></td>`;
        tbody.appendChild(tr);
    });
}

function renderCitasRegistradas(rows) {
    const tbody = document.querySelector('#tabla-citas-registradas-hoy tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(5, 'fas fa-chart-line', 'No se registraron citas el día de hoy.');
        return;
    }
    rows.forEach((r) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>#${escapeHtml(r.id_cita)}</strong></td>
            <td>${escapeHtml(r.consultante)}</td>
            <td style="color:#2980b9; font-weight:500;">${escapeHtml(r.fecha_registro)}</td>
            <td>${escapeHtml(r.fecha_cita)}</td>
            <td><span class="badge-status" style="background:#3498db; color:white;">${escapeHtml(r.estado)}</span></td>
        `;
        tbody.appendChild(tr);
    });
}

function renderCumpleaneros(rows) {
    const tbody = document.querySelector('#tabla-cumpleaneros tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(4, 'fas fa-chart-line', 'No hay cumpleaños cercanos.');
        return;
    }
    rows.forEach((p) => {
        const tr = document.createElement('tr');
        const btnWhatsapp = p.celular
            ? `<a href="https://wa.me/51${encodeURIComponent(String(p.celular))}?text=${encodeURIComponent(`¡Hola ${p.nombres}! 🎂...`)}" target="_blank" rel="noopener" class="btn small" style="background:#25d366; color:white;" title="Saludar por WhatsApp"><i class="fab fa-whatsapp"></i></a>`
            : '-';
        tr.innerHTML = `<td><strong>${escapeHtml(p.nombres)} ${escapeHtml(p.apellidos)}</strong></td><td>${escapeHtml(p.fecha_nacimiento)}</td><td style="font-weight:bold; color:#e67e22;">${escapeHtml(p.dia_mes)}</td><td>${btnWhatsapp}</td>`;
        tbody.appendChild(tr);
    });
}

const tablaRenderers = {
    citas_hoy: (data) => renderCitasHoy(data.citas_hoy_lista || []),
    sesiones_hoy: (data) => renderSesionesHoy(data.sesiones_hoy_lista || []),
    citas_registradas: (data) => renderCitasRegistradas(data.citas_registradas_hoy_lista || []),
    cumpleaneros: (data) => renderCumpleaneros(data.cumpleaneros || []),
};

async function cargarTablaDashboard(key) {
    const cfg = pagState[key];
    const pagBox = document.getElementById(cfg.container);
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: cfg.action,
        page: String(cfg.page),
        per_page: String(cfg.perPage),
    });

    try {
        const data = await fetchDashboardJSON(params);
        cfg.perPage = data.per_page ?? data.limit ?? cfg.perPage;
        cfg.page = data.page ?? data.current ?? cfg.page;
        tablaRenderers[key](data);
        paintDashboardMedicPagination(key, data);
    } catch (err) {
        console.error(`Error al cargar ${key}:`, err);
    }
}

async function cargarDashboard() {
    try {
        await cargarKpisDashboard();
        await Promise.all(Object.keys(pagState).map((key) => cargarTablaDashboard(key)));
    } catch (err) {
        console.error('Error al cargar dashboard:', err);
    }
}

document.addEventListener('DOMContentLoaded', cargarDashboard);

})();
