(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_DASHBOARD_DIR = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/dashboard_directorio_model.php')
  : 'models/dashboard_directorio_model.php';
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

const busquedasFiltros = {
  termino: '',
  fecha_desde: '',
  fecha_hasta: '',
};

const pagState = {
  pwa_plataformas: { page: 1, perPage: 15, action: 'pwa_plataformas', container: 'pagination-pwa-plataformas' },
  pwa_ultimas: { page: 1, perPage: 15, action: 'pwa_ultimas', container: 'pagination-pwa-ultimas' },
  web_usuarios: { page: 1, perPage: 15, action: 'web_usuarios', container: 'pagination-web-usuarios' },
  web_visitantes: { page: 1, perPage: 15, action: 'web_visitantes', container: 'pagination-web-visitantes' },
  visitas_afiliados: { page: 1, perPage: 15, action: 'visitas_afiliados', container: 'pagination-visitas-afiliados' },
  busquedas: { page: 1, perPage: 15, action: 'busquedas', container: 'pagination-busquedas' },
};

function paintDashboardDirectorioPagination(key, data) {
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
      cargarTablaDashboardDirectorio(key);
    },
    onPerPageChange: (n) => {
      cfg.perPage = n;
      cfg.page = 1;
      cargarTablaDashboardDirectorio(key);
    },
  });
}

async function fetchDashboardDirectorioJSON(params) {
  const res = await fetch(`${API_DASHBOARD_DIR}?${params.toString()}`);
  const data = await res.json();
  if (!data.ok) throw new Error(data.msg || 'Error al cargar datos');
  return data;
}

