(function () {
  'use strict';
  const API = 'models/credito_recargas_model.php';
  let tab = 'en_revision';
  let page = 1;
  let perPage = 15;
  let filtros = { q: '', sort: 'fecha_solicitud', dir: 'DESC' };
  let moduleFilters = null;

  function actualizarIconosOrden() {
    const sortSel = $('cred-f-sort');
    if (sortSel && sortSel.value !== filtros.sort) {
      sortSel.value = filtros.sort;
    }
  }

  function leerFiltros() {
    return {
      q: ($('cred-f-q') || {}).value || '',
      sort: ($('cred-f-sort') || {}).value || 'fecha_solicitud',
      dir: filtros.dir,
    };
  }

  const $ = (id) => document.getElementById(id);

  function csrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function msg(text, ok) {
    const el = $('cred-message');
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

  async function cargar() {
    const list = $('cred-list');
    if (!list) return;
    list.innerHTML = '<p>Cargando...</p>';
    try {
      const r = await fetch(`${API}?action=list&tab=${encodeURIComponent(tab)}&page=${page}&per_page=${perPage}&sort=${encodeURIComponent(filtros.sort)}&dir=${encodeURIComponent(filtros.dir)}&q=${encodeURIComponent(filtros.q)}`);
      const j = await r.json();
      if (!j.ok) { list.innerHTML = '<p>Error</p>'; return; }
      actualizarIconosOrden();
      if (j.conteos) $('cnt-revision').textContent = String(j.conteos.en_revision ?? 0);
      if (!j.data.length) { list.innerHTML = '<p>Sin registros.</p>'; return; }
      list.innerHTML = j.data.map((row) => {
        const voucher = row.voucher_url ? `<a href="${esc(row.voucher_url)}" target="_blank" rel="noopener"><img class="voucher-thumb" src="${esc(row.voucher_url)}" alt="Voucher"></a>` : '';
        const actions = tab === 'en_revision' ? `
          <button type="button" class="btn small primary" data-act="aprobar" data-id="${row.id_recarga}" title="Aprobar y acreditar" aria-label="Aprobar"><i class="fas fa-check" aria-hidden="true"></i></button>
          <button type="button" class="btn small danger" data-act="rechazar" data-id="${row.id_recarga}" title="Rechazar" aria-label="Rechazar"><i class="fas fa-times" aria-hidden="true"></i></button>` : '';
        return `<article class="cred-card">
          <div><strong>#${row.id_recarga}</strong> · ${esc(row.usuario_nombre)} · ${esc(row.email)}</div>
          <div>S/ ${Number(row.monto).toFixed(2)} · ${esc(row.pago_metodo)} · ${esc(row.pago_estado)} · ${esc(row.fecha_solicitud)}</div>
          ${voucher}
          <div class="cred-actions">${actions}</div>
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
      fd.append('id_recarga', String(id));
      fd.append('motivo', motivo);
      fd.append('csrf_token', csrf());
      const r = await fetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      msg(j.msg || j.mensaje || 'Error', j.ok);
      if (j.ok) cargar();
      return;
    }
    if (!confirm('¿Aprobar recarga y abonar al monedero del usuario?')) return;
    const fd = new FormData();
    fd.append('action', 'aprobar');
    fd.append('id_recarga', String(id));
    fd.append('csrf_token', csrf());
    const r = await fetch(API, { method: 'POST', body: fd });
    const j = await r.json();
    msg(j.msg || j.mensaje || 'Error', j.ok);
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
    $('cred-btn-filtrar')?.addEventListener('click', () => {
      filtros = leerFiltros();
      page = 1;
      cargar();
      moduleFilters?.refreshBadge();
    });
    $('cred-btn-limpiar')?.addEventListener('click', () => {
      const q = $('cred-f-q');
      if (q) q.value = '';
      filtros = leerFiltros();
      page = 1;
      cargar();
      moduleFilters?.refreshBadge();
    });
    $('cred-f-sort')?.addEventListener('change', () => {
      filtros.sort = $('cred-f-sort').value;
      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';
      page = 1;
      cargar();
    });
  });
})();
