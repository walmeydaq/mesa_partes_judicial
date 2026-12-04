(function () {
'use strict';

const API_PEDIDOS = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/pedidos_model.php')
  : 'models/pedidos_model.php';

function esc(s) {
  return String(s ?? '')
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

const PEDIDOS_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let pedPerPage = 15;
let paginaActual = 1;

// Estado de filtros y orden
let ordenActual = { col: 'fecha_pedido', dir: 'DESC' };
let filtrosActuales = {};
let moduleFilters = null;

// Variables para el modo edición
let itemsEliminados = []; 
let datosPedidoActual = null; 

async function fetchJSON(url, options = {}) {
  const res = await fetch(url, options);
  const text = await res.text();
  try { return JSON.parse(text); } 
  catch (err) { console.error('Error JSON:', text); throw new Error('Respuesta inválida'); }
}

function escapeHtmlPedido(str) {
  return esc(str);
}

/** Texto legible desde opciones_json guardado en pedido_detalle (mismo formato que el carrito). */
function formatoOpcionesDetallePedido(opcionesJson) {
  if (opcionesJson === null || opcionesJson === undefined || opcionesJson === '') return '';
  try {
    const car = typeof opcionesJson === 'string' ? JSON.parse(opcionesJson) : opcionesJson;
    if (!car || typeof car !== 'object') return '';
    const ids = Object.keys(car).sort((a, b) => Number(a) - Number(b));
    const parts = [];
    for (const id of ids) {
      const v = car[id];
      if (!v || !v.tipo) continue;
      const titulo = v._titulo || `#${id}`;
      let val = '';
      if (v.tipo === 'casillas') val = (v.valores || []).join(', ');
      else if (v.tipo === 'parrafo') val = v.texto || '';
      else val = v.valor || '';
      parts.push(`${titulo}: ${val}`);
    }
    return parts.join(' · ');
  } catch (e) {
    return '';
  }
}

// --- NUEVO: Cargar lista de establecimientos para el filtro ---
async function cargarFiltroEstablecimientos() {
    const sel = document.getElementById('f-establecimiento');
    if(!sel) return;
    try {
        const res = await fetchJSON(`${API_PEDIDOS}?action=get_establecimientos`);
        if(res.ok && Array.isArray(res.data)) {
            res.data.forEach(est => {
                const opt = document.createElement('option');
                opt.value = est.id_establecimiento;
                opt.textContent = est.nombre;
                sel.appendChild(opt);
            });
        }
    } catch(e) { console.error('Error cargando establecimientos', e); }
}

// --- LISTADO ---
const paintPaginationPedidos = (data) => {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') {
    return;
  }
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? 1,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? data.total ?? 0,
    perPage: data.per_page ?? data.limit ?? pedPerPage,
    allowedPerPage: PEDIDOS_PER_PAGE_OPTIONS,
    onPageChange: (p) => {
      paginaActual = p;
      cargarPedidos(p);
    },
    onPerPageChange: (n) => {
      pedPerPage = n;
      paginaActual = 1;
      cargarPedidos(1);
    },
  });
};

