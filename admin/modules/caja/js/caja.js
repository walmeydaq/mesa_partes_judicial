(function () {
'use strict';

const API_CAJA = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/caja_model.php')
  : 'models/caja_model.php';

/** Rutas amigables del módulo (/admin/caja/...) */
function cajaPageUrl(page, query) {
  const base = '/admin/caja';
  const slug = String(page || '').replace(/\.php$/i, '').replace(/^\//, '');
  const qs = query ? (String(query).startsWith('?') ? String(query) : '?' + String(query)) : '';
  if (!slug || slug === 'caja') return base + qs;
  return base + '/' + slug + qs;
}

function esc(s) {
  if (typeof escapeHtml === 'function') return escapeHtml(s);
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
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

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let cajaPage = 1;
let cajaPerPage = 15;
let ordenActual = { col: 'fecha_apertura', dir: 'DESC' };
let dataMaestra = { metodos: [], motivos: [] };
let hayCajaAbierta = false;
let idCajaAbierta = null;
let moduleFilters = null;

function aplicarEstadoCajaAbierta(res) {
    if (!res || typeof res !== 'object') return;
    if (typeof res.mi_caja_abierta === 'boolean') {
        hayCajaAbierta = res.mi_caja_abierta;
        idCajaAbierta = res.id_caja_abierta ? parseInt(res.id_caja_abierta, 10) : null;
        actualizarBtnApertura();
    }
    if (!hayCajaAbierta && res.saldo_inicial_sugerido != null) {
        const inputSaldo = document.getElementById('apertura-saldo-inicial');
        if (inputSaldo) {
            inputSaldo.value = Number(res.saldo_inicial_sugerido).toFixed(2);
        }
    }
}

function actualizarBtnApertura() {
    const btn = document.getElementById('btn-aperturar-caja');
    if (!btn) return;
    btn.disabled = hayCajaAbierta;
    btn.title = hayCajaAbierta
        ? 'Ya tiene una caja abierta. Ciérrela antes de abrir otra.'
        : 'Aperturar caja';
    btn.style.opacity = hayCajaAbierta ? '0.55' : '';
    btn.style.cursor = hayCajaAbierta ? 'not-allowed' : '';
}

async function verificarCajaAbierta() {
    try {
        const res = await fetch(`${API_CAJA}?action=check_caja_abierta`).then((r) => r.json());
        if (res.ok) {
            aplicarEstadoCajaAbierta(res);
        }
    } catch (e) {
        console.error('Error al verificar caja abierta:', e);
    }
}

function closeModalCaja(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function openModalCaja(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}

document.addEventListener('DOMContentLoaded', async () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    await actualizarMaestros();
    cargarCajas();

    document.getElementById('btn-filtrar-caja')?.addEventListener('click', () => {
        cajaPage = 1;
        cargarCajas();
        moduleFilters?.refreshBadge();
    });

    document.getElementById('btn-limpiar-caja')?.addEventListener('click', () => {
        const estado = document.getElementById('f-estado');
        const desde = document.getElementById('f-desde');
        const hasta = document.getElementById('f-hasta');
        if (estado) estado.value = 'aperturado';
        if (desde) desde.value = '';
        if (hasta) hasta.value = '';
        cajaPage = 1;
        cargarCajas();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-cajas th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) {
                ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenActual.col = col;
                ordenActual.dir = 'ASC';
            }
            cajaPage = 1;
            cargarCajas();
        });
    });

    document.getElementById('btn-aperturar-caja')?.addEventListener('click', () => {
        abrirModalApertura();
    });

    document.getElementById('btn-cancelar-apertura')?.addEventListener('click', () => {
        cerrarAperturaCaja();
    });

    document.getElementById('btn-cancelar-movimiento')?.addEventListener('click', () => {
        cerrarMovimiento();
    });

    const togglePanelMotivos = (mostrar) => {
        const panel = document.getElementById('panel-motivos-list');
        if (!panel) return;
        if (mostrar) {
            const apertura = document.getElementById('panel-apertura-caja');
            if (apertura) apertura.style.display = 'none';
            const movimiento = document.getElementById('panel-movimiento');
            if (movimiento) movimiento.style.display = 'none';
            panel.style.display = 'block';
            setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
        } else {
            panel.style.display = 'none';
            const gestion = document.getElementById('panel-motivo-gestion');
            if (gestion) gestion.style.display = 'none';
            document.querySelector('.admin-content .admin-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };
    document.getElementById('btn-configurar-motivos')?.addEventListener('click', () => {
        const panel = document.getElementById('panel-motivos-list');
        const abierto = panel && panel.style.display !== 'none';
        togglePanelMotivos(!abierto);
    });
    document.getElementById('btn-cerrar-motivos')?.addEventListener('click', () => togglePanelMotivos(false));

    document.getElementById('mov_tipo_flujo')?.addEventListener('change', cargarMotivosPorTipo);

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModalCaja(btn.getAttribute('data-modal-close'));
        });
    });

    document.querySelectorAll('[data-print-format]').forEach((btn) => {
        btn.addEventListener('click', () => {
            ejecutarImpresionCaja(btn.getAttribute('data-print-format'));
        });
    });

    document.getElementById('lista-cajas-body')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-caja-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-caja-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'movimiento') {
            registrarMov(id);
        } else if (action === 'cerrar') {
            await cerrarCaja(id);
        } else if (action === 'imprimir') {
            openPrintModalCaja(id);
        }
    });

    const fApertura = document.getElementById('form-apertura');
    if (fApertura) {
        fApertura.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const resp = await fetch(`${API_CAJA}?action=aperturar`, { method: 'POST', body: fd });
                const res = await resp.json();
                if (res.ok) {
                    alert(res.msg);
                    cerrarAperturaCaja();
                    e.target.reset();
                    cargarCajas();
                } else {
                    alert(res.msg);
                }
            } catch (error) {
                console.error(error);
                alert('Error de conexión.');
            }
        });
    }

    const fMov = document.getElementById('form-movimiento');
    if (fMov) {
        fMov.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const resp = await fetch(`${API_CAJA}?action=add_movimiento`, { method: 'POST', body: fd });
                const res = await resp.json();
                if (res.ok) {
                    alert(res.msg);
                    cerrarMovimiento();
                    e.target.reset();
                    cargarCajas();
                } else {
                    alert(res.msg);
                }
            } catch (error) {
                console.error(error);
                alert('Error de conexión.');
            }
        });
    }
});

