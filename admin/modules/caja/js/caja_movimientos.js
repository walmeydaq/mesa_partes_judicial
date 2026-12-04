(function () {
'use strict';

const API = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/caja_movimientos_model.php')
  : 'models/caja_movimientos_model.php';

function esc(s) {
  if (typeof escapeHtml === 'function') return escapeHtml(s);
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}
const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

let ingresosPage = 1;
let ingresosPerPage = 15;
let egresosPage = 1;
let egresosPerPage = 15;
let movFiltros = { q: '' };
let ordenIngresos = { col: 'fecha_operacion', dir: 'DESC' };
let ordenEgresos = { col: 'fecha_operacion', dir: 'DESC' };
let moduleFilters = null;

const fmtMoney = (n) => 'S/ ' + parseFloat(n || 0).toFixed(2);

const fechaCorta = (fechaOp, fechaReg) => {
    const s = fechaOp || fechaReg || '';
    return s ? String(s).slice(0, 10) : '—';
};

const colDocumento = (row) => {
    if (row.doc_url && row.doc_etiqueta) {
        return `<a href="${esc(row.doc_url)}" target="_blank" rel="noopener">${esc(row.doc_etiqueta)}</a>`;
    }
    if (row.doc_etiqueta) {
        return esc(row.doc_etiqueta);
    }
    const ref = row.doc_referencia ? esc(String(row.doc_referencia)) : '—';
    const orig = row.origen ? `<span class="muted">${esc(row.origen)}</span>` : '';
    return ref + (orig ? ' ' + orig : '');
};

function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-ingresos th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenIngresos.col) {
            th.classList.add(ordenIngresos.dir.toLowerCase());
        }
    });
    document.querySelectorAll('#tabla-egresos th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenEgresos.col) {
            th.classList.add(ordenEgresos.dir.toLowerCase());
        }
    });
}

function leerFiltros() {
    return { q: (document.getElementById('mov-f-q') || {}).value || '' };
}

function paintIngresosPagination(data) {
    const container = document.getElementById('pagination-container-ingresos');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page_ingresos ?? ingresosPage,
        totalPages: data.total_pages_ingresos ?? 1,
        totalItems: data.total_items_ingresos ?? 0,
        perPage: data.per_page_ingresos ?? ingresosPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => { ingresosPage = p; cargar(); },
        onPerPageChange: (n) => { ingresosPerPage = n; ingresosPage = 1; cargar(); },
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



function paintEgresosPagination(data) {
    const container = document.getElementById('pagination-container-egresos');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
        currentPage: data.page_egresos ?? egresosPage,
        totalPages: data.total_pages_egresos ?? 1,
        totalItems: data.total_items_egresos ?? 0,
        perPage: data.per_page_egresos ?? egresosPerPage,
        allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
        onPageChange: (p) => { egresosPage = p; cargar(); },
        onPerPageChange: (n) => { egresosPerPage = n; egresosPage = 1; cargar(); },
    });
}

const renderRows = (tbody, rows, idCaja, puedeExtornar) => {
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(6, 'fas fa-receipt', 'Sin movimientos.');
        return;
    }
    rows.forEach((row) => {
        const motivo = row.motivo ? `<div class="muted" style="font-size:.85em;">${esc(row.motivo)}</div>` : '';
        const btnExt =
            puedeExtornar
                ? `<button type="button" class="btn small secondary" data-extornar="${row.id_movimiento}" title="Extornar" aria-label="Extornar"><i class="fas fa-undo" aria-hidden="true"></i></button>`
                : '—';
        tbody.innerHTML += `
            <tr>
                <td>${fechaCorta(row.fecha_operacion, row.fecha_registro)}</td>
                <td>${esc(row.categoria || '')}${motivo}</td>
                <td>${esc(row.metodo || '')}</td>
                <td><strong>${fmtMoney(row.monto)}</strong></td>
                <td>${colDocumento(row)}</td>
                <td style="text-align:right">${btnExt}</td>
            </tr>`;
    });

    tbody.querySelectorAll('[data-extornar]').forEach((btn) => {
        btn.addEventListener('click', () => extornar(parseInt(btn.getAttribute('data-extornar'), 10), idCaja));
    });
};