async function cargarPedidos(pagina = 1) {
  const tbody = document.querySelector('#tabla-pedidos tbody');
  const pagBox = document.getElementById('pagination-container');

  // UI Reset
  document.getElementById('panel-listado').style.display = 'block';
  document.getElementById('panel-detalle').style.display = 'none';
  document.getElementById('ped-message').style.display = 'none';
  tbody.innerHTML = '<tr><td colspan="8" align="center">Cargando...</td></tr>';
  if (pagBox) pagBox.innerHTML = '';

  // Construir Query String
  const params = new URLSearchParams();
  params.append('action', 'list');
  params.append('page', pagina);
  params.append('per_page', String(pedPerPage));
  
  // Agregar Filtros
  if(filtrosActuales.cliente) params.append('cliente', filtrosActuales.cliente);
  if(filtrosActuales.estado) params.append('estado', filtrosActuales.estado);
  if(filtrosActuales.id_establecimiento) params.append('id_establecimiento', filtrosActuales.id_establecimiento);
  if(filtrosActuales.fecha_inicio) params.append('fecha_inicio', filtrosActuales.fecha_inicio);
  if(filtrosActuales.fecha_fin) params.append('fecha_fin', filtrosActuales.fecha_fin);
  if(filtrosActuales.min_total) params.append('min_total', filtrosActuales.min_total);
  if(filtrosActuales.max_total) params.append('max_total', filtrosActuales.max_total);
  
  // Agregar Orden
  params.append('sort', ordenActual.col);
  params.append('dir', ordenActual.dir);

  try {
    const data = await fetchJSON(`${API_PEDIDOS}?${params.toString()}`);
    if (!data.ok) throw new Error(data.msg);

    pedPerPage = data.per_page ?? data.limit ?? pedPerPage;

    // Renderizar Header Sort Icons
    actualizarIconosOrden();

    tbody.innerHTML = '';
    if (data.pedidos.length === 0) {
      tbody.innerHTML = adminEmptyRow(8, 'fas fa-inbox', 'No se encontraron pedidos en este rango.');
      paintPaginationPedidos(data);
      return;
    }

    data.pedidos.forEach(p => {
      const tr = document.createElement('tr');
      
      // CAMBIO AQUI: Aplicar clase especial si es pendiente para resaltar
      if (p.estado === 'pendiente') {
          tr.classList.add('row-pending');
      }

      const telWa = p.whatsapp || '';
      const msgWsp = encodeURIComponent(`Hola ${p.cliente}, te escribimos por el envío de tu pedido #${p.id_pedido} de S/ ${parseFloat(p.total).toFixed(2)}.`);
      const linkWsp = telWa ? `https://wa.me/51${telWa.replace(/\D/g,'')}?text=${msgWsp}` : '#';

      const selEstado = `
        <select class="status-quick" data-id="${p.id_pedido}">
          <option value="pendiente" ${p.estado==='pendiente'?'selected':''}>Pendiente</option>
          <option value="confirmado" ${p.estado==='confirmado'?'selected':''}>Confirmado</option>
          <option value="entregado" ${p.estado==='entregado'?'selected':''}>Entregado</option>
          <option value="cancelado" ${p.estado==='cancelado'?'selected':''}>Cancelado</option>
        </select>
      `;

      const nombreTienda = p.est_nombre || '<i style="color:#999">Sin asignar</i>';
      const tipo = p.tipo_cliente || '—';
      const tipoBadgeClass = tipo === 'Registrado' ? 'badge-days green' : 'badge-days yellow';

      tr.innerHTML = `
        <td>${p.id_pedido}${p.codigo_seguimiento ? ' · <span style="font-family:monospace;font-size:0.82em;">' + escapeHtmlPedido(p.codigo_seguimiento) + '</span>' : ''}</td>
        <td>${p.cliente}</td>
        <td><span class="${tipoBadgeClass}">${tipo}</span></td>
        <td>${nombreTienda}</td>
        <td>${p.fecha_pedido}</td>
        <td>S/ ${parseFloat(p.total).toFixed(2)}</td>
        <td>${selEstado}</td>
        <td>
          <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">
            <button type="button" class="btn small primary" title="Ver Pedido" data-pedido-action="ver" data-id="${p.id_pedido}"><i class="fas fa-eye"></i></button>
            <button type="button" class="btn small secondary" title="Editar Pedido" data-pedido-action="editar" data-id="${p.id_pedido}"><i class="fas fa-edit"></i></button>
            <a href="${linkWsp}" target="_blank" rel="noopener noreferrer" class="btn small" title="${telWa ? 'Enviar a WhatsApp' : 'Sin WhatsApp'}" style="${telWa ? 'background:#25D366; color:white; border:none; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;' : 'opacity:0.45; pointer-events:none; cursor:not-allowed; background:#e5e7eb; color:#9ca3af; border:none; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;'}"><i class="fab fa-whatsapp"></i></a>
            <button type="button" class="btn small danger" title="Eliminar Pedido" data-pedido-action="eliminar" data-id="${p.id_pedido}"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });

    paginaActual = data.page ?? pagina;
    paintPaginationPedidos(data);

  } catch (err) {
    console.error(err);
    tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', err.message || 'Error');
    if (pagBox) pagBox.innerHTML = '';
  }
}

// Actualiza las flechas en el encabezado de la tabla
function actualizarIconosOrden() {
    document.querySelectorAll('.sortable').forEach(th => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) {
            th.classList.add(ordenActual.dir.toLowerCase());
        }
    });
}

// Aplicar filtros desde la UI
function aplicarFiltros() {
    filtrosActuales = {
        cliente: document.getElementById('f-cliente').value.trim(),
        estado: document.getElementById('f-estado').value,
        id_establecimiento: document.getElementById('f-establecimiento').value, 
        fecha_inicio: document.getElementById('f-fecha-ini').value,
        fecha_fin: document.getElementById('f-fecha-fin').value,
        min_total: document.getElementById('f-min-total').value,
        max_total: document.getElementById('f-max-total').value,
    };
    cargarPedidos(1); // Reset a pagina 1
    moduleFilters?.refreshBadge();
}

function limpiarFiltros() {
    document.getElementById('f-cliente').value = '';
    document.getElementById('f-estado').value = '';
    document.getElementById('f-establecimiento').value = ''; 
    document.getElementById('f-fecha-ini').value = '';
    document.getElementById('f-fecha-fin').value = '';
    document.getElementById('f-min-total').value = '';
    document.getElementById('f-max-total').value = '';
    
    filtrosActuales = {};
    ordenActual = { col: 'fecha_pedido', dir: 'DESC' }; // Reset orden por defecto
    cargarPedidos(1);
    moduleFilters?.refreshBadge();
}

// Cambiar estado rápido
async function cambioRapidoEstado(id, nuevoEstado) {
  try {
    const fd = new FormData();
    fd.append('action', 'change_status');
    fd.append('id_pedido', id);
    fd.append('estado', nuevoEstado);
    const res = await fetchJSON(API_PEDIDOS, { method:'POST', body:fd });
    if(!res.ok) alert('Error: ' + res.msg);
    else cargarPedidos(paginaActual); // Recargar para actualizar estilos si cambia de estado
  } catch(e) { console.error(e); }
}

// --- DETALLE / EDICIÓN ---
async function abrirDetalle(id, modo) {
  itemsEliminados = [];
  datosPedidoActual = null;
  const msg = document.getElementById('ped-message');
  msg.style.display = 'none';

  try {
    const data = await fetchJSON(`${API_PEDIDOS}?action=get_detail&id_pedido=${id}`);
    if (!data.ok) throw new Error(data.msg);

    const ped = data.pedido;
    datosPedidoActual = { pedido: ped, items: data.detalles };

    document.getElementById('panel-listado').style.display = 'none';
    document.getElementById('panel-detalle').style.display = 'block';

    document.getElementById('lbl-cliente').textContent = ped.cliente;
    const lblTipo = document.getElementById('lbl-tipo-cliente');
    if (lblTipo) {
      lblTipo.textContent = ped.tipo_cliente || '—';
      if (ped.tipo_cliente === 'Invitado' && ped.cliente_dni_invitado) {
        lblTipo.textContent += ` (DNI ${ped.cliente_dni_invitado})`;
      }
    }
    document.getElementById('lbl-telefono').textContent = ped.telefono || 'Sin número';
    
    const estInfo = ped.est_nombre 
        ? `${ped.est_nombre} (${ped.est_direccion || 'Sin dirección'})` 
        : 'No asignado';
    document.getElementById('lbl-establecimiento').textContent = estInfo;

    document.getElementById('lbl-tipo-entrega').textContent = ped.tipo_entrega || '-'; 

    document.getElementById('lbl-fecha').textContent = ped.fecha_pedido;
    const lblCodigo = document.getElementById('lbl-codigo-seguimiento');
    if (lblCodigo) lblCodigo.textContent = ped.codigo_seguimiento || '—';
    document.getElementById('edit-id-pedido').value = ped.id_pedido;
    document.getElementById('edit-estado').value = ped.estado;

    const isEdit = (modo === 'editar');
    document.getElementById('detalle-titulo').textContent = isEdit ? `Editar Pedido #${id}` : `Ver Pedido #${id}`;
    
    document.getElementById('actions-editar').style.display = isEdit ? 'flex' : 'none';
    document.getElementById('actions-ver').style.display = isEdit ? 'none' : 'flex';
    document.getElementById('edit-estado').disabled = !isEdit;

    // Renderizar Items
    const tbody = document.querySelector('#tabla-detalle-items tbody');
    tbody.innerHTML = '';
    
    data.detalles.forEach(d => {
      const precio = parseFloat(d.precio_unitario);
      const subtotal = precio * d.cantidad;
      
      const tr = document.createElement('tr');
      tr.dataset.id = d.id_pedido_det; 
      tr.dataset.precio = precio;

      const inputCant = isEdit 
        ? `<input type="number" min="1" value="${d.cantidad}" class="input-cant" style="width:60px">`
        : d.cantidad;
      
      const btnDel = isEdit
        ? `<button type="button" class="btn small danger btn-del-item">X</button>`
        : '';

      const opcTxt = formatoOpcionesDetallePedido(d.opciones_json);
      const productoHtml = opcTxt
        ? `<div>${escapeHtmlPedido(d.producto_nombre)}</div><div style="font-size:0.8rem;color:#4b5563;margin-top:6px;line-height:1.35;">${escapeHtmlPedido(opcTxt)}</div>`
        : escapeHtmlPedido(d.producto_nombre);

      tr.innerHTML = `
        <td>${productoHtml}</td>
        <td>S/ ${precio.toFixed(2)}</td>
        <td>${inputCant}</td>
        <td class="td-subtotal">S/ ${subtotal.toFixed(2)}</td>
        <td>${btnDel}</td>
      `;
      tbody.appendChild(tr);
    });

    recalcularTotalVisual();

  } catch (err) {
    alert(err.message);
  }
}

function recalcularTotalVisual() {
  const rows = document.querySelectorAll('#tabla-detalle-items tbody tr');
  let total = 0;
  rows.forEach(tr => {
    if (tr.style.display === 'none') return;
    const precio = parseFloat(tr.dataset.precio);
    const input = tr.querySelector('.input-cant');
    const cant = input ? parseInt(input.value) : parseInt(tr.children[2].textContent);
    
    if (cant > 0) {
        const sub = precio * cant;
        tr.querySelector('.td-subtotal').textContent = `S/ ${sub.toFixed(2)}`;
        total += sub;
    }
  });
  document.getElementById('lbl-total-calc').textContent = `S/ ${total.toFixed(2)}`;
}

async function guardarCambiosPedido(ev) {
  ev.preventDefault();
  
  const rows = document.querySelectorAll('#tabla-detalle-items tbody tr');
  let tieneItems = false;
  rows.forEach(tr => { if(tr.style.display !== 'none') tieneItems = true; });

  if (!tieneItems) {
      alert('El pedido debe tener al menos un producto. Si desea eliminarlo completamente, use el botón de basura en el listado principal.');
      return;
  }

  if(!confirm('¿Guardar cambios en el pedido?')) return;

  const idPedido = document.getElementById('edit-id-pedido').value;
  const estado = document.getElementById('edit-estado').value;

  const items = [];
  rows.forEach(tr => {
    if (tr.style.display === 'none') return;
    const input = tr.querySelector('.input-cant');
    if (input) {
        items.push({
            id_pedido_det: tr.dataset.id, 
            cantidad: parseInt(input.value)
        });
    }
  });

  const fd = new FormData();
  fd.append('action', 'update_full');
  fd.append('id_pedido', idPedido);
  fd.append('estado', estado);
  fd.append('items', JSON.stringify(items));
  fd.append('eliminados', JSON.stringify(itemsEliminados));

  try {
    const res = await fetchJSON(API_PEDIDOS, { method:'POST', body:fd });
    if (!res.ok) throw new Error(res.msg);
    
    alert('Pedido actualizado correctamente.');
    cargarPedidos(paginaActual); 
  } catch (err) {
    alert('Error al guardar: ' + err.message);
  }
}

/**
 * Abre ventana de impresión con maquetación A4 o ticket 80 mm.
 * @param {'a4'|'ticket'} formato
 */
function imprimirPedidoDetalle(formato) {
  if (!datosPedidoActual) return;
  const p = datosPedidoActual.pedido;
  const items = datosPedidoActual.items;
  const isTicket = formato === 'ticket';

  const totalNum = parseFloat(p.total);
  const totalStr = Number.isFinite(totalNum) ? totalNum.toFixed(2) : String(p.total ?? '0');

  const entregaTxt =
    (p.tipo_entrega || '').toLowerCase() === 'delivery'
      ? 'Envío a domicilio'
      : (p.tipo_entrega || '').toLowerCase() === 'tienda'
        ? 'Recojo en tienda'
        : escapeHtmlPedido(p.tipo_entrega || '—');

  const dirEnvio =
    p.direccion_envio && String(p.direccion_envio).trim() !== ''
      ? escapeHtmlPedido(String(p.direccion_envio).trim())
      : '';

  let filasHtml = '';
  items.forEach((item) => {
    const cant = parseInt(item.cantidad, 10) || 0;
    const pu = parseFloat(item.precio_unitario);
    const sub = (Number.isFinite(pu) ? pu : 0) * cant;
    const opt = formatoOpcionesDetallePedido(item.opciones_json);
    const nombre = escapeHtmlPedido(item.producto_nombre || '');
    const optHtml = opt
      ? `<div class="item-opc">${escapeHtmlPedido(opt)}</div>`
      : '';

    if (isTicket) {
      filasHtml += `
        <div class="ticket-line">
          <div class="ticket-row"><span class="t-qty">${cant}×</span><span class="t-name">${nombre}</span></div>
          ${optHtml}
          <div class="ticket-row sub"><span></span><span>S/ ${sub.toFixed(2)}</span></div>
        </div>`;
    } else {
      filasHtml += `
        <tr>
          <td><div class="cell-name">${nombre}</div>${optHtml}</td>
          <td class="num">S/ ${pu.toFixed(2)}</td>
          <td class="num">${cant}</td>
          <td class="num">S/ ${sub.toFixed(2)}</td>
        </tr>`;
    }
  });

  const metaCliente = escapeHtmlPedido(p.cliente || '—');
  const metaTel = escapeHtmlPedido(p.telefono || '—');
  const metaEst = escapeHtmlPedido(
    p.est_nombre ? `${p.est_nombre}${p.est_direccion ? ' — ' + p.est_direccion : ''}` : '—'
  );
  const metaFecha = escapeHtmlPedido(p.fecha_pedido || '—');
  const metaEstado = escapeHtmlPedido(p.estado || '—');

  const bloqueDir =
    dirEnvio && (p.tipo_entrega || '').toLowerCase() === 'delivery'
      ? `<div class="block"><strong>Dirección de envío:</strong> ${dirEnvio}</div>`
      : '';

  const innerBody = isTicket
    ? `
    <div class="ticket-wrap">
      <div class="ticket-center ticket-title">PEDIDO #${escapeHtmlPedido(String(p.id_pedido))}</div>
      <div class="ticket-sep"></div>
      <div class="ticket-small">${metaFecha}</div>
      <div class="ticket-sep"></div>
      <div><strong>Cliente:</strong> ${metaCliente}</div>
      <div><strong>Tel:</strong> ${metaTel}</div>
      <div><strong>Entrega:</strong> ${entregaTxt}</div>
      ${dirEnvio && (p.tipo_entrega || '').toLowerCase() === 'delivery' ? `<div><strong>Dir. envío:</strong> ${dirEnvio}</div>` : ''}
      <div><strong>Local:</strong> ${metaEst}</div>
      <div><strong>Estado:</strong> ${metaEstado}</div>
      <div class="ticket-sep"></div>
      ${filasHtml}
      <div class="ticket-sep"></div>
      <div class="ticket-row total"><span>TOTAL</span><span>S/ ${totalStr}</span></div>
      <div class="ticket-small ticket-footer">Gracias por su compra</div>
    </div>`
    : `
    <h1>Pedido #${escapeHtmlPedido(String(p.id_pedido))}</h1>
    <div class="meta-grid">
      <div><strong>Fecha:</strong> ${metaFecha}</div>
      <div><strong>Estado:</strong> ${metaEstado}</div>
      <div><strong>Cliente:</strong> ${metaCliente}</div>
      <div><strong>Teléfono:</strong> ${metaTel}</div>
      <div><strong>Establecimiento:</strong> ${metaEst}</div>
      <div><strong>Entrega:</strong> ${entregaTxt}</div>
    </div>
    ${bloqueDir}
    <table>
      <thead>
        <tr>
          <th>Producto</th>
          <th>P. unit.</th>
          <th>Cant.</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>${filasHtml}</tbody>
    </table>
    <div class="total-bar"><span>Total</span><span>S/ ${totalStr}</span></div>`;

  const pageCss = isTicket
    ? `
    @page { size: 80mm auto; margin: 3mm; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: ui-monospace, "Cascadia Code", "Consolas", monospace;
      font-size: 11px;
      line-height: 1.35;
      color: #000;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .ticket-wrap { width: 72mm; max-width: 100%; margin: 0 auto; padding: 2mm 1mm; }
    .ticket-center { text-align: center; }
    .ticket-title { font-weight: 700; font-size: 13px; letter-spacing: 0.02em; }
    .ticket-sep { border-top: 1px dashed #333; margin: 6px 0; }
    .ticket-small { font-size: 10px; color: #333; }
    .ticket-line { margin-bottom: 8px; }
    .ticket-row { display: flex; justify-content: space-between; gap: 6px; }
    .ticket-row.sub { font-size: 10px; color: #444; }
    .t-qty { flex: 0 0 auto; font-weight: 600; }
    .t-name { flex: 1; word-break: break-word; }
    .item-opc { font-size: 9px; color: #444; margin: 2px 0 0 18px; white-space: pre-wrap; }
    .ticket-row.total { font-weight: 700; font-size: 13px; margin-top: 6px; }
    .ticket-footer { text-align: center; margin-top: 8px; }
    `
    : `
    @page { size: A4; margin: 14mm; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      font-size: 13px;
      line-height: 1.45;
      color: #111;
      max-width: 190mm;
      margin: 0 auto;
      padding: 8px;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    h1 { font-size: 1.35rem; margin: 0 0 14px; border-bottom: 2px solid #333; padding-bottom: 8px; }
    .meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px 24px;
      margin-bottom: 16px;
      padding: 12px;
      background: #f6f7f9;
      border-radius: 8px;
    }
    .block { margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border-bottom: 1px solid #ddd; padding: 8px 6px; vertical-align: top; }
    th { background: #f0f1f3; text-align: left; font-size: 12px; }
    td.num { text-align: right; white-space: nowrap; }
    .cell-name { font-weight: 600; }
    .item-opc { font-size: 11px; font-weight: 400; color: #444; margin-top: 4px; white-space: pre-wrap; }
    .total-bar {
      display: flex; justify-content: flex-end; align-items: center;
      gap: 24px; margin-top: 18px; padding-top: 12px; border-top: 2px solid #333;
      font-size: 1.1rem; font-weight: 700;
    }
    `;

  const html = `<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">
<title>Pedido #${escapeHtmlPedido(String(p.id_pedido))}</title>
<style>${pageCss}</style></head><body>${innerBody}</body></html>`;

  const w = window.open('', '_blank');
  if (!w) {
    alert('Active las ventanas emergentes para poder imprimir.');
    return;
  }
  w.document.open();
  w.document.write(html);
  w.document.close();
  w.focus();
  setTimeout(() => {
    try {
      w.print();
    } catch (e) {
      console.error(e);
    }
  }, 200);
}

function enviarWhatsAppDetalle() {
    if (!datosPedidoActual) return;
    const p = datosPedidoActual.pedido;
    const d = datosPedidoActual.items;
    
    if (!p.whatsapp) { alert('El cliente no tiene WhatsApp registrado.'); return; }

    let msg = `*Hola ${p.cliente}, aquí el resumen de tu pedido #${p.id_pedido}:*\n`;
    d.forEach(item => {
        msg += `- ${item.cantidad} x ${item.producto_nombre} (S/ ${item.precio_unitario})\n`;
        const opt = formatoOpcionesDetallePedido(item.opciones_json);
        if (opt) msg += `    └ ${opt}\n`;
    });
    msg += `\n*Total: S/ ${parseFloat(p.total).toFixed(2)}*\n`;
    msg += `Estado: ${p.estado}`;
    if (p.codigo_seguimiento) {
        msg += `\n*Código de seguimiento:* ${p.codigo_seguimiento}`;
        msg += `\n*Seguimiento:* ${window.location.origin}/pedido_seguimiento.php?id=${p.id_pedido}&codigo=${encodeURIComponent(p.codigo_seguimiento)}`;
    }
    
    if(p.est_nombre) {
        msg += `\nEstablecimiento: ${p.est_nombre}`;
    }

    const url = `https://wa.me/51${p.whatsapp.replace(/\D/g,'')}?text=${encodeURIComponent(msg)}`;
    window.open(url, '_blank');
}

// Listeners Globales
document.addEventListener('DOMContentLoaded', () => {
  const filtersRoot = document.querySelector('[data-admin-filters]');
  moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
    ? filtersRoot._adminFiltersInstance
    : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

  cargarFiltroEstablecimientos(); // Cargar opciones del select
  cargarPedidos(1);

  // Botones de filtro
  document.getElementById('btn-filtrar').addEventListener('click', aplicarFiltros);
  document.getElementById('btn-limpiar').addEventListener('click', limpiarFiltros);

  // Ordenamiento (clic en headers)
  document.querySelectorAll('th.sortable').forEach(th => {
      th.addEventListener('click', () => {
          const col = th.dataset.sort;
          if (ordenActual.col === col) {
              // Toggle direccion
              ordenActual.dir = (ordenActual.dir === 'ASC') ? 'DESC' : 'ASC';
          } else {
              // Nueva columna, default DESC
              ordenActual.col = col;
              ordenActual.dir = 'DESC';
          }
          cargarPedidos(1);
      });
  });

  // UI Eventos
  const volver = () => {
    document.getElementById('panel-detalle').style.display = 'none';
    document.getElementById('panel-listado').style.display = 'block';
  };
  document.getElementById('btn-volver-listado').addEventListener('click', volver);
  document.getElementById('btn-cancelar-detalle').addEventListener('click', volver);

  document.getElementById('form-detalle').addEventListener('submit', guardarCambiosPedido);
  document.getElementById('btn-whatsapp-detalle').addEventListener('click', enviarWhatsAppDetalle);
  document.getElementById('btn-print-a4').addEventListener('click', () => imprimirPedidoDetalle('a4'));
  document.getElementById('btn-print-ticket').addEventListener('click', () => imprimirPedidoDetalle('ticket'));

  document.querySelector('#tabla-pedidos tbody').addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-pedido-action]');
    if (!btn) return;

    const action = btn.getAttribute('data-pedido-action');
    const id = parseInt(btn.getAttribute('data-id') || '0', 10);
    if (!id) return;

    if (action === 'ver' || action === 'editar') {
      abrirDetalle(id, action);
    } else if (action === 'eliminar') {
      eliminarPedido(id);
    }
  });

  document.querySelector('#tabla-pedidos tbody').addEventListener('change', (ev) => {
    if(ev.target.matches('.status-quick')) {
        cambioRapidoEstado(ev.target.dataset.id, ev.target.value);
    }
  });

  document.querySelector('#tabla-detalle-items tbody').addEventListener('click', (ev) => {
    if (ev.target.classList.contains('btn-del-item')) {
        const tr = ev.target.closest('tr');
        if (confirm('¿Quitar este producto del pedido?')) {
            tr.style.display = 'none';
            itemsEliminados.push(tr.dataset.id);
            recalcularTotalVisual();
        }
    }
  });

  document.querySelector('#tabla-detalle-items tbody').addEventListener('input', (ev) => {
    if (ev.target.classList.contains('input-cant')) {
        recalcularTotalVisual();
    }
  });
});

async function eliminarPedido(id) {
  if(!confirm('¿Eliminar pedido definitivamente?')) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('id_pedido',id);
  try {
    const res = await fetchJSON(API_PEDIDOS, {method:'POST', body:fd});
    if(res.ok) { alert('Eliminado'); cargarPedidos(paginaActual); }
    else alert(res.msg);
  } catch(e) { console.error(e); }
}
})();