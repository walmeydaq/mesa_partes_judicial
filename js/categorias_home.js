// js/categorias_home.js – panel vertical con subcategorías (flyout alineado)

function escapeHtml(text) {
  return String(text || '').replace(/</g, '&lt;').replace(/"/g, '&quot;');
}

function resolveItemImage(item) {
  const fallback = '/img/logo.png';

  if (!item.url_imagen || item.url_imagen.trim() === '' || item.url_imagen.includes('no-image')) {
    return { imgUrl: fallback, fallback };
  }

  const imgUrl = item.url_imagen.startsWith('/')
    ? item.url_imagen
    : '/' + item.url_imagen.replace(/^\//, '');

  return { imgUrl, fallback };
}

function buildCategoriaHref(idCat, catSlug, subId = 0, subSlug = '') {
  const slugCat = String(catSlug || '').trim();
  const slugSub = String(subSlug || '').trim();
  if (typeof window.categoriaPublicUrl === 'function') {
    return window.categoriaPublicUrl({
      id: idCat,
      slug: slugCat,
      subId: Number(subId) || 0,
      subSlug: slugSub,
    });
  }
  if (slugCat && slugSub) {
    return `/categoria/${encodeURIComponent(slugCat)}/${encodeURIComponent(slugSub)}`;
  }
  if (slugCat) {
    return `/categoria/${encodeURIComponent(slugCat)}`;
  }
  const params = new URLSearchParams();
  if (idCat) params.set('categoria', String(idCat));
  if (subId) params.set('subcategoria', String(subId));
  const qs = params.toString();
  return `/catalogo.php${qs ? `?${qs}` : ''}`;
}

function buildSubitemsHtml(idCat, catSlug, subs) {
  return subs.map((sub) => {
    const { imgUrl, fallback } = resolveItemImage(sub);
    const nombre = escapeHtml(sub.nombre);
    const subId = Number(sub.id_subcategoria);
    const subSlug = String(sub.slug || '').trim();
    const href = buildCategoriaHref(idCat, catSlug, subId, subSlug);
    return `
    <a
      href="${href}"
      class="hero-category-subitem"
      role="menuitem"
    >
      <img
        class="hero-category-subitem__thumb"
        src="${imgUrl}"
        alt=""
        width="32"
        height="32"
        loading="eager"
        decoding="async"
        data-fallback="${fallback}"
      >
      <span class="hero-category-subitem__name">${nombre}</span>
    </a>`;
  }).join('');
}

function buildCategoryRow(cat) {
  const { imgUrl, fallback } = resolveItemImage(cat);
  const nombre = escapeHtml(cat.nombre);
  const idCat = Number(cat.id_categoria);
  const subs = Array.isArray(cat.subcategorias) ? cat.subcategorias : [];
  const hasSubs = subs.length > 0;

  const mobileSubHtml = hasSubs
    ? `<div class="hero-category-submenu hero-category-submenu--mobile" role="menu">
        ${buildSubitemsHtml(idCat, cat.slug || '', subs)}
      </div>`
    : '';

  const catSlug = String(cat.slug || '').trim();
  const catHref = buildCategoriaHref(idCat, catSlug);
  const catSlugSafe = catSlug.replace(/"/g, '&quot;');

  return `
    <div
      class="hero-category-row${hasSubs ? ' hero-category-row--has-sub' : ''}"
      data-categoria-id="${idCat}"
      data-categoria-slug="${catSlugSafe}"
      ${hasSubs ? `data-subcategorias="${encodeURIComponent(JSON.stringify(subs))}"` : ''}
    >
      <a href="${catHref}" class="hero-category-item" data-categoria-slug="${catSlugSafe}">
        <img
          class="hero-category-item__thumb"
          src="${imgUrl}"
          alt=""
          width="32"
          height="32"
          loading="eager"
          decoding="async"
          data-fallback="${fallback}"
        >
        <span class="hero-category-item__name">${nombre}</span>
        <i class="fa-solid fa-chevron-right hero-category-item__chevron" aria-hidden="true"></i>
      </a>
      ${mobileSubHtml}
    </div>
  `;
}

function bindImgFallback(root) {
  if (!root) return;
  root.querySelectorAll('img[data-fallback]').forEach((img) => {
    img.addEventListener('error', () => {
      if (img.dataset.fallbackApplied === '1') return;
      img.dataset.fallbackApplied = '1';
      img.src = img.getAttribute('data-fallback') || '/img/logo.png';
    });
  });
}

function getRowCategoriaSlug(row) {
  if (!row) return '';
  const fromRow = String(row.dataset.categoriaSlug || '').trim();
  if (fromRow) return fromRow;
  const anchor = row.querySelector('.hero-category-item');
  return anchor ? String(anchor.dataset.categoriaSlug || '').trim() : '';
}

function initCategorySubmenus(container) {
  const panel = container.closest('.hero-categories-panel');
  const body = panel?.querySelector('.hero-categories-panel__body');
  const flyout = document.getElementById('hero-category-flyout');
  if (!panel || !body || !flyout) return;

  const allRows = container.querySelectorAll('.hero-category-row');
  const rowsWithSub = container.querySelectorAll('.hero-category-row--has-sub');
  const mqDesktop = window.matchMedia('(min-width: 992px)');
  let hideTimer = null;

  const clearOpenRows = () => {
    rowsWithSub.forEach((r) => r.classList.remove('is-submenu-open'));
  };

  const hideFlyout = () => {
    flyout.classList.remove('is-visible');
    flyout.hidden = true;
    flyout.setAttribute('aria-hidden', 'true');
    flyout.removeAttribute('data-active-categoria-id');
    clearOpenRows();
  };

  const positionFlyout = (row) => {
    const anchor = row.querySelector('.hero-category-item') || row;
    const anchorRect = anchor.getBoundingClientRect();
    const bodyRect = body.getBoundingClientRect();
    flyout.style.top = `${Math.round(anchorRect.top - bodyRect.top)}px`;
  };

  const showFlyout = (row) => {
    if (!mqDesktop.matches) return;

    let subs = [];
    try {
      const raw = row.getAttribute('data-subcategorias');
      if (raw) subs = JSON.parse(decodeURIComponent(raw));
    } catch (e) {
      return;
    }
    if (!Array.isArray(subs) || subs.length === 0) return;

    const idCat = Number(row.dataset.categoriaId);
    const idCatStr = String(idCat);
    const prevId = flyout.dataset.activeCategoriaId || '';

    clearOpenRows();
    row.classList.add('is-submenu-open');

    const sameCategory =
      prevId === idCatStr && flyout.querySelector('.hero-category-subitem');

    if (prevId && prevId !== idCatStr) {
      flyout.classList.remove('is-visible');
      flyout.dataset.activeCategoriaId = idCatStr;
      flyout.innerHTML = buildSubitemsHtml(idCat, getRowCategoriaSlug(row), subs);
      bindImgFallback(flyout);
      positionFlyout(row);
      flyout.hidden = false;
      flyout.setAttribute('aria-hidden', 'false');
      requestAnimationFrame(() => flyout.classList.add('is-visible'));
      return;
    }

    if (!sameCategory) {
      flyout.dataset.activeCategoriaId = idCatStr;
      flyout.innerHTML = buildSubitemsHtml(idCat, getRowCategoriaSlug(row), subs);
      bindImgFallback(flyout);
    }

    positionFlyout(row);
    flyout.hidden = false;
    flyout.setAttribute('aria-hidden', 'false');
    flyout.classList.add('is-visible');
  };

  const scheduleHide = () => {
    clearTimeout(hideTimer);
    hideTimer = setTimeout(hideFlyout, 120);
  };

  const cancelHide = () => {
    clearTimeout(hideTimer);
  };

  body.addEventListener('mouseleave', (e) => {
    if (e.relatedTarget && body.contains(e.relatedTarget)) return;
    scheduleHide();
  });

  allRows.forEach((row) => {
    row.addEventListener('mouseenter', () => {
      if (!mqDesktop.matches) return;
      cancelHide();
      if (row.classList.contains('hero-category-row--has-sub')) {
        showFlyout(row);
      } else {
        hideFlyout();
      }
    });
  });

  rowsWithSub.forEach((row) => {
    row.addEventListener('click', (e) => {
      if (mqDesktop.matches) return;
      if (e.target.closest('.hero-category-subitem')) return;
      if (!e.target.closest('.hero-category-item')) return;
      e.preventDefault();
      const isOpen = row.classList.contains('is-submenu-open');
      rowsWithSub.forEach((r) => r.classList.remove('is-submenu-open'));
      if (!isOpen) row.classList.add('is-submenu-open');
    });
  });

  const onViewportChange = () => {
    if (!mqDesktop.matches || flyout.hidden) return;
    const openRow = panel.querySelector('.hero-category-row--has-sub.is-submenu-open');
    if (openRow) positionFlyout(openRow);
  };

  window.addEventListener('resize', onViewportChange, { passive: true });
  window.addEventListener('scroll', onViewportChange, { passive: true });

  mqDesktop.addEventListener('change', () => {
    hideFlyout();
  });

  document.addEventListener('click', (e) => {
    if (!mqDesktop.matches && !e.target.closest('.hero-category-row--has-sub')) {
      rowsWithSub.forEach((r) => r.classList.remove('is-submenu-open'));
    }
  });
}

async function loadCategoriasHome() {
  const container = document.getElementById('hero-categories-list');
  if (!container) return;

  try {
    const res = await fetch('/models/categorias_listar_home.php');
    const data = await res.json();

    if (!Array.isArray(data) || data.length === 0) {
      container.innerHTML = '<p class="hero-categories-empty">No hay categorías disponibles.</p>';
      return;
    }

    const categorias = data.slice(0, 20);
    container.innerHTML = categorias.map(buildCategoryRow).join('');
    bindImgFallback(container);
    initCategorySubmenus(container);
  } catch (error) {
    console.error('Error cargando categorías:', error);
    container.innerHTML = '<p class="hero-categories-empty">No se pudieron cargar las categorías.</p>';
  }
}

document.addEventListener('DOMContentLoaded', loadCategoriasHome);
