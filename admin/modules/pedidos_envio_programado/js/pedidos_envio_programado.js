(function () {
'use strict';

function esc(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

  const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/pedidos_envio_programado_model.php')
    : 'models/pedidos_envio_programado_model.php';

  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

  let modoActivo = 'pendiente';

  const seleccionados = new Set();

  let paginaPedidos = 1;

  let paginaLotes = 1;

  let envPedPerPage = 15;

  let envLotePerPage = 15;

  let envFiltroRepartidor = '';

  let envRepartidorPredeterminado = '';



  const $ = (id) => document.getElementById(id);



  function showMsg(msg, ok) {

    const el = $('env-message');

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





  function fmtMoney(n) {

    return Number(n || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  }



  function paintEnvPedidosPagination(data) {

    const container = $('pagination-env-pedidos');

    if (!container || typeof AdminPagination === 'undefined') return;

    AdminPagination.render(container, {

      currentPage: data.page ?? paginaPedidos,

      totalPages: data.total_pages ?? 1,

      totalItems: data.total_items ?? 0,

      perPage: data.per_page ?? envPedPerPage,

      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,

      onPageChange: (p) => { paginaPedidos = p; cargarLista(p, paginaLotes); },

      onPerPageChange: (n) => { envPedPerPage = n; paginaPedidos = 1; cargarLista(1, paginaLotes); },

    });

  }



  function paintEnvLotesPagination(data) {

    const container = $('pagination-env-lotes');

    if (!container || typeof AdminPagination === 'undefined') return;

    AdminPagination.render(container, {

      currentPage: data.lote_page ?? paginaLotes,

      totalPages: data.lote_total_pages ?? 1,

      totalItems: data.lote_total_items ?? 0,

      perPage: data.lote_per_page ?? envLotePerPage,

      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,

      onPageChange: (p) => { paginaLotes = p; cargarLista(paginaPedidos, p); },

      onPerPageChange: (n) => { envLotePerPage = n; paginaLotes = 1; cargarLista(paginaPedidos, 1); },

    });

  }



  function actualizarBtnProgramar() {

    const btn = $('btn-programar');

    if (!btn) return;

    const puede = modoActivo === 'pendiente' && seleccionados.size > 0 && $('hora-salida')?.value;

    btn.disabled = !puede;

  }



  function renderPedido(p) {

    const id = Number(p.id_pedido);

    const checked = seleccionados.has(id) ? ' checked' : '';

    const chk = modoActivo === 'pendiente'

      ? `<input type="checkbox" data-id="${id}"${checked}>`

      : '';

    const hora = p.hora_recojo_programada

      ? `<div class="meta"><i class="far fa-clock"></i> ${esc(p.hora_recojo_programada)}</div>`
      : '';

    const lote = p.id_envio_lote
      ? `<div class="meta">Lote #${esc(p.id_envio_lote)}</div>`
      : '';

    return `
      <label class="env-card">
        ${chk}
        <div class="info">
          <div class="pid">Pedido #${id} · S/ ${fmtMoney(p.total)}</div>
          <div class="meta"><i class="fas fa-user"></i> ${esc(p.cliente || '—')}</div>
          <div class="meta"><i class="fas fa-map-marker-alt"></i> ${esc(p.direccion_envio || '—')}</div>
          <div class="meta">Estado: ${esc(p.estado)} · ${Number(p.distancia_km || 0).toFixed(2)} km</div>

          ${hora}${lote}

        </div>

      </label>`;

  }



  function renderLote(l) {

    return `

      <div class="env-lote">

        <h4>Lote #${l.id_lote} · ${l.cant_pedidos || 0} pedido(s)</h4>

        <div class="meta"><i class="fas fa-motorcycle"></i> ${esc((l.repartidor_nombre || '').trim() || '—')} ${l.placa ? '· ' + esc(l.placa) : ''}</div>
        <div class="meta"><i class="far fa-clock"></i> ${esc(l.hora_salida_programada || '—')}</div>
        ${l.observacion ? `<div class="meta">${esc(l.observacion)}</div>` : ''}

      </div>`;

  }



  async function cargarRepartidores() {

    const r = await fetch(API + '?action=repartidores', { cache: 'no-store', credentials: 'same-origin' });

    const j = await r.json();

    if (!j.ok) return;

    const sel = $('filtro-repartidor');

    if (!sel) return;

    sel.innerHTML = '<option value="">Todos / predeterminado</option>';

    (j.repartidores || []).forEach((rep) => {

      const opt = document.createElement('option');

      opt.value = String(rep.id_repartidor);

      const nom = (rep.nombre || '').trim();

      opt.textContent = nom + ' — ' + (rep.placa || '') + (Number(rep.predeterminado) ? ' ★' : '');

      sel.appendChild(opt);

    });

    envRepartidorPredeterminado = j.id_repartidor_predeterminado
      ? String(j.id_repartidor_predeterminado)
      : '';

    if (envRepartidorPredeterminado) {

      sel.value = envRepartidorPredeterminado;

    }

    envFiltroRepartidor = sel.value || '';

  }



  async function cargarLista(pagPed = paginaPedidos, pagLote = paginaLotes) {

    const idRep = envFiltroRepartidor;

    const params = new URLSearchParams({

      action: 'list',

      modo: modoActivo,

      page: String(pagPed),

      per_page: String(envPedPerPage),

      lote_page: String(pagLote),

      lote_per_page: String(envLotePerPage),

    });

    if (idRep) params.set('id_repartidor', idRep);



    const pagPedBox = $('pagination-env-pedidos');

    const pagLoteBox = $('pagination-env-lotes');

    if (pagPedBox) pagPedBox.innerHTML = '';

    if (pagLoteBox) pagLoteBox.innerHTML = '';



    try {

      const r = await fetch(API + '?' + params.toString(), { cache: 'no-store', credentials: 'same-origin' });

      const j = await r.json();

      if (!j.ok) {

        $('env-pedidos').innerHTML = adminEmptyHtml('fas fa-circle-exclamation', j.msg || 'Error');

        return;

      }



      paginaPedidos = j.page ?? pagPed;

      paginaLotes = j.lote_page ?? pagLote;

      envPedPerPage = j.per_page ?? envPedPerPage;

      envLotePerPage = j.lote_per_page ?? envLotePerPage;



      const pedidos = j.pedidos || [];

      if (!pedidos.length) {

        $('env-pedidos').innerHTML = adminEmptyHtml('fas fa-inbox', 'No hay pedidos en esta vista.');

      } else {

        $('env-pedidos').innerHTML = pedidos.map(renderPedido).join('');

        $('env-pedidos').querySelectorAll('input[type="checkbox"]').forEach((cb) => {

          cb.addEventListener('change', () => {

            const id = Number(cb.getAttribute('data-id'));

            if (cb.checked) seleccionados.add(id);

            else seleccionados.delete(id);

            actualizarBtnProgramar();

          });

        });

      }

      paintEnvPedidosPagination(j);



      const lotes = j.lotes || [];

      $('env-lotes').innerHTML = lotes.length

        ? lotes.map(renderLote).join('')

        : adminEmptyHtml('fas fa-layer-group', 'Sin lotes activos');

      paintEnvLotesPagination(j);

      actualizarBtnProgramar();

    } catch (e) {

      console.error(e);

      showMsg('Error de conexión', false);

    }

  }



  async function programarLote() {

    if (!seleccionados.size) {

      showMsg('Selecciona al menos un pedido.', false);

      return;

    }

    const hora = $('hora-salida')?.value;

    if (!hora) {

      showMsg('Indica la hora de salida.', false);

      return;

    }

    if (!confirm('¿Programar ' + seleccionados.size + ' pedido(s) en un mismo lote?')) return;



    const fd = new FormData();

    fd.append('action', 'programar_lote');

    fd.append('hora_salida', hora);

    fd.append('observacion', $('obs-lote')?.value || '');

    const idRep = $('filtro-repartidor')?.value || envFiltroRepartidor;

    if (idRep) fd.append('id_repartidor', idRep);

    seleccionados.forEach((id) => fd.append('ids_pedidos[]', String(id)));



    try {

      const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });

      const j = await r.json();

      if (!j.ok) {

        showMsg(j.msg || 'Error', false);

        return;

      }

      showMsg(j.msg || 'Programado.', true);

      seleccionados.clear();

      paginaPedidos = 1;

      cargarLista(1, paginaLotes);

    } catch (e) {

      console.error(e);

      showMsg('Error de conexión', false);

    }

  }



  document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    const moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    cargarRepartidores().then(() => cargarLista(1, 1));

    $('env-btn-filtrar')?.addEventListener('click', () => {

      envFiltroRepartidor = $('filtro-repartidor')?.value || '';

      seleccionados.clear();

      paginaPedidos = 1;

      cargarLista(1, paginaLotes);

      moduleFilters?.refreshBadge();

    });

    $('env-btn-limpiar')?.addEventListener('click', () => {

      const sel = $('filtro-repartidor');

      if (sel) {

        sel.value = envRepartidorPredeterminado || '';

      }

      envFiltroRepartidor = sel?.value || '';

      seleccionados.clear();

      paginaPedidos = 1;

      cargarLista(1, paginaLotes);

      moduleFilters?.refreshBadge();

    });

    $('hora-salida')?.addEventListener('change', actualizarBtnProgramar);

    $('btn-programar')?.addEventListener('click', programarLote);

    document.querySelectorAll('.env-tab').forEach((tab) => {

      tab.addEventListener('click', () => {

        document.querySelectorAll('.env-tab').forEach((t) => t.classList.remove('active'));

        tab.classList.add('active');

        modoActivo = tab.getAttribute('data-modo') || 'pendiente';

        seleccionados.clear();

        paginaPedidos = 1;

        cargarLista(1, paginaLotes);

      });

    });

  });

})();