async function cargarKpisDashboardDirectorio() {
  const data = await fetchDashboardDirectorioJSON(new URLSearchParams({ action: 'kpis' }));
  const k = data.kpi;

  const map = {
    'kpi-afiliados-activos': k.afiliados_activos ?? 0,
    'kpi-afiliados-pendiente-pago': k.afiliados_pendiente_pago ?? 0,
    'kpi-eventos-activos': k.eventos_activos ?? 0,
    'kpi-solicitudes-eventos': k.solicitudes_eventos_pendientes ?? 0,
    'kpi-visitas-afiliados-total': k.visitas_afiliados_total ?? 0,
    'kpi-usuarios-registrados': k.usuarios_registrados ?? 0,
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

async function cargarPwaStatsDashboardDirectorio() {
  const data = await fetchDashboardDirectorioJSON(new URLSearchParams({ action: 'pwa_stats' }));
  const pwa = data.pwa || {};

  const map = {
    'kpi-pwa-total': pwa.total ?? 0,
    'kpi-pwa-hoy': pwa.hoy ?? 0,
    'kpi-pwa-mes': pwa.mes ?? 0,
    'kpi-pwa-aperturas-hoy': pwa.aperturas_hoy ?? 0,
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

function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon, message })
    : `<tr><td colspan="${cols}" style="text-align:center;">${escapeHtml(message)}</td></tr>`;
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

function actorLabel(usuario, ip) {
  const nombre = String(usuario || '').trim();
  if (nombre) return escapeHtml(nombre);
  if (ip) return `<code>${escapeHtml(ip)}</code>`;
  return '—';
}

/** Fecha con hora (America/Lima ya viene del servidor). */
function formatFechaHora(raw) {
  const s = String(raw || '').trim();
  if (!s || s === '0000-00-00' || s === '0000-00-00 00:00:00') return '—';
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
  if (!m) return s;
  const fecha = `${m[3]}/${m[2]}/${m[1]}`;
  if (!m[4]) return fecha;
  return `${fecha} ${m[4]}:${m[5]}`;
}

function origenLabel(origen) {
  if (origen === 'autocomplete') return 'Autocompletado';
  return 'Listado';
}

const tablaRenderers = {
  pwa_plataformas: (data) => renderTablaVisitas(
    '#tabla-pwa-plataformas',
    data.pwa_plataformas || [],
    (row) => `
      <td>${escapeHtml(row.etiqueta || row.plataforma || '—')}</td>
      <td>${escapeHtml(row.total ?? 0)}</td>
    `,
    2
  ),
  pwa_ultimas: (data) => renderTablaVisitas(
    '#tabla-pwa-ultimas',
    data.pwa_ultimas || [],
    (row) => `
      <td>${escapeHtml(row.fecha || '—')}</td>
      <td>${escapeHtml(row.plataforma || '—')}</td>
      <td>${escapeHtml(row.navegador || '—')}</td>
    `,
    3
  ),
  web_usuarios: (data) => renderTablaVisitas(
    '#tabla-web-usuarios',
    data.web_usuarios || [],
    (v) => `
      <td>${escapeHtml((v.usuario || '').trim() || '—')}</td>
      <td><code>${escapeHtml(v.ip || '—')}</code></td>
      <td>${escapeHtml(formatFechaHora(v.created_at || v.fecha))}</td>
      <td style="color:#666;font-size:0.9em;">${calcularHace(v.created_at || v.fecha)}</td>
    `,
    4
  ),
  web_visitantes: (data) => renderTablaVisitas(
    '#tabla-web-visitantes',
    data.web_visitantes || [],
    (v) => `
      <td><code>${escapeHtml(v.ip || '—')}</code></td>
      <td>${escapeHtml(formatFechaHora(v.created_at || v.fecha))}</td>
      <td style="color:#666;font-size:0.9em;">${calcularHace(v.created_at || v.fecha)}</td>
    `,
    3
  ),
  visitas_afiliados: (data) => renderTablaVisitas(
    '#tabla-visitas-afiliados',
    data.visitas_afiliados || [],
    (v) => {
      const afiliado = escapeHtml(v.nombre_comercial || '—');
      return `
        <td>${afiliado}</td>
        <td>${actorLabel(v.usuario, v.ip)}</td>
        <td>${escapeHtml(formatFechaHora(v.fecha_visita))}</td>
        <td style="color:#666;font-size:0.9em;">${calcularHace(v.fecha_visita)}</td>
      `;
    },
    4
  ),
  busquedas: (data) => renderTablaVisitas(
    '#tabla-busquedas',
    data.busquedas || [],
    (v) => `
      <td>${escapeHtml(v.termino || '—')}</td>
      <td>${escapeHtml(v.resultados ?? '0')}</td>
      <td>${escapeHtml(origenLabel(v.origen))}</td>
      <td>${actorLabel(v.usuario, v.ip)}</td>
      <td>${escapeHtml(formatFechaHora(v.fecha_busqueda))}</td>
      <td style="color:#666;font-size:0.9em;">${calcularHace(v.fecha_busqueda)}</td>
    `,
    6
  ),
};

function appendBusquedasFiltros(params) {
  if (busquedasFiltros.termino) params.set('termino', busquedasFiltros.termino);
  if (busquedasFiltros.fecha_desde) params.set('fecha_desde', busquedasFiltros.fecha_desde);
  if (busquedasFiltros.fecha_hasta) params.set('fecha_hasta', busquedasFiltros.fecha_hasta);
}

async function cargarTablaDashboardDirectorio(key) {
  const cfg = pagState[key];
  const pagBox = document.getElementById(cfg.container);
  if (pagBox) pagBox.innerHTML = '';

  const params = new URLSearchParams({
    action: cfg.action,
    page: String(cfg.page),
    per_page: String(cfg.perPage),
  });

  if (key === 'busquedas') {
    appendBusquedasFiltros(params);
  }

  try {
    const data = await fetchDashboardDirectorioJSON(params);
    cfg.perPage = data.per_page ?? data.limit ?? cfg.perPage;
    cfg.page = data.page ?? data.current ?? cfg.page;
    tablaRenderers[key](data);
    paintDashboardDirectorioPagination(key, data);
  } catch (err) {
    console.error(`Error al cargar ${key}:`, err);
  }
}

function calcularHace(fechaString) {
  const fechaPedido = new Date(String(fechaString).replace(' ', 'T'));
  const ahora = new Date();
  const diferenciaSegundos = Math.floor((ahora - fechaPedido) / 1000);

  if (Number.isNaN(diferenciaSegundos) || diferenciaSegundos < 0) {
    return '—';
  }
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

function leerFiltrosBusquedasDesdeForm() {
  busquedasFiltros.termino = String(document.getElementById('filtro-termino')?.value || '').trim();
  busquedasFiltros.fecha_desde = String(document.getElementById('filtro-fecha-desde')?.value || '').trim();
  busquedasFiltros.fecha_hasta = String(document.getElementById('filtro-fecha-hasta')?.value || '').trim();
}

function limpiarFiltrosBusquedas() {
  const termino = document.getElementById('filtro-termino');
  const desde = document.getElementById('filtro-fecha-desde');
  const hasta = document.getElementById('filtro-fecha-hasta');
  if (termino) termino.value = '';
  if (desde) desde.value = '';
  if (hasta) hasta.value = '';
  busquedasFiltros.termino = '';
  busquedasFiltros.fecha_desde = '';
  busquedasFiltros.fecha_hasta = '';
  pagState.busquedas.page = 1;
  const root = document.querySelector('[data-admin-filters]');
  if (root && root._adminFiltersInstance) {
    root._adminFiltersInstance.refreshBadge();
  }
}

function bindFiltrosBusquedas() {
  const btnFiltrar = document.getElementById('btn-filtrar-busquedas');
  const btnLimpiar = document.getElementById('btn-limpiar-busquedas');

  if (btnFiltrar) {
    btnFiltrar.addEventListener('click', () => {
      leerFiltrosBusquedasDesdeForm();
      pagState.busquedas.page = 1;
      cargarTablaDashboardDirectorio('busquedas');
      const root = document.querySelector('[data-admin-filters]');
      if (root && root._adminFiltersInstance) {
        root._adminFiltersInstance.refreshBadge();
      }
    });
  }

  if (btnLimpiar) {
    btnLimpiar.addEventListener('click', () => {
      limpiarFiltrosBusquedas();
      cargarTablaDashboardDirectorio('busquedas');
    });
  }
}

async function cargarDashboardDirectorio() {
  const msg = document.getElementById('admin-message');
  try {
    await cargarKpisDashboardDirectorio();
    await cargarTabDashboardDirectorio(ddTabActual);
  } catch (err) {
    console.error(err);
    if (msg) {
      msg.textContent = err.message;
      msg.className = 'admin-message error';
      msg.style.display = 'block';
    }
  }
}

const TAB_TABLAS = {
  visitantes: ['web_visitantes'],
  usuarios: ['web_usuarios'],
  afiliados: ['visitas_afiliados'],
  app: ['pwa_plataformas', 'pwa_ultimas'],
  busquedas: ['busquedas'],
  eventos: [],
};

let ddTabActual = 'visitantes';
const ddTabsCargados = {};

async function cargarTabDashboardDirectorio(tab) {
  if (tab === 'app') {
    await cargarPwaStatsDashboardDirectorio();
  }
  const tablas = TAB_TABLAS[tab] || [];
  if (!tablas.length) {
    ddTabsCargados[tab] = true;
    return;
  }
  await Promise.all(tablas.map((key) => cargarTablaDashboardDirectorio(key)));
  ddTabsCargados[tab] = true;
}

function setDdTab(tab) {
  const name = TAB_TABLAS[tab] ? tab : 'visitantes';
  ddTabActual = name;

  document.querySelectorAll('.dd-tab').forEach((btn) => {
    const active = btn.getAttribute('data-tab') === name;
    btn.classList.toggle('active', active);
    btn.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  document.querySelectorAll('.dd-tab-panel').forEach((panel) => {
    const match = panel.getAttribute('data-tab-panel') === name;
    panel.classList.toggle('active', match);
  });

  if (!ddTabsCargados[name]) {
    cargarTabDashboardDirectorio(name).catch((err) => console.error(err));
  }
}

function bindDdTabs() {
  document.querySelectorAll('.dd-tab').forEach((btn) => {
    btn.addEventListener('click', () => {
      setDdTab(btn.getAttribute('data-tab') || 'visitantes');
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  bindDdTabs();
  bindFiltrosBusquedas();
  cargarDashboardDirectorio();
});

})();