const actualizarMaestros = async () => {
    try {
        const res = await fetch(`${API_CAJA}?action=get_maestros`).then((r) => r.json());
        if (res.ok) {
            dataMaestra = res;
            llenarSelect('mov_metodo', dataMaestra.metodos, 'id_metodo_pago', 'nombre');
            aplicarEstadoCajaAbierta(res);
        }
    } catch (e) {
        console.error('Error maestros:', e);
    }
};

const llenarSelect = (id, data, valKey, textKey) => {
    const s = document.getElementById(id);
    if (s) {
        s.innerHTML = data.map((i) => `<option value="${escapeHtml(i[valKey])}">${escapeHtml(i[textKey])}</option>`).join('');
    }
};

const cargarMotivosPorTipo = () => {
    const tipoSelect = document.getElementById('mov_tipo_flujo')?.value;
    const filtered = dataMaestra.motivos.filter((m) => m.tipo === tipoSelect);
    const sel = document.getElementById('mov_id_tipo');
    if (sel) {
        sel.innerHTML = filtered
            .map((i) => `<option value="${escapeHtml(i.id_movimiento_tipo)}">${escapeHtml(i.nombre)}</option>`)
            .join('');
    }
};

function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-cajas th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

function paintCajaPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: data.page ?? data.current ?? cajaPage,
        totalPages: data.total_pages ?? data.pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? data.limit ?? cajaPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            cajaPage = p;
            cargarCajas();
        },
        onPerPageChange: (n) => {
            cajaPerPage = n;
            cajaPage = 1;
            cargarCajas();
        },
    });
}