const extornar = async (idMovimiento, idCaja) => {
    if (!confirm('¿Extornar este movimiento? Dejará de afectar la caja y, si aplica, se revertirá el saldo del documento de origen.')) {
        return;
    }
    const fd = new FormData();
    fd.append('id_movimiento', String(idMovimiento));
    fd.append('id_caja', String(idCaja));
    try {
        const res = await fetch(`${API}?action=extornar_movimiento`, { method: 'POST', body: fd }).then((r) => r.json());
        if (res.ok) {
            alert(res.msg);
            cargar();
        } else {
            alert(res.msg || 'Error');
        }
    } catch (e) {
        console.error(e);
        alert('Error de red.');
    }
};

const cargar = async () => {
    const meta = document.getElementById('mov-page-meta');
    const idCaja = meta ? parseInt(meta.getAttribute('data-id-caja'), 10) : 0;
    if (!idCaja) return;

    const pagIng = document.getElementById('pagination-container-ingresos');
    const pagEgr = document.getElementById('pagination-container-egresos');
    if (pagIng) pagIng.innerHTML = '';
    if (pagEgr) pagEgr.innerHTML = '';

    const params = new URLSearchParams({
        action: 'list_movimientos',
        id_caja: String(idCaja),
        page_ingresos: String(ingresosPage),
        per_page_ingresos: String(ingresosPerPage),
        page_egresos: String(egresosPage),
        per_page_egresos: String(egresosPerPage),
        sort_ingresos: ordenIngresos.col,
        dir_ingresos: ordenIngresos.dir,
        sort_egresos: ordenEgresos.col,
        dir_egresos: ordenEgresos.dir,
    });
    if (movFiltros.q.trim()) params.set('q', movFiltros.q.trim());

    const res = await fetch(`${API}?${params}`).then((r) => r.json());
    const sum = document.getElementById('caja-resumen');
    const alertaCerrada = document.getElementById('alerta-caja-cerrada');
    const ti = document.getElementById('tbody-ingresos');
    const te = document.getElementById('tbody-egresos');
    const si = document.getElementById('subtotal-ingresos');
    const se = document.getElementById('subtotal-egresos');

    if (!res.ok) {
        if (sum) sum.textContent = res.msg || 'Error al cargar';
        return;
    }

    const c = res.caja;
    const nom = [c.usuario_nombre, c.usuario_apellidos].filter(Boolean).join(' ');
    const puedeExtornar = c.estado === 'aperturado';
    if (sum) {
        sum.textContent = `Caja #${c.id_caja} · ${nom} · Apertura: ${c.fecha_apertura} · Estado: ${String(c.estado).toUpperCase()}`;
    }
    if (alertaCerrada) {
        alertaCerrada.style.display = c.estado === 'cerrado' ? 'block' : 'none';
    }

    ingresosPage = res.page_ingresos ?? ingresosPage;
    ingresosPerPage = res.per_page_ingresos ?? ingresosPerPage;
    egresosPage = res.page_egresos ?? egresosPage;
    egresosPerPage = res.per_page_egresos ?? egresosPerPage;

    actualizarIconosOrden();
    renderRows(ti, res.ingresos || [], idCaja, puedeExtornar);
    renderRows(te, res.egresos || [], idCaja, puedeExtornar);
    if (si) si.textContent = fmtMoney(res.subtotal_ingresos);
    if (se) se.textContent = fmtMoney(res.subtotal_egresos);

    paintIngresosPagination(res);
    paintEgresosPagination(res);
};

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    movFiltros = leerFiltros();
    cargar();

    document.getElementById('mov-btn-filtrar')?.addEventListener('click', () => {
        movFiltros = leerFiltros();
        ingresosPage = 1;
        egresosPage = 1;
        cargar();
        moduleFilters?.refreshBadge();
    });
    document.getElementById('mov-btn-limpiar')?.addEventListener('click', () => {
        const q = document.getElementById('mov-f-q');
        if (q) q.value = '';
        movFiltros = leerFiltros();
        ingresosPage = 1;
        egresosPage = 1;
        cargar();
        moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-ingresos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenIngresos.col === col) {
                ordenIngresos.dir = ordenIngresos.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenIngresos.col = col;
                ordenIngresos.dir = 'ASC';
            }
            ingresosPage = 1;
            cargar();
        });
    });
    document.querySelectorAll('#tabla-egresos th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenEgresos.col === col) {
                ordenEgresos.dir = ordenEgresos.dir === 'ASC' ? 'DESC' : 'ASC';
            } else {
                ordenEgresos.col = col;
                ordenEgresos.dir = 'ASC';
            }
            egresosPage = 1;
            cargar();
        });
    });
});
})();
