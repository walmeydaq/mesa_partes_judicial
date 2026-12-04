(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

  const API = 'models/pedidos_pagos_model.php';
  const POLL_MS = 8000;
  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  let alertasEstado = {
    pendiente_pago: 3,
    pagado: 3,
    aceptado_asociado: 5,
    por_recoger: 5,
    recogido: 10,
    en_camino: 10,
  };
  let alertaEstadoDefault = 3;
  let tabActivo = 'revision_conf';
  let paginaActual = 1;
  let pedPagosPerPage = 15;
  let pollTimer = null;
  let pedidoModal = null;
  let repartidoresCache = [];
  let repartidoresDespachoCache = [];
  const seleccionDespacho = new Set();
  let filtros = { q: '', sort: 'fecha_pedido', dir: 'ASC' };
  let moduleFilters = null;

  const $ = (id) => document.getElementById(id);

  function paintPedPagosPagination(data) {
    const container = $('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? paginaActual,
      totalPages: data.total_pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? pedPagosPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: (p) => { paginaActual = p; cargarLista(p); },
      onPerPageChange: (n) => { pedPagosPerPage = n; paginaActual = 1; cargarLista(1); },
    });
  }

  const ESTADO_PEDIDO = {
    pendiente_pago: 'Pendiente de pago',
    pendiente: 'Pendiente',
    pagado: 'Pagado',
    aceptado_asociado: 'Aceptado por asociado',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido',
    en_camino: 'En camino',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
  };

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
    setTimeout(() => { el.style.display = 'none'; }, 4000);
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

  function fmtFecha(iso) {
    if (!iso) return '—';
    return String(iso).slice(0, 16).replace('T', ' ');
  }

  function timeAgo(iso) {
    if (!iso) return '';
    const t = new Date(String(iso).replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return '';
    const diff = Math.max(0, (Date.now() - t) / 1000);
    if (diff < 60) return 'hace ' + Math.floor(diff) + ' s';
    if (diff < 3600) return 'hace ' + Math.floor(diff / 60) + ' min';
    if (diff < 86400) return 'hace ' + Math.floor(diff / 3600) + ' h';
    const dias = Math.floor(diff / 86400);
    if (dias === 1) return 'hace 1 día';
    if (dias < 7) return 'hace ' + dias + ' días';
    return fmtFecha(iso);
  }

  function fechaEstadoRef(p) {
    return p.fecha_estado_actual || p.fecha_actualizacion || p.fecha_pedido;
  }

  function msEnEstado(p) {
    const ref = fechaEstadoRef(p);
    if (!ref) return 0;
    const t = new Date(String(ref).replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return 0;
    return Math.max(0, Date.now() - t);
  }

  function minutosAlertaEstado(estado) {
    const e = String(estado || '');
    const n = Number(alertasEstado[e]);
    if (Number.isFinite(n) && n > 0) return n;
    return alertaEstadoDefault > 0 ? alertaEstadoDefault : 3;
  }

  function msUmbralEstado(p) {
    return minutosAlertaEstado(p.estado) * 60 * 1000;
  }

  function aplicarAlertasEstadoConfig(j) {
    if (j && j.alertas_estado && typeof j.alertas_estado === 'object') {
      alertasEstado = Object.assign({}, j.alertas_estado);
    }
    const def = Number(j?.alerta_estado_default);
    if (Number.isFinite(def) && def > 0) alertaEstadoDefault = def;
  }

  function estadoAtrasado(p) {
    return msEnEstado(p) > msUmbralEstado(p);
  }

  function tiempoEnEstadoActual(p) {
    const ref = fechaEstadoRef(p);
    if (!ref) return '';
    const label = estadoPedidoLabel(p.estado);
    const atrasado = estadoAtrasado(p);
    const minAlerta = minutosAlertaEstado(p.estado);
    const cls = atrasado ? 'ped-meta ped-meta--tiempo ped-meta--atrasado' : 'ped-meta ped-meta--tiempo';
    const icon = atrasado ? 'fa-exclamation-circle' : 'fa-hourglass-half';
    return `<div class="${cls}"><i class="fas ${icon}"></i> En <b>${esc(label)}</b>: ${esc(timeAgo(ref))}${atrasado ? ' · <span>+' + minAlerta + ' min</span>' : ''}</div>`;
  }

  function tabConAlertaTiempo() {
    return ['revision_conf', 'pendiente', 'pagados'].includes(tabActivo);
  }

  function actualizarAlertasEstadoTabs(conteos, list) {
    const defs = [
      { conteoKey: 'pagados_atrasados', tab: 'tab-pagados', tabActivo: 'pagados' },
      { conteoKey: 'pendiente_atrasados', tab: 'tab-pendiente', tabActivo: 'pendiente' },
    ];
    let total = 0;
    const tabs = defs.map((cfg) => {
      let n = Number(conteos?.[cfg.conteoKey] || 0);
      if (tabActivo === cfg.tabActivo && Array.isArray(list)) {
        n = Math.max(n, list.filter(estadoAtrasado).length);
      }
      total += n;
      return {
        tab: cfg.tab,
        cls: 'ped-tab-pulse-atrasado',
        active: n > 0,
      };
    });
    if (window.AdminPedidoAlert && typeof AdminPedidoAlert.setExtraAlerts === 'function') {
      AdminPedidoAlert.setExtraAlerts({
        titleCount: total,
        titleSuffix: 'atrasados',
        tabs,
      });
    }
  }

  function normPhone(cel) {
    const d = String(cel || '').replace(/\D/g, '');
    if (d.length === 9) return '51' + d;
    if (d.length === 11 && d.startsWith('51')) return d;
    return d.length >= 9 ? d : '';
  }

  function whatsappUrl(cel, texto) {
    const phone = normPhone(cel);
    if (!phone) return '';
    return 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone)
      + '&text=' + encodeURIComponent(texto || '');
  }

  function voucherImgUrl(path) {
    if (!path) return '';
    const u = String(path).trim();
    if (/^https?:\/\//i.test(u)) return u;
    if (u.startsWith('/')) return u;
    return '/' + u.replace(/^(\.\.\/)+/, '').replace(/^\.\//, '');
  }

  function esEntregasInmediatas() {
    return tabActivo === 'revision_conf';
  }

  function esTabRevisionPago() {
    return tabActivo === 'revision_conf' || tabActivo === 'revision_sin_conf';
  }

  function buildWaTextoPedido(p) {
    return 'Hola, te escribimos respecto a tu pedido #' + p.id_pedido
      + (p.codigo_seguimiento ? ' (código: ' + p.codigo_seguimiento + ')' : '')
      + ' en Delivery Chincha.'
      + (p.codigo_seguimiento
        ? '\nSeguimiento: ' + window.location.origin + '/pedido_seguimiento.php?id=' + p.id_pedido + '&codigo=' + encodeURIComponent(p.codigo_seguimiento)
        : '');
  }

  function renderWaIconLink(p, className) {
    const wa = whatsappUrl(p.cliente_celular, buildWaTextoPedido(p));
    if (!wa) return '';
    const cls = className || 'wa-icon-link';
    return `<a class="${cls}" href="${esc(wa)}" target="_blank" rel="noopener" title="Contactar por WhatsApp" aria-label="Contactar por WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>`;
  }

  function renderCelularConWa(p) {
    const cel = esc(p.cliente_celular || '—');
    const wa = renderWaIconLink(p);
    if (!wa) return cel;
    return `<span class="cel-wa-wrap">${cel}${wa}</span>`;
  }

  function renderVoucherThumb(p) {
    const src = voucherImgUrl(p.voucher_url);
    if (!src) return '';
    return `<button type="button" class="ped-voucher-thumb" data-voucher="${esc(src)}" title="Ver voucher de pago" aria-label="Ver voucher de pago">
      <img src="${esc(src)}" alt="Voucher de pago" loading="lazy">
    </button>`;
  }

  function renderCardAccionesLista(p) {
    const pago = String(p.pago_estado || '');
    const estado = String(p.estado || '');
    const puedeAprobar = ['en_revision', 'pendiente'].includes(pago) && !['cancelado', 'entregado'].includes(estado);
    const puedeAnular = !['cancelado', 'entregado'].includes(estado);
    const btnAprobar = puedeAprobar
      ? `<button type="button" class="btn-action btn-aprobar btn-card-action" data-act="aprobar" data-id="${p.id_pedido}"><i class="fas fa-check"></i> Aprobar pago</button>`
      : '';
    const btnAnular = puedeAnular
      ? `<button type="button" class="btn-action btn-anular btn-card-action" data-act="anular" data-id="${p.id_pedido}"><i class="fas fa-ban"></i> Anular</button>`
      : '';
    if (!btnAprobar && !btnAnular) return '';
    return `<div class="ped-card-actions">
      <div class="ped-actions-left">${btnAprobar}</div>
      <div class="ped-actions-right">${btnAnular}</div>
    </div>`;
  }

  function abrirVoucherLightbox(url) {
    if (!url) return;
    const overlay = $('modal-voucher');
    const img = $('voucher-lightbox-img');
    if (!overlay || !img) {
      window.open(url, '_blank', 'noopener');
      return;
    }
    img.src = url;
    overlay.classList.add('open');
    overlay.setAttribute('aria-hidden', 'false');
  }

  function cerrarVoucherLightbox() {
    const overlay = $('modal-voucher');
    const img = $('voucher-lightbox-img');
    if (overlay) {
      overlay.classList.remove('open');
      overlay.setAttribute('aria-hidden', 'true');
    }
    if (img) img.removeAttribute('src');
  }

  function estadoPedidoLabel(est) {
    return ESTADO_PEDIDO[est] || String(est || '—').replace(/_/g, ' ');
  }

  function estadoPedidoBadge(est) {
    const e = String(est || 'default');
    const cls = ESTADO_PEDIDO[e] ? e : 'default';
    return `<span class="ped-estado-badge e-${esc(cls)}">${esc(estadoPedidoLabel(e))}</span>`;
  }

  function envioTipoBadge(p) {
    const req = Number(p.requiere_confirmacion || 0) === 1;
    const label = req ? 'Repartidor toma pedido' : 'Asignación manual';
    const cls = req ? 'conf' : 'sin-conf';
    const tipo = p.envio_tipo_nombre ? ' · ' + esc(p.envio_tipo_nombre) : '';
    return `<span class="ped-envio-badge ${cls}"><i class="fas fa-shipping-fast"></i> ${esc(label)}${tipo}</span>`;
  }

  function renderMontosPedido(p) {
    return [
      ['Productos', p.costo_productos],
      ['Delivery', p.costo_delivery],
      ['Recargo', p.costo_recargo],
    ].map(([lbl, val]) =>
      '<div><span class="lbl">' + esc(lbl) + '</span><br>S/ ' + fmtMoney(val) + '</div>'
    ).join('') + '<div><span class="lbl">Total</span><br><strong>S/ ' + fmtMoney(p.total) + '</strong></div>';
  }

  function pagoLabel(est) {
    const m = {
      en_revision: 'En revisión',
      pendiente: 'Pendiente',
      pagado: 'Pagado',
      rechazado: 'Rechazado',
    };
    return m[est] || est;
  }

  function renderEstadoDetalle(p) {
    const req = Number(p.requiere_confirmacion || 0) === 1;
    const rep = p.repartidor_nombre && String(p.repartidor_nombre).trim()
      ? esc(p.repartidor_nombre.trim()) + (p.repartidor_placa ? ' (' + esc(p.repartidor_placa) + ')' : '')
      : 'Sin asignar';
    const horaRec = p.hora_recojo_programada ? fmtFecha(p.hora_recojo_programada) : 'Sin programar';
    return `
      <div class="detail-estado-box">
        <div class="row"><span class="lbl">Estado del pedido</span><span>${estadoPedidoBadge(p.estado)}</span></div>
        <div class="row"><span class="lbl">Estado de pago</span><span><span class="pago-badge s-${esc(p.pago_estado || '')}">${esc(pagoLabel(p.pago_estado))}</span></span></div>
        <div class="row"><span class="lbl">Tipo de envío</span><span>${envioTipoBadge(p)}</span></div>
        <div class="row"><span class="lbl">Repartidor</span><span>${rep}</span></div>
        ${!req ? `<div class="row"><span class="lbl">Despacho programado</span><span>${esc(horaRec)}</span></div>` : ''}
        ${p.vehiculo_nombre ? `<div class="row"><span class="lbl">Vehículo</span><span>${esc(p.vehiculo_nombre)}</span></div>` : ''}
      </div>`;
  }

  function esProgramableDespacho(p) {
    return tabActivo === 'revision_sin_conf'
      && Number(p.requiere_confirmacion || 0) === 0
      && String(p.pago_estado || '') === 'pagado'
      && !p.hora_recojo_programada;
  }

  function toggleBarDespachoGrupo() {
    const bar = $('despacho-grupo-bar');
    if (!bar) return;
    const show = tabActivo === 'revision_sin_conf';
    bar.classList.toggle('visible', show);
    bar.setAttribute('aria-hidden', show ? 'false' : 'true');
    if (!show) {
      seleccionDespacho.clear();
      actualizarDespachoGrupoUI();
    }
  }

  function actualizarDespachoGrupoUI() {
    const cnt = $('despacho-grupo-count');
    if (cnt) cnt.textContent = String(seleccionDespacho.size);
    const btn = $('btn-despacho-grupo');
    const hora = $('despacho-grupo-hora');
    const rep = $('despacho-grupo-rep');
    if (btn) {
      btn.disabled = seleccionDespacho.size === 0 || !rep?.value;
    }
    const btnRep = $('btn-despacho-grupo-rep');
    if (btnRep) {
      btnRep.disabled = seleccionDespacho.size === 0 || !rep?.value;
    }
  }

  async function cargarRepartidoresDespacho() {
    const r = await fetch(API + '?action=repartidores_opciones&id_pedido=0', { cache: 'no-store' });
    const j = await r.json();
    repartidoresDespachoCache = j.ok ? (j.repartidores || []) : [];
    const sel = $('despacho-grupo-rep');
    if (!sel) return;
    const prev = sel.value;
    sel.innerHTML = '<option value="">— Repartidor —</option>';
    repartidoresDespachoCache.forEach((rep) => {
      const opt = document.createElement('option');
      opt.value = String(rep.id_repartidor);
      opt.textContent = (rep.nombre || '').trim() + ' — ' + (rep.placa || '') + ' [' + (rep.estado_logistico || '') + ']';
      sel.appendChild(opt);
    });
    if (prev) sel.value = prev;
    actualizarDespachoGrupoUI();
  }

  function renderCard(p) {
    const pago = String(p.pago_estado || '');
    const rep = p.repartidor_nombre && String(p.repartidor_nombre).trim()
      ? `<div class="ped-meta"><i class="fas fa-motorcycle"></i> ${esc(p.repartidor_nombre.trim())}${p.repartidor_placa ? ' — ' + esc(p.repartidor_placa) : ''}</div>`
      : '<div class="ped-meta"><i class="fas fa-motorcycle"></i> Sin repartidor asignado</div>';
    const tabRevisionPago = esTabRevisionPago();
    const pagoEnRevision = ['en_revision', 'pendiente'].includes(pago);
    const muestraVoucherThumb = esEntregasInmediatas()
      || (tabActivo === 'revision_sin_conf' && pagoEnRevision);
    const conAlertaTiempo = tabConAlertaTiempo();
    const tiempoEstado = conAlertaTiempo ? tiempoEnEstadoActual(p) : '';
    const voucherMeta = (!muestraVoucherThumb && p.voucher_url)
      ? '<div class="ped-meta"><i class="fas fa-image"></i> Voucher adjunto</div>'
      : '';
    const voucherThumb = muestraVoucherThumb ? renderVoucherThumb(p) : '';
    const accionesLista = tabRevisionPago ? renderCardAccionesLista(p) : '';
    const metodo = p.pago_metodo ? `<div class="ped-meta">${esc(p.pago_metodo)}${p.pago_referencia ? ' · Ref: ' + esc(p.pago_referencia) : ''}</div>` : '';
    const horaRec = p.hora_recojo_programada
      ? `<div class="ped-meta"><i class="far fa-clock"></i> Despacho: ${esc(fmtFecha(p.hora_recojo_programada))}</div>`
      : (Number(p.requiere_confirmacion || 0) === 0 && pago === 'pagado'
        ? '<div class="ped-meta"><i class="far fa-clock"></i> Despacho sin programar</div>'
        : '');

    const id = Number(p.id_pedido);
    const atrasado = conAlertaTiempo && estadoAtrasado(p);
    const cardCls = atrasado ? ' ped-card--atrasado' : '';
    const programable = esProgramableDespacho(p);
    const checked = seleccionDespacho.has(id) ? ' checked' : '';
    const checkHtml = programable
      ? `<div class="ped-card-check"><input type="checkbox" data-id="${id}" aria-label="Seleccionar pedido #${id}"${checked}></div>`
      : '';

    const inner = `
        <div class="ped-card-head">
          <div>
            <div class="pid">Pedido #${p.id_pedido}${p.codigo_seguimiento ? ` · <span class="ped-codigo-seg">${esc(p.codigo_seguimiento)}</span>` : ''}</div>
            <div class="cliente">${esc(p.cliente)} · ${renderCelularConWa(p)}</div>
            <span class="pago-badge s-${esc(pago)}">${esc(pagoLabel(pago))}</span>
            ${estadoPedidoBadge(p.estado)}
            <div style="margin-top:4px;">${envioTipoBadge(p)}</div>
            ${metodo}${voucherMeta}${rep}${horaRec}${tiempoEstado}
          </div>
          <div class="ped-card-head-right">
            ${voucherThumb}
            <div class="total">S/ ${fmtMoney(p.total)}</div>
            <div class="ped-meta">${esc(fmtFecha(p.fecha_pedido))}</div>
          </div>
        </div>
        <div class="ped-meta"><i class="fas fa-truck"></i> ${esc(p.direccion_envio || '—')}</div>`;

    if (programable) {
      return `
      <article class="ped-card ped-card--selectable${cardCls}" data-id="${p.id_pedido}">
        ${checkHtml}
        <div class="ped-card-body">${inner}</div>
      </article>`;
    }

    if (accionesLista) {
      return `
      <article class="ped-card ped-card--revision${cardCls}" data-id="${p.id_pedido}">
        <div class="ped-card-body">${inner}</div>
        ${accionesLista}
      </article>`;
    }

    return `
      <article class="ped-card${cardCls}" data-id="${p.id_pedido}">
        ${inner}
      </article>`;
  }

  function bindCardsLista() {
    document.querySelectorAll('.ped-card-body').forEach((el) => {
      el.addEventListener('click', () => {
        const id = Number(el.closest('.ped-card')?.dataset.id);
        if (id) abrirDetalle(id);
      });
    });
    document.querySelectorAll('.ped-card:not(.ped-card--selectable):not(.ped-card--revision)').forEach((card) => {
      card.addEventListener('click', () => abrirDetalle(Number(card.dataset.id)));
    });
    document.querySelectorAll('.btn-card-action[data-act="aprobar"]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        aprobarPago(Number(btn.getAttribute('data-id')));
      });
    });
    document.querySelectorAll('.btn-card-action[data-act="anular"]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        anularPedido(Number(btn.getAttribute('data-id')));
      });
    });
    document.querySelectorAll('.wa-icon-link').forEach((a) => {
      a.addEventListener('click', (e) => e.stopPropagation());
    });
    document.querySelectorAll('.ped-voucher-thumb').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        abrirVoucherLightbox(btn.getAttribute('data-voucher'));
      });
    });
    document.querySelectorAll('.ped-card-check input[type="checkbox"]').forEach((cb) => {
      cb.addEventListener('click', (e) => e.stopPropagation());
      cb.addEventListener('change', () => {
        const id = Number(cb.getAttribute('data-id'));
        if (cb.checked) seleccionDespacho.add(id);
        else seleccionDespacho.delete(id);
        actualizarDespachoGrupoUI();
      });
    });
  }

  function syncPulseTabs() {
    if (typeof window.syncPedPagosPulse === 'function') {
      window.syncPedPagosPulse();
    }
  }

  async function cargarLista(pagina = paginaActual) {
    const pagBox = $('pagination-container');
    try {
      const params = new URLSearchParams({
        action: 'list',
        tab: tabActivo,
        page: String(pagina),
        per_page: String(pedPagosPerPage),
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
      pedPagosPerPage = j.per_page ?? pedPagosPerPage;
      paginaActual = j.page ?? pagina;
      actualizarIconosOrden();
      aplicarAlertasEstadoConfig(j);
      const conteos = j.conteos || {};
      ['revision_conf', 'revision_sin_conf', 'pendiente', 'pagados'].forEach((k) => {
        const b = $('cnt-' + k);
        if (b) b.textContent = String(conteos[k] ?? 0);
      });
      const list = j.pedidos || [];
      actualizarAlertasEstadoTabs(conteos, list);
      syncPulseTabs();
      $('ped-list').innerHTML = list.length
        ? list.map(renderCard).join('')
        : adminEmptyHtml('fas fa-shopping-bag', 'No hay pedidos en esta bandeja.');
      paintPedPagosPagination(j);
      bindCardsLista();
      actualizarDespachoGrupoUI();
    } catch (e) {
      console.error(e);
      $('ped-list').innerHTML = adminEmptyHtml('fas fa-wifi', 'Error de conexión.');
    }
  }

  async function cargarRepartidores(idPedido) {
    const r = await fetch(API + '?action=repartidores_opciones&id_pedido=' + idPedido);
    const j = await r.json();
    repartidoresCache = j.ok ? (j.repartidores || []) : [];
    return repartidoresCache;
  }

  function buildAssignRow(p, idPrefix) {
    const prefix = idPrefix || '';
    return `
      <div class="assign-row">
        <label style="font-weight:600; font-size:0.85rem;"><i class="fas fa-motorcycle"></i> Repartidor:</label>
        <select id="${prefix}sel-repartidor"><option value="0">— Sin asignar —</option></select>
        <button type="button" class="btn-action btn-secondary" id="${prefix}btn-asignar-rep"><i class="fas fa-save"></i> Solo repartidor</button>
      </div>`;
  }

  function fillRepartidorSelect(p, prefix) {
    const sel = $(prefix + 'sel-repartidor');
    if (!sel) return;
    repartidoresCache.forEach((r) => {
      const opt = document.createElement('option');
      opt.value = String(r.id_repartidor);
      opt.textContent = (r.nombre || '').trim() + ' — ' + (r.placa || '') + ' [' + (r.estado_logistico || '') + ']';
      if (Number(p.id_repartidor) === Number(r.id_repartidor)) opt.selected = true;
      sel.appendChild(opt);
    });
  }

  function renderDetalle(data) {
    const p = data.pedido || {};
    pedidoModal = p;
    const pago = String(p.pago_estado || '');
    const esDelivery = String(p.tipo_entrega || '') === 'delivery';
    const reqConf = Number(p.requiere_confirmacion || 0) === 1;
    const puedeAprobar = ['en_revision', 'pendiente'].includes(pago) && !['cancelado', 'entregado'].includes(String(p.estado));
    const puedeAnular = !['cancelado', 'entregado'].includes(String(p.estado));
    const puedeProgramar = esDelivery && !reqConf && pago === 'pagado'
      && !['cancelado', 'entregado'].includes(String(p.estado));

    const items = (data.detalles || []).map((d) => `
      <tr>
        <td>${esc(d.producto_nombre)}</td>
        <td>${esc(d.asociado_nombre || '—')}</td>
        <td style="text-align:center;">${d.cantidad}</td>
        <td style="text-align:right;">S/ ${fmtMoney(Number(d.precio_unitario) * Number(d.cantidad))}</td>
      </tr>`).join('');

    const asocs = (data.asociados || []).map((a) =>
      `<li>${esc(a.asociado_nombre)} — S/ ${fmtMoney(a.subtotal)} (${esc(a.estado)})</li>`
    ).join('');

    const logs = (data.log || []).map((l) =>
      `<li>${esc(fmtFecha(l.fecha))}: ${esc(l.estado_anterior)} → ${esc(l.estado_nuevo)}${l.observacion ? ' — ' + esc(l.observacion) : ''}</li>`
    ).join('');

    const voucherSrc = voucherImgUrl(p.voucher_url);
    const voucherBlock = voucherSrc
      ? `<p><strong>Voucher:</strong></p>
         <a href="${esc(voucherSrc)}" target="_blank" rel="noopener">
           <img class="voucher-img" src="${esc(voucherSrc)}" alt="Voucher de pago">
         </a>`
      : '<p class="ped-meta">Sin voucher adjunto.</p>';

    let hintHtml = '';
    if (esDelivery && reqConf) {
      hintHtml = '<div class="info-hint"><i class="fas fa-info-circle"></i> Envío con confirmación: puedes asignar repartidor al aprobar o dejarlo libre para que un repartidor lo tome desde su panel.</div>';
    } else if (esDelivery && !reqConf) {
      hintHtml = '<div class="info-hint"><i class="fas fa-info-circle"></i> Envío sin confirmación: puedes asignar solo repartidor, solo fecha/hora (si ya hay repartidor) o ambos. Si falta la hora, el repartidor puede completarla desde su panel.</div>';
    }

    const yaProg = p.hora_recojo_programada ? String(p.hora_recojo_programada).replace(' ', 'T').slice(0, 16) : '';
    const tieneRep = Number(p.id_repartidor || 0) > 0;
    const progBlock = puedeProgramar ? `
      <div class="prog-row">
        <label style="font-weight:600; font-size:0.85rem;"><i class="far fa-clock"></i> Fecha y hora de despacho:</label>
        <input type="datetime-local" id="inp-hora-recojo" value="${esc(yaProg)}">
        <button type="button" class="btn-action btn-secondary" id="btn-programar-recojo"${tieneRep ? '' : ' disabled title="Asigna un repartidor primero"'}><i class="far fa-clock"></i> ${yaProg ? 'Actualizar hora' : 'Solo fecha/hora'}</button>
        <button type="button" class="btn-action btn-secondary" id="btn-asignar-programar"><i class="fas fa-truck-loading"></i> Repartidor y fecha/hora</button>
      </div>` : '';

    $('modal-titulo').textContent = 'Pedido #' + p.id_pedido + (p.codigo_seguimiento ? ' · ' + p.codigo_seguimiento : '');
    $('modal-body').innerHTML = `
      ${renderEstadoDetalle(p)}
      <div class="detail-grid">
        <div><span class="lbl">Cliente</span><br>${esc(p.cliente)}</div>
        <div><span class="lbl">Celular</span><br>${renderCelularConWa(p)}</div>
        <div><span class="lbl">Código seguimiento</span><br><span style="font-family:monospace;letter-spacing:0.08em;">${esc(p.codigo_seguimiento || '—')}</span></div>
        <div><span class="lbl">Fecha pedido</span><br>${esc(fmtFecha(p.fecha_pedido))}</div>
        <div style="grid-column:1/-1;"><span class="lbl">Dirección</span><br>${esc(p.direccion_envio || '—')}</div>
        ${renderMontosPedido(p)}
      </div>
      ${hintHtml}
      ${voucherBlock}
      ${esDelivery ? buildAssignRow(p, 'modal-') : ''}
      ${progBlock}
      <h4 style="margin:12px 0 6px; font-size:0.9rem;">Productos</h4>
      <table class="detail-table"><thead><tr><th>Producto</th><th>Asociado</th><th>Cant.</th><th>Subtotal</th></tr></thead><tbody>${items || '<tr><td colspan="4">—</td></tr>'}</tbody></table>
      ${asocs ? '<h4 style="margin:8px 0 4px; font-size:0.9rem;">Asociados</h4><ul>' + asocs + '</ul>' : ''}
      ${logs ? '<h4 style="margin:8px 0 4px; font-size:0.9rem;">Historial de estados</h4><ul class="log-list">' + logs + '</ul>' : ''}`;

    if (esDelivery) {
      fillRepartidorSelect(p, 'modal-');
      $('modal-btn-asignar-rep')?.addEventListener('click', () => asignarRepartidor(p.id_pedido, 'modal-'));
    }
    $('btn-programar-recojo')?.addEventListener('click', () => programarRecojo(p.id_pedido));
    $('btn-asignar-programar')?.addEventListener('click', () => asignarDespachoCompleto(p.id_pedido));

    const actions = $('modal-actions');
    const btnAprobarModal = puedeAprobar
      ? `<button type="button" class="btn-action btn-aprobar" id="btn-aprobar"><i class="fas fa-check"></i> Aprobar pago</button>`
      : '';
    const btnAnularModal = puedeAnular
      ? `<button type="button" class="btn-action btn-anular" id="btn-anular"><i class="fas fa-ban"></i> Anular (falta de pago)</button>`
      : '';
    actions.innerHTML = `<div class="ped-actions-left">${btnAprobarModal}</div><div class="ped-actions-right">${btnAnularModal}</div>`;

    $('btn-aprobar')?.addEventListener('click', () => aprobarPago(p.id_pedido));
    $('btn-anular')?.addEventListener('click', () => anularPedido(p.id_pedido));
  }

  async function abrirDetalle(idPedido) {
    if (!idPedido) return;
    try {
      await cargarRepartidores(idPedido);
      const r = await fetch(API + '?action=detail&id_pedido=' + idPedido);
      const j = await r.json();
      if (!j.ok) {
        showMsg(j.msg || 'No se pudo cargar el detalle.', false);
        return;
      }
      renderDetalle(j);
      $('modal-detalle').classList.add('open');
      $('modal-detalle').setAttribute('aria-hidden', 'false');
    } catch (e) {
      console.error(e);
      showMsg('Error al cargar detalle.', false);
    }
  }

  function cerrarModal() {
    $('modal-detalle').classList.remove('open');
    $('modal-detalle').setAttribute('aria-hidden', 'true');
    pedidoModal = null;
  }

  async function postAction(action, body) {
    const fd = new FormData();
    fd.append('action', action);
    Object.entries(body).forEach(([k, v]) => fd.append(k, v));
    const r = await adminFetch(API, { method: 'POST', body: fd });
    return r.json();
  }

  async function aprobarPago(idPedido) {
    const sel = $('modal-sel-repartidor');
    const idRep = sel ? Number(sel.value) : 0;
    let msgConfirm = '¿Confirmas que el pago del pedido #' + idPedido + ' es válido?';
    if (idRep > 0) {
      msgConfirm += '\n\nSe asignará el repartidor seleccionado.';
    }
    if (!confirm(msgConfirm)) return;
    const body = { id_pedido: String(idPedido) };
    if (idRep > 0) body.id_repartidor = String(idRep);
    const j = await postAction('aprobar_pago', body);
    if (!j.ok) {
      showMsg(j.msg || j.mensaje || 'Error al aprobar.', false);
      return;
    }
    showMsg(j.msg || 'Pago aprobado.');
    cerrarModal();
    cargarLista(paginaActual);
  }

  async function anularPedido(idPedido) {
    const motivo = prompt('Motivo de anulación por falta de pago:');
    if (motivo === null) return;
    if (!motivo.trim()) {
      showMsg('Debes indicar un motivo.', false);
      return;
    }
    const j = await postAction('anular', { id_pedido: String(idPedido), motivo: motivo.trim() });
    if (!j.ok) {
      showMsg(j.msg || 'Error al anular.', false);
      return;
    }
    showMsg(j.msg || 'Pedido anulado.');
    cerrarModal();
    cargarLista(paginaActual);
  }

  async function asignarRepartidor(idPedido, prefix) {
    const sel = $(prefix + 'sel-repartidor');
    const idRep = sel ? Number(sel.value) : 0;
    const j = await postAction('asignar_repartidor', {
      id_pedido: String(idPedido),
      id_repartidor: String(idRep),
    });
    if (!j.ok) {
      showMsg(j.msg || 'Error al asignar.', false);
      return;
    }
    showMsg(j.msg || 'Repartidor actualizado.');
    await abrirDetalle(idPedido);
    cargarLista(paginaActual);
  }

  async function programarDespachoGrupo(soloRepartidor) {
    if (seleccionDespacho.size === 0) {
      showMsg('Selecciona al menos un pedido pagado.', false);
      return;
    }
    const idRep = Number($('despacho-grupo-rep')?.value || 0);
    const hora = String($('despacho-grupo-hora')?.value || '').trim();
    const obs = String($('despacho-grupo-obs')?.value || '').trim();
    if (!idRep) {
      showMsg('Selecciona un repartidor.', false);
      return;
    }
    if (!soloRepartidor && !hora) {
      showMsg('Indica la fecha y hora de despacho o usa "Solo repartidor".', false);
      return;
    }
    const msgConfirm = soloRepartidor
      ? '¿Asignar repartidor en grupo a ' + seleccionDespacho.size + ' pedido(s)? (fecha/hora pendiente)'
      : '¿Asignar repartidor y programar despacho en grupo para ' + seleccionDespacho.size + ' pedido(s)?';
    if (!confirm(msgConfirm)) return;

    const fd = {
      ids_pedidos: Array.from(seleccionDespacho).join(','),
      id_repartidor: String(idRep),
    };
    if (hora) fd.hora = hora;
    if (obs) fd.observacion = obs;

    const btn = soloRepartidor ? $('btn-despacho-grupo-rep') : $('btn-despacho-grupo');
    if (btn) btn.disabled = true;
    const j = await postAction('programar_despacho_grupo', fd);
    if (btn) btn.disabled = false;
    actualizarDespachoGrupoUI();
    if (!j.ok) {
      showMsg(j.msg || 'Error al programar.', false);
      return;
    }
    showMsg(j.msg || 'Despacho actualizado.');
    seleccionDespacho.clear();
    if ($('despacho-grupo-obs')) $('despacho-grupo-obs').value = '';
    cargarLista(paginaActual);
  }

  async function programarRecojo(idPedido) {
    const inp = $('inp-hora-recojo');
    const hora = inp ? String(inp.value || '').trim() : '';
    if (!hora) {
      showMsg('Indica la fecha y hora de despacho.', false);
      return;
    }
    const idRepPedido = Number(pedidoModal?.id_repartidor || 0);
    if (idRepPedido <= 0) {
      showMsg('Asigna un repartidor antes de programar la fecha y hora.', false);
      return;
    }
    const j = await postAction('programar_recojo', {
      id_pedido: String(idPedido),
      hora,
    });
    if (!j.ok) {
      showMsg(j.msg || 'Error al programar.', false);
      return;
    }
    showMsg(j.msg || 'Despacho programado.');
    await abrirDetalle(idPedido);
    cargarLista(paginaActual);
  }

  async function asignarDespachoCompleto(idPedido) {
    const sel = $('modal-sel-repartidor');
    const idRep = sel ? Number(sel.value) : 0;
    const hora = String($('inp-hora-recojo')?.value || '').trim();
    if (idRep <= 0) {
      showMsg('Selecciona un repartidor.', false);
      return;
    }
    if (!hora) {
      showMsg('Indica la fecha y hora de despacho.', false);
      return;
    }
    const j = await postAction('asignar_despacho', {
      id_pedido: String(idPedido),
      id_repartidor: String(idRep),
      hora,
    });
    if (!j.ok) {
      showMsg(j.msg || 'Error al asignar.', false);
      return;
    }
    showMsg(j.msg || 'Despacho actualizado.');
    await abrirDetalle(idPedido);
    cargarLista(paginaActual);
  }

  function initPedPagos() {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);
    filtros = leerFiltros();

    $('pp-btn-filtrar')?.addEventListener('click', () => {
      filtros = leerFiltros();
      paginaActual = 1;
      cargarLista(1);
      moduleFilters?.refreshBadge();
    });
    $('pp-btn-limpiar')?.addEventListener('click', () => {
      const q = $('pp-f-q');
      if (q) q.value = '';
      filtros = leerFiltros();
      paginaActual = 1;
      cargarLista(1);
      moduleFilters?.refreshBadge();
    });
    $('pp-f-sort')?.addEventListener('change', () => {
      filtros.sort = $('pp-f-sort').value;
      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';
      paginaActual = 1;
      cargarLista(1);
    });

    document.querySelectorAll('#ped-tabs .ped-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('#ped-tabs .ped-tab').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        tabActivo = btn.dataset.tab || 'revision_conf';
        paginaActual = 1;
        toggleBarDespachoGrupo();
        if (tabActivo === 'revision_sin_conf') cargarRepartidoresDespacho();
        cargarLista(1);
      });
    });
    $('despacho-grupo-hora')?.addEventListener('change', actualizarDespachoGrupoUI);
    $('despacho-grupo-hora')?.addEventListener('input', actualizarDespachoGrupoUI);
    $('despacho-grupo-rep')?.addEventListener('change', actualizarDespachoGrupoUI);
    $('btn-despacho-grupo')?.addEventListener('click', () => programarDespachoGrupo(false));
    $('btn-despacho-grupo-rep')?.addEventListener('click', () => programarDespachoGrupo(true));
    $('btn-despacho-grupo-clear')?.addEventListener('click', () => {
      seleccionDespacho.clear();
      document.querySelectorAll('.ped-card-check input[type="checkbox"]').forEach((cb) => { cb.checked = false; });
      actualizarDespachoGrupoUI();
    });
    toggleBarDespachoGrupo();
    if (tabActivo === 'revision_sin_conf') cargarRepartidoresDespacho();
    $('modal-close')?.addEventListener('click', cerrarModal);
    $('modal-detalle')?.addEventListener('click', (e) => {
      if (e.target === $('modal-detalle')) cerrarModal();
    });
    $('voucher-lightbox-close')?.addEventListener('click', cerrarVoucherLightbox);
    $('modal-voucher')?.addEventListener('click', (e) => {
      if (e.target === $('modal-voucher')) cerrarVoucherLightbox();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && $('modal-voucher')?.classList.contains('open')) {
        cerrarVoucherLightbox();
      }
    });
    cargarLista(1);
    pollTimer = setInterval(() => cargarLista(paginaActual), POLL_MS);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPedPagos);
  } else {
    initPedPagos();
  }
})();
