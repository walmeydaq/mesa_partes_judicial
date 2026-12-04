(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_DASHBOARD = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/dashboard_ventas_model.php')
  : 'models/dashboard_ventas_model.php';
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

const pagState = {
    ultimos_pedidos: { page: 1, perPage: 15, action: 'ultimos_pedidos', container: 'pagination-ultimos-pedidos' },
    comentarios_pendientes: { page: 1, perPage: 15, action: 'comentarios_pendientes', container: 'pagination-comentarios-pendientes' },
    web_usuarios: { page: 1, perPage: 15, action: 'web_usuarios', container: 'pagination-web-usuarios' },
    web_visitantes: { page: 1, perPage: 15, action: 'web_visitantes', container: 'pagination-web-visitantes' },
    visitas_usuarios: { page: 1, perPage: 15, action: 'visitas_usuarios', container: 'pagination-visitas-usuarios' },
    visitas_visitantes: { page: 1, perPage: 15, action: 'visitas_visitantes', container: 'pagination-visitas-visitantes' },
};

function paintDashboardVentasPagination(key, data) {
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
            cargarTablaDashboardVentas(key);
        },
        onPerPageChange: (n) => {
            cfg.perPage = n;
            cfg.page = 1;
            cargarTablaDashboardVentas(key);
        },
    });
}

async function fetchDashboardVentasJSON(params) {
    const res = await fetch(`${API_DASHBOARD}?${params.toString()}`);
    const data = await res.json();
    if (!data.ok) throw new Error(data.msg || 'Error al cargar datos');
    return data;
}

async function cargarKpisDashboardVentas() {
    const data = await fetchDashboardVentasJSON(new URLSearchParams({ action: 'kpis' }));
    const k = data.kpi;

    const map = {
        'kpi-productos': k.productos,
        'kpi-categorias': k.categorias,
        'kpi-clientes': k.clientes,
        'kpi-pedidos-pendientes': k.pedidos_pendientes,
        'kpi-pedidos-mes': k.pedidos_mes ?? 0,
        'kpi-comentarios-pendientes': k.comentarios_pendientes ?? 0,
        'kpi-usuarios-conectados': k.usuarios_conectados ?? 0,
        'kpi-visitantes-activos': k.visitantes_activos ?? 0,
        'kpi-usuarios-hoy': k.usuarios_hoy ?? 0,
        'kpi-visitantes-hoy': k.visitantes_hoy ?? 0,
        'kpi-usuarios-mes': k.usuarios_mes ?? 0,
        'kpi-visitantes-mes': k.visitantes_mes ?? 0,
    };

    Object.entries(map).forEach(([id, valor]) => {
        const el = document.getElementById(id);
        if (el) el.textContent = valor;
    });
}

function escapeHtml(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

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



function renderTablaComentariosPendientes(rows) {
    const tbody = document.querySelector('#tabla-comentarios-pendientes tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(5, 'fas fa-inbox', 'No hay comentarios pendientes.');
        return;
    }

    rows.forEach((c) => {
        const tr = document.createElement('tr');
        const comentario = String(c.comentario || '');
        const trunc = comentario.length > 70 ? comentario.slice(0, 70) + '…' : comentario;
        tr.innerHTML = `
      <td>${escapeHtml(c.fecha_comentario || '—')}</td>
      <td>${escapeHtml((c.usuario || '').trim() || '—')}</td>
      <td>${escapeHtml(c.producto || '—')}</td>
      <td title="${escapeHtml(comentario)}">${escapeHtml(trunc)}</td>
      <td style="text-align:center;">
        <a href="../productos_comentarios/comentarios.php?responder=${encodeURIComponent(c.id_comentario)}" class="btn primary small">Responder</a>
      </td>`;
        tbody.appendChild(tr);
    });
}

function renderTablaVisitas(selector, rows, rowHtmlFn, colSpan = 4) {
    const tbody = document.querySelector(`${selector} tbody`);
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(colSpan, 'fas fa-chart-line', 'Sin registros recientes.');
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = rowHtmlFn(row);
        tbody.appendChild(tr);
    });
}

function renderUltimosPedidos(rows) {
    const tbody = document.querySelector('#tabla-ultimos-pedidos tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-shopping-bag', 'No hay pedidos pendientes recientes.');
        return;
    }

    rows.forEach((p) => {
        const tr = document.createElement('tr');
        const estadoHtml = `<span class="badge-status bg-pend-red" style="text-transform:capitalize;">${escapeHtml(p.estado)}</span>`;
        const haceTiempo = calcularHace(p.fecha_pedido);

        tr.innerHTML = `
            <td><strong>#${escapeHtml(p.id_pedido)}</strong></td>
            <td>${escapeHtml(p.cliente)}</td>
            <td>${escapeHtml(p.fecha_pedido)}</td>
            <td style="color:#666; font-size:0.9em;">${haceTiempo}</td>
            <td style="font-weight:bold;">S/ ${parseFloat(p.total).toFixed(2)}</td>
            <td>${estadoHtml}</td>
        `;
        tbody.appendChild(tr);
    });
}

