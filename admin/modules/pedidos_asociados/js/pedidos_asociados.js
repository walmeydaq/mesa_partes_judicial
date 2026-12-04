(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

  const API = 'models/pedidos_asociados_model.php';
  const POLL_MS = 5000;
  const FORCE_RENDER_MS = 30000;
  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  const TABS_ALERTA_TIEMPO = ['por_aceptar', 'en_preparacion', 'por_recoger'];
  let alertasEstado = {
    pendiente: 3,
    aceptado: 5,
    por_recoger: 5,
  };
  let alertaEstadoDefault = 3;
  let estadoActivo = 'por_aceptar';
  let paginaActual = 1;
  const paginasPorTab = {};
  const perPagePorTab = {};
  let pedAsocPerPage = 15;
  let lastSerialized = '';
  let lastRenderAt = 0;
  let pollTimer = null;
  let filtros = { q: '', sort: 'fecha_pedido', dir: 'ASC' };
  let moduleFilters = null;

  const ESTADO_ASOC = {
    pendiente: 'Por aceptar',
    aceptado: 'En preparación',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido',
    cancelado: 'Cancelado',
  };

  const ESTADO_PEDIDO = {
    pendiente: 'Pendiente',
    pendiente_pago: 'Pendiente pago',
    pagado: 'Pagado',
    confirmado: 'Confirmado',
    aceptado_asociado: 'Aceptado por tienda',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido',
    en_camino: 'En camino',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
  };

  const TAB_ATRASO_ALERT = [
    { tab: 'tab-por_aceptar', key: 'por_aceptar' },
    { tab: 'tab-en_preparacion', key: 'en_preparacion' },
    { tab: 'tab-por_recoger', key: 'por_recoger' },
  ];

  const $ = (id) => document.getElementById(id);

  function getPaginaTab(tab) {
    return paginasPorTab[tab] ?? 1;
  }

  function getPerPageTab(tab) {
    if (tab === 'descansos') {
      return perPagePorTab[tab] ?? 50;
    }
    return perPagePorTab[tab] ?? pedAsocPerPage;
  }

  function paintPedAsocPagination(data) {
    const container = $('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    const tab = estadoActivo;
    AdminPagination.render(container, {
      currentPage: data.page ?? getPaginaTab(tab),
      totalPages: data.total_pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? getPerPageTab(tab),
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: (p) => {
        paginasPorTab[tab] = p;
        paginaActual = p;
        cargar(p);
      },
      onPerPageChange: (n) => {
        perPagePorTab[tab] = n;
        if (tab !== 'descansos') pedAsocPerPage = n;
        paginasPorTab[tab] = 1;
        paginaActual = 1;
        cargar(1);
      },
    });
  }

  function showMsg(msg, ok = true) {
    const el = $('ped-message');
    if (!el) return;
    el.textContent = msg;
    el.style.display = 'block';
    el.style.background = ok ? '#dcfce7' : '#fee2e2';
    el.style.color = ok ? '#166534' : '#991b1b';
    el.style.padding = '10px 14px';
    el.style.borderRadius = '6px';
    el.style.margin = '0 0 12px';
    setTimeout(() => { el.style.display = 'none'; }, 3500);
  }

  
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message == null ? '' : message)) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message == null ? '' : message)) + '</div>';
}



  function fmtMoney(n) {
    return Number(n || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function renderStarsReadonly(puntuacion) {
    const n = Math.max(0, Math.min(5, Number(puntuacion) || 0));
    let html = '<span class="ped-stars" aria-hidden="true">';
    for (let i = 1; i <= 5; i++) {
      html += '<i class="fas fa-star ped-star' + (i <= n ? ' is-on' : '') + '"></i>';
    }
    return html + '</span>';
  }

  function renderCalificacionesPedido(r) {
    if (estadoActivo !== 'entregado_hoy' && String(r.estado_pedido || '') !== 'entregado') return '';
    const ptsAsoc = r.valoracion_asociado;
    const ptsRep = r.valoracion_repartidor;
    const lineaTienda = ptsAsoc != null
      ? '<div class="ped-calif"><span class="ped-calif-label">Calificación de tu tienda:</span> '
        + renderStarsReadonly(ptsAsoc) + ' <b>' + Number(ptsAsoc).toFixed(1) + '</b></div>'
      : '<div class="ped-calif ped-calif--none"><span class="ped-calif-label">Calificación de tu tienda:</span> Sin calificar</div>';
    const lineaRep = ptsRep != null
      ? '<div class="ped-calif ped-calif--sec"><span class="ped-calif-label">Calificación al repartidor:</span> '
        + renderStarsReadonly(ptsRep) + ' <b>' + Number(ptsRep).toFixed(1) + '</b></div>'
      : '<div class="ped-calif ped-calif--sec ped-calif--none"><span class="ped-calif-label">Calificación al repartidor:</span> Sin calificar</div>';
    return lineaTienda + lineaRep;
  }

  function formatDuracionSegundos(diffSec, prefijo) {
    const diff = Math.max(0, Number(diffSec) || 0);
    const p = prefijo || 'hace ';
    if (diff < 60) return p + Math.floor(diff) + ' s';
    if (diff < 3600) return p + Math.floor(diff / 60) + ' min';
    if (diff < 86400) return p + Math.floor(diff / 3600) + ' h';
    return p + Math.floor(diff / 86400) + ' d';
  }

  function formatEntregadoEnSegundos(diffSec) {
    return formatDuracionSegundos(diffSec, 'Entregado en ');
  }

  function tiempoHastaEntrega(fechaPedido, fechaEntrega) {
    if (!fechaPedido || !fechaEntrega) return '—';
    const t0 = new Date(String(fechaPedido).replace(' ', 'T')).getTime();
    const t1 = new Date(String(fechaEntrega).replace(' ', 'T')).getTime();
    if (Number.isNaN(t0) || Number.isNaN(t1)) return '—';
    return formatEntregadoEnSegundos((t1 - t0) / 1000);
  }

  function esPedidoEntregado(r) {
    return String(r.estado_pedido || '') === 'entregado';
  }

  function renderTiempoPedidoCard(r) {
    if (esPedidoEntregado(r)) {
      const fechaEntrega = r.fecha_entrega || r.fecha_actualizacion || r.fecha_estado_asoc;
      const texto = tiempoHastaEntrega(r.fecha_pedido, fechaEntrega);
      return `<div class="time time--entregado" title="Tiempo desde el pedido hasta la entrega">${esc(texto)}</div>`;
    }
    return `<div class="time">${esc(timeAgo(r.fecha_pedido))}</div>`;
  }

  function timeAgo(iso) {
    if (!iso) return '';
    const t = new Date(iso.replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return '';
    return formatDuracionSegundos((Date.now() - t) / 1000);
  }

  function estadoAsocLabel(est) {
    return ESTADO_ASOC[est] || String(est || '—').replace(/_/g, ' ');
  }

  function estadoPedidoLabel(est) {
    return ESTADO_PEDIDO[String(est || '')] || String(est || '—').replace(/_/g, ' ');
  }

  function renderBadgeAsocInline(r) {
    if (estadoActivo === 'entregado_hoy') return '';
    const estadoAsoc = String(r.estado_asoc || '');
    return `<span class="estado-badge s-${esc(estadoAsoc)}" title="Estado de tu tienda">${esc(estadoAsocLabel(estadoAsoc))}</span>`;
  }

  function renderEstadosEntregadoHoy(r) {
    if (estadoActivo !== 'entregado_hoy') return '';
    const estadoAsoc = String(r.estado_asoc || '');
    const estadoPed = String(r.estado_pedido || '');
    const badgeAsoc = `<span class="estado-badge s-${esc(estadoAsoc)}" title="Estado de tu tienda">${esc(estadoAsocLabel(estadoAsoc))}</span>`;
    const badgePed = `<span class="estado-badge s-${esc(estadoPed)} estado-badge--pedido" title="Estado del pedido">${esc(estadoPedidoLabel(estadoPed))}</span>`;
    return `<div class="ped-estados-line" aria-label="Estados del pedido">
      <span class="ped-estado-item"><span class="ped-estado-lbl">Tienda</span>${badgeAsoc}</span>
      <span class="ped-estado-item"><span class="ped-estado-lbl">Pedido</span>${badgePed}</span>
    </div>`;
  }

  function minutosAlertaEstado(estado) {
    const e = String(estado || '');
    const n = Number(alertasEstado[e]);
    if (Number.isFinite(n) && n > 0) return n;
    return alertaEstadoDefault > 0 ? alertaEstadoDefault : 3;
  }

  function aplicarAlertasEstadoConfig(j) {
    if (j && j.alertas_estado && typeof j.alertas_estado === 'object') {
      alertasEstado = Object.assign({}, j.alertas_estado);
    }
    const def = Number(j?.alerta_estado_default);
    if (Number.isFinite(def) && def > 0) alertaEstadoDefault = def;
  }

  function fechaEstadoRef(r) {
    return r.fecha_estado_asoc || r.fecha_registro || r.fecha_pedido;
  }

  function msEnEstado(r) {
    const ref = fechaEstadoRef(r);
    if (!ref) return 0;
    const t = new Date(String(ref).replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return 0;
    return Math.max(0, Date.now() - t);
  }

  function msUmbralEstado(r) {
    return minutosAlertaEstado(r.estado_asoc) * 60 * 1000;
  }

  function estadoAtrasado(r) {
    return msEnEstado(r) > msUmbralEstado(r);
  }

  function tiempoEnEstadoActual(r) {
    if (!TABS_ALERTA_TIEMPO.includes(estadoActivo)) return '';
    const ref = fechaEstadoRef(r);
    if (!ref) return '';
    const label = estadoAsocLabel(r.estado_asoc);
    const atrasado = estadoAtrasado(r);
    const minAlerta = minutosAlertaEstado(r.estado_asoc);
    const cls = atrasado ? 'ped-meta ped-meta--tiempo ped-meta--atrasado' : 'ped-meta ped-meta--tiempo';
    const icon = atrasado ? 'fa-exclamation-circle' : 'fa-hourglass-half';
    return `<div class="${cls}"><i class="fas ${icon}"></i> En <b>${esc(label)}</b>: ${esc(timeAgo(ref))}${atrasado ? ' · <span>+' + minAlerta + ' min</span>' : ''}</div>`;
  }

  function actualizarAlertasAtrasados(conteos, pedidos) {
    const atras = conteos?.atrasados || {};
    const tabCounts = {};
    let total = 0;
    TAB_ATRASO_ALERT.forEach((cfg) => {
      let n = Number(atras[cfg.key] || 0);
      if (cfg.key === estadoActivo && Array.isArray(pedidos)) {
        n = Math.max(n, pedidos.filter(estadoAtrasado).length);
      }
      tabCounts[cfg.key] = n;
      total += n;
    });
    if (window.AdminPedidoAlert && typeof AdminPedidoAlert.setExtraAlerts === 'function') {
      AdminPedidoAlert.setExtraAlerts({
        titleCount: total,
        titleSuffix: 'atrasados',
        tabs: TAB_ATRASO_ALERT.map((cfg) => ({
          tab: cfg.tab,
          cls: 'ped-tab-pulse-atrasado',
          active: tabCounts[cfg.key] > 0,
        })),
      });
    }
  }

  function esTabPreparacion() {
    return estadoActivo === 'en_preparacion';
  }

  function esTabPorRecoger() {
    return estadoActivo === 'por_recoger';
  }

  function cantidadAtenderLinea(d) {
    const cantSolicitada = Number(d.cantidad) || 0;
    const cantPend = Number(d.cantidad_dev_pendiente) || 0;
    if (typeof d.cantidad_atender === 'number') {
      return Math.max(0, d.cantidad_atender);
    }
    return Math.max(0, cantSolicitada - cantPend);
  }

  function subtotalAtenderLinea(d) {
    const cant = cantidadAtenderLinea(d);
    return Number(d.precio_unitario || 0) * cant;
  }

  /** Importe visible del pedido: solo productos del asociado (sin envío ni recargo). */
  function totalImporteProductos(r) {
    const enRecogerTab = estadoActivo === 'por_recoger';
    const detalles = enRecogerTab
      ? (r.detalles || []).filter((d) => cantidadAtenderLinea(d) > 0)
      : (r.detalles || []);
    if (detalles.length) {
      return detalles.reduce((sum, d) => {
        const cant = enRecogerTab ? cantidadAtenderLinea(d) : (Number(d.cantidad) || 0);
        return sum + Number(d.precio_unitario || 0) * cant;
      }, 0);
    }
    return Number(r.subtotal || 0);
  }

  function renderLineaAtender(d, r) {
    const cantSolicitada = Number(d.cantidad) || 0;
    const cantPend = Number(d.cantidad_dev_pendiente) || 0;
    const cantMax = Math.max(0, cantSolicitada - cantPend);
    const estadoAsocLinea = String(r.estado_asoc || '');
    const enPrep = estadoActivo === 'en_preparacion' && estadoAsocLinea === 'aceptado' && d.id_pedido_det;

    if (!enPrep || cantMax <= 0) {
      const val = cantMax > 0 ? cantMax : cantSolicitada;
      return `<span class="ped-cant-atender-num">${val}</span>`;
    }

    const idInput = 'ca-' + d.id_pedido_det + '-' + r.id_pedido_asociado;
    return `<input type="number" id="${idInput}" class="ped-cant-atender-input ped-cant-atender" data-det="${d.id_pedido_det}" data-max="${cantMax}" data-solicitada="${cantSolicitada}" min="0" max="${cantMax}" value="${cantMax}" title="Unidades que sí puedes atender (máx. ${cantMax})" aria-label="Cantidad a atender">`;
  }

  function recogerLineasAtender(card) {
    const out = { lineas: [], totalAtender: 0, totalDevolver: 0, error: null };
    if (!card) {
      out.error = 'Pedido no encontrado.';
      return out;
    }
    const rows = card.querySelectorAll('.ped-items tbody tr[data-det]');
    if (!rows.length) {
      out.error = 'No hay líneas de producto en este pedido.';
      return out;
    }
    rows.forEach((tr) => {
      if (out.error) return;
      const idDet = parseInt(tr.getAttribute('data-det') || '0', 10);
      const max = parseInt(tr.getAttribute('data-max') || '0', 10);
      if (idDet <= 0) return;
      const input = tr.querySelector('.ped-cant-atender');
      let cantAtender;
      if (input) {
        cantAtender = parseInt(String(input.value !== '' ? input.value : max), 10);
      } else {
        const span = tr.querySelector('.ped-cant-atender-num');
        cantAtender = parseInt(String(span ? span.textContent.trim() : max), 10);
      }
      if (!Number.isFinite(cantAtender) || cantAtender < 0) {
        out.error = 'Indica una cantidad a atender válida (0 o más).';
        return;
      }
      if (cantAtender > max) {
        out.error = 'La cantidad a atender no puede superar ' + max + ' en una línea.';
        return;
      }
      out.lineas.push({ id_pedido_det: idDet, cantidad_atender: cantAtender });
      out.totalAtender += cantAtender;
      out.totalDevolver += Math.max(0, max - cantAtender);
    });
    return out;
  }

  function renderLineaAcciones(d, r) {
    const cantSolicitada = Number(d.cantidad) || 0;
    const cantPend = Number(d.cantidad_dev_pendiente) || 0;
    const cantMax = Math.max(0, cantSolicitada - cantPend);
    const estadoAsocLinea = String(r.estado_asoc || '');
    const enPrep = estadoActivo === 'en_preparacion' && estadoAsocLinea === 'aceptado' && d.id_pedido_det;

    if (!enPrep || cantMax <= 0) {
      if (cantPend > 0) {
        return `<span class="ped-dev-pend">${cantPend} en revisión</span>`;
      }
      return '<span class="ped-acciones-empty">—</span>';
    }

    return `<div class="ped-line-actions">
      <button type="button" class="ped-btn-quitar" data-act="quitar_linea" data-det="${d.id_pedido_det}" data-pa="${r.id_pedido_asociado}" data-max="${cantMax}" data-solicitada="${cantSolicitada}" title="Quitar unidades no disponibles del pedido">
        <i class="fas fa-minus-circle" aria-hidden="true"></i>
        <span class="ped-btn-quitar__label">Quitar</span>
      </button>
    </div>`;
  }

  function renderCantSolicitada(d) {
    const cant = Number(d.cantidad) || 0;
    const cantPend = Number(d.cantidad_dev_pendiente) || 0;
    let html = `<span class="ped-cant-solicitada-num">${cant}</span>`;
    if (cantPend > 0 && estadoActivo === 'en_preparacion') {
      html += `<span class="ped-dev-pend">${cantPend} en revisión</span>`;
    }
    return html;
  }

  function wrapPedActions(leftHtml, rightHtml) {
    if (!leftHtml && !rightHtml) return '';
    return `<div class="ped-actions">
      <div class="ped-actions-left">${leftHtml || ''}</div>
      <div class="ped-actions-right">${rightHtml || ''}</div>
    </div>`;
  }

  function totalUnidadesAtenderPedido(r) {
    if (typeof r.unidades_atender === 'number') {
      return Math.max(0, r.unidades_atender);
    }
    let total = 0;
    (r.detalles || []).forEach((d) => {
      const cantSolicitada = Number(d.cantidad) || 0;
      const cantPend = Number(d.cantidad_dev_pendiente) || 0;
      total += Math.max(0, cantSolicitada - cantPend);
    });
    return total;
  }

  function renderPedido(r) {
    const estadoAsoc = String(r.estado_asoc || '');
    const enPrepTab = esTabPreparacion();
    const enRecogerTab = esTabPorRecoger();
    const colCount = enPrepTab ? 6 : 4;
    const detallesVisibles = enRecogerTab
      ? (r.detalles || []).filter((d) => cantidadAtenderLinea(d) > 0)
      : (r.detalles || []);
    const items = detallesVisibles.map((d) => {
      const cantSolicitada = Number(d.cantidad) || 0;
      const cantPend = Number(d.cantidad_dev_pendiente) || 0;
      const cantMax = Math.max(0, cantSolicitada - cantPend);
      const cantMostrar = enRecogerTab ? cantidadAtenderLinea(d) : cantSolicitada;
      const subtotLinea = enRecogerTab
        ? subtotalAtenderLinea(d)
        : Number(d.precio_unitario) * Number(d.cantidad);
      let row = `<tr data-det="${d.id_pedido_det}" data-max="${cantMax}" data-solicitada="${cantSolicitada}">
        <td>${esc(d.producto_nombre)}</td>
        <td style="text-align:center;">${enRecogerTab
          ? `<span class="ped-cant-atender-num">${cantMostrar}</span>`
          : renderCantSolicitada(d)}</td>`;
      if (enPrepTab) {
        row += `<td style="text-align:center;">${renderLineaAtender(d, r)}</td>`;
      }
      row += `<td style="text-align:right;">S/ ${fmtMoney(d.precio_unitario)}</td>
        <td style="text-align:right;">S/ ${fmtMoney(subtotLinea)}</td>`;
      if (enPrepTab) {
        row += `<td style="text-align:center;">${renderLineaAcciones(d, r)}</td>`;
      }
      return row + '</tr>';
    }).join('');

    const btnAceptar = `<button type="button" class="btn-action btn-aceptar" data-act="aceptar" data-id="${r.id_pedido_asociado}">
      <i class="fas fa-check"></i> Aceptar pedido
    </button>`;
    const btnCancelar = `<button type="button" class="btn-action btn-cancelar" data-act="cancelar" data-id="${r.id_pedido_asociado}">
      <i class="fas fa-times-circle"></i> Cancelar pedido
    </button>`;
    const btnRecoger = `<button type="button" class="btn-action btn-recoger" data-act="listo_recoger" data-id="${r.id_pedido_asociado}">
      <i class="fas fa-box"></i> Listo para recoger
    </button>`;

    let acciones = '';
    if (estadoActivo === 'por_aceptar' && estadoAsoc === 'pendiente') {
      acciones = wrapPedActions(btnAceptar, btnCancelar);
    } else if (estadoActivo === 'en_preparacion' && estadoAsoc === 'aceptado') {
      const totalAtender = totalUnidadesAtenderPedido(r);
      acciones = totalAtender <= 0
        ? wrapPedActions('', btnCancelar)
        : wrapPedActions(btnRecoger, '');
    }

    const sub = totalImporteProductos(r);
    const horaProgramada = r.hora_recojo_programada
      ? `<div style="font-size:0.78rem; color:#9333ea; margin-top:3px;"><i class="far fa-clock"></i> Despacho programado: <b>${esc(r.hora_recojo_programada)}</b></div>`
      : '';
    const repartidor = r.repartidor_nombre && r.repartidor_nombre.trim()
      ? `<div style="font-size:0.78rem; color:#475569; margin-top:3px;"><i class="fas fa-motorcycle"></i> ${esc(r.repartidor_nombre.trim())} ${r.repartidor_placa ? '— '+esc(r.repartidor_placa) : ''}</div>`
      : '';
    const tiempoEstado = tiempoEnEstadoActual(r);
    const atrasado = TABS_ALERTA_TIEMPO.includes(estadoActivo) && estadoAtrasado(r);
    const cardCls = atrasado ? ' ped-card--atrasado' : '';

    return `
      <article class="ped-card${cardCls}" data-id="${r.id_pedido_asociado}">
        <div class="ped-card-head">
          <div class="left">
            <div class="pid">Pedido #${r.id_pedido}${r.codigo_seguimiento ? ` · <span class="ped-codigo-seg">${esc(r.codigo_seguimiento)}</span>` : ''} ${renderBadgeAsocInline(r)}</div>
            ${renderEstadosEntregadoHoy(r)}
            <div class="cliente"><i class="fas fa-user"></i> ${esc(r.cliente || '—')}</div>
            <div class="cliente" style="margin-top:2px;"><i class="fas fa-store"></i> ${esc(r.asociado_nombre || '')}</div>
            ${horaProgramada}
            ${repartidor}
            ${tiempoEstado}
            ${renderCalificacionesPedido(r)}
          </div>
          <div class="right">
            <div class="total">S/ ${fmtMoney(sub)}</div>
            ${renderTiempoPedidoCard(r)}
          </div>
        </div>

        <div class="ped-items${enPrepTab ? ' ped-items--preparacion' : ''}">
          <table>
            <thead><tr>
              <th>Producto</th>
              <th style="text-align:center;">${enRecogerTab ? 'Cant. a recoger' : 'Cant. solicitada'}</th>
              ${enPrepTab ? '<th style="text-align:center;">Cant. a atender</th>' : ''}
              <th style="text-align:right;">Precio</th>
              <th style="text-align:right;">Subtot.</th>
              ${enPrepTab ? '<th style="text-align:center;">Acciones</th>' : ''}
            </tr></thead>
            <tbody>${items || '<tr><td colspan="' + colCount + '" style="color:#94a3b8;">Sin items</td></tr>'}</tbody>
          </table>
        </div>

        ${acciones}
      </article>`;
  }

  function syncPulseTabs() {
    if (typeof window.syncPedAsocPulse === 'function') {
      window.syncPedAsocPulse();
    }
  }

  function syncHintPreparacion() {
    const hint = $('ped-hint-preparacion');
    if (hint) {
      hint.style.display = estadoActivo === 'en_preparacion' ? 'block' : 'none';
    }
  }

  function syncDescansosTabVisibility() {
    const pagBox = $('pagination-container');
    if (pagBox && estadoActivo === 'descansos') {
      pagBox.style.display = '';
    }
  }

  function renderConteos(conteos, pedidos) {
    if (!conteos) return;
    Object.keys(conteos).forEach((k) => {
      if (k === 'atrasados') return;
      const el = document.getElementById('cnt-' + k);
      if (el) el.textContent = String(conteos[k]);
    });
    actualizarAlertasAtrasados(conteos, pedidos);
    syncPulseTabs();
  }

  function mensajeListaVacia(j) {
    let hint = 'No hay pedidos en este estado.';
    if (Array.isArray(j.asociados_vinculados) && j.asociados_vinculados.length) {
      const nombres = j.asociados_vinculados.map((a) => a.nombre).join(', ');
      hint += ' Estás vinculado a: <b>' + esc(nombres) + '</b>.';
    } else if (j.aviso) {
      hint = esc(j.aviso);
    }
    return adminEmptyHtml('fas fa-inbox', hint.replace(/<[^>]+>/g, ''));
  }

  function badgeEstadoLogistico(estado) {
    const e = String(estado || 'offline');
    const labels = {
      'stand-by': 'Stand-by',
      'en-ruta': 'En ruta',
      descanso: 'Descanso',
      offline: 'Offline',
    };
    return '<span class="badge-log s-' + esc(e) + '">' + esc(labels[e] || e) + '</span>';
  }

  function fmtFechaHora(iso) {
    if (!iso) return '—';
    const t = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(t.getTime())) return String(iso).slice(0, 16);
    return t.toLocaleString('es-PE', {
      day: '2-digit', month: '2-digit', year: 'numeric',
      hour: '2-digit', minute: '2-digit', hour12: false,
    });
  }

  function fmtDuracionDescanso(row) {
    if (row.estado === 'activo') {
      const t0 = new Date(String(row.fecha_inicio).replace(' ', 'T')).getTime();
      if (Number.isNaN(t0)) return 'En curso';
      const mins = Math.max(0, Math.floor((Date.now() - t0) / 60000));
      return mins < 60 ? mins + ' min' : Math.floor(mins / 60) + ' h ' + (mins % 60) + ' min';
    }
    const mins = Number(row.duracion_minutos);
    if (!Number.isFinite(mins) || mins <= 0) return '—';
    return mins < 60 ? mins + ' min' : Math.floor(mins / 60) + ' h ' + (mins % 60) + ' min';
  }

  function renderDescansosToolbar(control, esAdmin) {
    if (esAdmin) {
      return '<div class="descansos-toolbar"><div class="descansos-estado"><span>Historial de descansos de asociados (últimos registros)</span></div></div>';
    }
    const c = control || {};
    const esAsociado = c.puede_descansar || c.puede_standby;
    const acciones = esAsociado
      ? '<div class="descansos-actions">'
        + '<button type="button" class="btn-descanso" id="btn-iniciar-descanso" ' + (c.puede_descansar ? '' : 'disabled')
        + ' title="' + (c.puede_descansar ? 'Iniciar descanso' : 'Solo disponible en stand-by') + '">'
        + '<i class="fas fa-mug-hot"></i> Poner en descanso</button>'
        + '<button type="button" class="btn-standby" id="btn-finalizar-descanso" ' + (c.puede_standby ? '' : 'disabled')
        + ' title="' + (c.puede_standby ? 'Volver a stand-by' : 'Solo disponible en descanso') + '">'
        + '<i class="fas fa-play"></i> Volver a stand-by</button></div>'
      : '';
    return '<div class="descansos-toolbar"><div class="descansos-estado">'
      + '<span>Estado logístico:</span>' + badgeEstadoLogistico(c.estado_logistico)
      + (esAsociado ? '<span class="muted" style="font-size:0.78rem;">Solo puede descansar en stand-by.</span>' : '')
      + '</div>' + acciones + '</div>';
  }

  function renderDescansosTabla(rows, esAdmin) {
    if (!rows.length) {
      return adminEmptyHtml('fas fa-mug-hot', 'No hay descansos registrados.');
    }
    const colAsoc = esAdmin ? '<th>Asociado</th><th>Usuario</th>' : '';
    const body = rows.map((d) => {
      const colsAsoc = esAdmin
        ? '<td>' + esc(d.asociado_nombre || '—') + '</td><td>' + esc((d.usuario_nombre || '').trim() || '—') + '</td>'
        : '';
      const estadoCls = d.estado === 'activo' ? 'estado-activo' : 'estado-finalizado';
      return '<tr>' + colsAsoc
        + '<td>' + fmtFechaHora(d.fecha_inicio) + '</td>'
        + '<td>' + (d.fecha_fin ? fmtFechaHora(d.fecha_fin) : '—') + '</td>'
        + '<td>' + esc(fmtDuracionDescanso(d)) + '</td>'
        + '<td class="' + estadoCls + '">' + esc(String(d.estado || '').toUpperCase()) + '</td></tr>';
    }).join('');
    return '<div class="descansos-table-wrap"><table class="descansos-table"><thead><tr>'
      + colAsoc + '<th>Inicio</th><th>Fin</th><th>Duración</th><th>Estado</th></tr></thead><tbody>'
      + body + '</tbody></table></div>';
  }

  function bindDescansosAcciones() {
    document.getElementById('btn-iniciar-descanso')?.addEventListener('click', () => ejecutarDescansoAccion('iniciar_descanso'));
    document.getElementById('btn-finalizar-descanso')?.addEventListener('click', () => ejecutarDescansoAccion('finalizar_descanso'));
  }

  async function ejecutarDescansoAccion(action) {
    const msg = action === 'iniciar_descanso'
      ? '¿Iniciar descanso? Quedarás en estado descanso.'
      : '¿Finalizar descanso y volver a stand-by?';
    if (!confirm(msg)) return;
    try {
      const fd = new FormData();
      fd.append('action', action);
      const r = await adminFetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) { showMsg(j.msg || 'Error', false); return; }
      showMsg(j.msg || 'OK', true);
      lastSerialized = '';
      cargarDescansos(getPaginaTab('descansos'));
    } catch (e) {
      console.error(e);
      showMsg('Error de conexión', false);
    }
  }

  async function cargarDescansos(pagina) {
    const paginaReq = pagina ?? getPaginaTab('descansos');
    const pagBox = $('pagination-container');
    if (pagBox) pagBox.style.display = '';
    try {
      const params = new URLSearchParams({
        action: 'list_descansos',
        page: String(paginaReq),
        per_page: String(getPerPageTab('descansos')),
      });
      const r = await fetch(API + '?' + params.toString(), { cache: 'no-store' });
      const j = await r.json();
      if (!j.ok) {
        $('ped-list').innerHTML = adminEmptyHtml('fas fa-circle-exclamation', j.msg || 'Error');
        if (pagBox) pagBox.innerHTML = '';
        return;
      }
      paginasPorTab.descansos = j.page ?? paginaReq;
      if (j.per_page) perPagePorTab.descansos = j.per_page;
      $('ped-list').innerHTML = renderDescansosToolbar(j.control, !!j.es_admin) + renderDescansosTabla(j.descansos || [], !!j.es_admin);
      bindDescansosAcciones();
      paintPedAsocPagination(j);
    } catch (e) {
      console.warn(e);
      $('ped-list').innerHTML = adminEmptyHtml('fas fa-wifi', 'Error de conexión.');
    }
  }

  async function cargar(pagina = paginaActual) {
    if (estadoActivo === 'descansos') {
      cargarDescansos(pagina);
      return;
    }
    const pagBox = $('pagination-container');
    try {
      const params = new URLSearchParams({
        action: 'list',
        estado: estadoActivo,
        page: String(pagina),
        per_page: String(getPerPageTab(estadoActivo)),
        sort: filtros.sort,
        dir: filtros.dir,
      });
      if (filtros.q.trim()) params.set('q', filtros.q.trim());
      const r = await fetch(API + '?' + params.toString(), { cache: 'no-store' });
      const j = await r.json();
      if (!j.ok) {
        $('ped-list').innerHTML = adminEmptyHtml('fas fa-circle-exclamation', j.msg || 'Error');
        if (pagBox) pagBox.innerHTML = '';
        return;
      }
      pedAsocPerPage = j.per_page ?? pedAsocPerPage;
      paginaActual = j.page ?? pagina;
      actualizarIconosOrden();
      aplicarAlertasEstadoConfig(j);
      renderConteos(j.conteos, j.pedidos);
      const sig = JSON.stringify(j.pedidos.map((x) => [x.id_pedido_asociado, x.estado_asoc, x.estado_pedido, x.fecha_estado_asoc]));
      const forceRender = Date.now() - lastRenderAt > FORCE_RENDER_MS;
      if (sig === lastSerialized && !forceRender) {
        paintPedAsocPagination(j);
        return;
      }
      lastSerialized = sig;
      lastRenderAt = Date.now();

      if (!j.pedidos.length) {
        $('ped-list').innerHTML = mensajeListaVacia(j);
        paintPedAsocPagination(j);
        return;
      }
      $('ped-list').innerHTML = j.pedidos.map(renderPedido).join('');
      paintPedAsocPagination(j);
      $('ped-list').querySelectorAll('.ped-actions .btn-action').forEach((btn) => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-id');
          const act = btn.getAttribute('data-act');
          ejecutarAccion(act, id, btn);
        });
      });
      // Bind quitar línea / cantidad parcial
      $('ped-list').querySelectorAll('.ped-btn-quitar').forEach((btn) => {
        btn.addEventListener('click', () => quitarLineaSinStock(btn));
      });
    } catch (e) {
      console.error('cargar pedidos asociados', e);
      $('ped-list').innerHTML = adminEmptyHtml('fas fa-circle-exclamation', 'Error al mostrar pedidos. Recarga la página.');
    }
  }

  async function quitarLineaSinStock(btn) {
    const idDet = btn.getAttribute('data-det');
    const idPa = btn.getAttribute('data-pa');
    const max = parseInt(btn.getAttribute('data-max') || '0', 10);
    const solicitada = parseInt(btn.getAttribute('data-solicitada') || String(max), 10);
    if (!idDet || !idPa || max <= 0) return;

    const row = btn.closest('tr');
    const inputAtender = row ? row.querySelector('.ped-cant-atender') : null;
    let cantAtender = parseInt(String(inputAtender && inputAtender.value !== '' ? inputAtender.value : max), 10);
    if (!Number.isFinite(cantAtender) || cantAtender < 0) {
      showMsg('Indica una cantidad a atender válida (0 o más).', false);
      return;
    }
    if (cantAtender > max) {
      showMsg('La cantidad a atender no puede superar ' + max + ' (pendiente de la línea).', false);
      return;
    }

    const cantQuitar = max - cantAtender;
    if (cantQuitar <= 0) {
      showMsg('Atenderás todas las unidades. No hay unidades no disponibles que quitar.', false);
      return;
    }

    const msgConfirm = cantAtender === 0
      ? '¿Quitar las ' + cantQuitar + ' unidad(es) solicitadas? No atenderás este producto. Abono al monedero del cliente tras aprobación admin.'
      : '¿Atender ' + cantAtender + ' de ' + solicitada + ' y quitar ' + cantQuitar + ' unidad(es) no disponibles? Abono al monedero tras aprobación admin.';
    if (!confirm(msgConfirm)) return;

    btn.disabled = true;
    try {
      const fd = new FormData();
      fd.append('action', 'quitar_linea_sin_stock');
      fd.append('id_pedido_det', idDet);
      fd.append('id_pedido_asociado', idPa);
      fd.append('cantidad', String(cantQuitar));
      fd.append('cantidad_atender', String(cantAtender));
      const r = await adminFetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      showMsg(j.msg || (j.ok ? 'Solicitud creada.' : 'Error'), j.ok);
      if (j.ok) { lastSerialized = ''; cargar(paginaActual); }
      else btn.disabled = false;
    } catch (e) {
      console.error(e);
      showMsg('Error de conexión', false);
      btn.disabled = false;
    }
  }

  async function ejecutarAccion(action, idPa, btn) {
    if (!action || !idPa) return;

    let lineasPayload = null;
    let confirmMsg = '';
    const labels = {
      aceptar: 'aceptar',
      listo_recoger: 'marcar como listo para recoger',
      cancelar: 'cancelar',
    };

    if (action === 'listo_recoger') {
      const card = document.querySelector('.ped-card[data-id="' + idPa + '"]');
      const recogido = recogerLineasAtender(card);
      if (recogido.error) {
        showMsg(recogido.error, false);
        return;
      }
      if (recogido.totalAtender <= 0) {
        showMsg('No hay unidades para recoger. Usa «Cancelar pedido» si no hay productos disponibles.', false);
        return;
      }
      lineasPayload = recogido.lineas;
      if (recogido.totalDevolver > 0) {
        confirmMsg = 'Atenderás ' + recogido.totalAtender + ' unidad(es). Se registrarán '
          + recogido.totalDevolver + ' unidad(es) en devolución (abono al monedero tras aprobación admin). ¿Continuar?';
      } else {
        confirmMsg = '¿Marcar como listo para recoger? Atenderás ' + recogido.totalAtender + ' unidad(es).';
      }
    } else if (action === 'cancelar') {
      confirmMsg = estadoActivo === 'por_aceptar'
        ? '¿Cancelar este pedido? Se crearán devoluciones por todas las unidades (abono al monedero tras aprobación admin).'
        : '¿Cancelar este pedido? Se registrarán las devoluciones pendientes (abono al monedero tras aprobación admin).';
    } else {
      confirmMsg = '¿Confirmas ' + (labels[action] || action) + ' este pedido?';
    }

    if (!confirm(confirmMsg)) return;
    btn.disabled = true;
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...';
    try {
      const fd = new FormData();
      fd.append('action', action);
      fd.append('id_pedido_asociado', idPa);
      if (lineasPayload) {
        fd.append('lineas_atender', JSON.stringify(lineasPayload));
      }
      const r = await adminFetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) { showMsg(j.msg || 'Error', false); btn.disabled = false; btn.innerHTML = orig; return; }
      showMsg(j.msg || 'Pedido actualizado.', true);
      lastSerialized = '';
      cargar(paginaActual);
    } catch (e) {
      console.error(e);
      showMsg('Error de conexión', false);
      btn.disabled = false; btn.innerHTML = orig;
    }
  }

  function bindTabs() {
    document.querySelectorAll('.ped-tab').forEach((t) => {
      t.addEventListener('click', () => {
        document.querySelectorAll('.ped-tab').forEach((x) => x.classList.remove('active'));
        t.classList.add('active');
        estadoActivo = t.getAttribute('data-estado');
        paginaActual = 1;
        lastSerialized = '';
        syncHintPreparacion();
        syncDescansosTabVisibility();
        cargar(1);
      });
    });
  }

  function initPedAsoc() {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);
    filtros = leerFiltros();
    $('pa-btn-filtrar')?.addEventListener('click', () => {
      filtros = leerFiltros();
      paginaActual = 1;
      cargar(1);
      moduleFilters?.refreshBadge();
    });
    $('pa-btn-limpiar')?.addEventListener('click', () => {
      const q = $('pa-f-q');
      if (q) q.value = '';
      filtros = leerFiltros();
      paginaActual = 1;
      cargar(1);
      moduleFilters?.refreshBadge();
    });
    $('pa-f-sort')?.addEventListener('change', () => {
      filtros.sort = $('pa-f-sort').value;
      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';
      paginaActual = 1;
      cargar(1);
    });
    bindTabs();
    syncHintPreparacion();
    cargar(1);
    pollTimer = setInterval(() => cargar(paginaActual), POLL_MS);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') cargar(paginaActual);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPedAsoc);
  } else {
    initPedAsoc();
  }
})();
