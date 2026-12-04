(function () {
  'use strict';
  const API = 'models/comunidad_model.php';
  let tab = 'en_revision';
  let page = 1;
  let perPage = 15;
  let filtros = { q: '', sort: 'fecha_solicitud', dir: 'DESC' };
  let moduleFilters = null;

  const $ = (id) => document.getElementById(id);

  function csrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function msg(text, ok) {
    const el = $('comu-message');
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

  function soloDigitos(s) {
    return String(s == null ? '' : s).replace(/\D/g, '');
  }

  function contactoBotones(row) {
    let html = '';
    const wa = soloDigitos(row.whatsapp || row.telefono);
    if (wa) {
      const num = wa.length === 9 ? '51' + wa : wa;
      html += `<a class="btn small secondary" href="https://wa.me/${num}" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a> `;
    }
    const tel = soloDigitos(row.telefono || row.whatsapp);
    if (tel) {
      html += `<a class="btn small secondary" href="tel:${tel}" title="Llamar" aria-label="Llamar"><i class="fas fa-phone" aria-hidden="true"></i></a>`;
    }
    return html;
  }

  function leerFiltros() {
    return {
      q: ($('comu-f-q') || {}).value || '',
      sort: ($('comu-f-sort') || {}).value || 'fecha_solicitud',
      dir: filtros.dir,
    };
  }

  function badgeMembresia(estado, fechaFin) {
    if (!estado) return '—';
    let cls = 'comu-badge--cancelado';
    if (estado === 'activo') cls = 'comu-badge--activo';
    else if (estado === 'vencido' || estado === 'terminado') cls = 'comu-badge--vencido';
    else if (estado === 'pendiente') cls = 'comu-badge--pendiente';
    const ff = fechaFin ? ' · vence ' + esc(fechaFin) : '';
    return `<span class="comu-badge ${cls}">${esc(estado)}${ff}</span>`;
  }

  function labelPlazo(dias, fechaLimite) {
    const ff = fechaLimite ? esc(fechaLimite) : '';
    if (dias == null) {
      return ff ? `<span class="comu-badge comu-badge--pendiente">hasta ${ff}</span>` : '—';
    }
    const n = Number(dias);
    let txt;
    let cls = 'comu-badge--pendiente';
    if (n <= 0) {
      txt = 'Vence hoy';
      cls = 'comu-badge--vencido';
    } else if (n === 1) {
      txt = '1 día';
      cls = 'comu-badge--vencido';
    } else {
      txt = n + ' días';
      if (n <= 3) cls = 'comu-badge--vencido';
    }
    return `<span class="comu-badge ${cls}" title="${ff ? 'Límite: ' + ff : ''}">${txt}${ff ? ' · ' + ff : ''}</span>`;
  }

  function labelPeriodo(periodo) {
    const p = String(periodo || '').toLowerCase();
    if (p === 'mensual') return 'Mensual';
    if (p === 'anual') return 'Anual';
    return p ? esc(periodo) : '—';
  }

  function labelMetodoPago(row) {
    const metodo = String(row.pago_metodo || '').toLowerCase();
    const conCupon = Number(row.id_cupon || 0) > 0 || Number(row.descuento || 0) > 0.009;
    let label;
    if (metodo === 'cupon') {
      label = 'Solo cupón';
    } else if (metodo === 'yape' || metodo === 'plin') {
      const base = metodo === 'yape' ? 'Yape' : 'Plin';
      label = conCupon ? base + ' + cupón' : base;
    } else {
      label = metodo || '—';
    }
    const estado = row.pago_estado ? ' · ' + esc(row.pago_estado) : '';
    return esc(label) + estado;
  }

  function emptyRow(cols, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: 'fas fa-users', message: message });
    }
    return `<tr><td colspan="${cols}" style="text-align:center;">${esc(message)}</td></tr>`;
  }

  function colsForTab() {
    if (tab === 'pendientes') return 7;
    if (tab === 'miembros') return 9;
    if (tab === 'terminados') return 9;
    return 10;
  }

  function paintThead() {
    const thead = $('comu-thead');
    if (!thead) return;
    if (tab === 'pendientes') {
      thead.innerHTML = `<tr>
        <th>ID</th>
        <th>Usuario</th>
        <th>Email</th>
        <th>Fecha unión</th>
        <th>Plazo</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>`;
      return;
    }
    if (tab === 'miembros') {
      thead.innerHTML = `<tr>
        <th>ID</th>
        <th>Usuario</th>
        <th>Email</th>
        <th>Periodo</th>
        <th>Inicio</th>
        <th>Vence</th>
        <th>Último pago</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>`;
      return;
    }
    if (tab === 'terminados') {
      thead.innerHTML = `<tr>
        <th>ID</th>
        <th>Usuario</th>
        <th>Email</th>
        <th>Periodo</th>
        <th>Inicio</th>
        <th>Fin previsto</th>
        <th>Cierre</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>`;
      return;
    }
    thead.innerHTML = `<tr>
      <th>ID</th>
      <th>Usuario</th>
      <th>Email</th>
      <th>Monto</th>
      <th>Periodo</th>
      <th>Método</th>
      <th>Fecha</th>
      <th>Membresía</th>
      <th>Comprobante</th>
      <th>Acciones</th>
    </tr>`;
  }

  function bindListEvents(list) {
    list.querySelectorAll('[data-act]').forEach((btn) => {
      btn.addEventListener('click', () => accion(
        btn.getAttribute('data-act'),
        Number(btn.getAttribute('data-id')),
        btn.getAttribute('data-usuario') ? Number(btn.getAttribute('data-usuario')) : 0
      ));
    });
    list.querySelectorAll('[data-voucher]').forEach((img) => {
      img.addEventListener('click', () => abrirVoucher(img.getAttribute('data-voucher')));
    });
  }

  function actualizarConteos(c) {
    if (!c) return;
    if ($('comu-cnt-revision')) $('comu-cnt-revision').textContent = String(c.en_revision ?? 0);
    if ($('comu-cnt-activos')) $('comu-cnt-activos').textContent = String(c.miembros_activos ?? 0);
    if ($('comu-cnt-pendientes')) $('comu-cnt-pendientes').textContent = String(c.pendientes ?? 0);
    if ($('comu-cnt-miembros')) $('comu-cnt-miembros').textContent = String(c.miembros_activos ?? 0);
  }

  async function cargar() {
    const list = $('comu-list');
    if (!list) return;
    paintThead();
    const cols = colsForTab();
    list.innerHTML = `<tr><td colspan="${cols}" style="text-align:center;">Cargando...</td></tr>`;
    try {
      const r = await fetch(`${API}?action=list&tab=${encodeURIComponent(tab)}&page=${page}&per_page=${perPage}&sort=${encodeURIComponent(filtros.sort)}&dir=${encodeURIComponent(filtros.dir)}&q=${encodeURIComponent(filtros.q)}`);
      const j = await r.json();
      if (!j.ok) {
        list.innerHTML = emptyRow(cols, j.msg || 'Error al cargar');
        return;
      }
      actualizarConteos(j.conteos);
      if (!j.data.length) {
        list.innerHTML = emptyRow(cols, 'Sin registros.');
        renderPaginacion(j);
        return;
      }

      if (tab === 'pendientes') {
        list.innerHTML = j.data.map((row) => `<tr>
          <td>#${esc(row.id_membresia)}</td>
          <td>${esc(row.usuario_nombre)}</td>
          <td>${esc(row.email)}</td>
          <td>${esc(row.fecha_registro)}</td>
          <td>${labelPlazo(row.dias_restantes, row.fecha_limite_pago)}</td>
          <td><span class="comu-badge comu-badge--pendiente">Pendiente de pago</span></td>
          <td>
            <button type="button" class="btn small secondary" data-act="recordatorio_pago" data-id="${esc(row.id_membresia)}" title="Reenviar correo de pago pendiente" aria-label="Correo pago pendiente"><i class="fas fa-envelope" aria-hidden="true"></i></button>
            ${contactoBotones(row)}
          </td>
        </tr>`).join('');
        bindListEvents(list);
        renderPaginacion(j);
        return;
      }

      if (tab === 'miembros') {
        list.innerHTML = j.data.map((row) => {
          const pago = row.id_pago
            ? `S/ ${Number(row.monto || 0).toFixed(2)} · ${labelPeriodo(row.periodo)}`
            : '—';
          return `<tr>
            <td>#${esc(row.id_membresia)}</td>
            <td>${esc(row.usuario_nombre)}</td>
            <td>${esc(row.email)}</td>
            <td>${labelPeriodo(row.periodo)}</td>
            <td>${esc(row.fecha_inicio || '—')}</td>
            <td>${esc(row.fecha_fin || '—')}</td>
            <td>${pago}</td>
            <td>${badgeMembresia(row.membresia_estado, row.fecha_fin)}</td>
            <td>
              <button type="button" class="btn small danger" data-act="terminar" data-id="${esc(row.id_membresia)}" data-usuario="${esc(row.id_usuario)}" title="Terminar membresía" aria-label="Terminar membresía"><i class="fas fa-user-slash" aria-hidden="true"></i></button>
              ${contactoBotones(row)}
            </td>
          </tr>`;
        }).join('');
        bindListEvents(list);
        renderPaginacion(j);
        return;
      }

      if (tab === 'terminados') {
        list.innerHTML = j.data.map((row) => {
          const motivo = row.motivo ? `<div class="comu-motivo">${esc(row.motivo)}</div>` : '';
          return `<tr>
            <td>#${esc(row.id_historial)}</td>
            <td>${esc(row.usuario_nombre)}</td>
            <td>${esc(row.email)}</td>
            <td>${labelPeriodo(row.periodo)}</td>
            <td>${esc(row.fecha_inicio || '—')}</td>
            <td>${esc(row.fecha_fin || '—')}</td>
            <td>${esc(row.fecha_cierre || '—')}</td>
            <td>${badgeMembresia(row.estado, null)}${motivo}</td>
            <td>${contactoBotones(row)}</td>
          </tr>`;
        }).join('');
        bindListEvents(list);
        renderPaginacion(j);
        return;
      }

      list.innerHTML = j.data.map((row) => {
        const voucher = row.voucher_url
          ? `<img class="comu-voucher-thumb" src="${esc(row.voucher_url)}" alt="Comprobante" title="Ver comprobante" data-voucher="${esc(row.voucher_url)}">`
          : '—';
        const reviewActions = tab === 'en_revision' ? `
          <button type="button" class="btn small secondary" data-act="aprobar" data-id="${row.id_pago}" title="Verificar pago" aria-label="Verificar"><i class="fas fa-check" aria-hidden="true"></i></button>
          <button type="button" class="btn small danger" data-act="rechazar" data-id="${row.id_pago}" title="Rechazar" aria-label="Rechazar"><i class="fas fa-times" aria-hidden="true"></i></button> ` : '';
        const motivo = row.motivo_rechazo
          ? `<div class="comu-motivo">${esc(row.motivo_rechazo)}</div>`
          : '';
        const membresiaCell = `${badgeMembresia(row.membresia_estado, row.membresia_fecha_fin)}${motivo}`;
        return `<tr>
          <td>#${esc(row.id_pago)}</td>
          <td>${esc(row.usuario_nombre)}</td>
          <td>${esc(row.email)}</td>
          <td>S/ ${Number(row.monto).toFixed(2)}</td>
          <td>${labelPeriodo(row.periodo)}</td>
          <td>${labelMetodoPago(row)}</td>
          <td>${esc(row.fecha_solicitud)}</td>
          <td>${membresiaCell}</td>
          <td>${voucher}</td>
          <td>${reviewActions}${contactoBotones(row)}</td>
        </tr>`;
      }).join('');
      bindListEvents(list);
      renderPaginacion(j);
    } catch (e) {
      console.error(e);
      list.innerHTML = emptyRow(cols, 'Error de conexión');
    }
  }

  function abrirVoucher(url) {
    const modal = $('comu-voucher-modal');
    const img = $('comu-voucher-img');
    if (!modal || !img || !url) return;
    img.src = url;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  }

  function cerrarVoucher() {
    const modal = $('comu-voucher-modal');
    if (!modal) return;
    modal.style.display = 'none';
    const img = $('comu-voucher-img');
    if (img) img.src = '';
    document.body.style.overflow = '';
  }

  function renderPaginacion(j) {
    if (typeof AdminPagination === 'undefined') return;
    AdminPagination.render($('pagination-container'), {
      currentPage: j.page, totalPages: j.total_pages, totalItems: j.total_items, perPage: j.per_page,
      allowedPerPage: [15, 25, 50, 100],
      onPageChange: (p) => { page = p; cargar(); },
      onPerPageChange: (n) => { perPage = n; page = 1; cargar(); },
    });
  }

  async function accion(act, id, idUsuario) {
    const fd = new FormData();
    fd.append('csrf_token', csrf());
    if (act === 'recordatorio_pago') {
      if (!confirm('¿Enviar correo de pago pendiente?\n\nSe avisará el plazo de 7 días y los días restantes.')) return;
      fd.append('action', 'recordatorio_pago');
      fd.append('id_membresia', String(id));
    } else if (act === 'terminar') {
      const motivo = prompt('Motivo de término (opcional):', 'Terminada por administración');
      if (motivo === null) return;
      if (!confirm('¿Terminar esta membresía?\n\nEl usuario perderá los beneficios de la Comunidad y el periodo quedará en Terminados.')) return;
      fd.append('action', 'terminar');
      fd.append('id_usuario', String(idUsuario || 0));
      fd.append('motivo', motivo);
    } else if (act === 'rechazar') {
      const motivo = prompt('Motivo del rechazo:');
      if (!motivo) return;
      fd.append('action', 'rechazar');
      fd.append('id_pago', String(id));
      fd.append('motivo', motivo);
    } else {
      if (!confirm('¿Verificar este pago de membresía?\n\nSe registrará el ingreso en tu caja aperturada.')) return;
      fd.append('action', 'aprobar');
      fd.append('id_pago', String(id));
    }
    const r = await fetch(API, { method: 'POST', body: fd });
    const j = await r.json();
    msg(j.msg || 'Error', j.ok);
    if (j.ok) cargar();
  }

  async function cargarConfig() {
    try {
      const r = await fetch(`${API}?action=get_config`);
      const j = await r.json();
      if (j.ok && j.data) {
        if ($('comu-precio')) $('comu-precio').value = Number(j.data.precio_anual || 0).toFixed(2);
        if ($('comu-precio-mensual')) $('comu-precio-mensual').value = Number(j.data.precio_mensual || 0).toFixed(2);
        if ($('comu-beneficios')) $('comu-beneficios').value = j.data.beneficios || '';
      }
    } catch (e) { console.error(e); }
  }

  function showTab(name) {
    document.querySelectorAll('.comu-tab').forEach((t) => {
      t.classList.toggle('active', t.getAttribute('data-tab') === name);
    });
    tab = name === 'pagadas' ? 'miembros' : name;
    page = 1;
    const listPanel = $('panel-comu-list');
    if (listPanel) listPanel.style.display = 'block';
    cargar();
  }

  function mostrarConfig(mostrar) {
    const configPanel = $('panel-config-comunidad');
    const listPanel = $('panel-comu-list');
    if (!configPanel) return;
    if (mostrar) {
      configPanel.style.display = 'block';
      cargarConfig();
      setTimeout(() => configPanel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    } else {
      configPanel.style.display = 'none';
      listPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  document.querySelectorAll('.comu-tab').forEach((t) => {
    t.addEventListener('click', () => showTab(t.getAttribute('data-tab')));
  });

  document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);
    filtros = leerFiltros();
    cargarConfig();
    cargar();

    $('comu-voucher-close')?.addEventListener('click', cerrarVoucher);
    $('comu-voucher-modal')?.addEventListener('click', (e) => {
      if (e.target && (e.target.hasAttribute('data-close') || e.target.id === 'comu-voucher-modal')) {
        cerrarVoucher();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') cerrarVoucher();
    });

    $('btn-config-comunidad')?.addEventListener('click', () => {
      const configPanel = $('panel-config-comunidad');
      if (!configPanel) return;
      const abierto = configPanel.style.display !== 'none';
      mostrarConfig(!abierto);
    });
    $('comu-config-cancelar')?.addEventListener('click', () => mostrarConfig(false));

    $('comu-config-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData($('comu-config-form'));
      fd.append('action', 'save_config');
      fd.append('csrf_token', csrf());
      const r = await fetch(API, { method: 'POST', body: fd });
      const j = await r.json();
      msg(j.msg || 'Error', j.ok);
      if (j.ok) mostrarConfig(false);
    });

    $('comu-btn-filtrar')?.addEventListener('click', () => {
      filtros = leerFiltros();
      page = 1;
      cargar();
      moduleFilters?.refreshBadge();
    });
    $('comu-btn-limpiar')?.addEventListener('click', () => {
      const q = $('comu-f-q');
      if (q) q.value = '';
      filtros = leerFiltros();
      page = 1;
      cargar();
      moduleFilters?.refreshBadge();
    });
    $('comu-f-sort')?.addEventListener('change', () => {
      filtros.sort = $('comu-f-sort').value;
      filtros.dir = filtros.dir === 'ASC' ? 'DESC' : 'ASC';
      page = 1;
      cargar();
    });
  });
})();
