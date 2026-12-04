(function () {
  'use strict';

  const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/libro_reclamaciones_model.php')
    : 'models/libro_reclamaciones_model.php';

  function esc(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function adminEmptyRow(cols, icon, message) {
    return (typeof AdminEmptyState !== 'undefined')
      ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
      : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
  }

  function showMsg(text, ok) {
    const el = document.getElementById('lr-message');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'ok' : 'err');
    el.style.display = 'block';
  }

  function csrfToken() {
    const b = document.querySelector('#lr-form-respuesta input[name="csrf_token"]');
    return (b && b.value) || (window.LR_CSRF || '');
  }

  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  let lrPage = 1;
  let lrPerPage = 15;
  let lrFiltros = { busqueda: '', tipo: '', estado: '', fecha_desde: '', fecha_hasta: '' };
  let ordenActual = { col: 'fecha_registro', dir: 'DESC' };

  async function fetchJSON(url, options = {}) {
    const res = await fetch(url, { credentials: 'same-origin', ...options });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (err) {
      console.error('Respuesta no JSON:', text);
      throw new Error('Respuesta inválida del servidor');
    }
  }

  function leerFiltros() {
    return {
      busqueda: document.getElementById('lr-f-busqueda')?.value?.trim() ?? '',
      tipo: document.getElementById('lr-f-tipo')?.value ?? '',
      estado: document.getElementById('lr-f-estado')?.value ?? '',
      fecha_desde: document.getElementById('lr-f-desde')?.value ?? '',
      fecha_hasta: document.getElementById('lr-f-hasta')?.value ?? '',
    };
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-libro th.sortable').forEach((th) => {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? data.current ?? lrPage,
      totalPages: data.total_pages ?? data.pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? lrPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: (p) => { lrPage = p; cargarListado(); },
      onPerPageChange: (n) => { lrPerPage = n; lrPage = 1; cargarListado(); },
    });
  }

  function fmtFecha(v) {
    if (!v) return '—';
    const d = new Date(String(v).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return esc(v);
    return d.toLocaleString('es-PE', { dateStyle: 'short', timeStyle: 'short' });
  }

  async function cargarListado() {
    const tbody = document.querySelector('#tabla-libro tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando…</td></tr>';

    const params = new URLSearchParams({
      action: 'list',
      page: String(lrPage),
      per_page: String(lrPerPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
      busqueda: lrFiltros.busqueda,
      tipo: lrFiltros.tipo,
      estado: lrFiltros.estado,
      fecha_desde: lrFiltros.fecha_desde,
      fecha_hasta: lrFiltros.fecha_hasta,
    });

    try {
      const json = await fetchJSON(API + '?' + params.toString());
      if (!json.ok) {
        tbody.innerHTML = adminEmptyRow(6, 'fa-triangle-exclamation', json.msg || 'Error al cargar');
        return;
      }
      const rows = json.data || [];
      if (!rows.length) {
        tbody.innerHTML = adminEmptyRow(6, 'fa-book', 'No hay hojas registradas.');
        paintPagination(json);
        return;
      }
      tbody.innerHTML = rows.map((r) => {
        const tipoLab = r.tipo === 'queja' ? 'Queja' : 'Reclamo';
        const est = esc(r.estado || '');
        return (
          '<tr>' +
          '<td>' + fmtFecha(r.fecha_registro) + '</td>' +
          '<td><strong>' + esc(r.codigo) + '</strong></td>' +
          '<td>' + esc(tipoLab) + '</td>' +
          '<td>' + esc(r.nombres) + '<br><small>' + esc(r.email) + '</small></td>' +
          '<td>' + est + '</td>' +
          '<td style="text-align:center;">' +
            '<button type="button" class="btn secondary small lr-btn-ver" data-id="' + esc(r.id_reclamacion) + '" title="Ver"><i class="fas fa-eye"></i></button>' +
          '</td>' +
          '</tr>'
        );
      }).join('');
      paintPagination(json);
      actualizarIconosOrden();
    } catch (err) {
      tbody.innerHTML = adminEmptyRow(6, 'fa-triangle-exclamation', 'Error de conexión');
    }
  }

  function openModal() {
    const m = document.getElementById('modal-libro');
    if (m) m.style.display = 'flex';
  }
  function closeModal() {
    const m = document.getElementById('modal-libro');
    if (m) m.style.display = 'none';
  }

  async function verDetalle(id) {
    const body = document.getElementById('modal-libro-body');
    const title = document.getElementById('modal-libro-title');
    if (!body) return;
    body.innerHTML = '<p>Cargando…</p>';
    openModal();
    try {
      const json = await fetchJSON(API + '?action=detalle&id=' + encodeURIComponent(id));
      if (!json.ok || !json.data) {
        body.innerHTML = '<p>' + esc(json.msg || 'No encontrado') + '</p>';
        return;
      }
      const d = json.data;
      if (title) title.textContent = 'Hoja ' + (d.codigo || '');
      document.getElementById('lr-id-reclamacion').value = d.id_reclamacion;
      document.getElementById('lr-estado').value = d.estado || 'pendiente';
      document.getElementById('lr-respuesta').value = d.respuesta_admin || '';
      const link = document.getElementById('lr-link-hoja');
      if (link && d.hoja_url) {
        link.href = d.hoja_url;
        link.style.display = '';
      }

      body.innerHTML =
        '<div style="padding:12px 16px;font-size:0.92rem;line-height:1.5;">' +
        '<p><strong>Tipo:</strong> ' + esc(d.tipo_label) + ' · <strong>Estado:</strong> ' + esc(d.estado_label) + '</p>' +
        '<p><strong>Plazo orientativo:</strong> ' + esc(d.plazo_dias) + ' días hábiles</p>' +
        '<p><strong>Consumidor:</strong> ' + esc(d.nombres) + ' (' + esc(d.documento_tipo) + ' ' + esc(d.documento_nro) + ')</p>' +
        '<p><strong>Contacto:</strong> ' + esc(d.telefono) + ' · ' + esc(d.email) + '</p>' +
        '<p><strong>Domicilio:</strong> ' + esc(d.domicilio) + (d.distrito ? ', ' + esc(d.distrito) : '') + '</p>' +
        '<p><strong>Bien/servicio:</strong> ' + esc(d.descripcion_bien) + '</p>' +
        '<p><strong>Monto:</strong> ' + (d.monto != null && d.monto !== '' ? 'S/ ' + esc(d.monto) : '—') +
        ' · <strong>Pedido:</strong> ' + esc(d.pedido_ref || '—') + '</p>' +
        '<p><strong>Detalle:</strong></p><p style="white-space:pre-wrap;">' + esc(d.detalle) + '</p>' +
        (d.pedido_consumidor
          ? '<p><strong>Pedido del consumidor:</strong></p><p style="white-space:pre-wrap;">' + esc(d.pedido_consumidor) + '</p>'
          : '') +
        '<p><small>Registrado: ' + esc(d.fecha_registro) + (d.ip ? ' · IP ' + esc(d.ip) : '') + '</small></p>' +
        '</div>';
    } catch (err) {
      body.innerHTML = '<p>Error de conexión</p>';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const panelList = document.getElementById('panel-lr-list');
    const panelConfig = document.getElementById('panel-lr-config');

    function mostrarConfig(mostrar) {
      if (!panelConfig) return;
      if (mostrar) {
        panelConfig.style.display = 'block';
        setTimeout(() => panelConfig.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
      } else {
        panelConfig.style.display = 'none';
        panelList?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }

    document.getElementById('btn-lr-config')?.addEventListener('click', () => {
      if (!panelConfig) return;
      const abierto = panelConfig.style.display !== 'none';
      mostrarConfig(!abierto);
    });
    document.getElementById('lr-config-cancelar')?.addEventListener('click', () => mostrarConfig(false));

    cargarListado();

    document.getElementById('lr-btn-filtrar')?.addEventListener('click', () => {
      lrFiltros = leerFiltros();
      lrPage = 1;
      cargarListado();
    });
    document.getElementById('lr-btn-limpiar')?.addEventListener('click', () => {
      ['lr-f-busqueda', 'lr-f-tipo', 'lr-f-estado', 'lr-f-desde', 'lr-f-hasta'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      lrFiltros = leerFiltros();
      lrPage = 1;
      cargarListado();
    });
    document.getElementById('lr-btn-actualizar')?.addEventListener('click', () => cargarListado());

    document.querySelectorAll('#tabla-libro th.sortable').forEach((th) => {
      th.addEventListener('click', () => {
        const col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual = { col, dir: 'DESC' };
        }
        cargarListado();
      });
    });

    document.querySelector('#tabla-libro tbody')?.addEventListener('click', (ev) => {
      const btn = ev.target.closest('.lr-btn-ver');
      if (!btn) return;
      verDetalle(btn.getAttribute('data-id'));
    });

    document.getElementById('lr-btn-close-modal')?.addEventListener('click', closeModal);
    document.getElementById('lr-btn-cerrar-modal-action')?.addEventListener('click', closeModal);

    document.getElementById('lr-form-respuesta')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      fd.set('action', 'responder');
      fd.set('csrf_token', csrfToken());
      try {
        const json = await fetchJSON(API, { method: 'POST', body: fd });
        showMsg(json.msg || (json.ok ? 'Guardado' : 'Error'), !!json.ok);
        if (json.ok) {
          closeModal();
          cargarListado();
        }
      } catch (err) {
        showMsg('Error de conexión', false);
      }
    });
  });
})();
