(function () {
  'use strict';
  const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/marketplace_model.php')
    : 'models/marketplace_model.php';

  let tab = 'productos';
  let page = 1;
  let perPage = 15;
  let filtros = { q: '', estado: '', categoria: 0, revision: '' };
  let pageVal = 1;
  let pageRep = 1;
  let filtrosVal = { q: '', estado: '' };
  let filtrosRep = { q: '', estado: 'pendiente' };

  const $ = (id) => document.getElementById(id);
  let lbSources = [];
  let lbIndex = 0;

  function openAdminLightbox(srcs, index) {
    lbSources = (srcs || []).map((s) => String(s || '')).filter(Boolean);
    if (!lbSources.length) return;
    lbIndex = ((index || 0) % lbSources.length + lbSources.length) % lbSources.length;
    showAdminLightbox();
  }

  function showAdminLightbox() {
    const lb = $('mp-admin-lightbox');
    const img = $('mp-admin-lightbox-img');
    if (!lb || !img || !lbSources.length) return;
    img.src = lbSources[lbIndex];
    const multi = lbSources.length > 1;
    const prev = $('mp-admin-lb-prev');
    const next = $('mp-admin-lb-next');
    if (prev) prev.hidden = !multi;
    if (next) next.hidden = !multi;
    lb.hidden = false;
    document.body.classList.add('mp-admin-lightbox-open');
  }

  function closeAdminLightbox() {
    const lb = $('mp-admin-lightbox');
    if (!lb) return;
    lb.hidden = true;
    document.body.classList.remove('mp-admin-lightbox-open');
  }

  function updateSidebarMpBadge(n) {
    const link = document.querySelector('.menu-link.active');
    if (!link) return;
    const count = Math.max(0, Number(n) || 0);
    let badge = link.querySelector('.admin-menu-badge');
    if (count <= 0) {
      if (badge) badge.remove();
      return;
    }
    const shown = count > 99 ? '99+' : String(count);
    const title = count === 1 ? '1 anuncio nuevo por revisar' : (count + ' anuncios nuevos por revisar');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'admin-menu-badge admin-menu-badge--danger';
      badge.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;min-width:1.25rem;height:1.25rem;padding:0 0.35rem;margin-left:auto;border-radius:999px;background:#dc2626;color:#fff !important;font-size:0.68rem;font-weight:700;line-height:1;flex-shrink:0;';
      link.appendChild(badge);
    }
    badge.textContent = shown;
    badge.title = title;
    badge.setAttribute('aria-label', title);
  }

  function parseZoomSources(btn) {
    const raw = btn.getAttribute('data-srcs') || '';
    let srcs = [];
    if (raw) {
      try { srcs = JSON.parse(raw); } catch (err) { srcs = []; }
    }
    if (!Array.isArray(srcs) || !srcs.length) {
      const one = btn.getAttribute('data-src') || '';
      if (one) srcs = [one];
    }
    const idx = Math.max(0, parseInt(btn.getAttribute('data-index') || '0', 10) || 0);
    return { srcs: srcs, index: idx };
  }

  function csrf() {
    return window.ADMIN_CSRF || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return `<tr><td colspan="${cols}" style="text-align:center;">${esc(message)}</td></tr>`;
  }

  function msg(text, ok) {
    const el = $('mp-message');
    if (!el) return;
    el.textContent = text;
    el.style.display = 'block';
    el.style.background = ok ? '#dcfce7' : '#fee2e2';
    el.style.color = ok ? '#166534' : '#991b1b';
    el.style.padding = '10px 14px';
    el.style.borderRadius = '6px';
    setTimeout(() => { el.style.display = 'none'; }, 4000);
  }

  function showTab(name) {
    tab = name;
    document.querySelectorAll('.mp-tab').forEach((t) => t.classList.toggle('active', t.getAttribute('data-tab') === name));
    $('panel-mp-productos').style.display = name === 'productos' ? 'block' : 'none';
    $('panel-mp-categorias').style.display = name === 'categorias' ? 'block' : 'none';
    if ($('panel-mp-valoraciones')) $('panel-mp-valoraciones').style.display = name === 'valoraciones' ? 'block' : 'none';
    if ($('panel-mp-reportes')) $('panel-mp-reportes').style.display = name === 'reportes' ? 'block' : 'none';
    $('panel-mp-config').style.display = name === 'config' ? 'block' : 'none';
    $('panel-mp-detalle').style.display = 'none';
    showCatForm(false);
    if (name === 'productos') cargarProductos();
    if (name === 'categorias') cargarCategorias();
    if (name === 'valoraciones') cargarValoraciones();
    if (name === 'reportes') cargarReportes();
    if (name === 'config') cargarConfig();
  }

  function showCatForm(show) {
    const formPanel = $('panel-mp-cat-form');
    if (!formPanel) return;
    formPanel.style.display = show ? 'block' : 'none';
    if (show) {
      setTimeout(() => {
        formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    }
  }

  function openCatForm(c) {
    const form = $('form-mp-cat');
    if (form) form.reset();
    if (c) {
      $('mp-cat-id').value = String(c.id_categoria);
      $('mp-cat-nombre').value = c.nombre || '';
      $('mp-cat-icono').value = c.icono || 'fa-tag';
      $('mp-cat-orden').value = String(c.orden || 0);
      $('mp-cat-estado').value = c.estado || 'activo';
      $('mp-cat-form-title').textContent = 'Editar categoría';
    } else {
      $('mp-cat-id').value = '0';
      $('mp-cat-form-title').textContent = 'Nueva categoría';
    }
    showCatForm(true);
  }

  async function post(action, fields) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', csrf());
    Object.keys(fields || {}).forEach((k) => fd.append(k, String(fields[k])));
    const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
    return r.json();
  }

  async function cargarCatsSelect() {
    const r = await fetch(`${API}?action=categorias_listar`);
    const j = await r.json();
    const sel = $('mp-f-categoria');
    if (!sel || !j.ok) return;
    const cur = sel.value;
    sel.innerHTML = '<option value="0">Todas</option>' + (j.data || []).map((c) =>
      `<option value="${c.id_categoria}">${esc(c.nombre)}</option>`
    ).join('');
    sel.value = cur || '0';
  }

  async function cargarProductos() {
    const tbody = document.querySelector('#tabla-mp tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7">Cargando…</td></tr>';
    const qs = new URLSearchParams({
      action: 'listar', page: String(page), per_page: String(perPage),
      q: filtros.q, estado: filtros.estado, categoria: String(filtros.categoria || 0),
      revision: filtros.revision || '',
    });
    const r = await fetch(`${API}?${qs}`);
    const j = await r.json();
    if (!j.ok) { tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error'); return; }
    if (typeof j.nuevos === 'number') updateSidebarMpBadge(j.nuevos);
    if (!j.data.length) { tbody.innerHTML = adminEmptyRow(7, 'fas fa-store', 'Sin registros.'); }
    else {
      tbody.innerHTML = j.data.map((row) => {
        const img = row.imagen_principal_url
          ? `<button type="button" class="mp-thumb-btn" data-mp-zoom data-src="${esc(row.imagen_principal_url)}" aria-label="Ampliar foto"><img class="mp-thumb" src="${esc(row.imagen_principal_url)}" alt=""></button>`
          : '';
        const esNuevo = Number(row.visto_admin) === 0 || row.es_nuevo;
        const titulo = row.url_publica
          ? `<a href="${esc(row.url_publica)}" target="_blank" rel="noopener" class="mp-titulo-link" data-mp-visto="${row.id_producto}">${esc(row.titulo)}</a>`
          : `<strong>${esc(row.titulo)}</strong>`;
        return `<tr class="${esNuevo ? 'mp-row-nuevo' : ''}">
          <td>${img}</td>
          <td>${titulo}<br><small>${esc(row.categoria_nombre || '')}</small></td>
          <td>${esc(row.vendedor_nombre || '')}</td>
          <td>${esc(row.precio_label || '')}</td>
          <td><span class="mp-badge mp-badge--${esc(row.estado)}">${esc(row.estado)}</span>${Number(row.destacado) ? ' ★' : ''}</td>
          <td>${Number(row.visitas || 0)}</td>
          <td>
            <button type="button" class="btn small secondary" data-act="ver" data-id="${row.id_producto}" title="Ver" aria-label="Ver"><i class="fas fa-eye" aria-hidden="true"></i></button>
            <button type="button" class="btn small secondary" data-act="dest" data-id="${row.id_producto}" data-d="${row.destacado}" title="${Number(row.destacado) ? 'Quitar destacado' : 'Destacar'}" aria-label="${Number(row.destacado) ? 'Quitar destacado' : 'Destacar'}"><i class="fas fa-star" aria-hidden="true"></i></button>
            <button type="button" class="btn small secondary" data-act="susp" data-id="${row.id_producto}" data-estado="${esc(row.estado)}" title="${row.estado === 'suspendido' ? 'Activar' : 'Suspender'}" aria-label="${row.estado === 'suspendido' ? 'Activar' : 'Suspender'}"><i class="fas ${row.estado === 'suspendido' ? 'fa-play' : 'fa-pause'}" aria-hidden="true"></i></button>
            <button type="button" class="btn small danger" data-act="del" data-id="${row.id_producto}" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>
          </td>
        </tr>`;
      }).join('');
      tbody.querySelectorAll('[data-act]').forEach((btn) => {
        btn.addEventListener('click', () => actProducto(btn.getAttribute('data-act'), Number(btn.getAttribute('data-id')), btn));
      });
    }
    if (typeof AdminPagination !== 'undefined' && j.pagination) {
      AdminPagination.render($('pagination-mp'), {
        currentPage: j.pagination.page, totalPages: j.pagination.total_pages,
        totalItems: j.pagination.total_items, perPage: j.pagination.per_page,
        allowedPerPage: [15, 25, 50, 100],
        onPageChange: (p) => { page = p; cargarProductos(); },
        onPerPageChange: (n) => { perPage = n; page = 1; cargarProductos(); },
      });
    }
  }

  async function actProducto(act, id, btn) {
    if (act === 'ver') {
      const r = await fetch(`${API}?action=obtener&id=${id}`);
      const j = await r.json();
      if (!j.ok) { msg(j.msg || 'Error', false); return; }
      if (typeof j.nuevos === 'number') updateSidebarMpBadge(j.nuevos);
      const d = j.data;
      $('panel-mp-detalle').style.display = 'block';
      $('mp-det-titulo').textContent = d.titulo || 'Detalle';
      const srcList = (d.imagenes || []).map((i) => String(i.url_publica || '')).filter(Boolean);
      const srcsJson = esc(JSON.stringify(srcList));
      const imgs = srcList.map((url, i) =>
        `<button type="button" class="mp-thumb-btn" data-mp-zoom data-src="${esc(url)}" data-srcs="${srcsJson}" data-index="${i}" aria-label="Ampliar imagen ${i + 1}"><img class="mp-thumb mp-thumb--lg" src="${esc(url)}" alt=""></button>`
      ).join(' ');
      $('mp-det-body').innerHTML = `
        <p><strong>Vendedor:</strong> ${esc(d.vendedor_nombre)} · WA: ${esc(d.whatsapp || '—')} · Tel: ${esc(d.telefono || '—')}</p>
        <p><strong>Precio:</strong> ${esc(d.precio_label)} · ${esc(d.condicion)} · ${esc(d.estado)}</p>
        <p>${esc(d.descripcion || '')}</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">${imgs || 'Sin imágenes'}</div>
        <p style="margin-top:10px;"><a href="${esc(d.url_publica)}" target="_blank" rel="noopener">Ver en portal</a></p>`;
      $('panel-mp-detalle').scrollIntoView({ behavior: 'smooth', block: 'start' });
      cargarProductos();
      return;
    }
    if (act === 'dest') {
      const dest = Number(btn.getAttribute('data-d')) ? 0 : 1;
      const j = await post('destacar', { id_producto: id, destacado: dest });
      msg(j.msg || 'OK', j.ok);
      if (j.ok) cargarProductos();
      return;
    }
    if (act === 'susp') {
      const estado = btn.getAttribute('data-estado') === 'suspendido' ? 'activo' : 'suspendido';
      const j = await post('cambiar_estado', { id_producto: id, estado });
      msg(j.msg || 'OK', j.ok);
      if (j.ok) cargarProductos();
      return;
    }
    if (act === 'del') {
      if (!confirm('¿Eliminar este producto?')) return;
      const j = await post('eliminar', { id_producto: id });
      msg(j.msg || 'OK', j.ok);
      if (j.ok) cargarProductos();
    }
  }

  async function cargarCategorias() {
    const box = $('mp-cat-list');
    const r = await fetch(`${API}?action=categorias_listar`);
    const j = await r.json();
    if (!j.ok) { box.innerHTML = '<p>Error</p>'; return; }
    box.innerHTML = (j.data || []).map((c) => `
      <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #e2e8f0;">
        <div><i class="fas ${esc(c.icono)}"></i> <strong>${esc(c.nombre)}</strong> · ${esc(c.estado)} · orden ${c.orden}</div>
        <div>
          <button type="button" class="btn small secondary" data-cedit="${c.id_categoria}" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button>
          <button type="button" class="btn small danger" data-cdel="${c.id_categoria}" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>
        </div>
      </div>`).join('') || '<p>Sin categorías.</p>';
    box.querySelectorAll('[data-cedit]').forEach((b) => b.addEventListener('click', () => {
      const id = Number(b.getAttribute('data-cedit'));
      const c = (j.data || []).find((x) => Number(x.id_categoria) === id);
      if (!c) return;
      openCatForm(c);
    }));
    box.querySelectorAll('[data-cdel]').forEach((b) => b.addEventListener('click', async () => {
      if (!confirm('¿Eliminar categoría?')) return;
      const j2 = await post('categoria_eliminar', { id_categoria: b.getAttribute('data-cdel') });
      msg(j2.msg || 'OK', j2.ok);
      if (j2.ok) cargarCategorias();
    }));
  }

  async function cargarConfig() {
    const r = await fetch(`${API}?action=get_config`);
    const j = await r.json();
    if (j.ok && j.data) {
      $('mp-cfg-activo').checked = !!j.data.activo;
      $('mp-cfg-max').value = String(j.data.max_publicaciones || 20);
    }
  }

  async function cargarValoraciones() {
    const tbody = document.querySelector('#tabla-mp-val tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7">Cargando…</td></tr>';
    const qs = new URLSearchParams({
      action: 'valoraciones_listar',
      page: String(pageVal),
      per_page: String(perPage),
      q: filtrosVal.q,
      estado: filtrosVal.estado,
    });
    const r = await fetch(`${API}?${qs}`);
    const j = await r.json();
    if (!j.ok) { tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', 'Error'); return; }
    if (!j.data.length) {
      tbody.innerHTML = adminEmptyRow(7, 'fas fa-star', 'Sin valoraciones.');
    } else {
      tbody.innerHTML = j.data.map((row) => {
        const badge = row.estado === 'activo' ? 'activo' : 'pausado';
        const toggleLabel = row.estado === 'activo' ? 'Ocultar' : 'Mostrar';
        const toggleIcon = row.estado === 'activo' ? 'fa-eye-slash' : 'fa-eye';
        const nextEstado = row.estado === 'activo' ? 'oculto' : 'activo';
        return `<tr>
          <td>${esc(row.vendedor_nombre || '')}</td>
          <td>${esc(row.autor_nombre || '')}</td>
          <td>${esc(row.puntuacion)}/5</td>
          <td>${esc(row.comentario || '—')}</td>
          <td><span class="mp-badge mp-badge--${badge}">${esc(row.estado)}</span></td>
          <td>${esc(row.fecha_valoracion || '')}</td>
          <td>
            <button type="button" class="btn small secondary" data-val-estado="${row.id_valoracion}" data-next="${nextEstado}" title="${toggleLabel}" aria-label="${toggleLabel}"><i class="fas ${toggleIcon}" aria-hidden="true"></i></button>
          </td>
        </tr>`;
      }).join('');
      tbody.querySelectorAll('[data-val-estado]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const j2 = await post('valoracion_estado', {
            id_valoracion: btn.getAttribute('data-val-estado'),
            estado: btn.getAttribute('data-next'),
          });
          msg(j2.msg || 'OK', j2.ok);
          if (j2.ok) cargarValoraciones();
        });
      });
    }
    if (typeof AdminPagination !== 'undefined' && j.pagination) {
      AdminPagination.render($('pagination-mp-val'), {
        currentPage: j.pagination.page, totalPages: j.pagination.total_pages,
        totalItems: j.pagination.total_items, perPage: j.pagination.per_page,
        allowedPerPage: [15, 25, 50, 100],
        onPageChange: (p) => { pageVal = p; cargarValoraciones(); },
        onPerPageChange: (n) => { perPage = n; pageVal = 1; cargarValoraciones(); },
      });
    }
  }

  async function cargarReportes() {
    const tbody = document.querySelector('#tabla-mp-rep tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="8">Cargando…</td></tr>';
    const qs = new URLSearchParams({
      action: 'reportes_listar',
      page: String(pageRep),
      per_page: String(perPage),
      q: filtrosRep.q,
      estado: filtrosRep.estado,
    });
    const r = await fetch(`${API}?${qs}`);
    const j = await r.json();
    if (!j.ok) { tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', 'Error'); return; }
    if (!j.data.length) {
      tbody.innerHTML = adminEmptyRow(8, 'fas fa-flag', 'Sin reportes.');
    } else {
      tbody.innerHTML = j.data.map((row) => {
        const badge = row.estado === 'pendiente' ? 'suspendido' : 'activo';
        const acciones = row.estado === 'pendiente'
          ? `<button type="button" class="btn small secondary" data-rep-ok="${row.id_reporte}" title="Marcar revisado" aria-label="Marcar revisado"><i class="fas fa-check" aria-hidden="true"></i></button>`
          : '—';
        return `<tr>
          <td>${esc(row.vendedor_nombre || '')}</td>
          <td>${esc(row.autor_nombre || '')}</td>
          <td>${esc(row.motivo_label || row.motivo || '')}</td>
          <td>${esc(row.comentario || '—')}</td>
          <td>${esc(row.producto_titulo || '—')}</td>
          <td><span class="mp-badge mp-badge--${badge}">${esc(row.estado)}</span></td>
          <td>${esc(row.fecha_reporte || '')}</td>
          <td>${acciones}</td>
        </tr>`;
      }).join('');
      tbody.querySelectorAll('[data-rep-ok]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const j2 = await post('reporte_revisar', { id_reporte: btn.getAttribute('data-rep-ok') });
          msg(j2.msg || 'OK', j2.ok);
          if (j2.ok) cargarReportes();
        });
      });
    }
    if (typeof AdminPagination !== 'undefined' && j.pagination) {
      AdminPagination.render($('pagination-mp-rep'), {
        currentPage: j.pagination.page, totalPages: j.pagination.total_pages,
        totalItems: j.pagination.total_items, perPage: j.pagination.per_page,
        allowedPerPage: [15, 25, 50, 100],
        onPageChange: (p) => { pageRep = p; cargarReportes(); },
        onPerPageChange: (n) => { perPage = n; pageRep = 1; cargarReportes(); },
      });
    }
  }

  document.querySelectorAll('.mp-tab').forEach((t) => {
    t.addEventListener('click', () => showTab(t.getAttribute('data-tab')));
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-admin-filters]').forEach((root) => {
      if (typeof AdminFilters !== 'undefined') AdminFilters.init(root);
    });
    cargarCatsSelect();
    cargarProductos();

    $('mp-btn-filtrar')?.addEventListener('click', () => {
      filtros = {
        q: ($('mp-f-q') || {}).value || '',
        estado: ($('mp-f-estado') || {}).value || '',
        categoria: Number(($('mp-f-categoria') || {}).value || 0),
        revision: ($('mp-f-revision') || {}).value || '',
      };
      page = 1;
      cargarProductos();
    });
    $('mp-btn-limpiar')?.addEventListener('click', () => {
      if ($('mp-f-q')) $('mp-f-q').value = '';
      if ($('mp-f-estado')) $('mp-f-estado').value = '';
      if ($('mp-f-categoria')) $('mp-f-categoria').value = '0';
      if ($('mp-f-revision')) $('mp-f-revision').value = '';
      filtros = { q: '', estado: '', categoria: 0, revision: '' };
      page = 1;
      cargarProductos();
    });
    $('mp-val-filtrar')?.addEventListener('click', () => {
      filtrosVal = {
        q: ($('mp-val-q') || {}).value || '',
        estado: ($('mp-val-estado') || {}).value || '',
      };
      pageVal = 1;
      cargarValoraciones();
    });
    $('mp-val-limpiar')?.addEventListener('click', () => {
      if ($('mp-val-q')) $('mp-val-q').value = '';
      if ($('mp-val-estado')) $('mp-val-estado').value = '';
      filtrosVal = { q: '', estado: '' };
      pageVal = 1;
      cargarValoraciones();
    });
    $('mp-rep-filtrar')?.addEventListener('click', () => {
      filtrosRep = {
        q: ($('mp-rep-q') || {}).value || '',
        estado: ($('mp-rep-estado') || {}).value || '',
      };
      pageRep = 1;
      cargarReportes();
    });
    $('mp-rep-limpiar')?.addEventListener('click', () => {
      if ($('mp-rep-q')) $('mp-rep-q').value = '';
      if ($('mp-rep-estado')) $('mp-rep-estado').value = 'pendiente';
      filtrosRep = { q: '', estado: 'pendiente' };
      pageRep = 1;
      cargarReportes();
    });
    $('mp-det-cerrar')?.addEventListener('click', () => {
      $('panel-mp-detalle').style.display = 'none';
    });
    $('btn-mp-cat-nueva')?.addEventListener('click', () => openCatForm(null));
    $('mp-cat-cancelar')?.addEventListener('click', () => showCatForm(false));
    $('form-mp-cat')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData($('form-mp-cat'));
      const fields = Object.fromEntries(fd.entries());
      const j = await post('categoria_guardar', fields);
      msg(j.msg || 'OK', j.ok);
      if (j.ok) {
        showCatForm(false);
        cargarCategorias();
        cargarCatsSelect();
      }
    });
    $('form-mp-config')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const j = await post('save_config', {
        activo: $('mp-cfg-activo').checked ? 1 : 0,
        max_publicaciones: $('mp-cfg-max').value,
      });
      msg(j.msg || 'OK', j.ok);
    });

    document.addEventListener('click', (e) => {
      const tituloLink = e.target.closest('[data-mp-visto]');
      if (tituloLink) {
        const idVisto = Number(tituloLink.getAttribute('data-mp-visto') || 0);
        if (idVisto > 0) {
          post('marcar_visto', { id_producto: idVisto }).then((j) => {
            if (j && j.ok && typeof j.nuevos === 'number') updateSidebarMpBadge(j.nuevos);
            const fila = tituloLink.closest('tr');
            if (fila) fila.classList.remove('mp-row-nuevo');
          }).catch(() => { /* ignore */ });
        }
      }
      const zoom = e.target.closest('[data-mp-zoom]');
      if (zoom) {
        e.preventDefault();
        const parsed = parseZoomSources(zoom);
        openAdminLightbox(parsed.srcs, parsed.index);
        return;
      }
      if (e.target.closest('[data-mp-lb-close]')) {
        closeAdminLightbox();
      }
    });
    $('mp-admin-lb-prev')?.addEventListener('click', (e) => {
      e.preventDefault();
      if (lbSources.length < 2) return;
      lbIndex = (lbIndex - 1 + lbSources.length) % lbSources.length;
      showAdminLightbox();
    });
    $('mp-admin-lb-next')?.addEventListener('click', (e) => {
      e.preventDefault();
      if (lbSources.length < 2) return;
      lbIndex = (lbIndex + 1) % lbSources.length;
      showAdminLightbox();
    });
    document.addEventListener('keydown', (e) => {
      const lb = $('mp-admin-lightbox');
      if (!lb || lb.hidden) return;
      if (e.key === 'Escape') closeAdminLightbox();
      if (e.key === 'ArrowLeft' && lbSources.length > 1) {
        lbIndex = (lbIndex - 1 + lbSources.length) % lbSources.length;
        showAdminLightbox();
      }
      if (e.key === 'ArrowRight' && lbSources.length > 1) {
        lbIndex = (lbIndex + 1) % lbSources.length;
        showAdminLightbox();
      }
    });
  });
})();
