(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_PRODUCTOS = (typeof adminModuleUrl === 'function')
  ? adminModuleUrl('models/productos_asociados_model.php')
  : 'models/productos_asociados_model.php';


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

const ES_ADMIN = !!window.ES_ADMIN;

const IMG_URL_PREFIX = '../../../';

function setProdImagenPreview(path, opts) {
  const el = document.getElementById('prod-imagen-media');
  if (el && typeof AdminMediaTile !== 'undefined') {
    AdminMediaTile.update(el, path || '', { urlPrefix: IMG_URL_PREFIX, ...(opts || {}) });
  }
}

function clearProdImagenPreview() {
  const el = document.getElementById('prod-imagen-media');
  if (el && typeof AdminMediaTile !== 'undefined') {
    AdminMediaTile.clear(el);
  }
}

function bindProdMediaTiles() {
  const prodImagenMedia = document.getElementById('prod-imagen-media');
  if (prodImagenMedia && typeof AdminMediaTile !== 'undefined') {
    AdminMediaTile.bind(prodImagenMedia);
  }
  if (typeof AdminMediaTile !== 'undefined') {
    AdminMediaTile.wireGaleriaAdd('prod-galeria-add', 'prod-imagenes-extra');
  }
}

const panelListado = document.getElementById('panel-listado');
const panelForm = document.getElementById('panel-form-producto');
const btnNuevo = document.getElementById('btn-nuevo-producto');
const btnCancelar = document.getElementById('btn-prod-cancelar');
const form = document.getElementById('form-producto');

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let prodPerPage = 15;
let paginaActual = 1;
let ordenActual = { col: 'id_producto', dir: 'DESC' };
let filtrosActuales = {};
let idsEliminarExtra = [];
let slugEditadoManualmente = false;
let slugCheckTimer = null;
let slugDisponible = true;
let prodFilters = null;

function slugifyProducto(texto) {
  return String(texto || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

function paintProductosPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') return;
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? paginaActual,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? data.total ?? 0,
    perPage: data.per_page ?? data.limit ?? prodPerPage,
    allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
    onPageChange: (p) => { paginaActual = p; cargarProductos(p); },
    onPerPageChange: (n) => { prodPerPage = n; paginaActual = 1; cargarProductos(1); },
  });
}

async function fetchJSON(url, options = {}) {
  const res = await fetch(url, options);
  const text = await res.text();
  try { return JSON.parse(text); }
  catch (err) { console.error('Error JSON:', text); throw new Error('Respuesta inválida'); }
}

