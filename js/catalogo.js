// js/catalogo.js – Catálogo con filtros inteligentes

const FIRST_PAGE_SIZE = 10;

/**
 * Resuelve la URL absoluta de un archivo dentro de /models/.
 * Debe funcionar también cuando la página usa rutas amigables como /categoria/{slug}.
 */
function modelsUrl(filename) {
  const clean = String(filename || '').replace(/^models\//, '');
  return `${window.location.origin}/models/${clean}`;
}

const NEXT_PAGE_SIZE  = 5;

let currentPage  = 1;
let isLoading    = false;
let hasMore      = true;

// Filtros iniciales
let currentFilters = {
  q: '',
  categoria: '',
  categoria_slug: '',
  subcategoria: '',
  subcategoria_slug: '',
  orden: 'nuevos',
};

// --- Normalización y soporte para optimización de imágenes --- //

/**
 * Ruta absoluta para imágenes de producto (evita rutas rotas en /categoria/{slug}/...).
 */
function resolveCatalogoImageUrl(rawUrl) {
  const fallback = '/img/no-image.png';
  const url = String(rawUrl || '').trim();

  if (!url || url.includes('no-image')) {
    return fallback;
  }

  let finalUrl = url;
  if (/\.webp$/i.test(finalUrl) && !/_medium\.webp$/i.test(finalUrl) && !/_small\.webp$/i.test(finalUrl)) {
    finalUrl = finalUrl.replace(/\.webp$/i, '_medium.webp');
  }

  if (/^https?:\/\//i.test(finalUrl) || finalUrl.startsWith('/')) {
    return finalUrl;
  }

  return '/' + finalUrl.replace(/^\//, '');
}

function normalizarCatalogoProducto(row) {
  const id = Number(row.id_producto ?? row.id ?? 0);
  
  // Lógica de Precios y Descuentos
  const precioOriginal = Number(row.precio ?? row.price ?? 0);
  const dVal = Number(row.descuento_valor || 0);
  const dTipo = row.descuento_tipo || 'ninguno';
  let precioFinal = precioOriginal;

  if (dTipo === 'soles') {
    precioFinal = precioOriginal - dVal;
  } else if (dTipo === 'porcentaje') {
    precioFinal = precioOriginal - (precioOriginal * (dVal / 100));
  }

  const finalUrl = resolveCatalogoImageUrl(row.url_imagen ?? row.img);

  return {
    ...row,
    id,
    id_producto: id,
    slug: row.slug ?? row.url_slug ?? '',
    nombre: row.nombre ?? row.name ?? '',
    oldPrice: precioOriginal,
    price: precioFinal,
    hasDiscount: dTipo !== 'ninguno' && dVal > 0,
    discountLabel: dTipo === 'porcentaje' ? `-${dVal}%` : `-S/${dVal}`,
    url_imagen: finalUrl,
    categoria: row.categoria ?? row.category ?? '',
    stock: Number(row.stock ?? 0),
  };
}

function mergeIntoLoadedProducts(productos) {
  if (!Array.isArray(window.loadedProducts)) {
    window.loadedProducts = [];
  }
  productos.forEach(p => {
    if (!window.loadedProducts.some(x => Number(x.id) === Number(p.id))) {
      window.loadedProducts.push(p);
    }
  });
}

function goToProductoDetalle(id) {
  const prod = (window.loadedProducts || []).find((p) => Number(p.id ?? p.id_producto) === Number(id));
  if (typeof window.productoPublicUrl === 'function') {
    window.location.href = window.productoPublicUrl(prod || { id });
    return;
  }
  window.location.href = '/producto.php?id=' + encodeURIComponent(id);
}

function createProductCard(p) {
  const div = document.createElement('div');
  div.className = 'catalogo-card js-product-card';
  div.dataset.productId = String(p.id);
  if (p.slug) div.dataset.productSlug = String(p.slug);
  div.style.position = 'relative';

  const ribbonHtml = p.solo_envio_programado
    ? '<div class="catalogo-card-ribbon">Solo con envío programado</div>'
    : '';

  div.innerHTML = `
    ${ribbonHtml}
    <div class="catalogo-card-img">
      ${p.hasDiscount ? `
        <div class="badge-discount-circle" style="
          position: absolute;
          top: 10px;
          left: 10px;
          background: var(--color-desc-badge);
          color: #fff;
          width: 48px;
          height: 48px;
          border-radius: 50%;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 0.8rem;
          font-weight: bold;
          box-shadow: 0 4px 8px rgba(0,0,0,0.2);
          z-index: 5;
          line-height: 1;
          text-align: center;
        ">
          ${p.discountLabel}
        </div>
      ` : ''}
      ${(window.Favoritos ? window.Favoritos.buildHeartButton(p.id) : '')}
      <img src="${p.url_imagen}" alt="${p.nombre}" loading="lazy">
    </div>
    <div class="catalogo-card-body">
      <div class="catalogo-card-name">${p.nombre}</div>
      <div class="catalogo-card-category">${p.categoria}</div>
      ${typeof window.buildCardPriceMetaHtml === 'function'
        ? window.buildCardPriceMetaHtml(p)
        : `<div class="catalogo-card-meta">
            <div class="price-container">
              ${p.hasDiscount
                ? `<span class="catalogo-card-price catalogo-card-price--discount">S/ ${p.price.toFixed(2)}</span>
                   <span class="price-old">S/ ${p.oldPrice.toFixed(2)}</span>`
                : `<span class="catalogo-card-price">S/ ${p.price.toFixed(2)}</span>`}
            </div>
            <span class="catalogo-card-stock">Stock: ${p.stock}</span>
          </div>`}
      <div class="catalogo-card-foot">
        <div class="catalogo-card-qty">
          <input type="number" min="1" value="1" id="qty-${p.id}" class="js-card-qty" inputmode="numeric">
        </div>
        <button type="button" class="catalogo-add-cart-btn" data-product-id="${p.id}" aria-label="Agregar al carrito">
          <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
          <span class="catalogo-add-cart-label">Agregar</span>
        </button>
      </div>
    </div>
  `;
  return div;
}

async function fetchCategorias() {
  const url = modelsUrl('catalogo_categorias.php');
  let res;
  try {
    res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
  } catch (e) {
    console.error('catalogo_categorias: fetch', e);
    return [];
  }
  const text = await res.text();
  let data;
  try {
    data = JSON.parse(text);
  } catch (e) {
    console.error('catalogo_categorias: respuesta no JSON', text.slice(0, 400));
    return [];
  }
  if (!res.ok || data.ok === false) {
    console.warn('catalogo_categorias:', data?.msg || res.status, url);
  }
  const list = Array.isArray(data) ? data : (data.categorias || []);
  return Array.isArray(list) ? list : [];
}

async function fetchSubcategorias(idCategoria, idSubcategoriaLookup = '') {
  const params = new URLSearchParams();
  if (idCategoria) {
    params.set('categoria', String(idCategoria));
  } else if (idSubcategoriaLookup) {
    params.set('subcategoria', String(idSubcategoriaLookup));
  } else {
    return [];
  }

  const url = modelsUrl('subcategorias_listar.php') + '?' + params.toString();
  try {
    const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    const data = await res.json();
    return Array.isArray(data) ? data : [];
  } catch (e) {
    console.error('subcategorias_listar: fetch', e);
    return [];
  }
}

function readFiltersFromToolbar() {
  const inputBuscar = document.getElementById('catalogo-buscar');
  const selectCategoria = document.getElementById('catalogo-categoria');
  const selectSubcategoria = document.getElementById('catalogo-subcategoria');
  const selectOrden = document.getElementById('catalogo-orden');

  currentFilters.q = inputBuscar ? inputBuscar.value.trim() : '';
  currentFilters.categoria = selectCategoria ? (selectCategoria.value || '') : '';
  currentFilters.categoria_slug = selectCategoria && selectCategoria.selectedOptions && selectCategoria.selectedOptions[0]
    ? (selectCategoria.selectedOptions[0].dataset.slug || '')
    : '';
  currentFilters.subcategoria = selectSubcategoria ? (selectSubcategoria.value || '') : '';
  currentFilters.subcategoria_slug = selectSubcategoria && selectSubcategoria.selectedOptions && selectSubcategoria.selectedOptions[0]
    ? (selectSubcategoria.selectedOptions[0].dataset.slug || '')
    : '';
  currentFilters.orden = selectOrden ? (selectOrden.value || 'nuevos') : 'nuevos';
}

async function loadSubcategoriaOptions(idCategoria, selectedSub = '') {
  const selectSub = document.getElementById('catalogo-subcategoria');
  if (!selectSub) return;

  selectSub.innerHTML = '<option value="">Todas las subcategorías</option>';

  if (!idCategoria) {
    selectSub.value = '';
    selectSub.disabled = true;
    return;
  }

  const subs = await fetchSubcategorias(idCategoria);
  subs.forEach((sub) => {
    const opt = document.createElement('option');
    opt.value = String(sub.id_subcategoria);
    opt.textContent = sub.nombre;
    opt.dataset.slug = sub.slug || '';
    selectSub.appendChild(opt);
  });

  selectSub.disabled = subs.length === 0;

  if (selectedSub && subs.some((s) => String(s.id_subcategoria) === String(selectedSub))) {
    selectSub.value = String(selectedSub);
    const currentOption = selectSub.selectedOptions[0];
    currentFilters.subcategoria_slug = currentOption ? (currentOption.dataset.slug || '') : '';
  } else {
    selectSub.value = '';
    currentFilters.subcategoria_slug = '';
  }
}

async function resolveCategoriaFromSubcategoria(idSub) {
  const rows = await fetchSubcategorias('', idSub);
  if (!rows.length) return '';
  return String(rows[0].id_categoria || '');
}

/** Slugs desde rutas amigables /categoria/{cat}/{sub?} */
function parseCategoriaPathFromUrl() {
  const path = (window.location.pathname || '').replace(/\/+$/, '');
  const match = path.match(/^\/categoria\/([^/]+)(?:\/([^/]+))?\/?$/i);
  if (!match) {
    return { categoria_slug: '', subcategoria_slug: '' };
  }
  try {
    return {
      categoria_slug: decodeURIComponent(match[1]),
      subcategoria_slug: match[2] ? decodeURIComponent(match[2]) : '',
    };
  } catch (e) {
    return { categoria_slug: match[1], subcategoria_slug: match[2] || '' };
  }
}

function syncSelectBySlug(selectEl, slug, idFallback = '') {
  if (!selectEl) return '';
  if (idFallback && selectEl.querySelector(`option[value="${CSS.escape(String(idFallback))}"]`)) {
    selectEl.value = String(idFallback);
    return String(idFallback);
  }
  if (!slug) return selectEl.value || '';
  const opt = Array.from(selectEl.options).find((o) => o.dataset.slug === slug);
  if (opt) {
    selectEl.value = opt.value;
    return opt.value;
  }
  return selectEl.value || '';
}

async function fetchProductos(page, perPage, filters) {
  const params = new URLSearchParams();
  params.set('page', String(page));
  params.set('per_page', String(perPage));
  if (filters.q) params.set('q', filters.q);
  if (filters.categoria) params.set('categoria', filters.categoria);
  if (filters.categoria_slug) params.set('categoria_slug', filters.categoria_slug);
  if (filters.subcategoria) params.set('subcategoria', filters.subcategoria);
  if (filters.subcategoria_slug) params.set('subcategoria_slug', filters.subcategoria_slug);
  if (filters.orden) params.set('orden', filters.orden);

  const res = await fetch(modelsUrl('catalogo_listar.php') + '?' + params.toString(), {
    credentials: 'same-origin',
    cache: 'no-store',
  });
  const text = await res.text();
  let json;
  try {
    json = JSON.parse(text);
  } catch (e) {
    console.error('catalogo_listar: respuesta no JSON', text.slice(0, 200));
    throw e;
  }
  if (!res.ok || (json && json.ok === false)) {
    console.error('catalogo_listar error', json?.msg || res.status);
  }

  let productosRaw = [];
  let hasMore = false;
  let nextPage = null;

  if (json && Array.isArray(json.productos)) {
    productosRaw = json.productos;
    hasMore = !!json.has_more;
    nextPage = json.next_page ?? null;
  } else if (Array.isArray(json)) {
    productosRaw = json;
  }

  const productosNorm = productosRaw.map(normalizarCatalogoProducto);
  mergeIntoLoadedProducts(productosNorm);

  return { productos: productosNorm, has_more: hasMore, next_page: nextPage };
}

async function loadProductos({ reset = false } = {}) {
  if (isLoading) return;
  if (!hasMore && !reset) return;

  const lista = document.getElementById('catalogo-lista');
  const loader = document.getElementById('catalogo-loader');
  const endText = document.getElementById('catalogo-end');
  const empty = document.getElementById('catalogo-empty');

  if (!lista) return;

  if (reset) {
    currentPage = 1;
    hasMore = true;
    lista.innerHTML = '';
    if (empty) empty.classList.add('is-hidden');
    if (endText) endText.classList.add('is-hidden');
  }

  isLoading = true;
  if (loader) loader.classList.remove('is-hidden');

  try {
    const data = await fetchProductos(currentPage, FIRST_PAGE_SIZE, currentFilters);
    
    if (reset && data.productos.length === 0) {
      if (empty) empty.classList.remove('is-hidden');
      if (loader) loader.classList.add('is-hidden');
      hasMore = false;
      isLoading = false;
      return;
    }

    data.productos.forEach(p => lista.appendChild(createProductCard(p)));

    if (window.Favoritos) {
      void window.Favoritos.syncAll(lista);
    }

    hasMore = data.has_more;
    if (!hasMore && endText) endText.classList.remove('is-hidden');
    
    currentPage = data.next_page || (currentPage + 1);

  } catch (err) {
    console.error(err);
  } finally {
    isLoading = false;
    if (loader) loader.classList.add('is-hidden');
  }
}

function pushCatalogUrl() {
  const catSlug = String(currentFilters.categoria_slug || '').trim();
  const subSlug = String(currentFilters.subcategoria_slug || '').trim();
  let path = '/catalogo.php';
  if (catSlug) {
    path = '/categoria/' + encodeURIComponent(catSlug);
    if (subSlug) {
      path += '/' + encodeURIComponent(subSlug);
    }
  }
  const params = new URLSearchParams();
  if (currentFilters.q) params.set('q', currentFilters.q);
  if (!catSlug && currentFilters.categoria) params.set('categoria', String(currentFilters.categoria));
  if (!subSlug && currentFilters.subcategoria) params.set('subcategoria', String(currentFilters.subcategoria));
  if (currentFilters.orden && currentFilters.orden !== 'nuevos') {
    params.set('orden', currentFilters.orden);
  }
  const qs = params.toString();
  window.history.replaceState({}, '', path + (qs ? '?' + qs : ''));
}

/** Lee filtros desde la barra y actualiza URL y listado (botón lupa / Enter). */
function ejecutarBusquedaCatalogo() {
  readFiltersFromToolbar();
  pushCatalogUrl();
  loadProductos({ reset: true });
}

/** Cambio de categoría: recarga subcategorías y filtra por categoría. */
async function aplicarFiltroCategoria() {
  const selectCategoria = document.getElementById('catalogo-categoria');
  const inputBuscar = document.getElementById('catalogo-buscar');
  const idCat = selectCategoria ? (selectCategoria.value || '') : '';
  const slugCat = selectCategoria && selectCategoria.selectedOptions && selectCategoria.selectedOptions[0]
    ? (selectCategoria.selectedOptions[0].dataset.slug || '')
    : '';

  currentFilters.categoria = idCat;
  currentFilters.categoria_slug = slugCat;
  currentFilters.subcategoria = '';
  currentFilters.subcategoria_slug = '';
  currentFilters.q = '';
  if (inputBuscar) inputBuscar.value = '';

  await loadSubcategoriaOptions(idCat, '');
  readFiltersFromToolbar();
  pushCatalogUrl();
  loadProductos({ reset: true });
}

/** Cambio de subcategoría: filtra productos y sincroniza URL. */
function aplicarFiltroSubcategoria() {
  readFiltersFromToolbar();
  const selectSubcategoria = document.getElementById('catalogo-subcategoria');
  currentFilters.subcategoria_slug = selectSubcategoria && selectSubcategoria.selectedOptions && selectSubcategoria.selectedOptions[0]
    ? (selectSubcategoria.selectedOptions[0].dataset.slug || '')
    : '';
  pushCatalogUrl();
  loadProductos({ reset: true });
}

// INICIALIZACIÓN INTELIGENTE
document.addEventListener('DOMContentLoaded', async () => {
  const selectCategoria = document.getElementById('catalogo-categoria');
  const selectSubcategoria = document.getElementById('catalogo-subcategoria');
  const inputBuscar     = document.getElementById('catalogo-buscar');
  const btnBuscar       = document.getElementById('catalogo-search-submit');
  const selectOrden     = document.getElementById('catalogo-orden');
  const sentinel        = document.getElementById('catalogo-sentinel');

  // 1. Detectar filtros desde URL (menú home, cabecera u otros enlaces)
  const urlParams = new URLSearchParams(window.location.search);
  const pathSlugs = parseCategoriaPathFromUrl();
  const mainElement = document.querySelector('main');
  const catSlugFromRoute = mainElement ? (mainElement.dataset.categoriaSlug || '') : '';
  const subSlugFromRoute = mainElement ? (mainElement.dataset.subcategoriaSlug || '') : '';
  const catIdFromRoute = mainElement ? (mainElement.dataset.categoriaId || '') : '';
  const subIdFromRoute = mainElement ? (mainElement.dataset.subcategoriaId || '') : '';
  let catParam = urlParams.get('categoria');
  const subcatParam = urlParams.get('subcategoria');
  const searchParam = urlParams.get('q');
  const ordenParam = urlParams.get('orden');
  const catSlugParam = urlParams.get('categoria_slug');
  const subSlugParam = urlParams.get('subcategoria_slug');

  if (pathSlugs.categoria_slug) {
    currentFilters.categoria_slug = pathSlugs.categoria_slug;
  }
  if (pathSlugs.subcategoria_slug) {
    currentFilters.subcategoria_slug = pathSlugs.subcategoria_slug;
  }
  if (catSlugParam) {
    currentFilters.categoria_slug = catSlugParam;
  }
  if (subSlugParam) {
    currentFilters.subcategoria_slug = subSlugParam;
  }

  if (catIdFromRoute) {
    catParam = catIdFromRoute;
  }

  if ((!catParam || catParam === '') && subcatParam) {
    catParam = await resolveCategoriaFromSubcategoria(subcatParam);
  }

  if (catParam !== null && catParam !== '') {
    currentFilters.categoria = String(catParam);
  }
  if (catSlugFromRoute) {
    currentFilters.categoria_slug = catSlugFromRoute;
  }
  if (subcatParam !== null && subcatParam !== '') {
    currentFilters.subcategoria = String(subcatParam);
  }
  if (subIdFromRoute) {
    currentFilters.subcategoria = String(subIdFromRoute);
  }
  if (subSlugFromRoute) {
    currentFilters.subcategoria_slug = subSlugFromRoute;
  }
  if (searchParam !== null && searchParam !== '') {
    currentFilters.q = searchParam.trim();
    if (inputBuscar) inputBuscar.value = searchParam.trim();
  }
  if (ordenParam && ordenParam !== '') {
    currentFilters.orden = ordenParam;
    if (selectOrden) selectOrden.value = ordenParam;
  }

  // 2. Llenar selects de categoría y subcategoría según la URL
  if (selectCategoria) {
    try {
      const cats = await fetchCategorias();
      cats.forEach((c) => {
        const opt = document.createElement('option');
        opt.value = String(c.id_categoria);
        opt.textContent = c.nombre;
        opt.dataset.slug = c.slug || '';
        selectCategoria.appendChild(opt);
      });
      if (currentFilters.categoria) {
        selectCategoria.value = String(currentFilters.categoria);
        currentFilters.categoria = selectCategoria.value;
        const opt = selectCategoria.selectedOptions[0];
        currentFilters.categoria_slug = opt ? (opt.dataset.slug || currentFilters.categoria_slug) : currentFilters.categoria_slug;
      } else if (currentFilters.categoria_slug) {
        const resolvedCat = syncSelectBySlug(selectCategoria, currentFilters.categoria_slug);
        if (resolvedCat) {
          currentFilters.categoria = resolvedCat;
          const opt = selectCategoria.selectedOptions[0];
          currentFilters.categoria_slug = opt ? (opt.dataset.slug || currentFilters.categoria_slug) : currentFilters.categoria_slug;
        }
      }
    } catch (e) {
      console.error(e);
    }

    selectCategoria.addEventListener('change', () => {
      aplicarFiltroCategoria();
    });
  }

  if (currentFilters.categoria) {
    await loadSubcategoriaOptions(
      currentFilters.categoria,
      currentFilters.subcategoria || ''
    );
    if (selectSubcategoria && currentFilters.subcategoria) {
      currentFilters.subcategoria = selectSubcategoria.value || '';
    } else if (selectSubcategoria && currentFilters.subcategoria_slug) {
      const resolvedSub = syncSelectBySlug(selectSubcategoria, currentFilters.subcategoria_slug);
      if (resolvedSub) {
        currentFilters.subcategoria = resolvedSub;
      }
    }
  } else {
    await loadSubcategoriaOptions('', '');
  }

  if (selectSubcategoria) {
    selectSubcategoria.addEventListener('change', () => {
      aplicarFiltroSubcategoria();
    });
  }

  if (selectOrden) {
    selectOrden.addEventListener('change', () => {
      currentFilters.orden = selectOrden.value || 'nuevos';
      pushCatalogUrl();
      loadProductos({ reset: true });
    });
  }

  if (btnBuscar) {
    btnBuscar.addEventListener('click', () => ejecutarBusquedaCatalogo());
  }

  if (inputBuscar) {
    inputBuscar.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter') {
        ev.preventDefault();
        ejecutarBusquedaCatalogo();
      }
    });
  }

  // 3. Cargar productos (ya filtrados si vino URL desde la cabecera)
  await loadProductos({ reset: true });

  // Scroll Infinito
  if ('IntersectionObserver' in window && sentinel) {
    const observer = new IntersectionObserver(e => {
      if (e[0].isIntersecting) loadProductos();
    }, { rootMargin: '0px 0px 200px 0px' });
    observer.observe(sentinel);
  } else {
    window.addEventListener('scroll', () => {
      if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 200) {
        loadProductos();
      }
    });
  }
});

/** Expuesto para similares.js (mismas tarjetas que el catálogo) */
window.catalogoShared = {
  modelsUrl,
  normalizarCatalogoProducto,
  createProductCard,
  mergeIntoLoadedProducts,
};