const cargarCajas = async () => {
    const desde = document.getElementById('f-desde')?.value || '';
    const hasta = document.getElementById('f-hasta')?.value || '';
    const estado = document.getElementById('f-estado')?.value ?? 'aperturado';
    const tbody = document.getElementById('lista-cajas-body');
    const pagBox = document.getElementById('pagination-container');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    try {
        const params = new URLSearchParams({
            action: 'list_cajas',
            desde,
            hasta,
            estado,
            sort: ordenActual.col,
            dir: ordenActual.dir,
            page: String(cajaPage),
            per_page: String(cajaPerPage),
        });
        const res = await fetch(`${API_CAJA}?${params.toString()}`).then((r) => r.json());
        tbody.innerHTML = '';
        hayCajaAbierta = false;
        idCajaAbierta = null;

        if (res.ok) {
            cajaPerPage = res.per_page ?? res.limit ?? cajaPerPage;
            actualizarIconosOrden();
            aplicarEstadoCajaAbierta(res);
        }

        if (res.ok && res.data && res.data.length > 0) {
            res.data.forEach((c) => {
                const ing = parseFloat(c.t_ingresos || 0);
                const egr = parseFloat(c.t_egresos || 0);
                const saldoActual = parseFloat(c.saldo_inicial) + ing - egr;
                const accionesAbiertas =
                    c.estado === 'aperturado'
                        ? `
                                <button type="button" class="btn small primary" data-caja-action="movimiento" data-id="${c.id_caja}" title="Movimiento"><i class="fas fa-plus"></i></button>
                                <button type="button" class="btn small secondary" data-caja-action="cerrar" data-id="${c.id_caja}" title="Cerrar"><i class="fas fa-lock"></i></button>
                            `
                        : '';

                tbody.innerHTML += `
                    <tr>
                        <td><strong>#${escapeHtml(String(c.id_caja))}</strong></td>
                        <td>${escapeHtml(c.fecha_apertura)}</td>
                        <td>${escapeHtml(c.usuario_nombre)}</td>
                        <td>S/ ${parseFloat(c.saldo_inicial).toFixed(2)}</td>
                        <td style="color: #10b981; font-weight: bold;">+ ${ing.toFixed(2)}</td>
                        <td style="color: #ef4444; font-weight: bold;">- ${egr.toFixed(2)}</td>
                        <td><strong>S/ ${saldoActual.toFixed(2)}</strong></td>
                        <td><span class="badge-status ${c.estado === 'aperturado' ? 'bg-success' : 'bg-pend'}">${escapeHtml(String(c.estado).toUpperCase())}</span></td>
                        <td style="text-align:right;">
                            <div style="display:flex; gap:5px; justify-content:flex-end;">
                                <a href="${cajaPageUrl('caja_movimientos', 'id_caja=' + encodeURIComponent(c.id_caja))}" class="btn small secondary" title="Movimientos / Editar" style="text-decoration:none;"><i class="fas fa-edit"></i></a>
                                ${accionesAbiertas}
                                <button type="button" class="btn small" style="background:#6c757d; color:white;" data-caja-action="imprimir" data-id="${c.id_caja}" title="Imprimir Reporte"><i class="fas fa-print"></i></button>
                            </div>
                        </td>
                    </tr>`;
            });
            paintCajaPagination(res);
        } else {
            tbody.innerHTML = adminEmptyRow(9, 'fas fa-receipt', 'No se encontraron cajas con estos filtros.');
            if (res.ok) {
                paintCajaPagination(res);
            }
        }
    } catch (e) {
        console.error(e);
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-wifi', 'Error de conexión.');
    }
};

window._cargarCajas = cargarCajas;

function registrarMov(id) {
    document.getElementById('mov_id_caja').value = id;
    cargarMotivosPorTipo();
    const apertura = document.getElementById('panel-apertura-caja');
    if (apertura) apertura.style.display = 'none';
    const panel = document.getElementById('panel-movimiento');
    if (panel) {
        panel.style.display = 'block';
        setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    }
}

function cerrarMovimiento() {
    const panel = document.getElementById('panel-movimiento');
    if (panel) panel.style.display = 'none';
    document.querySelector('.admin-content .admin-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function cerrarCaja(id) {
    if (!confirm('¿Seguro que desea cerrar esta caja?')) return;
    const fd = new FormData();
    fd.append('id_caja', String(id));
    try {
        const res = await fetch(`${API_CAJA}?action=cerrar_caja`, { method: 'POST', body: fd }).then((r) => r.json());
        if (res.ok) {
            alert(res.msg);
            cargarCajas();
        } else {
            alert(res.msg);
        }
    } catch (e) {
        console.error(e);
        alert('Error de conexión.');
    }
}

async function abrirModalApertura() {
    try {
        const res = await fetch(`${API_CAJA}?action=check_caja_abierta`).then((r) => r.json());
        if (res.ok) {
            aplicarEstadoCajaAbierta(res);
        }
    } catch (e) {
        console.error('Error al verificar caja abierta:', e);
    }
    if (hayCajaAbierta) {
        const detalle = idCajaAbierta ? ` (Caja #${idCajaAbierta})` : '';
        alert(`Ya existe una caja abierta para su usuario${detalle}. Debe cerrarla para aperturar una nueva.`);
        return;
    }
    const movimiento = document.getElementById('panel-movimiento');
    if (movimiento) movimiento.style.display = 'none';
    const panel = document.getElementById('panel-apertura-caja');
    if (panel) {
        panel.style.display = 'block';
        setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    }
}

function cerrarAperturaCaja() {
    const panel = document.getElementById('panel-apertura-caja');
    if (panel) panel.style.display = 'none';
    document.querySelector('.admin-content .admin-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function openPrintModalCaja(id) {
    document.getElementById('print_id_caja').value = id;
    openModalCaja('modal-impresion-caja');
}

function ejecutarImpresionCaja(formato) {
    const id = document.getElementById('print_id_caja')?.value;
    if (!id) return;
    const url = '/admin/caja/imprimir/imprimir_caja?id='
      + encodeURIComponent(id)
      + '&formato=' + encodeURIComponent(String(formato || 'a4'));
    window.open(url, '_blank');
    closeModalCaja('modal-impresion-caja');
}
})();