const tablaRenderers = {
    ultimos_pedidos: (data) => renderUltimosPedidos(data.ultimos_pedidos || []),
    comentarios_pendientes: (data) => renderTablaComentariosPendientes(data.comentarios_pendientes || []),
    web_usuarios: (data) => renderTablaVisitas(
        '#tabla-web-usuarios',
        data.web_usuarios || [],
        (v) => `
        <td>${escapeHtml((v.usuario || '').trim() || '—')}</td>
        <td><code>${escapeHtml(v.ip || '—')}</code></td>
        <td>${escapeHtml(v.fecha || '—')}</td>
        <td style="color:#666;font-size:0.9em;">${calcularHace(v.created_at || v.fecha)}</td>
      `,
        4
    ),
    web_visitantes: (data) => renderTablaVisitas(
        '#tabla-web-visitantes',
        data.web_visitantes || [],
        (v) => `
        <td><code>${escapeHtml(v.ip || '—')}</code></td>
        <td>${escapeHtml(v.fecha || '—')}</td>
        <td style="color:#666;font-size:0.9em;">${calcularHace(v.created_at || v.fecha)}</td>
      `,
        3
    ),
    visitas_usuarios: (data) => renderTablaVisitas(
        '#tabla-visitas-usuarios',
        data.visitas_usuarios || [],
        (v) => `
        <td>${escapeHtml((v.usuario || '').trim() || '—')}</td>
        <td>${escapeHtml(v.producto || '—')}</td>
        <td>${escapeHtml(v.fecha_visita || '—')}</td>
        <td style="color:#666;font-size:0.9em;">${calcularHace(v.fecha_visita)}</td>
      `
    ),
    visitas_visitantes: (data) => renderTablaVisitas(
        '#tabla-visitas-visitantes',
        data.visitas_visitantes || [],
        (v) => `
        <td><code>${escapeHtml(v.ip || '—')}</code></td>
        <td>${escapeHtml(v.producto || '—')}</td>
        <td>${escapeHtml(v.fecha_visita || '—')}</td>
        <td style="color:#666;font-size:0.9em;">${calcularHace(v.fecha_visita)}</td>
      `
    ),
};

async function cargarTablaDashboardVentas(key) {
    const cfg = pagState[key];
    const pagBox = document.getElementById(cfg.container);
    if (pagBox) pagBox.innerHTML = '';

    const params = new URLSearchParams({
        action: cfg.action,
        page: String(cfg.page),
        per_page: String(cfg.perPage),
    });

    try {
        const data = await fetchDashboardVentasJSON(params);
        cfg.perPage = data.per_page ?? data.limit ?? cfg.perPage;
        cfg.page = data.page ?? data.current ?? cfg.page;
        tablaRenderers[key](data);
        paintDashboardVentasPagination(key, data);
    } catch (err) {
        console.error(`Error al cargar ${key}:`, err);
    }
}

function calcularHace(fechaString) {
    const fechaPedido = new Date(String(fechaString).replace(' ', 'T'));
    const ahora = new Date();
    const diferenciaSegundos = Math.floor((ahora - fechaPedido) / 1000);

    if (diferenciaSegundos < 60) {
        return `${diferenciaSegundos} seg`;
    }

    const minutos = Math.floor(diferenciaSegundos / 60);
    if (minutos < 60) {
        return `${minutos} min`;
    }

    const horas = Math.floor(minutos / 60);
    if (horas < 24) {
        const minRestantes = minutos % 60;
        return `${horas}h ${minRestantes}m`;
    }

    const dias = Math.floor(horas / 24);
    const horasRestantes = horas % 24;
    return `${dias}d ${horasRestantes}h`;
}

async function cargarDashboard() {
    const msg = document.getElementById('admin-message');
    try {
        await cargarKpisDashboardVentas();
        await Promise.all(Object.keys(pagState).map((key) => cargarTablaDashboardVentas(key)));
    } catch (err) {
        console.error(err);
        if (msg) {
            msg.textContent = err.message;
            msg.className = 'admin-message error';
            msg.style.display = 'block';
        }
    }
}

document.addEventListener('DOMContentLoaded', cargarDashboard);

})();
