(function () {

  'use strict';

  const API = 'models/credito_devoluciones_model.php';

  let tab = 'pendiente';

  let page = 1;

  let perPage = 15;

  let filtros = { q: '', sort: 'fecha_solicitud', dir: 'DESC' };

  let moduleFilters = null;



  function actualizarIconosOrden() {

    const sortSel = $('dev-f-sort');

    if (sortSel && sortSel.value !== filtros.sort) {

      sortSel.value = filtros.sort;

    }

  }



  function leerFiltros() {

    return {

      q: ($('dev-f-q') || {}).value || '',

      sort: ($('dev-f-sort') || {}).value || 'fecha_solicitud',

      dir: filtros.dir,

    };

  }



  const $ = (id) => document.getElementById(id);



  function csrf() {

    const m = document.querySelector('meta[name="csrf-token"]');

    return m ? m.getAttribute('content') : '';

  }



  function msg(text, ok) {

    const el = $('dev-message');

    if (!el) return;

    el.textContent = text;

    el.style.display = 'block';

    el.style.background = ok ? '#dcfce7' : '#fee2e2';

    el.style.color = ok ? '#166534' : '#991b1b';

    el.style.padding = '10px 14px';

    el.style.borderRadius = '6px';

    setTimeout(() => { el.style.display = 'none'; }, 4000);

  }



  function esc(s) {

    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');

  }



  function acciones(row) {

    const id = row.id_devolucion;

    const tipo = row.tipo;

    let html = '';

    if (tab === 'pendiente') {

      html += `<button type="button" class="btn small primary" data-act="aprobar" data-id="${id}" title="Aprobar" aria-label="Aprobar"><i class="fas fa-check" aria-hidden="true"></i></button>`;

      html += `<button type="button" class="btn small danger" data-act="rechazar" data-id="${id}" title="Rechazar" aria-label="Rechazar"><i class="fas fa-times" aria-hidden="true"></i></button>`;

    }

    if (tab === 'aprobada' && tipo === 'devolucion_cliente') {

      html += `<button type="button" class="btn small primary" data-act="recogida" data-id="${id}" title="Marcar recogido" aria-label="Marcar recogido"><i class="fas fa-box" aria-hidden="true"></i></button>`;

    }

    if ((tab === 'aprobada' && tipo === 'sin_stock_asociado') || (tab === 'recogida' && tipo === 'devolucion_cliente')) {

      html += `<button type="button" class="btn small primary" data-act="acreditar" data-id="${id}" title="Abonar al monedero" aria-label="Abonar"><i class="fas fa-wallet" aria-hidden="true"></i></button>`;

    }

    return html;

  }



  async function cargar() {

    const list = $('dev-list');

    if (!list) return;

    list.innerHTML = '<p>Cargando...</p>';

    try {

      const r = await fetch(`${API}?action=list&tab=${encodeURIComponent(tab)}&page=${page}&per_page=${perPage}&sort=${encodeURIComponent(filtros.sort)}&dir=${encodeURIComponent(filtros.dir)}&q=${encodeURIComponent(filtros.q)}`);

      const j = await r.json();

      if (!j.ok) {
        list.innerHTML = '<p>Error: ' + esc(j.msg || 'No se pudo cargar.') + '</p>';
        return;
      }
      actualizarIconosOrden();
      if (j.conteos) $('cnt-pendiente').textContent = String(j.conteos.pendiente ?? 0);
      const rows = j.data || [];
      if (!rows.length) { list.innerHTML = '<p>Sin registros.</p>'; return; }
      list.innerHTML = rows.map((row) => {

        const ev = row.evidencia_url ? `<a href="${esc(row.evidencia_url)}" target="_blank" rel="noopener"><img class="voucher-thumb" src="${esc(row.evidencia_url)}" alt="Evidencia"></a>` : '';

        return `<article class="cred-card">

          <div><strong>#${row.id_devolucion}</strong> · Pedido #${row.id_pedido} · <span class="tipo-badge">${esc(row.tipo_label)}</span></div>

          <div>${esc(row.usuario_nombre)} · ${esc(row.email)} · ${esc(row.producto_nombre || '—')}</div>

          <div>S/ ${Number(row.monto_credito).toFixed(2)} · ${esc(row.estado_label)} · ${esc(row.fecha_solicitud)}</div>

          <div style="font-size:0.85rem;color:#475569;">${esc(row.motivo || '')}</div>

          ${ev}

          <div class="cred-actions">${acciones(row)}</div>

        </article>`;

      }).join('');

      list.querySelectorAll('[data-act]').forEach((btn) => {

        btn.addEventListener('click', () => accion(btn.getAttribute('data-act'), Number(btn.getAttribute('data-id'))));

      });

      if (typeof AdminPagination !== 'undefined') {

        AdminPagination.render($('pagination-container'), {

          currentPage: j.page, totalPages: j.total_pages, totalItems: j.total_items, perPage: j.per_page,

          allowedPerPage: [15, 25, 50, 100],

          onPageChange: (p) => { page = p; cargar(); },

          onPerPageChange: (n) => { perPage = n; page = 1; cargar(); },

        });

      }

    } catch (e) { console.error(e); }

  }



  async function accion(act, id) {

    if (act === 'rechazar') {

      const motivo = prompt('Motivo del rechazo:');

      if (!motivo) return;

      const fd = new FormData();

      fd.append('action', 'rechazar');

      fd.append('id_devolucion', String(id));

      fd.append('motivo', motivo);

      fd.append('csrf_token', csrf());

      const r = await fetch(API, { method: 'POST', body: fd });

      const j = await r.json();

      msg(j.msg || 'Error', j.ok);

      if (j.ok) cargar();

      return;

    }

    const labels = { aprobar: '¿Aprobar devolución?', recogida: '¿Marcar producto recogido?', acreditar: '¿Abonar al monedero del usuario?' };

    if (!confirm(labels[act] || '¿Confirmar?')) return;

    const fd = new FormData();

    fd.append('action', act);

    fd.append('id_devolucion', String(id));

    fd.append('csrf_token', csrf());

    const r = await fetch(API, { method: 'POST', body: fd });

    const j = await r.json();

    msg(j.msg || 'Error', j.ok);

    if (j.ok) cargar();

  }



  document.querySelectorAll('.cred-tab').forEach((t) => {

    t.addEventListener('click', () => {

      document.querySelectorAll('.cred-tab').forEach((x) => x.classList.remove('active'));

      t.classList.add('active');

      tab = t.getAttribute('data-tab');

      page = 1;

      cargar();

    });

  });



  document.addEventListener('DOMContentLoaded', () => {

    const filtersRoot = document.querySelector('[data-admin-filters]');

    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)

      ? filtersRoot._adminFiltersInstance

      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    filtros = leerFiltros();

    cargar();

    $('dev-btn-filtrar')?.addEventListener('click', () => {

      filtros = leerFiltros();

      page = 1;

      cargar();

      moduleFilters?.refreshBadge();

    });

    $('dev-btn-limpiar')?.addEventListener('click', () => {

      const q = $('dev-f-q');

      if (q) q.value = '';

      filtros = leerFiltros();

      page = 1;

      cargar();

      moduleFilters?.refreshBadge();

    });

    $('dev-f-sort')?.addEventListener('change', () => {

      filtros.sort = $('dev-f-sort').value;

      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';

      page = 1;

      cargar();

    });

  });

})();

