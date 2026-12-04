// js/similares.js — Productos similares con tarjetas tipo catálogo + scroll infinito

const SIM_PER_PAGE = 12;

let simCurrentPage = 1;
let simLoading = false;
let simHasMore = true;
let simProductId = null;

window.similaresProducts = [];

function simModelsUrl(filename) {
  if (window.catalogoShared && typeof window.catalogoShared.modelsUrl === 'function') {
    return window.catalogoShared.modelsUrl(filename);
  }
  const clean = String(filename || '').replace(/^models\//, '');
  return new URL(`/models/${clean}`, window.location.origin).href;
}

async function fetchSimilaresPage(idProducto, page, perPage) {
  const url = new URL(simModelsUrl('productos_similares.php'));
  url.searchParams.set('id', String(idProducto));
  url.searchParams.set('page', String(page));
  url.searchParams.set('per_page', String(perPage));

  const res = await fetch(url.toString(), { credentials: 'same-origin', cache: 'no-store' });
  const json = await res.json();

  if (!json || json.ok === false) {
    return { productos: [], has_more: false, next_page: null };
  }

  const raw = Array.isArray(json.productos) ? json.productos : [];
  const normFn =
    window.catalogoShared && typeof window.catalogoShared.normalizarCatalogoProducto === 'function'
      ? window.catalogoShared.normalizarCatalogoProducto
      : null;

  const productos = normFn ? raw.map(normFn) : raw;

  if (window.catalogoShared && typeof window.catalogoShared.mergeIntoLoadedProducts === 'function') {
    window.catalogoShared.mergeIntoLoadedProducts(productos);
  }

  productos.forEach((p) => {
    if (!window.similaresProducts.some((x) => Number(x.id) === Number(p.id))) {
      window.similaresProducts.push(p);
    }
  });

  return {
    productos,
    has_more: !!json.has_more,
    next_page: json.next_page ?? null,
  };
}

async function loadSimilares({ reset = false } = {}) {
  const lista = document.getElementById('similares-container');
  const loader = document.getElementById('similares-loader');
  const end = document.getElementById('similares-end');

  if (!lista || !simProductId) return;
  if (simLoading) return;
  if (!simHasMore && !reset) return;

  const createCard =
    window.catalogoShared && typeof window.catalogoShared.createProductCard === 'function'
      ? window.catalogoShared.createProductCard
      : null;

  if (!createCard) {
    lista.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('No se pudieron generar las tarjetas. Recargue la página.', 'fa-solid fa-triangle-exclamation')
      : '<p class="empty">No se pudieron generar las tarjetas (recargue la página).</p>';
    return;
  }

  if (reset) {
    simCurrentPage = 1;
    simHasMore = true;
    lista.innerHTML = '';
    window.similaresProducts = [];
    if (end) end.classList.add('is-hidden');
  }

  simLoading = true;
  if (loader) loader.classList.remove('is-hidden');

  try {
    const data = await fetchSimilaresPage(simProductId, simCurrentPage, SIM_PER_PAGE);

    if (reset && data.productos.length === 0) {
      lista.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('No hay productos similares para mostrar.', 'fa-solid fa-clone')
        : '<p class="empty">No hay productos similares para mostrar.</p>';
      simHasMore = false;
      return;
    }

    data.productos.forEach((p) => lista.appendChild(createCard(p)));

    if (window.Favoritos) window.Favoritos.syncAll(lista);

    simHasMore = !!data.has_more;
    simCurrentPage = data.next_page != null ? data.next_page : simCurrentPage + 1;

    if (!simHasMore && end) end.classList.remove('is-hidden');
  } catch (err) {
    console.error(err);
    lista.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Error al cargar productos similares.', 'fa-solid fa-triangle-exclamation')
      : '<p class="empty">Error al cargar productos similares.</p>';
  } finally {
    simLoading = false;
    if (loader) loader.classList.add('is-hidden');
  }
}

function revealSimilaresHeaderAfterDetail() {
  const ph = document.getElementById('similares-detail-placeholder');
  const hdr = document.getElementById('similares-header-block');
  const sec = document.getElementById('similares-section');
  if (ph) {
    ph.classList.add('is-hidden');
    ph.setAttribute('aria-hidden', 'true');
  }
  if (hdr) {
    hdr.classList.remove('is-hidden');
    hdr.setAttribute('aria-hidden', 'false');
  }
  if (sec) {
    sec.setAttribute('aria-busy', 'false');
    sec.setAttribute('aria-labelledby', 'similares-heading');
    sec.removeAttribute('aria-label');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const lista = document.getElementById('similares-container');
  const sentinel = document.getElementById('similares-sentinel');
  const params = new URLSearchParams(window.location.search);
  const mainEl = document.querySelector('main.main--producto-ficha');
  simProductId = (mainEl && mainEl.dataset.productId) || params.get('id');

  if (!lista || !simProductId) return;

  let similaresStarted = false;

  function setupInfiniteScroll() {
    if ('IntersectionObserver' in window && sentinel) {
      const observer = new IntersectionObserver(
        (entries) => {
          if (entries[0].isIntersecting) loadSimilares();
        },
        { rootMargin: '0px 0px 200px 0px' }
      );
      observer.observe(sentinel);
    } else {
      window.addEventListener('scroll', () => {
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 200) {
          loadSimilares();
        }
      });
    }
  }

  function startSimilares() {
    if (similaresStarted) return;
    similaresStarted = true;
    revealSimilaresHeaderAfterDetail();
    loadSimilares({ reset: true });
    setupInfiniteScroll();
  }

  /* En ficha de producto: el placeholder con spinner se muestra hasta producto:layout-ready; luego título + API similares. */
  if (document.getElementById('product-detail')) {
    document.addEventListener('producto:layout-ready', startSimilares, { once: true });
    window.setTimeout(() => {
      if (!similaresStarted) startSimilares();
    }, 10000);
  } else {
    startSimilares();
  }
});
