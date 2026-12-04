(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

  const API = 'models/pedidos_repartidor_model.php';
  const POLL_MS = 5000;
  const FORCE_RENDER_MS = 30000;
  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  const TABS_CON_TIEMPO = ['sin_asignar', 'esperando_preparacion', 'listo_recoger', 'en_curso'];
  let alertasEstado = {
    pagado: 3,
    aceptado_asociado: 5,
    por_recoger: 5,
    recogido: 10,
    en_camino: 10,
  };
  let alertaEstadoDefault = 3;
  let estadoActivo = 'sin_asignar';
  const paginasPorTab = {};
  const perPagePorTab = {};
  let lastSerialized = '';
  let lastRenderAt = 0;
  let pollTimer = null;
  const pedidosDetalleAbiertos = new Set();
  let filtros = { q: '', sort: 'fecha_pedido', dir: 'ASC' };
  let moduleFilters = null;

  const ESTADO_ASOC = {
    pendiente: 'Por aceptar',
    aceptado: 'En preparación',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido',
    cancelado: 'Cancelado',
  };

  function estadoAsocLabel(est) {
    const e = String(est || '');
    return ESTADO_ASOC[e] || e.replace(/_/g, ' ') || '—';
  }

  function cantidadEntregarLinea(d) {
    if (typeof d.cantidad_atender === 'number') {
      return Math.max(0, d.cantidad_atender);
    }
    const cant = Number(d.cantidad) || 0;
    const pend = Number(d.cantidad_dev_pendiente) || 0;
    return Math.max(0, cant - pend);
  }

  function subtotalProductosPedido(r) {
    if (r.costo_productos_entregar != null && r.costo_productos_entregar !== '') {
      return Number(r.costo_productos_entregar);
    }
    return detallesEntregarPedido(r).reduce((sum, d) => {
      return sum + Number(d.subtotal_entregar ?? (Number(d.precio_unitario) * cantidadEntregarLinea(d)));
    }, 0);
  }

  function totalEntregarPedido(r) {
    if (r.total_entregar != null && r.total_entregar !== '') {
      return Number(r.total_entregar);
    }
    return subtotalProductosPedido(r)
      + Number(r.costo_delivery || 0)
      + Number(r.costo_recargo || 0);
  }

  function renderResumenCostos(r) {
    const subProd = subtotalProductosPedido(r);
    const delivery = Number(r.costo_delivery || 0);
    const recargo = Number(r.costo_recargo || 0);
    const total = totalEntregarPedido(r);
    const esDelivery = String(r.tipo_entrega || '').toLowerCase() === 'delivery';
    const lineas = [];

    lineas.push(
      `<div class="ped-cost-line"><span>Productos</span><span>S/ ${fmtMoney(subProd)}</span></div>`
    );
    if (esDelivery || delivery > 0) {
      lineas.push(
        `<div class="ped-cost-line"><span>Costo de envío</span><span>S/ ${fmtMoney(delivery)}</span></div>`
      );
    }
    if (recargo > 0) {
      lineas.push(
        `<div class="ped-cost-line"><span>Recargo</span><span>S/ ${fmtMoney(recargo)}</span></div>`
      );
    }
    lineas.push(
      `<div class="ped-cost-line ped-cost-line--total"><strong>Total</strong><strong>S/ ${fmtMoney(total)}</strong></div>`
    );

    return `<div class="ped-cost-summary" aria-label="Desglose de importes">${lineas.join('')}</div>`;
  }

  function renderDetallePedido(r) {
    const items = renderItemsEntregar(r);
    const costos = renderResumenCostos(r);
    const idPed = Number(r.id_pedido);
    const abierto = pedidosDetalleAbiertos.has(idPed);
    const panelHidden = abierto ? '' : ' hidden';
    const btnLabel = abierto ? 'Ocultar detalle' : 'Ver detalle';
    const btnIcon = abierto ? 'fa-chevron-up' : 'fa-chevron-down';

    return `<div class="ped-detalle-wrap">
      <button type="button" class="btn-detalle-ped" data-act="toggle_detalle" data-id="${idPed}" aria-expanded="${abierto ? 'true' : 'false'}">
        <i class="fas ${btnIcon}" aria-hidden="true"></i> ${btnLabel}
      </button>
      <div class="ped-detalle-panel"${panelHidden}>
        ${items}
        ${costos}
      </div>
    </div>`;
  }

  function detallesEntregarPedido(r) {
    if (Array.isArray(r.detalles_entregar) && r.detalles_entregar.length) {
      return r.detalles_entregar;
    }
    const out = [];
    (r.asociados || []).forEach((a) => {
      (a.detalles || []).forEach((d) => {
        if (cantidadEntregarLinea(d) > 0) out.push(d);
      });
    });
    return out;
  }

  function renderItemsEntregar(r) {
    const detalles = detallesEntregarPedido(r);
    if (!detalles.length) return '';
    const rows = detalles.map((d) => {
      const cant = cantidadEntregarLinea(d);
      const sub = Number(d.subtotal_entregar ?? (Number(d.precio_unitario) * cant));
      return `<tr>
        <td>${esc(d.producto_nombre || 'Producto')}</td>
        <td style="text-align:center;"><span class="ped-cant-entregar-num">${cant}</span></td>
        <td style="text-align:right;">S/ ${fmtMoney(d.precio_unitario)}</td>
        <td style="text-align:right;">S/ ${fmtMoney(sub)}</td>
      </tr>`;
    }).join('');
    return `<div class="ped-items">
      <table>
        <thead><tr>
          <th>Producto</th>
          <th style="text-align:center;">Cant. a entregar</th>
          <th style="text-align:right;">Precio</th>
          <th style="text-align:right;">Subtot.</th>
        </tr></thead>
        <tbody>${rows}</tbody>
      </table>
    </div>`;
  }

  const ESTADO_PEDIDO = {
    pagado: 'Pagado',
    aceptado_asociado: 'Aceptado por asociado',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido',
    en_camino: 'En camino',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
  };

  const TAB_ATRASO_ALERT = [
    { tab: 'tab-sin_asignar', key: 'sin_asignar' },
    { tab: 'tab-esperando_preparacion', key: 'esperando_preparacion' },
    { tab: 'tab-listo_recoger', key: 'listo_recoger' },
    { tab: 'tab-en_curso', key: 'en_curso' },
  ];

  const $ = (id) => document.getElementById(id);

  function getPaginaTab(tab) {
    return paginasPorTab[tab] ?? 1;
  }

  function getPerPageTab(tab) {
    if (tab === 'descansos') {
      return perPagePorTab[tab] ?? 50;
    }
    return perPagePorTab[tab] ?? 15;
  }

  function paintPedRepPagination(data) {
    const container = $('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    if (estadoActivo === 'reporte') {
      container.innerHTML = '';
      return;
    }
    if (estadoActivo === 'descansos') {
      AdminPagination.render(container, {
        currentPage: data.page ?? getPaginaTab(estadoActivo),
        totalPages: data.total_pages ?? 1,
        totalItems: data.total_items ?? 0,
        perPage: data.per_page ?? getPerPageTab(estadoActivo),
        allowedPerPage: [15, 25, 50, 100],
        onPageChange: (p) => {
          paginasPorTab[estadoActivo] = p;
          cargarDescansos(p);
        },
        onPerPageChange: (n) => {
          perPagePorTab[estadoActivo] = n;
          paginasPorTab[estadoActivo] = 1;
          cargarDescansos(1);
        },
      });
      return;
    }
    AdminPagination.render(container, {
      currentPage: data.page ?? getPaginaTab(estadoActivo),
      totalPages: data.total_pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? getPerPageTab(estadoActivo),
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: (p) => {
        paginasPorTab[estadoActivo] = p;
        cargar(p);
      },
      onPerPageChange: (n) => {
        perPagePorTab[estadoActivo] = n;
        paginasPorTab[estadoActivo] = 1;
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

  function renderCalificacionEntrega(r) {
    if (estadoActivo !== 'entregado_hoy' && String(r.estado || '') !== 'entregado') return '';
    const pts = r.valoracion_repartidor;
    if (pts == null || pts === '') {
      return '<div class="ped-calif ped-calif--none"><i class="far fa-star"></i> Sin calificar</div>';
    }
    const com = r.valoracion_comentario
      ? ' <span class="ped-calif-com">"' + esc(String(r.valoracion_comentario).slice(0, 100)) + '"</span>'
      : '';
    return '<div class="ped-calif"><span class="ped-calif-label">Calificación entrega:</span> '
      + renderStarsReadonly(pts) + ' <b>' + Number(pts).toFixed(1) + '</b>' + com + '</div>';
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
    return String(r.estado || '') === 'entregado';
  }

  function renderTiempoPedidoCard(r) {
    if (esPedidoEntregado(r)) {
      const fechaEntrega = r.fecha_entrega || r.fecha_estado_actual || r.fecha_actualizacion;
      const texto = tiempoHastaEntrega(r.fecha_pedido, fechaEntrega);
      return `<div class="total total--entregado" title="Tiempo desde el pedido hasta la entrega">${esc(texto)}</div>`;
    }
    return `<div class="total">${esc(timeAgo(r.fecha_pedido) || '—')}</div>`;
  }

  function timeAgo(iso) {
    if (!iso) return '';
    const t = new Date(iso.replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return '';
    return formatDuracionSegundos((Date.now() - t) / 1000);
  }

  function estadoPedidoLabel(est) {
    const e = String(est || '');
    if (estadoActivo === 'sin_asignar' && e === 'aceptado_asociado') {
      return 'En Preparación';
    }
    return ESTADO_PEDIDO[e] || e.replace(/_/g, ' ') || '—';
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
    return r.fecha_estado_actual || r.fecha_actualizacion || r.fecha_pedido;
  }

  function msEnEstado(r) {
    const ref = fechaEstadoRef(r);
    if (!ref) return 0;
    const t = new Date(String(ref).replace(' ', 'T')).getTime();
    if (Number.isNaN(t)) return 0;
    return Math.max(0, Date.now() - t);
  }

  function msUmbralEstado(r) {
    return minutosAlertaEstado(r.estado) * 60 * 1000;
  }

  function estadoAtrasado(r) {
    return msEnEstado(r) > msUmbralEstado(r);
  }

  function tiempoEnEstadoActual(r) {
    if (!TABS_CON_TIEMPO.includes(estadoActivo)) return '';
    const ref = fechaEstadoRef(r);
    if (!ref) return '';
    const label = estadoPedidoLabel(r.estado);
    const atrasado = estadoAtrasado(r);
    const minAlerta = minutosAlertaEstado(r.estado);
    const cls = atrasado ? 'ped-meta ped-meta--tiempo ped-meta--atrasado' : 'ped-meta ped-meta--tiempo';
    const icon = atrasado ? 'fa-exclamation-circle' : 'fa-hourglass-half';
    return `<div class="${cls}"><i class="fas ${icon}"></i> En <b>${esc(label)}</b>: ${esc(timeAgo(ref))}${atrasado ? ' · <span>+' + minAlerta + ' min</span>' : ''}</div>`;
  }

  function coordsValidas(lat, lng) {
    const la = parseFloat(lat);
    const ln = parseFloat(lng);
    return Number.isFinite(la) && Number.isFinite(ln) && la !== 0 && ln !== 0;
  }

  function urlMapaAsociado(a) {
    if (coordsValidas(a.latitud, a.longitud)) {
      const q = parseFloat(a.latitud) + ',' + parseFloat(a.longitud);
      return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(q);
    }
    const dir = String(a.direccion || '').trim();
    if (dir) {
      return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(dir);
    }
    return '';
  }

  function puntoMapaQuery(lat, lng, direccion) {
    if (coordsValidas(lat, lng)) {
      return String(parseFloat(lat)) + ',' + String(parseFloat(lng));
    }
    const dir = String(direccion || '').trim();
    return dir || '';
  }

  function urlMapaCliente(r) {
    const q = puntoMapaQuery(r.latitud_entrega, r.longitud_entrega, r.direccion_envio);
    return q ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(q) : '';
  }

  function urlRutaAsociadosACliente(r) {
    const dest = puntoMapaQuery(r.latitud_entrega, r.longitud_entrega, r.direccion_envio);
    if (!dest) return '';

    const origenes = [];
    (r.asociados || []).forEach((a) => {
      const tieneProductos = (a.detalles || []).some((d) => cantidadEntregarLinea(d) > 0);
      if ((a.detalles || []).length && !tieneProductos) return;
      const q = puntoMapaQuery(a.latitud, a.longitud, a.direccion);
      if (q) origenes.push(q);
    });
    const puntos = [...new Set(origenes)];
    if (!puntos.length) return '';

    let url = 'https://www.google.com/maps/dir/?api=1&travelmode=driving';
    url += '&origin=' + encodeURIComponent(puntos[0]);
    url += '&destination=' + encodeURIComponent(dest);
    if (puntos.length > 1) {
      url += '&waypoints=' + encodeURIComponent(puntos.slice(1).join('|'));
    }
    return url;
  }

  function renderLineaDireccionCliente(r) {
    const dir = esc(r.direccion_envio || '—');
    const mapUrl = urlMapaCliente(r);
    const mapBtn = mapUrl
      ? `<button type="button" class="asoc-map-btn" data-map-url="${esc(mapUrl)}" title="Ver ubicación del cliente en mapa" aria-label="Ver ubicación del cliente en mapa"><i class="fas fa-map-marker-alt"></i></button>`
      : '';
    return `<div class="cliente cliente-dir"><span class="cliente-dir__text">${dir}</span>${mapBtn}</div>`;
  }

  function normPhoneWhatsapp(cel) {
    const d = String(cel || '').replace(/\D/g, '');
    if (d.length === 9) return '51' + d;
    if (d.length === 11 && d.startsWith('51')) return d;
    return d.length >= 9 ? d : '';
  }

  function formatoOpcionesDetalle(opcionesJson) {
    if (opcionesJson === null || opcionesJson === undefined || opcionesJson === '') return '';
    try {
      const car = typeof opcionesJson === 'string' ? JSON.parse(opcionesJson) : opcionesJson;
      if (!car || typeof car !== 'object') return '';
      const ids = Object.keys(car).sort((a, b) => Number(a) - Number(b));
      const parts = [];
      for (const id of ids) {
        const v = car[id];
        if (!v || !v.tipo) continue;
        const titulo = v._titulo || ('#' + id);
        let val = '';
        if (v.tipo === 'casillas') val = (v.valores || []).join(', ');
        else if (v.tipo === 'parrafo') val = v.texto || '';
        else val = v.valor || '';
        parts.push(titulo + ': ' + val);
      }
      return parts.join(' · ');
    } catch (e) {
      return '';
    }
  }

  function buildWaTextoRecojo(pedido, asoc) {
    let msg = 'Hola, voy a recoger el pedido #' + pedido.id_pedido + '.';
    if (pedido.codigo_seguimiento) {
      msg += '\nCodigo: ' + pedido.codigo_seguimiento;
    }
    msg += '\n\nDetalle:';
    const detalles = asoc.detalles || [];
    const lineasMsg = [];
    detalles.forEach((d) => {
      const cant = cantidadEntregarLinea(d);
      if (cant <= 0) return;
      const opts = formatoOpcionesDetalle(d.opciones_json);
      let linea = '- ' + cant + 'x ' + (d.producto_nombre || 'Producto');
      if (opts) linea += ' (' + opts + ')';
      lineasMsg.push(linea);
    });
    if (!lineasMsg.length) {
      msg += '\n(Sin productos a recoger)';
    } else {
      msg += '\n' + lineasMsg.join('\n');
    }
    return msg;
  }

  function urlWhatsappAsociado(a, pedido) {
    const phone = normPhoneWhatsapp(a.whatsapp);
    if (!phone) return '';
    const msg = buildWaTextoRecojo(pedido, a);
    return 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone)
      + '&text=' + encodeURIComponent(msg);
  }

  function buildWaTextoEntregaCliente(r) {
    let msg = 'Hola, soy tu repartidor de Delivery Chincha. Voy en camino con tu pedido #' + r.id_pedido + '.';
    if (r.codigo_seguimiento) {
      msg += '\nCódigo: ' + r.codigo_seguimiento;
    }
    msg += '\n\nDetalle de tu pedido:';
    const lineasMsg = [];
    detallesEntregarPedido(r).forEach((d) => {
      const cant = cantidadEntregarLinea(d);
      if (cant <= 0) return;
      const opts = formatoOpcionesDetalle(d.opciones_json);
      let linea = '- ' + cant + 'x ' + (d.producto_nombre || 'Producto');
      if (opts) linea += ' (' + opts + ')';
      lineasMsg.push(linea);
    });
    msg += lineasMsg.length ? '\n' + lineasMsg.join('\n') : '\n(Sin productos)';
    return msg;
  }

  function urlLlamadaCliente(cel) {
    const phone = normPhoneWhatsapp(cel);
    return phone ? 'tel:+' + phone : '';
  }

  function urlWhatsappCliente(r) {
    const phone = normPhoneWhatsapp(r.cliente_celular);
    if (!phone) return '';
    return 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone)
      + '&text=' + encodeURIComponent(buildWaTextoEntregaCliente(r));
  }

  function renderContactoClienteEnCurso(r) {
    const tel = urlLlamadaCliente(r.cliente_celular);
    const wa = urlWhatsappCliente(r);
    const ruta = urlRutaAsociadosACliente(r);
    const telBtn = tel
      ? `<a class="cliente-contact-btn cliente-call-btn" href="${esc(tel)}" title="Llamar al cliente" aria-label="Llamar al cliente"><i class="fas fa-phone" aria-hidden="true"></i></a>`
      : '';
    const waBtn = wa
      ? `<button type="button" class="cliente-contact-btn asoc-wa-btn" data-wa-url="${esc(wa)}" title="WhatsApp al cliente" aria-label="WhatsApp al cliente"><i class="fab fa-whatsapp" aria-hidden="true"></i></button>`
      : '';
    const rutaBtn = ruta
      ? `<button type="button" class="cliente-contact-btn cliente-ruta-btn asoc-map-btn" data-map-url="${esc(ruta)}" title="Ruta: asociado(s) → cliente" aria-label="Ver ruta desde asociado hasta cliente"><i class="fas fa-route" aria-hidden="true"></i></button>`
      : '';
    if (!telBtn && !waBtn && !rutaBtn) return '';
    return `<span class="cliente-contact-wrap">${telBtn}${waBtn}${rutaBtn}</span>`;
  }

  function renderLineaCliente(r) {
    if (estadoActivo === 'entregado_hoy') return '';
    const contacto = estadoActivo === 'en_curso' ? renderContactoClienteEnCurso(r) : '';
    return `<div class="cliente cliente-nombre"><i class="fas fa-user" aria-hidden="true"></i> <span>${esc(r.cliente || '—')}</span>${contacto}</div>`;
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

  function renderPedido(r) {
    const asoc = (r.asociados || []).map((a) => {
      const est = String(a.estado || 'pendiente');
      const nombre = esc(a.nombre || ('#' + a.id_asociado));
      const mapUrl = urlMapaAsociado(a);
      const waUrl = urlWhatsappAsociado(a, r);
      const mapBtn = mapUrl
        ? `<button type="button" class="asoc-map-btn" data-map-url="${esc(mapUrl)}" title="Ver ubicación en mapa" aria-label="Ver ubicación del asociado en mapa"><i class="fas fa-map-marker-alt"></i></button>`
        : '';
      const waBtn = waUrl
        ? `<button type="button" class="asoc-wa-btn" data-wa-url="${esc(waUrl)}" title="Avisar por WhatsApp" aria-label="Avisar al asociado por WhatsApp"><i class="fab fa-whatsapp"></i></button>`
        : '';
      return `<span class="chip-wrap"><span class="chip s-${est}"><i class="fas fa-store"></i> ${nombre} · ${esc(estadoAsocLabel(est))}</span>${mapBtn}${waBtn}</span>`;
    }).join('');

    let acciones = '';
    if (estadoActivo === 'sin_asignar') {
      const listo = String(r.estado || '') === 'por_recoger';
      acciones = `<button class="btn-action btn-recogido" data-act="tomar_pedido" data-id="${r.id_pedido}">
                    <i class="fas fa-hand-pointer"></i> Tomar pedido${listo ? ' (ya listo)' : ''}
                  </button>`;
    } else if (estadoActivo === 'esperando_preparacion') {
      const sinConf = Number(r.requiere_confirmacion || 0) === 0;
      if (sinConf && r.id_repartidor) {
        const yaProg = r.hora_recojo_programada ? r.hora_recojo_programada.replace(' ', 'T').slice(0, 16) : '';
        acciones = `
            <input type="datetime-local" data-input="hora" value="${esc(yaProg)}">
            <button class="btn-action btn-prog" data-act="programar_recojo" data-id="${r.id_pedido}">
              <i class="far fa-clock"></i> ${yaProg ? 'Cambiar fecha/hora' : 'Programar despacho'}
            </button>
            <span style="font-size:0.82rem;color:#64748b;padding:6px 0;display:block;margin-top:4px;">
              <i class="fas fa-utensils"></i> En preparación. ${yaProg ? 'Puedes ajustar la fecha y hora de despacho.' : 'Define la fecha y hora de despacho si aún no está programada.'}
            </span>`;
      } else {
        acciones = `<span style="font-size:0.82rem;color:#64748b;padding:6px 0;">
          <i class="fas fa-utensils"></i> En preparación por el(los) asociado(s). Podrás recoger cuando esté listo.
        </span>`;
      }
    } else if (estadoActivo === 'listo_recoger') {
      if (!r.id_repartidor) {
        acciones = `<button class="btn-action btn-recogido" data-act="tomar_pedido" data-id="${r.id_pedido}">
                      <i class="fas fa-hand-pointer"></i> Tomar pedido (listo para recoger)
                    </button>`;
      } else {
        const yaProg = r.hora_recojo_programada ? r.hora_recojo_programada.replace(' ', 'T').slice(0,16) : '';
        acciones = `
            <input type="datetime-local" data-input="hora" value="${esc(yaProg)}">
            <button class="btn-action btn-prog" data-act="programar_recojo" data-id="${r.id_pedido}">
              <i class="far fa-clock"></i> ${yaProg ? 'Actualizar hora' : 'Programar recojo'}
            </button>
            <button class="btn-action btn-recogido" data-act="recoger" data-id="${r.id_pedido}">
              <i class="fas fa-box"></i> Marcar recogido
            </button>`;
      }
    } else if (estadoActivo === 'en_curso') {
      acciones = `<button class="btn-action btn-entregado" data-act="entregar" data-id="${r.id_pedido}">
                    <i class="fas fa-check-double"></i> Confirmar entrega
                  </button>`;
    }

    const horaProg = r.hora_recojo_programada
      ? `<div style="font-size:0.78rem; color:#9333ea; margin-top:3px;"><i class="far fa-clock"></i> Hora programada: <b>${esc(r.hora_recojo_programada)}</b></div>`
      : '';
    const tiempoEstado = tiempoEnEstadoActual(r);
    const atrasado = TABS_CON_TIEMPO.includes(estadoActivo) && estadoAtrasado(r);
    const cardCls = atrasado ? ' ped-card--atrasado' : '';
    return `
      <article class="ped-card${cardCls}" data-id="${r.id_pedido}">
        <div class="ped-card-head">
          <div class="left">
            <div class="pid">Pedido #${r.id_pedido}${r.codigo_seguimiento ? ` · <span class="ped-codigo-seg">${esc(r.codigo_seguimiento)}</span>` : ''} <span class="estado-badge s-${esc(r.estado)}">${esc(estadoPedidoLabel(r.estado))}</span></div>
            ${renderLineaCliente(r)}
            ${renderLineaDireccionCliente(r)}
            <div class="cliente" style="margin-top:2px;">
              <i class="fas fa-motorcycle"></i> ${esc(r.vehiculo_nombre || '—')}
              ${r.repartidor_placa ? '· '+esc(r.repartidor_placa) : ''}
              · ${Number(r.distancia_km || 0).toFixed(2)} km
            </div>
            ${horaProg}
            ${tiempoEstado}
            ${renderCalificacionEntrega(r)}
            <div class="asoc-mini">${asoc}</div>
          </div>
          <div class="right">
            ${renderTiempoPedidoCard(r)}
          </div>
        </div>

        ${renderDetallePedido(r)}

        ${acciones ? `<div class="ped-actions">${acciones}</div>` : ''}
      </article>`;
  }

  function syncPulseTabs() {
    if (typeof window.syncPedRepPulse === 'function') {
      window.syncPedRepPulse();
    }
  }

  function renderConteos(c, pedidos) {
    if (!c) return;
    Object.keys(c).forEach((k) => {
      if (k === 'atrasados') return;
      const el = document.getElementById('cnt-' + k);
      if (el) el.textContent = String(c[k]);
    });
    actualizarAlertasAtrasados(c, pedidos);
    syncPulseTabs();
  }

  function badgeEstadoLogistico(estado) {
    const e = String(estado || 'offline');
    const labels = {
      'stand-by': 'Stand-by',
      'en-ruta': 'En ruta',
      descanso: 'Descanso',
      offline: 'Offline',
    };
    return `<span class="badge-log s-${esc(e)}">${esc(labels[e] || e)}</span>`;
  }

  function fmtFechaHora(iso) {
    if (!iso) return '—';
    const t = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(t.getTime())) return String(iso).slice(0, 16);
    return t.toLocaleString('es-PE', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    });
  }

  function fmtDuracionDescanso(row) {
    if (row.estado === 'activo') {
      const t0 = new Date(String(row.fecha_inicio).replace(' ', 'T')).getTime();
      if (Number.isNaN(t0)) return 'En curso';
      const mins = Math.max(0, Math.floor((Date.now() - t0) / 60000));
      return mins < 60 ? `${mins} min` : `${Math.floor(mins / 60)} h ${mins % 60} min`;
    }
    const mins = Number(row.duracion_minutos);
    if (!Number.isFinite(mins) || mins <= 0) return '—';
    return mins < 60 ? `${mins} min` : `${Math.floor(mins / 60)} h ${mins % 60} min`;
  }

  function renderDescansosToolbar(control, esAdmin) {
    if (esAdmin) {
      return `<div class="descansos-toolbar">
        <div class="descansos-estado"><span>Historial de descansos de repartidores (últimos registros)</span></div>
      </div>`;
    }
    const c = control || {};
    const esRepartidor = c.puede_descansar || c.puede_standby;
    const acciones = esRepartidor
      ? `<div class="descansos-actions">
          <button type="button" class="btn-descanso" id="btn-iniciar-descanso" ${c.puede_descansar ? '' : 'disabled'}
            title="${c.puede_descansar ? 'Iniciar descanso' : 'Solo disponible en stand-by'}">
            <i class="fas fa-mug-hot"></i> Poner en descanso
          </button>
          <button type="button" class="btn-standby" id="btn-finalizar-descanso" ${c.puede_standby ? '' : 'disabled'}
            title="${c.puede_standby ? 'Volver a stand-by' : 'Solo disponible en descanso'}">
            <i class="fas fa-play"></i> Volver a stand-by
          </button>
        </div>`
      : '';

    return `<div class="descansos-toolbar">
      <div class="descansos-estado">
        <span>Estado logístico:</span>
        ${badgeEstadoLogistico(c.estado_logistico)}
        ${esRepartidor ? '<span class="muted" style="font-size:0.78rem;">Solo puede descansar en stand-by.</span>' : ''}
      </div>
      ${acciones}
    </div>`;
  }

  function renderDescansosTabla(rows, esAdmin) {
    if (!rows.length) {
      return adminEmptyHtml('fas fa-mug-hot', 'No hay descansos registrados.');
    }
    const colRep = esAdmin
      ? '<th>Repartidor</th><th>Placa</th>'
      : '';
    const body = rows.map((d) => {
      const colsRep = esAdmin
        ? `<td>${esc((d.repartidor_nombre || '').trim() || '—')}</td><td>${esc(d.placa || '—')}</td>`
        : '';
      const estadoCls = d.estado === 'activo' ? 'estado-activo' : 'estado-finalizado';
      return `<tr>
        ${colsRep}
        <td>${fmtFechaHora(d.fecha_inicio)}</td>
        <td>${d.fecha_fin ? fmtFechaHora(d.fecha_fin) : '—'}</td>
        <td>${esc(fmtDuracionDescanso(d))}</td>
        <td class="${estadoCls}">${esc(String(d.estado || '').toUpperCase())}</td>
      </tr>`;
    }).join('');

    return `<div class="descansos-table-wrap">
      <table class="descansos-table">
        <thead>
          <tr>
            ${colRep}
            <th>Inicio</th>
            <th>Fin</th>
            <th>Duración</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody>${body}</tbody>
      </table>
    </div>`;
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
      if (!j.ok) {
        showMsg(j.msg || 'Error', false);
        return;
      }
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
    $('ped-list').style.display = '';
    $('reporte-area').style.display = 'none';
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

      const toolbar = renderDescansosToolbar(j.control, !!j.es_admin);
      const tabla = renderDescansosTabla(j.descansos || [], !!j.es_admin);
      $('ped-list').innerHTML = toolbar + tabla;
      bindDescansosAcciones();
      paintPedRepPagination(j);
    } catch (e) {
      console.warn(e);
      $('ped-list').innerHTML = adminEmptyHtml('fas fa-wifi', 'Error de conexión.');
    }
  }

  async function cargar(pagina) {
    if (estadoActivo === 'reporte') { cargarReporte(); return; }
    if (estadoActivo === 'descansos') { cargarDescansos(pagina); return; }
    const paginaReq = pagina ?? getPaginaTab(estadoActivo);
    $('ped-list').style.display = '';
    $('reporte-area').style.display = 'none';
    const pagBox = $('pagination-container');
    if (pagBox) pagBox.style.display = '';
    try {
      const params = new URLSearchParams({
        action: 'list',
        estado: estadoActivo,
        page: String(paginaReq),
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
      paginasPorTab[estadoActivo] = j.page ?? paginaReq;
      if (j.per_page) perPagePorTab[estadoActivo] = j.per_page;
      actualizarIconosOrden();
      aplicarAlertasEstadoConfig(j);
      renderConteos(j.conteos, j.pedidos);
      const sig = JSON.stringify(j.pedidos.map((x) => [x.id_pedido, x.estado, x.hora_recojo_programada, x.fecha_estado_actual]));
      const forceRender = Date.now() - lastRenderAt > FORCE_RENDER_MS;
      if (sig === lastSerialized && !forceRender) {
        paintPedRepPagination(j);
        return;
      }
      lastSerialized = sig;
      lastRenderAt = Date.now();
      if (!j.pedidos.length) {
        $('ped-list').innerHTML = adminEmptyHtml('fas fa-inbox', 'No hay pedidos en este estado.');
        paintPedRepPagination(j);
        return;
      }
      $('ped-list').innerHTML = j.pedidos.map(renderPedido).join('');
      paintPedRepPagination(j);
      bindAcciones();
    } catch (e) {
      console.warn(e);
    }
  }

  let asocClicksBound = false;

  function bindAsocAcciones() {
    if (asocClicksBound) return;
    const list = $('ped-list');
    if (!list) return;
    asocClicksBound = true;
    list.addEventListener('click', (e) => {
      const mapBtn = e.target.closest('.asoc-map-btn');
      if (mapBtn) {
        e.preventDefault();
        e.stopPropagation();
        const url = mapBtn.getAttribute('data-map-url');
        if (url) window.open(url, '_blank', 'noopener,noreferrer');
        return;
      }
      const callBtn = e.target.closest('.cliente-call-btn');
      if (callBtn) {
        e.stopPropagation();
        return;
      }
      const waBtn = e.target.closest('.asoc-wa-btn');
      if (waBtn) {
        e.preventDefault();
        e.stopPropagation();
        const url = waBtn.getAttribute('data-wa-url');
        if (url) window.open(url, '_blank', 'noopener,noreferrer');
        return;
      }
      const detBtn = e.target.closest('[data-act="toggle_detalle"]');
      if (detBtn) {
        e.preventDefault();
        e.stopPropagation();
        const id = Number(detBtn.getAttribute('data-id') || 0);
        const card = detBtn.closest('.ped-card');
        const panel = card ? card.querySelector('.ped-detalle-panel') : null;
        if (!id || !panel) return;
        const abierto = pedidosDetalleAbiertos.has(id);
        if (abierto) {
          pedidosDetalleAbiertos.delete(id);
          panel.hidden = true;
          detBtn.setAttribute('aria-expanded', 'false');
          detBtn.innerHTML = '<i class="fas fa-chevron-down" aria-hidden="true"></i> Ver detalle';
        } else {
          pedidosDetalleAbiertos.add(id);
          panel.hidden = false;
          detBtn.setAttribute('aria-expanded', 'true');
          detBtn.innerHTML = '<i class="fas fa-chevron-up" aria-hidden="true"></i> Ocultar detalle';
        }
      }
    });
  }

  function bindAcciones() {
    $('ped-list').querySelectorAll('.btn-action').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const act = btn.getAttribute('data-act');
        const card = btn.closest('.ped-card');
        const horaInput = card ? card.querySelector('input[data-input="hora"]') : null;
        const hora = horaInput ? horaInput.value : '';
        ejecutarAccion(act, id, btn, hora);
      });
    });
  }

  async function ejecutarAccion(action, idPedido, btn, hora) {
    const labels = {
      tomar_pedido: 'tomar este pedido (quedará asignado a ti)',
      programar_recojo: 'programar la hora de recojo',
      recoger: 'marcar como recogido',
      entregar: 'confirmar la entrega al cliente',
    };
    if (action !== 'programar_recojo' && !confirm('¿Confirmas ' + (labels[action] || action) + '?')) return;
    if (action === 'programar_recojo' && !hora) { showMsg('Selecciona la hora primero.', false); return; }

    btn.disabled = true;
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...';
    try {
      const fd = new FormData();
      fd.append('action', action);
      fd.append('id_pedido', idPedido);
      if (hora) fd.append('hora', hora);
      const r = await adminFetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) { showMsg(j.msg || 'Error', false); btn.disabled = false; btn.innerHTML = orig; return; }
      showMsg(j.msg || 'OK', true);
      lastSerialized = '';
      cargar(getPaginaTab(estadoActivo));
    } catch (e) {
      console.error(e);
      showMsg('Error de conexión', false);
      btn.disabled = false; btn.innerHTML = orig;
    }
  }

  async function cargarReporte() {
    $('ped-list').style.display = 'none';
    const pagBox = $('pagination-container');
    if (pagBox) {
      pagBox.innerHTML = '';
      pagBox.style.display = 'none';
    }
    const area = $('reporte-area');
    area.style.display = 'block';
    area.innerHTML = '<div class="ped-empty">Calculando reporte...</div>';
    try {
      const r = await fetch(API + '?action=reporte_tiempos', { cache: 'no-store' });
      const j = await r.json();
      if (!j.ok) { area.innerHTML = adminEmptyHtml('fas fa-circle-exclamation', j.msg || 'Error'); return; }
      const p = j.promedios || {};
      const top = j.top || [];
      const cal = j.calificacion || {};
      const desc = j.descansos || {};
      const min = (v) => (Number(v).toFixed(1) + ' min');
      const califProm = cal.promedio != null ? Number(cal.promedio).toFixed(1) : '—';
      const totalHorasDesc = Number(desc.total_minutos || 0) >= 60
        ? (Number(desc.total_minutos) / 60).toFixed(1) + ' h'
        : Number(desc.total_minutos || 0) + ' min';
      const grid = `
        <div class="reporte-grid">
          <div class="reporte-card bg-blue">
            <div class="label">Pagado → Aceptado</div>
            <div class="valor">${min(p.pagado_acept)}</div>
            <div class="unidad">tiempo prom. de aceptación del asociado</div>
          </div>
          <div class="reporte-card bg-purple">
            <div class="label">Aceptado → Listo</div>
            <div class="valor">${min(p.acept_porrec)}</div>
            <div class="unidad">tiempo prom. de preparación</div>
          </div>
          <div class="reporte-card bg-teal">
            <div class="label">Listo → Recogido</div>
            <div class="valor">${min(p.porrec_recog)}</div>
            <div class="unidad">tiempo prom. de recojo por repartidor</div>
          </div>
          <div class="reporte-card bg-green">
            <div class="label">Recogido → Entregado</div>
            <div class="valor">${min(p.recog_entreg)}</div>
            <div class="unidad">tiempo prom. de entrega al cliente</div>
          </div>
          <div class="reporte-card" style="background:#fff7ed; border-color:#fed7aa;">
            <div class="label">Total promedio</div>
            <div class="valor" style="color:#c2410c;">${min(p.total)}</div>
            <div class="unidad">desde el pago hasta la entrega</div>
          </div>
          <div class="reporte-card" style="background:#fffbeb; border-color:#fde68a;">
            <div class="label">Calificación de entregas</div>
            <div class="valor" style="color:#b45309;">${califProm}<span style="font-size:0.55em;">/5</span></div>
            <div class="unidad">${Number(cal.cantidad || 0)} valoraciones recibidas</div>
          </div>
          <div class="reporte-card bg-amber">
            <div class="label">Descansos</div>
            <div class="valor" style="color:#b45309;">${Number(desc.total || 0)}</div>
            <div class="unidad">${Number(desc.hoy || 0)} hoy · prom. ${Number(desc.prom_minutos || 0).toFixed(1)} min</div>
          </div>
          <div class="reporte-card bg-amber">
            <div class="label">Tiempo en descanso</div>
            <div class="valor" style="color:#92400e;">${totalHorasDesc}</div>
            <div class="unidad">${Number(desc.finalizados || 0)} descansos finalizados${Number(desc.activos || 0) > 0 ? ' · ' + desc.activos + ' activo(s)' : ''}</div>
          </div>
        </div>`;

      let tabla = '';
      if (top.length) {
        tabla = `
          <h3 style="margin:10px 0 6px;"><i class="fas fa-trophy"></i> Top 5 repartidores (menor tiempo total)</h3>
          <table class="reporte-table">
            <thead><tr><th>#</th><th>Repartidor</th><th>Placa</th><th style="text-align:right;">Entregas</th><th style="text-align:right;">Tiempo prom.</th><th style="text-align:right;">Calif. prom.</th></tr></thead>
            <tbody>
              ${top.map((t, i) => `
                <tr>
                  <td>${i + 1}</td>
                  <td>${esc((t.repartidor_nombre || '').trim() || '—')}</td>
                  <td>${esc(t.placa || '—')}</td>
                  <td style="text-align:right;">${t.entregas}</td>
                  <td style="text-align:right; font-weight:600;">${Number(t.m_total).toFixed(1)} min</td>
                  <td style="text-align:right;">${t.prom_calif != null ? Number(t.prom_calif).toFixed(1) + '/5' : '—'}</td>
                </tr>`).join('')}
            </tbody>
          </table>`;
      }

      area.innerHTML = grid + tabla;
    } catch (e) {
      console.error(e);
      area.innerHTML = adminEmptyHtml('fas fa-circle-exclamation', 'Error al cargar reporte.');
    }
  }

  function bindTabs() {
    document.querySelectorAll('.ped-tab').forEach((t) => {
      t.addEventListener('click', () => {
        document.querySelectorAll('.ped-tab').forEach((x) => x.classList.remove('active'));
        t.classList.add('active');
        estadoActivo = t.getAttribute('data-estado');
        paginasPorTab[estadoActivo] = 1;
        lastSerialized = '';
        cargar(1);
      });
    });
  }

  function initPedRep() {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);
    filtros = leerFiltros();
    $('pr-btn-filtrar')?.addEventListener('click', () => {
      filtros = leerFiltros();
      cargar(1);
      moduleFilters?.refreshBadge();
    });
    $('pr-btn-limpiar')?.addEventListener('click', () => {
      const q = $('pr-f-q');
      if (q) q.value = '';
      filtros = leerFiltros();
      cargar(1);
      moduleFilters?.refreshBadge();
    });
    $('pr-f-sort')?.addEventListener('change', () => {
      filtros.sort = $('pr-f-sort').value;
      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';
      cargar(1);
    });
    bindTabs();
    bindAsocAcciones();
    cargar(1);
    pollTimer = setInterval(() => {
      if (estadoActivo === 'reporte') {
        refrescarConteosSilencioso();
      } else {
        cargar(getPaginaTab(estadoActivo));
      }
    }, POLL_MS);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible' && estadoActivo !== 'reporte') {
        cargar(getPaginaTab(estadoActivo));
      } else if (document.visibilityState === 'visible') {
        refrescarConteosSilencioso();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPedRep);
  } else {
    initPedRep();
  }

  async function refrescarConteosSilencioso() {
    try {
      const r = await fetch(API + '?action=list&estado=esperando_preparacion', { cache: 'no-store' });
      const j = await r.json();
      if (j.ok) {
        aplicarAlertasEstadoConfig(j);
        if (j.conteos) renderConteos(j.conteos, j.pedidos);
      }
    } catch (e) {
      console.warn(e);
    }
  }
})();
