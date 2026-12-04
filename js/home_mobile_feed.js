// js/home_mobile_feed.js – Feed móvil portada (categorías + infinite scroll)

(function () {
  'use strict';

  const MOBILE_MQ = '(max-width: 1024px)';
  const PER_PAGE = 12;
  const SEED_KEY = 'homeMobileFeedSeed';
  const DEBOUNCE_MS = 250;

  const grid = document.getElementById('home-mobile-productos');
  const feedEl = document.getElementById('home-mobile-feed');
  const catsEl = document.getElementById('home-mobile-cats');
  const subsWrap = document.getElementById('home-mobile-subs-wrap');
  const subsEl = document.getElementById('home-mobile-subs');
  const loader = document.getElementById('home-mobile-loader');
  const sentinel = document.getElementById('home-mobile-sentinel');

  if (!grid || !catsEl || !window.matchMedia(MOBILE_MQ).matches) {
    return;
  }

  let categorias = [];
  let activeCategoriaId = 0;
  let activeSubcategoriaId = 0;
  let currentPage = 1;
  let isLoading = false;
  let hasMore = true;
  let debounceTimer = null;
  let observer = null;
  let shouldScrollToFeed = false;
  const loadedIds = new Set();

  function escapeHtml(text) {
    return String(text || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/"/g, '&quot;');
  }

  function fetchModelsUrl(filename) {
    if (typeof window.modelsUrl === 'function') {
      return window.modelsUrl(filename);
    }
    const clean = String(filename || '').replace(/^models\//, '');
    return `${window.location.origin}/models/${clean}`;
  }

  function getShared() {
    return window.catalogoShared || null;
  }

  function getSeed() {
    try {
      let seed = sessionStorage.getItem(SEED_KEY);
      if (!seed) {
        const bytes = new Uint8Array(16);
        crypto.getRandomValues(bytes);
        seed = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
        sessionStorage.setItem(SEED_KEY, seed);
      }
      return seed;
    } catch (e) {
      return 'fallback' + Date.now();
    }
  }

  function resolveItemImage(item) {
    const fallback = '/img/logo.png';
    const raw = String(item?.url_imagen || '').trim();
    if (!raw || raw.includes('no-image')) {
      return fallback;
    }
    if (/^https?:\/\//i.test(raw) || raw.startsWith('/')) {
      return raw;
    }
    return '/' + raw.replace(/^\//, '');
  }

  function setLoaderVisible(visible) {
    if (!loader) return;
    loader.classList.toggle('is-hidden', !visible);
  }

  function updateStickyTop() {
    const header = document.querySelector('header.site-header');
    if (!header) return;
    const h = Math.ceil(header.getBoundingClientRect().height);
    document.documentElement.style.setProperty('--home-mobile-nav-sticky-top', `${h}px`);
    updateNavHeight();
  }

  function updateNavHeight() {
    const nav = document.querySelector('.home-mobile-shop__nav');
    if (!nav) return;
    const h = Math.ceil(nav.getBoundingClientRect().height);
    document.documentElement.style.setProperty('--home-mobile-nav-height', `${h}px`);
  }

  function scrollPillHorizontally(container, selector) {
    if (!container) return;
    const active = container.querySelector(selector);
    if (!active) return;

    const targetLeft = active.offsetLeft - (container.clientWidth / 2) + (active.offsetWidth / 2);
    container.scrollTo({
      left: Math.max(0, targetLeft),
      behavior: 'smooth',
    });
  }

  function scrollToProductFeed() {
    const target = feedEl || grid;
    if (!target) return;

    updateNavHeight();

    const stickyTop = parseFloat(
      getComputedStyle(document.documentElement).getPropertyValue('--home-mobile-nav-sticky-top') || '108'
    );
    const navHeight = parseFloat(
      getComputedStyle(document.documentElement).getPropertyValue('--home-mobile-nav-height') || '0'
    );
    const offset = stickyTop + navHeight + 8;
    const top = target.getBoundingClientRect().top + window.scrollY - offset;

    window.scrollTo({
      top: Math.max(0, top),
      behavior: 'smooth',
    });
  }

  function buildApiParams() {
    const params = new URLSearchParams();
    params.set('page', String(currentPage));
    params.set('per_page', String(PER_PAGE));

    if (activeCategoriaId === 0) {
      params.set('orden', 'aleatorio');
      params.set('seed', getSeed());
    } else {
      params.set('categoria', String(activeCategoriaId));
      params.set('orden', 'nuevos');
      if (activeSubcategoriaId > 0) {
        params.set('subcategoria', String(activeSubcategoriaId));
      }
    }

    return params;
  }

  async function fetchProductos() {
    if (isLoading || !hasMore) return;

    isLoading = true;
    setLoaderVisible(true);

    const url = `${fetchModelsUrl('catalogo_listar.php')}?${buildApiParams().toString()}`;

    try {
      const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
      const data = await res.json();

      if (!data.ok) {
        if (currentPage === 1) {
          showEmpty('No se pudieron cargar los productos.');
        }
        hasMore = false;
        return;
      }

      const shared = getShared();
      if (!shared?.createProductCard || !shared?.normalizarCatalogoProducto) {
        showEmpty('Error de inicialización del catálogo.');
        hasMore = false;
        return;
      }

      const rows = Array.isArray(data.productos) ? data.productos : [];
      const normalized = rows.map((row) => shared.normalizarCatalogoProducto(row));

      const batch = [];

      normalized.forEach((p) => {
        const id = Number(p.id ?? p.id_producto ?? 0);
        if (!id || loadedIds.has(id)) return;
        loadedIds.add(id);
        batch.push(p);
        grid.appendChild(shared.createProductCard(p));
      });

      if (batch.length && typeof shared.mergeIntoLoadedProducts === 'function') {
        shared.mergeIntoLoadedProducts(batch);
      }

      if (currentPage === 1 && normalized.length === 0) {
        showEmpty('No hay productos en esta categoría.');
      }

      hasMore = Boolean(data.has_more);
      if (hasMore) {
        currentPage += 1;
      }
    } catch (err) {
      console.error('home_mobile_feed:', err);
      if (currentPage === 1) {
        showEmpty('Error de conexión. Intente de nuevo.');
      }
      hasMore = false;
    } finally {
      isLoading = false;
      setLoaderVisible(false);
      if (shouldScrollToFeed) {
        shouldScrollToFeed = false;
        requestAnimationFrame(() => {
          updateNavHeight();
          scrollToProductFeed();
        });
      }
    }
  }

  function showEmpty(message) {
    const existing = grid.querySelector('.home-mobile-empty');
    if (existing) {
      existing.textContent = message;
      return;
    }
    const div = document.createElement('p');
    div.className = 'home-mobile-empty';
    div.textContent = message;
    grid.appendChild(div);
  }

  function clearEmpty() {
    grid.querySelectorAll('.home-mobile-empty').forEach((el) => el.remove());
  }

  function resetAndLoad(scrollToFeed = false) {
    clearEmpty();
    grid.querySelectorAll('.catalogo-card').forEach((el) => el.remove());
    loadedIds.clear();
    currentPage = 1;
    hasMore = true;
    isLoading = false;
    shouldScrollToFeed = scrollToFeed;
    fetchProductos();
  }

  function scheduleResetAndLoad(scrollToFeed = false) {
    if (debounceTimer) {
      clearTimeout(debounceTimer);
    }
    debounceTimer = setTimeout(() => {
      debounceTimer = null;
      resetAndLoad(scrollToFeed);
    }, DEBOUNCE_MS);
  }

  function scrollActiveIntoView(container, selector) {
    scrollPillHorizontally(container, selector);
  }

  function renderSubcategorias(cat) {
    if (!subsWrap || !subsEl) return;

    const subs = Array.isArray(cat?.subcategorias) ? cat.subcategorias : [];

    if (subs.length === 0) {
      subsWrap.hidden = true;
      subsEl.innerHTML = '';
      activeSubcategoriaId = 0;
      return;
    }

    subsWrap.hidden = false;
    activeSubcategoriaId = 0;

    subsEl.innerHTML = subs.map((sub) => {
      const id = Number(sub.id_subcategoria);
      const img = escapeHtml(resolveItemImage(sub));
      const nombre = escapeHtml(sub.nombre);
      return `
        <button
          type="button"
          class="home-mobile-sub-item${activeSubcategoriaId === id ? ' is-active' : ''}"
          role="tab"
          data-subcategoria-id="${id}"
          aria-selected="false"
        >
          <img class="home-mobile-sub-item__thumb" src="${img}" alt="" width="56" height="56" loading="lazy" decoding="async">
          <span class="home-mobile-sub-item__name">${nombre}</span>
        </button>`;
    }).join('');

    requestAnimationFrame(updateNavHeight);
  }

  function setActiveCategoriaPill(id) {
    catsEl.querySelectorAll('.home-mobile-cat-pill').forEach((btn) => {
      const cid = Number(btn.dataset.categoriaId || 0);
      const isActive = cid === id;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
    scrollActiveIntoView(catsEl, '.home-mobile-cat-pill.is-active');
  }

  function setActiveSubPill(id) {
    if (!subsEl) return;
    subsEl.querySelectorAll('.home-mobile-sub-item').forEach((btn) => {
      const sid = Number(btn.dataset.subcategoriaId || 0);
      const isActive = sid === id;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
    scrollActiveIntoView(subsEl, '.home-mobile-sub-item.is-active');
  }

  function onCategoriaSelect(id) {
    if (activeCategoriaId === id) return;

    activeCategoriaId = id;
    activeSubcategoriaId = 0;
    setActiveCategoriaPill(id);

    if (id === 0) {
      if (subsWrap) subsWrap.hidden = true;
      if (subsEl) subsEl.innerHTML = '';
      requestAnimationFrame(updateNavHeight);
    } else {
      const cat = categorias.find((c) => Number(c.id_categoria) === id);
      renderSubcategorias(cat);
    }

    scheduleResetAndLoad(id !== 0);
  }

  function onSubcategoriaSelect(id) {
    if (activeSubcategoriaId === id) return;
    activeSubcategoriaId = id;
    setActiveSubPill(id);
    scheduleResetAndLoad(true);
  }

  function bindNavEvents() {
    catsEl.addEventListener('click', (ev) => {
      const btn = ev.target.closest('.home-mobile-cat-pill');
      if (!btn) return;
      const id = Number(btn.dataset.categoriaId || 0);
      onCategoriaSelect(id);
    });

    if (subsEl) {
      subsEl.addEventListener('click', (ev) => {
        const btn = ev.target.closest('.home-mobile-sub-item');
        if (!btn) return;
        const id = Number(btn.dataset.subcategoriaId || 0);
        if (id > 0) onSubcategoriaSelect(id);
      });
    }
  }

  function renderCategorias(cats) {
    categorias = Array.isArray(cats) ? cats : [];

    const pills = [
      `<button type="button" class="home-mobile-cat-pill is-active" role="tab" data-categoria-id="0" aria-selected="true">Todos</button>`,
      ...categorias.map((cat) => {
        const id = Number(cat.id_categoria);
        const nombre = escapeHtml(cat.nombre);
        return `<button type="button" class="home-mobile-cat-pill" role="tab" data-categoria-id="${id}" aria-selected="false">${nombre}</button>`;
      }),
    ];

    catsEl.innerHTML = pills.join('');
  }

  function setupInfiniteScroll() {
    if (!sentinel) return;

    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(
        (entries) => {
          if (entries[0]?.isIntersecting) {
            fetchProductos();
          }
        },
        { rootMargin: '0px 0px 200px 0px' }
      );
      observer.observe(sentinel);
    } else {
      window.addEventListener('scroll', () => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 200) {
          fetchProductos();
        }
      });
    }
  }

  async function init() {
    updateStickyTop();
    window.addEventListener('resize', updateStickyTop, { passive: true });

    bindNavEvents();
    setupInfiniteScroll();

    try {
      const res = await fetch(fetchModelsUrl('categorias_listar_home.php'), {
        credentials: 'same-origin',
        cache: 'no-store',
      });
      const cats = await res.json();
      renderCategorias(cats);
    } catch (err) {
      console.error('home_mobile_feed categorias:', err);
      catsEl.innerHTML = '<button type="button" class="home-mobile-cat-pill is-active" data-categoria-id="0" aria-selected="true">Todos</button>';
    }

    await fetchProductos();
    updateNavHeight();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