function mostrarFormulario(mostrar) {
  if (mostrar) {
    if (panelForm) {
      panelForm.style.display = 'block';
      setTimeout(() => { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
    }
  } else {
    if (panelForm) panelForm.style.display = 'none';
    if (panelListado) panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
    resetFormProducto();
  }
}

function toggleProdSlugField(show) {
  const wrap = document.getElementById('prod-slug-wrap');
  if (wrap) wrap.style.display = show ? 'block' : 'none';
}

function setProdSlugStatus(msg, type = '') {
  const el = document.getElementById('prod-slug-status');
  if (!el) return;
  if (!msg) {
    el.style.display = 'none';
    el.textContent = '';
    return;
  }
  el.style.display = 'block';
  el.textContent = msg;
  el.style.color = type === 'error' ? '#b91c1c' : (type === 'ok' ? '#065f46' : '#6b7280');
}

async function verificarSlugProducto() {
  const slugInput = document.getElementById('prod-slug');
  const prodId = document.getElementById('prod-id').value;
  if (!slugInput || !prodId) {
    slugDisponible = true;
    return true;
  }

  const slug = slugifyProducto(slugInput.value);
  slugInput.value = slug;
  if (!slug) {
    setProdSlugStatus('Slug inválido', 'error');
    slugDisponible = false;
    return false;
  }

  try {
    const params = new URLSearchParams({
      action: 'check_slug',
      slug,
      id_producto: String(prodId),
    });
    const data = await fetchJSON(`${API_PRODUCTOS}?${params.toString()}`);
    if (data.disponible) {
      setProdSlugStatus('Slug disponible', 'ok');
      slugDisponible = true;
      return true;
    }
    setProdSlugStatus(data.msg || 'El slug ya está en uso', 'error');
    slugDisponible = false;
    return false;
  } catch (e) {
    console.warn('check_slug', e);
    setProdSlugStatus('');
    slugDisponible = true;
    return true;
  }
}

let prodGaleriaServerItems = [];

function resetFormProducto() {
  form.reset();
  document.getElementById('prod-id').value = '';
  document.getElementById('prod-form-title').textContent = 'Registrar Producto';
  const slugInput = document.getElementById('prod-slug');
  if (slugInput) slugInput.value = '';
  toggleProdSlugField(false);
  setProdSlugStatus('');
  slugEditadoManualmente = false;
  slugDisponible = true;

  prodGaleriaServerItems = [];
  clearProdImagenPreview();

  idsEliminarExtra = [];
  const hidElim = document.getElementById('imagenes-eliminadas-json');
  if (hidElim) hidElim.value = '[]';
  const gridGal = document.getElementById('prod-galeria-grid');
  if (gridGal) gridGal.innerHTML = '';
  const inpExtra = document.getElementById('prod-imagenes-extra');
  if (inpExtra) inpExtra.value = '';

  document.getElementById('form-message').style.display = 'none';
  limpiarCaracteristicasUI();

  const destField = document.getElementById('prod-destacado');
  if (destField && destField.tagName === 'HIDDEN') {
    destField.value = '0';
  }
}

function resolveAdminImgSrc(urlRel) {
  if (!urlRel) return '';
  const u = String(urlRel).replace(/\\/g, '/');
  const idx = u.indexOf('img/productos');
  if (idx >= 0) return '../../../' + u.slice(idx);
  return '../../../' + u.replace(/^(\.\.\/)+/, '').replace(/^\.\/+/, '');
}

function renderGaleriaProducto(serverItems) {
  if (serverItems !== undefined) {
    prodGaleriaServerItems = Array.isArray(serverItems) ? serverItems : [];
  }

  const grid = document.getElementById('prod-galeria-grid');
  if (!grid) return;
  grid.innerHTML = '';

  prodGaleriaServerItems.forEach((row) => {
    const id = Number(row.id_imagen);
    const url = row.url_imagen || '';
    if (!url || idsEliminarExtra.includes(id)) return;

    const thumb = document.createElement('div');
    thumb.className = 'admin-galeria__thumb';
    thumb.dataset.idImagen = String(id);

    const img = document.createElement('img');
    img.alt = '';
    img.src = resolveAdminImgSrc(url);
    img.onerror = () => { img.src = '../../../img/productos/imagen-no-disponible.jpg'; };

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'admin-media-clear';
    btn.setAttribute('aria-label', 'Quitar');
    btn.title = 'Quitar';
    btn.textContent = '×';
    btn.addEventListener('click', () => {
      if (!idsEliminarExtra.includes(id)) idsEliminarExtra.push(id);
      const hid = document.getElementById('imagenes-eliminadas-json');
      if (hid) hid.value = JSON.stringify(idsEliminarExtra);
      thumb.remove();
    });

    thumb.appendChild(img);
    thumb.appendChild(btn);
    grid.appendChild(thumb);
  });

  const inp = document.getElementById('prod-imagenes-extra');
  if (!inp || !inp.files || !inp.files.length) return;
  Array.from(inp.files).forEach((file) => {
    if (!file.type.startsWith('image/')) return;
    const thumb = document.createElement('div');
    thumb.className = 'admin-galeria__thumb';
    const img = document.createElement('img');
    img.alt = '';
    img.src = URL.createObjectURL(file);
    thumb.appendChild(img);
    grid.appendChild(thumb);
  });
}

function renderImagenesExtraServidor(items) {
  renderGaleriaProducto(items);
}

function refreshPreviewsLocales() {
  renderGaleriaProducto();
}

// --- Características ---
const listCaracteristicas = () => document.getElementById('prod-caracteristicas-list');
const hiddenCaracteristicas = () => document.getElementById('caracteristicas-json');

function limpiarCaracteristicasUI() {
  const list = listCaracteristicas();
  const hid = hiddenCaracteristicas();
  if (list) list.innerHTML = '';
  if (hid) hid.value = '[]';
}

function toggleOpcionesBloque(block) {
  const tipo = block.querySelector('.pc-tipo').value;
  const wrap = block.querySelector('.pc-opciones-wrap');
  if (!wrap) return;
  wrap.style.display = tipo === 'parrafo' ? 'none' : 'block';
}

function moverBloque(block, direccion) {
  const list = listCaracteristicas();
  if (!list || !block) return;
  if (direccion < 0 && block.previousElementSibling) {
    list.insertBefore(block, block.previousElementSibling);
  } else if (direccion > 0 && block.nextElementSibling) {
    list.insertBefore(block.nextElementSibling, block);
  }
}

function normalizarOpcionAdmin(op) {
  if (op && typeof op === 'object') {
    return {
      etiqueta: String(op.etiqueta ?? '').trim(),
      precio_extra: Math.max(0, parseFloat(op.precio_extra) || 0),
    };
  }
  return { etiqueta: String(op ?? '').trim(), precio_extra: 0 };
}

function agregarFilaOpcionAdmin(listEl, prefill) {
  if (!listEl) return;
  const norm = normalizarOpcionAdmin(prefill);
  const row = document.createElement('div');
  row.className = 'pc-opcion-row';
  row.innerHTML = `
    <input type="text" class="pc-op-etiqueta filter-input" placeholder="Nombre opción">
    <div class="pc-op-precio-wrap">
      <span>S/</span>
      <input type="number" class="pc-op-precio filter-input" placeholder="0.00" min="0" step="0.01" title="Importe adicional">
    </div>
    <button type="button" class="btn danger small pc-op-remove" title="Quitar opción">×</button>
  `;
  row.querySelector('.pc-op-etiqueta').value = norm.etiqueta;
  row.querySelector('.pc-op-precio').value = norm.precio_extra > 0 ? norm.precio_extra.toFixed(2) : '';
  row.querySelector('.pc-op-remove').addEventListener('click', () => row.remove());
  listEl.appendChild(row);
}

function obtenerOpcionesDeBloque(block) {
  const out = [];
  block.querySelectorAll('.pc-opcion-row').forEach((row) => {
    const etiqueta = row.querySelector('.pc-op-etiqueta')?.value.trim() || '';
    const precioRaw = row.querySelector('.pc-op-precio')?.value.trim() || '';
    const precio = precioRaw === '' ? 0 : Math.max(0, parseFloat(precioRaw) || 0);
    if (etiqueta) out.push({ etiqueta, precio_extra: Math.round(precio * 100) / 100 });
  });
  return out;
}

function agregarBloqueCaracteristica(prefill = null) {
  const list = listCaracteristicas();
  if (!list) return;

  const div = document.createElement('div');
  div.className = 'caracteristica-bloque';
  div.innerHTML = `
    <div class="form-grid-2 caracteristica-bloque__titulos">
      <div class="form-group">
        <label>Título en el Pedido *</label>
        <input type="text" class="pc-titulo filter-input" placeholder="Ej: Cremas, Adicionales…">
        <small class="form-hint">Aparece en el pedido (ej. Cremas: Mayonesa)</small>
      </div>
      <div class="form-group">
        <label>Título en la ficha de la Portada</label>
        <input type="text" class="pc-titulo-ficha filter-input" placeholder="Ej: ¡Selecciona las cremas!">
        <small class="form-hint">Pregunta visible en la ficha de la portada</small>
      </div>
    </div>
    <div class="form-grid-2 caracteristica-bloque__meta">
      <div class="form-group">
        <label>Tipo de respuesta</label>
        <select class="pc-tipo filter-input">
          <option value="parrafo">Párrafo (texto libre)</option>
          <option value="opcion_unica">Una opción</option>
          <option value="casillas">Casillas (varias)</option>
          <option value="desplegable">Desplegable</option>
        </select>
      </div>
      <div class="form-group caracteristica-bloque__obligatorio">
        <label>Obligatorio</label>
        <label class="caracteristica-bloque__check-inline">
          <input type="checkbox" class="pc-obligatorio">
          <span>Sí, el cliente debe responder antes de agregar al pedido</span>
        </label>
      </div>
    </div>
    <div class="pc-opciones-wrap caracteristica-bloque__opciones">
      <label>Opciones</label>
      <div class="pc-opciones-list"></div>
      <button type="button" class="btn secondary small pc-add-opcion">+ Agregar opción</button>
    </div>
    <div class="caracteristica-bloque__actions">
      <button type="button" class="btn secondary small pc-up">Subir</button>
      <button type="button" class="btn secondary small pc-down">Bajar</button>
      <button type="button" class="btn danger small pc-remove">Quitar campo</button>
    </div>
  `;

  list.appendChild(div);

  const opcionesList = div.querySelector('.pc-opciones-list');
  div.querySelector('.pc-add-opcion').addEventListener('click', () => agregarFilaOpcionAdmin(opcionesList));

  if (prefill) {
    div.querySelector('.pc-titulo').value = prefill.titulo || '';
    div.querySelector('.pc-titulo-ficha').value = prefill.titulo_ficha || '';
    div.querySelector('.pc-tipo').value = prefill.tipo || 'opcion_unica';
    div.querySelector('.pc-obligatorio').checked = !!prefill.obligatorio;
    const ops = Array.isArray(prefill.opciones) ? prefill.opciones : [];
    if (ops.length) {
      ops.forEach((op) => agregarFilaOpcionAdmin(opcionesList, op));
    } else if (prefill.tipo !== 'parrafo') {
      agregarFilaOpcionAdmin(opcionesList);
    }
  } else {
    agregarFilaOpcionAdmin(opcionesList);
  }

  toggleOpcionesBloque(div);

  div.querySelector('.pc-tipo').addEventListener('change', () => toggleOpcionesBloque(div));
  div.querySelector('.pc-up').addEventListener('click', () => moverBloque(div, -1));
  div.querySelector('.pc-down').addEventListener('click', () => moverBloque(div, 1));
  div.querySelector('.pc-remove').addEventListener('click', () => div.remove());
}

function serializarCaracteristicas() {
  const list = listCaracteristicas();
  if (!list) return [];
  const out = [];
  list.querySelectorAll('.caracteristica-bloque').forEach((block) => {
    const titulo = block.querySelector('.pc-titulo').value.trim();
    if (!titulo) return;
    const titulo_ficha = block.querySelector('.pc-titulo-ficha')?.value.trim() || '';
    const tipo = block.querySelector('.pc-tipo').value;
    const obligatorio = block.querySelector('.pc-obligatorio').checked;
    const opciones = obtenerOpcionesDeBloque(block);
    out.push({ titulo, titulo_ficha, tipo, obligatorio, opciones });
  });
  return out;
}

function validarCaracteristicasUI() {
  const list = listCaracteristicas();
  if (!list) return true;
  const blocks = list.querySelectorAll('.caracteristica-bloque');
  for (const block of blocks) {
    const titulo = block.querySelector('.pc-titulo').value.trim();
    const tipo = block.querySelector('.pc-tipo').value;
    if (!titulo) continue;
    if (tipo !== 'parrafo') {
      const opciones = obtenerOpcionesDeBloque(block);
      if (opciones.length < 1) {
        alert(`La característica "${titulo}" necesita al menos una opción.`);
        return false;
      }
    }
  }
  return true;
}

function cargarCaracteristicasDesdeServidor(arr) {
  limpiarCaracteristicasUI();
  if (!Array.isArray(arr) || arr.length === 0) return;
  arr.forEach((row) => {
    agregarBloqueCaracteristica({
      titulo: row.titulo,
      titulo_ficha: row.titulo_ficha || '',
      tipo: row.tipo,
      obligatorio: !!Number(row.obligatorio),
      opciones: row.opciones || [],
    });
  });
}

// --- Catálogos ---
async function cargarSubcategoriasProducto(idCategoria, idSubSeleccionada = '') {
  const selectSub = document.getElementById('prod-subcategoria');
  if (!selectSub) return;

  selectSub.innerHTML = '<option value="">Sin subcategoría</option>';
  const catId = parseInt(idCategoria, 10);
  if (!catId) return;

  try {
    const res = await fetch(`../../../models/subcategorias_listar.php?categoria=${catId}`);
    const subs = await res.json();
    if (!Array.isArray(subs)) return;
    subs.forEach((s) => {
      selectSub.add(new Option(s.nombre, s.id_subcategoria));
    });
    if (idSubSeleccionada) {
      selectSub.value = String(idSubSeleccionada);
    }
  } catch (err) {
    console.error('Error cargando subcategorías:', err);
  }
}

async function cargarCategoriasGlobal() {
  const selectFiltro = document.getElementById('f-categoria');
  const selectForm = document.getElementById('prod-categoria');
  try {
    const data = await fetchJSON(API_PRODUCTOS + '?action=get_categories');
    if (!data.ok) throw new Error('Error al cargar categorías');
    if (selectFiltro) selectFiltro.innerHTML = '<option value="">Todas</option>';
    if (selectForm) selectForm.innerHTML = '<option value="">Seleccione...</option>';
    data.categorias.forEach(c => {
      if (selectFiltro) selectFiltro.add(new Option(c.nombre, c.id_categoria));
      if (selectForm) selectForm.add(new Option(c.nombre, c.id_categoria));
    });
    if (selectForm) {
      selectForm.addEventListener('change', () => {
        cargarSubcategoriasProducto(selectForm.value);
      });
    }
  } catch (err) { console.error("Error en cargarCategoriasGlobal:", err); }
}

async function cargarUnidadesMedida() {
  const selectForm = document.getElementById('prod-medida');
  try {
    const data = await fetchJSON(API_PRODUCTOS + '?action=get_units');
    if (!data.ok) throw new Error('Error al cargar unidades');
    if (selectForm) {
      selectForm.innerHTML = '<option value="">Seleccione...</option>';
      data.unidades.forEach(u => {
        selectForm.add(new Option(`${u.descripcion} (${u.simbolo})`, u.id_medida));
      });
    }
  } catch (err) { console.error("Error en cargarUnidadesMedida:", err); }
}

async function cargarAsociadosSelect() {
  const selectFiltro = document.getElementById('f-asociado');
  const selectForm = document.getElementById('prod-asociado');
  try {
    const data = await fetchJSON(API_PRODUCTOS + '?action=get_asociados');
    if (!data.ok) throw new Error('Error al cargar asociados');
    if (selectFiltro) selectFiltro.innerHTML = '<option value="">Todos</option>';
    if (selectForm) selectForm.innerHTML = '<option value="">Seleccione...</option>';
    (data.asociados || []).forEach(a => {
      const label = a.nombre_comercial || a.razon_social || ('Asociado #' + a.id_asociado);
      if (selectFiltro) selectFiltro.add(new Option(label, a.id_asociado));
      if (selectForm) selectForm.add(new Option(label, a.id_asociado));
    });
  } catch (err) { console.error("Error en cargarAsociadosSelect:", err); }
}

async function cargarProductos(pagina = 1) {
  const tbody = document.querySelector('#tabla-productos tbody');
  const pagBox = document.getElementById('pagination-container');
  const colspan = ES_ADMIN ? 12 : 10;

  tbody.innerHTML = `<tr><td colspan="${colspan}" style="text-align:center;">Cargando...</td></tr>`;
  document.getElementById('prod-message').style.display = 'none';
  if (pagBox) pagBox.innerHTML = '';

  const params = new URLSearchParams();
  params.append('action', 'list');
  params.append('page', pagina);
  params.append('per_page', String(prodPerPage));
  params.append('sort', ordenActual.col);
  params.append('dir', ordenActual.dir);

  if (filtrosActuales.nombre)        params.append('nombre', filtrosActuales.nombre);
  if (filtrosActuales.categoria)     params.append('categoria', filtrosActuales.categoria);
  if (filtrosActuales.id_asociado)   params.append('id_asociado', filtrosActuales.id_asociado);
  if (filtrosActuales.estado)        params.append('estado', filtrosActuales.estado);
  if (ES_ADMIN && filtrosActuales.destacado) params.append('destacado', filtrosActuales.destacado);
  if (filtrosActuales.stock)         params.append('stock', filtrosActuales.stock);
  if (filtrosActuales.stock_exacto)  params.append('stock_exacto', filtrosActuales.stock_exacto);
  if (filtrosActuales.imagen)        params.append('imagen', filtrosActuales.imagen);
  if (filtrosActuales.min_precio)    params.append('min_precio', filtrosActuales.min_precio);
  if (filtrosActuales.max_precio)    params.append('max_precio', filtrosActuales.max_precio);
  if (filtrosActuales.con_descuento) params.append('con_descuento', filtrosActuales.con_descuento);

  try {
    const data = await fetchJSON(`${API_PRODUCTOS}?${params.toString()}`);
    if (!data.ok) throw new Error(data.msg);

    prodPerPage = data.per_page ?? data.limit ?? prodPerPage;
    actualizarIconosOrden();
    tbody.innerHTML = '';

    if (data.productos.length === 0) {
      tbody.innerHTML = adminEmptyRow(colspan, 'fas fa-folder-open', 'No se encontraron productos en este rango.');
      paintProductosPagination(data);
      return;
    }

    data.productos.forEach(p => {
      const tr = document.createElement('tr');
      const descTipo = p.descuento_tipo;
      const descVal = parseFloat(p.descuento_valor);
      let descuentoHtml = '<span style="color:#9ca3af;">-</span>';
      if (descTipo !== 'ninguno' && descVal > 0) {
        const simbolo = descTipo === 'porcentaje' ? '%' : 'S/';
        descuentoHtml = `<span class="badge" style="background:#dbeafe; color:#1e40af; font-weight:bold;">${simbolo} ${descVal}</span>`;
      }

      let imgHtml = '';
      if (p.url_imagen && !p.url_imagen.includes('imagen-no-disponible')) {
        let thumb = p.url_imagen.replace(/(\.[\w\d]+)$/i, '_small$1');
        imgHtml = `<img src="../../../${thumb}" class="tabla-img" onerror="this.src='../../../${p.url_imagen}'">`;
      } else {
        imgHtml = '<div class="tabla-img" style="background:#f3f4f6; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:0.7rem;">IMG</div>';
      }

      const estadoHtml = p.estado === 'activo'
        ? '<span class="badge" style="background:#d1fae5; color:#065f46; padding:2px 6px; border-radius:4px; font-size:0.75rem;">Activo</span>'
        : '<span class="badge" style="background:#fee2e2; color:#991b1b; padding:2px 6px; border-radius:4px; font-size:0.75rem;">Inactivo</span>';

      const colDestacado = ES_ADMIN
        ? (p.destacado == 1
          ? '<td style="text-align:center;"><span style="background:#fef08a; color:#854d0e; padding:3px 8px; border-radius:12px; font-size:0.75rem; font-weight:bold; display:inline-block;">★ Sí</span></td>'
          : '<td style="text-align:center;"><span style="color:#9ca3af; font-size:0.8rem;">No</span></td>')
        : '';

      const colAsociado = ES_ADMIN
        ? `<td>${escapeHtml(p.asociado_nombre || p.asociado_razon || '-')}</td>`
        : '';

      tr.innerHTML = `
        <td>${p.id_producto}</td>
        <td>${imgHtml}</td>
        <td>${escapeHtml(p.nombre)}</td>
        <td>${escapeHtml(p.categoria_nombre || '-')}</td>
        <td>${escapeHtml(p.subcategoria_nombre || '-')}</td>
        ${colAsociado}
        <td>S/ ${parseFloat(p.precio).toFixed(2)}</td>
        <td>${descuentoHtml}</td>
        <td>${p.stock} <br><small style="color:#6b7280;">${escapeHtml(p.unidad_nombre || '')}</small></td>
        ${colDestacado}
        <td>${estadoHtml}</td>
        <td>
          <div style="display:flex; gap:5px;">
            <button type="button" class="btn small secondary" data-accion="editar" data-id="${p.id_producto}" title="Editar"><i class="fas fa-edit"></i></button>
            <button type="button" class="btn small danger" data-accion="eliminar" data-id="${p.id_producto}" title="Eliminar"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      `;
      tr.dataset.json = JSON.stringify(p);
      tbody.appendChild(tr);
    });

    paginaActual = data.page ?? data.current ?? paginaActual;
    paintProductosPagination(data);
  } catch (err) {
    tbody.innerHTML = adminEmptyRow(colspan, 'fas fa-circle-exclamation', 'Error al cargar.');
  }
}

function escapeHtml(s) {
  if (s === null || s === undefined) return '';
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function actualizarIconosOrden() {
  document.querySelectorAll('.sortable').forEach(th => {
    th.classList.remove('asc', 'desc');
    if (th.dataset.sort === ordenActual.col) {
      th.classList.add(ordenActual.dir.toLowerCase());
    }
  });
}

function aplicarFiltros() {
  const fAsoc = document.getElementById('f-asociado');
  filtrosActuales = {
    nombre: document.getElementById('f-nombre').value.trim(),
    categoria: document.getElementById('f-categoria').value,
    id_asociado: fAsoc ? fAsoc.value : '',
    estado: document.getElementById('f-estado').value,
    stock: document.getElementById('f-stock').value,
    stock_exacto: document.getElementById('f-stock-exacto').value,
    destacado: document.getElementById('f-destacado')?.value ?? '',
    imagen: document.getElementById('f-imagen').value,
    min_precio: document.getElementById('f-min-precio').value,
    max_precio: document.getElementById('f-max-precio').value,
    con_descuento: document.getElementById('f-con-descuento').value,
  };
  cargarProductos(1);
  prodFilters?.refreshBadge();
}

function limpiarFiltros() {
  document.getElementById('f-nombre').value = '';
  document.getElementById('f-categoria').value = '';
  const fAsoc = document.getElementById('f-asociado');
  if (fAsoc) fAsoc.value = '';
  document.getElementById('f-estado').value = '';
  document.getElementById('f-stock').value = '';
  document.getElementById('f-stock-exacto').value = '';
  const fDest = document.getElementById('f-destacado');
  if (fDest) fDest.value = '';
  document.getElementById('f-imagen').value = '';
  document.getElementById('f-min-precio').value = '';
  document.getElementById('f-max-precio').value = '';
  document.getElementById('f-con-descuento').value = '';
  filtrosActuales = {};
  cargarProductos(1);
  prodFilters?.refreshBadge();
}

async function guardarProducto(ev) {
  ev.preventDefault();
  if (!validarCaracteristicasUI()) return;

  if (ES_ADMIN) {
    const selAsoc = document.getElementById('prod-asociado');
    if (selAsoc && (!selAsoc.value || selAsoc.value === '')) {
      alert('Debe seleccionar un asociado');
      return;
    }
  }

  const hid = hiddenCaracteristicas();
  if (hid) hid.value = JSON.stringify(serializarCaracteristicas());

  const hidElim = document.getElementById('imagenes-eliminadas-json');
  if (hidElim) hidElim.value = JSON.stringify(idsEliminarExtra);

  const prodId = document.getElementById('prod-id').value;
  if (prodId) {
    const slugOk = await verificarSlugProducto();
    if (!slugOk) {
      alert('El slug ya está en uso por otro producto. Elija otro slug.');
      return;
    }
  }

  const formData = new FormData(form);
  formData.append('action', 'save');
  if (!prodId) {
    formData.delete('slug');
  }

  try {
    const data = await fetchJSON(API_PRODUCTOS, { method: 'POST', body: formData });
    if (data.ok) {
      alert(data.msg);
      mostrarFormulario(false);
      cargarProductos(paginaActual);
    } else {
      alert(data.msg);
    }
  } catch (err) { alert('Error al guardar'); }
}

async function eliminarProducto(id) {
  if (!confirm('¿Eliminar producto?')) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id_producto', id);
  try {
    const data = await fetchJSON(API_PRODUCTOS, { method: 'POST', body: fd });
    if (data.ok) { cargarProductos(paginaActual); } else { alert(data.msg); }
  } catch (e) { alert('Error conexión'); }
}

document.addEventListener('DOMContentLoaded', () => {
  const filtersRoot = document.querySelector('[data-admin-filters]');
  prodFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
    ? filtersRoot._adminFiltersInstance
    : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

  bindProdMediaTiles();
  cargarCategoriasGlobal();
  cargarUnidadesMedida();
  cargarAsociadosSelect();
  cargarProductos(1);

  if (btnNuevo) btnNuevo.addEventListener('click', () => { resetFormProducto(); mostrarFormulario(true); });
  if (btnCancelar) btnCancelar.addEventListener('click', () => { mostrarFormulario(false); });
  if (form) form.addEventListener('submit', guardarProducto);
  const slugInput = document.getElementById('prod-slug');
  if (slugInput) {
    slugInput.addEventListener('input', () => {
      slugEditadoManualmente = true;
      clearTimeout(slugCheckTimer);
      slugCheckTimer = setTimeout(verificarSlugProducto, 350);
    });
    slugInput.addEventListener('blur', () => {
      verificarSlugProducto();
    });
  }

  document.getElementById('btn-filtrar').addEventListener('click', aplicarFiltros);
  document.getElementById('btn-limpiar').addEventListener('click', limpiarFiltros);

  document.querySelectorAll('th.sortable').forEach(th => {
    th.addEventListener('click', () => {
      const col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = (ordenActual.dir === 'ASC') ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'ASC';
      }
      cargarProductos(1);
    });
  });

  const imgExtraInput = document.getElementById('prod-imagenes-extra');
  if (imgExtraInput) {
    imgExtraInput.addEventListener('change', () => { refreshPreviewsLocales(); });
  }

  const btnAddCar = document.getElementById('btn-add-caracteristica');
  if (btnAddCar) btnAddCar.addEventListener('click', () => agregarBloqueCaracteristica());

  document.querySelector('#tabla-productos tbody').addEventListener('click', (ev) => {
    const btn = ev.target.closest('button');
    if (!btn) return;
    const id = btn.dataset.id;
    const accion = btn.dataset.accion;

    if (accion === 'editar') {
      (async () => {
        try {
          const data = await fetchJSON(`${API_PRODUCTOS}?action=get_product&id=${encodeURIComponent(id)}`);
          if (!data.ok) {
            alert(data.msg || 'No se pudo cargar el producto');
            return;
          }
          const p = data.producto;

          document.getElementById('prod-id').value = p.id_producto;
          document.getElementById('prod-nombre').value = p.nombre;
          document.getElementById('prod-slug').value = p.slug || '';
          slugEditadoManualmente = true;
          toggleProdSlugField(true);
          setProdSlugStatus('');
          slugDisponible = true;
          document.getElementById('prod-categoria').value = p.id_categoria;
          await cargarSubcategoriasProducto(p.id_categoria, p.id_subcategoria || '');
          document.getElementById('prod-medida').value = p.id_medida || '';
          document.getElementById('prod-precio').value = parseFloat(p.precio);
          document.getElementById('prod-stock').value = p.stock;
          document.getElementById('prod-id-interno').value = p.id_interno || '';
          const destField = document.getElementById('prod-destacado');
          if (destField) destField.value = p.destacado;
          document.getElementById('prod-estado').value = p.estado;
          document.getElementById('prod-descripcion').value = p.descripcion || '';
          document.getElementById('prod-descuento-valor').value = p.descuento_valor;
          document.getElementById('prod-descuento-tipo').value = p.descuento_tipo;

          if (ES_ADMIN) {
            const selA = document.getElementById('prod-asociado');
            if (selA) selA.value = p.id_asociado || '';
          }

          if (p.url_imagen && !p.url_imagen.includes('no-disponible')) {
            setProdImagenPreview(p.url_imagen);
          } else {
            clearProdImagenPreview();
          }

          cargarCaracteristicasDesdeServidor(data.caracteristicas || []);

          idsEliminarExtra = [];
          const hidE = document.getElementById('imagenes-eliminadas-json');
          if (hidE) hidE.value = '[]';
          const inpEx = document.getElementById('prod-imagenes-extra');
          if (inpEx) inpEx.value = '';
          renderImagenesExtraServidor(data.imagenes_extra || []);

          document.getElementById('prod-form-title').textContent = 'Editar Producto';
          mostrarFormulario(true);
        } catch (e) {
          console.error(e);
          alert('Error al cargar el producto');
        }
      })();
    }
    else if (accion === 'eliminar') {
      eliminarProducto(id);
    }
  });
});
})();
