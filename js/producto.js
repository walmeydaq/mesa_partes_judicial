// producto.js – Página de detalle de producto completa

/**
 * Una fila de producto para la ficha (mismos campos que el listado público, filtros equivalentes).
 */
async function fetchProductoFicha(productId) {
  try {
    const res = await fetch(
      `/models/producto_ficha.php?id_producto=${encodeURIComponent(productId)}`
    );
    if (!res.ok) return null;
    const json = await res.json();
    if (!json || !json.ok || !json.producto) return null;
    return json.producto;
  } catch (e) {
    console.warn('producto_ficha', e);
    return null;
  }
}

/**
 * Características configurables del producto (solo lectura pública).
 */
async function fetchCaracteristicasPublicas(productId) {
  try {
    const res = await fetch(
      `/models/producto_caracteristicas.php?id_producto=${encodeURIComponent(productId)}`
    );
    const json = await res.json();
    if (!json.ok || !Array.isArray(json.caracteristicas)) return [];
    return json.caracteristicas;
  } catch (e) {
    console.warn('caracteristicas', e);
    return [];
  }
}

/**
 * URLs adicionales de galería (excluye la principal, almacenada en producto.url_imagen).
 */
async function fetchProductoImagenesExtra(productId) {
  try {
    const res = await fetch(
      `/models/producto_imagenes.php?id_producto=${encodeURIComponent(productId)}`
    );
    const json = await res.json();
    if (!json.ok || !Array.isArray(json.imagenes)) return [];
    return json.imagenes.map((x) => x.url_imagen).filter(Boolean);
  } catch (e) {
    console.warn('producto_imagenes', e);
    return [];
  }
}

function urlToSmallThumb(u) {
  if (!u) return '';
  if (u.includes('no-image') || u.includes('imagen-no-disponible')) return u;
  return u.replace(/(\.[\w\d]+)$/i, '_small$1');
}

/**
 * @param {HTMLElement} root
 * @param {string[]} galleryUrls
 * @param {string} altText
 */
function initProductGallery(root, galleryUrls, altText) {
  const mainImg = root.querySelector('#product-gallery-main-img');
  const track = root.querySelector('#product-gallery-thumbs');
  const btnL = root.querySelector('#product-gallery-arrow-left');
  const btnR = root.querySelector('#product-gallery-arrow-right');
  const btnUp = root.querySelector('#product-gallery-thumb-up');
  const btnDown = root.querySelector('#product-gallery-thumb-down');
  const thumbViewport = root.querySelector('.product-gallery-thumbs-viewport');
  if (!mainImg || !track || !galleryUrls.length) return;

  let idx = 0;
  const n = galleryUrls.length;

  function renderThumbs() {
    track.innerHTML = galleryUrls
      .map(
        (u, i) => `
      <button type="button" class="product-gallery-thumb${i === 0 ? ' is-active' : ''}" data-idx="${i}" aria-label="Ver imagen ${i + 1}">
        <img src="${urlToSmallThumb(u)}" alt="" loading="lazy" data-fallback="${u.replace(/"/g, '&quot;')}">
      </button>`
      )
      .join('');

    track.querySelectorAll('.product-gallery-thumb').forEach((btn) => {
      btn.addEventListener('click', () => {
        idx = parseInt(btn.getAttribute('data-idx') || '0', 10);
        sync();
      });
    });
    track.querySelectorAll('img[data-fallback]').forEach((img) => {
      img.addEventListener('error', () => {
        const fb = img.getAttribute('data-fallback');
        if (fb) img.src = fb;
      });
    });
  }

  function sync() {
    mainImg.src = galleryUrls[idx];
    mainImg.alt = altText;
    track.querySelectorAll('.product-gallery-thumb').forEach((b, i) => {
      b.classList.toggle('is-active', i === idx);
    });
    if (btnL) btnL.disabled = n <= 1;
    if (btnR) btnR.disabled = n <= 1;
    const active = track.querySelector(`.product-gallery-thumb[data-idx="${idx}"]`);
    if (active && typeof active.scrollIntoView === 'function') {
      const isMobileThumbs = window.matchMedia('(max-width: 768px)').matches;
      active.scrollIntoView({
        block: 'nearest',
        inline: isMobileThumbs ? 'center' : 'nearest',
        behavior: 'smooth',
      });
    }
  }

  function prev() {
    idx = (idx - 1 + n) % n;
    sync();
  }
  function next() {
    idx = (idx + 1) % n;
    sync();
  }

  if (n <= 1) {
    const col = root.querySelector('.product-gallery-thumbs-col');
    if (col) col.classList.add('is-hidden');
  } else {
    renderThumbs();
  }
  sync();

  if (btnL) btnL.addEventListener('click', prev);
  if (btnR) btnR.addEventListener('click', next);

  if (btnUp && thumbViewport) {
    btnUp.addEventListener('click', () => {
      thumbViewport.scrollBy({ top: -100, behavior: 'smooth' });
    });
  }
  if (btnDown && thumbViewport) {
    btnDown.addEventListener('click', () => {
      thumbViewport.scrollBy({ top: 100, behavior: 'smooth' });
    });
  }
}

/** __productoCaracteristicasDef se define en js/caracteristicas_ui.js (init ficha). */

/**
 * Normaliza los datos del backend para su uso en la interfaz.
 */
function normalizarProducto(row) {
  const precioOriginal = Number(row.precio ?? 0);
  const descVal = Number(row.descuento_valor ?? 0);
  const descTipo = row.descuento_tipo ?? 'ninguno';
  
  let precioFinal = precioOriginal;

  // Cálculo del precio con descuento
  if (descTipo === 'soles') {
    precioFinal = precioOriginal - descVal;
  } else if (descTipo === 'porcentaje') {
    precioFinal = precioOriginal - (precioOriginal * (descVal / 100));
  }

  return {
    id: Number(row.id_producto ?? row.id),
    slug: String(row.slug ?? '').trim(),
    name: row.nombre ?? '',
    oldPrice: precioOriginal, // Precio base
    price: precioFinal,       // Precio para el carrito
    hasDiscount: descTipo !== 'ninguno' && descVal > 0,
    discountLabel: descTipo === 'porcentaje' ? `-${descVal}%` : `-S/${descVal}`,
    img: row.url_imagen ?? '',
    categoria: row.categoria ?? '',
    categoriaSlug: row.categoria_slug ?? '',
    idCategoria: Number(row.id_categoria ?? 0),
    subcategoria: row.subcategoria ?? '',
    subcategoriaSlug: row.subcategoria_slug ?? '',
    idSubcategoria: Number(row.id_subcategoria ?? 0),
    descripcion: row.descripcion ?? '',
    codigo: row.id_interno ?? '',
    stock: Number(row.stock ?? 0),
    visitas: Number(row.visitas ?? 0),
    solo_envio_programado: !!row.solo_envio_programado,
    _raw: row
  };
}

function buildProductBreadcrumbHtml(prod, escapeHtml) {
  const sep = '<span class="product-breadcrumb-sep" aria-hidden="true">&rsaquo;</span>';
  const parts = [
    '<a href="/index.php" class="product-breadcrumb-link">INICIO</a>',
  ];

  if (prod.categoria && prod.idCategoria > 0) {
    const categoriaUrl = typeof window.categoriaPublicUrl === 'function'
      ? window.categoriaPublicUrl({ id: prod.idCategoria, slug: prod.categoriaSlug || '' })
      : `/catalogo.php?categoria=${encodeURIComponent(prod.idCategoria)}`;
    parts.push(sep);
    parts.push(`<a href="${categoriaUrl}" class="product-breadcrumb-link">${escapeHtml(prod.categoria)}</a>`);
  }

  if (prod.subcategoria && prod.idSubcategoria > 0) {
    const subcategoriaUrl = typeof window.categoriaPublicUrl === 'function'
      ? window.categoriaPublicUrl({
          id: prod.idCategoria,
          slug: prod.categoriaSlug || '',
          subId: prod.idSubcategoria,
          subSlug: prod.subcategoriaSlug || '',
        })
      : `/catalogo.php?categoria=${encodeURIComponent(prod.idCategoria)}&subcategoria=${encodeURIComponent(prod.idSubcategoria)}`;
    parts.push(sep);
    parts.push(`<a href="${subcategoriaUrl}" class="product-breadcrumb-link">${escapeHtml(prod.subcategoria)}</a>`);
  }

  const currentLabel = prod.slug || prod.name;
  parts.push(sep);
  parts.push(`<span class="product-breadcrumb-current" aria-current="page">${escapeHtml(currentLabel)}</span>`);

  return parts.join('');
}

/**
 * Inicializa el efecto de zoom en la imagen principal.
 */
function initProductImageZoom() {
  const wrapper = document.querySelector('.product-detail-img-wrapper');
  if (!wrapper) return;

  const img = wrapper.querySelector('img');
  if (!img) return;

  const SCALE = 1.8;

  wrapper.addEventListener('mouseenter', () => {
    img.style.transition = 'transform 0.2s ease-out';
    img.style.transform = `scale(${SCALE})`;
  });

  wrapper.addEventListener('mousemove', (e) => {
    const rect = wrapper.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    img.style.transformOrigin = `${x}% ${y}%`;
  });

  wrapper.addEventListener('mouseleave', () => {
    img.style.transition = 'transform 0.2s ease-out';
    img.style.transform = 'scale(1)';
    img.style.transformOrigin = '50% 50%';
  });
}

async function initProductFavorite(productId) {
  const btn = document.getElementById('product-fav-btn');
  const icon = document.getElementById('product-fav-icon');
  if (!btn || !icon) return;
  try {
    const res = await fetch('/models/favoritos_estado.php?id_producto=' + encodeURIComponent(productId));
    const j = await res.json();
    const on = j.favorito === true;
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    icon.className = on ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
  } catch (e) {
    console.warn('favoritos_estado', e);
  }
  btn.addEventListener('click', async () => {
    try {
      const fd = new FormData();
      fd.append('id_producto', String(productId));
      fd.append('csrf_token', productoCsrfToken());
      const res = await fetch('/models/favoritos_toggle.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await res.json();
      if (!j.ok) {
        if (j.msg) alert(j.msg);
        return;
      }
      const on = j.favorito === true;
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      icon.className = on ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    } catch (e) {
      console.warn('favoritos_toggle', e);
    }
  });
}

function productoCsrfToken() {
  if (typeof window.CSRF_TOKEN !== 'undefined' && window.CSRF_TOKEN) return window.CSRF_TOKEN;
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : '';
}

function renderProductStarsDisplay(score, max = 5) {
  const s = Math.max(0, Math.min(max, Number(score) || 0));
  const full = Math.round(s);
  let html = '';
  for (let i = 1; i <= max; i += 1) {
    html += `<span class="product-star-icon${i <= full ? ' is-active' : ''}"><i class="fas fa-star" aria-hidden="true"></i></span>`;
  }
  return html;
}

function setProductUserStars(score) {
  const group = document.getElementById('product-rating-user-stars');
  if (!group) return;
  const val = Math.max(0, Math.min(5, parseInt(String(score), 10) || 0));
  group.querySelectorAll('.product-star-btn').forEach((btn) => {
    const n = parseInt(btn.getAttribute('data-star') || '0', 10);
    btn.classList.toggle('is-active', n <= val && val > 0);
  });
}

function updateProductRatingSummary(promedio, total) {
  const avgEl = document.getElementById('product-rating-avg');
  const countEl = document.getElementById('product-rating-count');
  if (avgEl) {
    avgEl.innerHTML = renderProductStarsDisplay(promedio);
    avgEl.setAttribute('aria-label', total > 0
      ? `Promedio ${promedio} de 5 estrellas`
      : 'Sin calificaciones');
  }
  if (countEl) {
    countEl.textContent = total > 0
      ? `${promedio.toFixed(1)} · ${total} calificación${total === 1 ? '' : 'es'}`
      : 'Sin calificaciones aún';
  }
}

async function initProductRating(productId) {
  const block = document.getElementById('product-rating-block');
  if (!block) return;

  try {
    const res = await fetch('/models/producto_valoracion_estado.php?id_producto=' + encodeURIComponent(productId));
    const j = await res.json();
    if (!j.ok) return;

    updateProductRatingSummary(Number(j.promedio) || 0, Number(j.total) || 0);

    if (!userIsLoggedIn) return;

    setProductUserStars(j.mi_puntuacion || 0);

    const group = document.getElementById('product-rating-user-stars');
    if (!group || group.dataset.bound === '1') return;
    group.dataset.bound = '1';

    group.querySelectorAll('.product-star-btn').forEach((btn) => {
      btn.addEventListener('mouseenter', () => {
        const hover = parseInt(btn.getAttribute('data-star') || '0', 10);
        group.querySelectorAll('.product-star-btn').forEach((b) => {
          const n = parseInt(b.getAttribute('data-star') || '0', 10);
          b.classList.toggle('is-hover', n <= hover);
        });
      });
      btn.addEventListener('click', async () => {
        const star = parseInt(btn.getAttribute('data-star') || '0', 10);
        if (!star) return;
        group.querySelectorAll('.product-star-btn').forEach((b) => b.disabled = true);
        try {
          const fd = new FormData();
          fd.append('id_producto', String(productId));
          fd.append('puntuacion', String(star));
          fd.append('csrf_token', productoCsrfToken());
          const saveRes = await fetch('/models/producto_valoracion_guardar.php', { method: 'POST', body: fd });
          const saveJson = await saveRes.json();
          if (!saveJson.ok) {
            alert(saveJson.msg || 'No se pudo guardar la calificación');
            return;
          }
          setProductUserStars(saveJson.mi_puntuacion || star);
          updateProductRatingSummary(Number(saveJson.promedio) || 0, Number(saveJson.total) || 0);
          const msgEl = document.getElementById('product-rating-user-msg');
          if (msgEl) {
            msgEl.textContent = '¡Gracias por tu calificación!';
            setTimeout(() => { msgEl.textContent = ''; }, 2500);
          }
        } catch (e) {
          console.warn('producto_valoracion_guardar', e);
        } finally {
          group.querySelectorAll('.product-star-btn').forEach((b) => {
            b.disabled = false;
            b.classList.remove('is-hover');
          });
        }
      });
    });

    group.addEventListener('mouseleave', () => {
      group.querySelectorAll('.product-star-btn').forEach((b) => b.classList.remove('is-hover'));
    });
  } catch (e) {
    console.warn('producto_valoracion_estado', e);
  }
}

function productCommentDraftKey(productId) {
  return 'product_comment_draft_' + productId;
}

function productCommentRedirUrl(productId) {
  const main = document.querySelector('main.main--producto-ficha');
  const slug = main ? (main.dataset.productSlug || '') : '';
  if (slug) return '/producto/' + encodeURIComponent(slug);
  if (typeof window.productoPublicUrl === 'function') {
    return window.productoPublicUrl({ id: productId, slug });
  }
  return '/producto.php?id=' + encodeURIComponent(String(productId));
}

function initProductComment(productId) {
  const textarea = document.getElementById('product-comment-text');
  const btn = document.getElementById('btn-product-comment-send');
  const feedback = document.getElementById('product-comment-feedback');
  if (!textarea || !btn || btn.dataset.bound === '1') return;
  btn.dataset.bound = '1';

  try {
    const draft = sessionStorage.getItem(productCommentDraftKey(productId));
    if (draft) textarea.value = draft;
  } catch (e) { /* ignore */ }

  textarea.addEventListener('input', () => {
    try {
      sessionStorage.setItem(productCommentDraftKey(productId), textarea.value);
    } catch (e) { /* ignore */ }
  });

  btn.addEventListener('click', async () => {
    const text = textarea.value.trim();
    if (!text) {
      alert('Escribe un comentario antes de enviar.');
      textarea.focus();
      return;
    }

    if (!userIsLoggedIn) {
      try {
        sessionStorage.setItem(productCommentDraftKey(productId), text);
      } catch (e) { /* ignore */ }
      window.location.href = '/login.php?redir=' + encodeURIComponent(productCommentRedirUrl(productId));
      return;
    }

    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
    if (feedback) {
      feedback.textContent = '';
      feedback.className = 'product-comment-feedback';
    }

    try {
      const fd = new FormData();
      fd.append('csrf_token', productoCsrfToken());
      fd.append('id_producto', String(productId));
      fd.append('comentario', text);

      const res = await fetch('/models/producto_comentario_guardar.php', { method: 'POST', body: fd });
      const json = await res.json();

      if (json.ok) {
        textarea.value = '';
        try {
          sessionStorage.removeItem(productCommentDraftKey(productId));
        } catch (e) { /* ignore */ }
        if (feedback) {
          feedback.textContent = json.mensaje || 'Comentario enviado correctamente.';
          feedback.className = 'product-comment-feedback product-comment-feedback--ok';
        }
      } else if (feedback) {
        feedback.textContent = json.mensaje || 'No se pudo enviar el comentario.';
        feedback.className = 'product-comment-feedback product-comment-feedback--error';
      } else {
        alert(json.mensaje || 'No se pudo enviar el comentario.');
      }
    } catch (e) {
      console.warn('producto_comentario_guardar', e);
      if (feedback) {
        feedback.textContent = 'Error de conexión.';
        feedback.className = 'product-comment-feedback product-comment-feedback--error';
      } else {
        alert('Error de conexión al enviar el comentario.');
      }
    } finally {
      btn.disabled = false;
      btn.innerHTML = original;
    }
  });
}

function initShareButtons(prod) {
  const buttons = document.querySelectorAll('.btn-share-outline');
  if (!buttons.length) return;

  const url = encodeURIComponent(window.location.href);
  const text = encodeURIComponent(`${prod.name} - S/ ${prod.price.toFixed(2)}`);
  const img = encodeURIComponent(prod.img);

  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      const net = btn.dataset.network;
      let shareUrl = '';

      switch (net) {
        case 'whatsapp': shareUrl = `https://wa.me/?text=${text}%20${url}`; break;
        case 'facebook': shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`; break;
        case 'x': shareUrl = `https://twitter.com/intent/tweet?text=${text}&url=${url}`; break;
        case 'linkedin': shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`; break;
        case 'pinterest': shareUrl = `https://pinterest.com/pin/create/button/?url=${url}&media=${img}&description=${text}`; break;
        case 'email': shareUrl = `mailto:?subject=${text}&body=Te comparto este producto: ${url}`; break;
      }

      if (shareUrl) {
        if (net === 'email') {
          window.location.href = shareUrl;
        } else {
          window.open(shareUrl, '_blank', 'noopener,noreferrer');
        }
      }
    });
  });
}

/**
 * Registra la visita al producto y actualiza el contador en pantalla.
 * Evita peticiones repetidas al mismo producto dentro de 5 minutos (sessionStorage).
 */
const VISITA_PRODUCTO_INTERVALO_MS = 5 * 60 * 1000;

function visitaProductoStorageKey(idProducto) {
  return `producto_visita_${idProducto}`;
}

function visitaProductoRegistradaReciente(idProducto) {
  try {
    const raw = sessionStorage.getItem(visitaProductoStorageKey(idProducto));
    if (!raw) return false;
    const ts = Number(raw);
    return Number.isFinite(ts) && Date.now() - ts < VISITA_PRODUCTO_INTERVALO_MS;
  } catch (e) {
    return false;
  }
}

function visitaProductoMarcarRegistrada(idProducto) {
  try {
    sessionStorage.setItem(visitaProductoStorageKey(idProducto), String(Date.now()));
  } catch (e) {
    /* ignore */
  }
}

async function registrarVisitaProducto(idProducto) {
  const id = Number(idProducto);
  if (!id) return;
  if (visitaProductoRegistradaReciente(id)) return;

  try {
    const fd = new FormData();
    fd.append('id_producto', String(id));
    fd.append('csrf_token', productoCsrfToken());
    const res = await fetch('/models/producto_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    });
    const json = await res.json();
    if (!json.ok || typeof json.visitas === 'undefined') return;
    visitaProductoMarcarRegistrada(id);
    const el = document.getElementById('product-detail-views');
    if (el) {
      const n = Number(json.visitas) || 0;
      el.innerHTML = `<i class="fas fa-eye" aria-hidden="true"></i> ${n} visita${n === 1 ? '' : 's'}`;
    }
  } catch (e) {
    console.warn('registrarVisitaProducto', e);
  }
}

/**
 * Carga y renderiza el detalle del producto al iniciar la página.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const container = document.getElementById('product-detail');
  if (!container) return;

  // CAPTURA EL NÚMERO CENTRAL DESDE EL ATRIBUTO DATA DEL MAIN DEFINIDO EN producto.php
  const mainElement = document.querySelector('main');
  const wsNumCentral = mainElement ? (mainElement.dataset.wsnum || "") : ""; 

  const params = new URLSearchParams(window.location.search);
  const idParam = (mainElement && mainElement.dataset.productId) || params.get('id');

  if (!idParam) {
    container.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('No se especificó ningún producto.', 'fa-solid fa-box-open')
      : '<p class="empty">No se especificó ningún producto.</p>';
    return;
  }

  try {
    const [raw, caracteristicas, extrasUrls] = await Promise.all([
      fetchProductoFicha(idParam),
      fetchCaracteristicasPublicas(String(idParam)),
      fetchProductoImagenesExtra(String(idParam)),
    ]);

    if (!raw) {
      container.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('Producto no encontrado.', 'fa-solid fa-box-open')
        : '<p class="empty">Producto no encontrado.</p>';
      return;
    }

    const prod = normalizarProducto(raw);
    window.loadedProducts = [prod];
    const gallerySeen = new Set();
    const galleryUrls = [];
    for (const u of [prod.img, ...extrasUrls]) {
      if (!u || gallerySeen.has(u)) continue;
      gallerySeen.add(u);
      galleryUrls.push(u);
    }

    const escapeHtml = (str) => String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

    const breadcrumbHtml = buildProductBreadcrumbHtml(prod, escapeHtml);

    const caracteristicasHtml = window.CaracteristicasUI.armarHtmlCaracteristicas(
      caracteristicas,
      prod.id,
      escapeHtml
    );
    const hasCaracteristicas = caracteristicas.length > 0;
    const hasDescripcion = !!(prod.descripcion && prod.descripcion.trim() !== '');

    const caracteristicasBlock = hasCaracteristicas
      ? `<div class="product-ficha-section product-ficha-section--caracteristicas">
          ${caracteristicasHtml}
        </div>`
      : '';

    const descripcionBlock = hasDescripcion
      ? `<div class="product-ficha-section product-ficha-section--descripcion product-detail-description-block">
          <h4>Descripción</h4>
          <p>${escapeHtml(prod.descripcion)}</p>
        </div>`
      : '';

    container.innerHTML = `
      <div class="product-detail-block">
        <nav class="product-breadcrumb" aria-label="Ruta de navegación">
          ${breadcrumbHtml}
        </nav>

        <div class="product-ficha-grid">
        <div class="product-ficha-col product-ficha-col--gallery">
          <div class="product-gallery">
            <div class="product-gallery-thumbs-col">
              <button type="button" id="product-gallery-thumb-up" class="product-gallery-tnav" aria-label="Miniaturas anteriores">&#9650;</button>
              <div class="product-gallery-thumbs-viewport">
                <div class="product-gallery-thumbs-track" id="product-gallery-thumbs"></div>
              </div>
              <button type="button" id="product-gallery-thumb-down" class="product-gallery-tnav" aria-label="Miniaturas siguientes">&#9660;</button>
            </div>
            <div class="product-gallery-main-col">
              <button type="button" id="product-gallery-arrow-left" class="product-gallery-hnav" aria-label="Imagen anterior">&#8249;</button>
              <div class="product-detail-img-wrapper product-gallery-main-view">
                <img id="product-gallery-main-img" src="${galleryUrls[0] || prod.img}" alt="${escapeHtml(prod.name)}">
              </div>
              <button type="button" id="product-gallery-arrow-right" class="product-gallery-hnav" aria-label="Imagen siguiente">&#8250;</button>
            </div>
          </div>
        </div>

        <div class="product-ficha-col product-ficha-col--info">
          <div class="product-ficha-panel product-ficha-panel--detail">
          <div class="product-detail-header product-detail-header-row">
            <div class="product-detail-title-block">
              <h3 class="product-ficha-title">${escapeHtml(prod.name)}</h3>
              ${prod.solo_envio_programado ? '<div class="catalogo-card-ribbon product-ficha-ribbon">Solo con envío programado</div>' : ''}
              ${prod.categoria ? `<span class="product-detail-chip">CATEGORÍA: ${escapeHtml(prod.categoria)}</span>` : ''}
              ${prod.codigo ? `<span class="product-detail-chip">CÓDIGO: ${escapeHtml(prod.codigo)}</span>` : ''}
            </div>
            ${userIsLoggedIn ? `
            <button type="button" class="btn-product-fav" id="product-fav-btn" data-product-id="${prod.id}" aria-pressed="false" title="Favoritos" aria-label="Favoritos">
              <i class="fa-regular fa-heart" id="product-fav-icon"></i>
            </button>` : ''}
          </div>

          ${caracteristicasBlock}

          ${descripcionBlock}
          </div>

          <div class="product-ficha-panel product-ficha-panel--extra">
          <div class="product-ficha-section product-ficha-section--rating product-rating-block" id="product-rating-block">
            <h4 class="product-rating-block__title">¡Califica este producto!</h4>
            <div class="product-rating-summary">
              <div class="product-rating-stars product-rating-stars--display" id="product-rating-avg" role="img" aria-label="Calificación del producto"></div>
              <span class="product-rating-count" id="product-rating-count">Cargando calificaciones…</span>
            </div>
            ${userIsLoggedIn ? `
            <div class="product-rating-user">
              <span class="product-rating-user-label">Tu calificación:</span>
              <div class="product-rating-stars product-rating-stars--interactive" id="product-rating-user-stars" role="radiogroup" aria-label="Califica este producto">
                <button type="button" class="product-star-btn" data-star="1" aria-label="1 estrella"><i class="fas fa-star" aria-hidden="true"></i></button>
                <button type="button" class="product-star-btn" data-star="2" aria-label="2 estrellas"><i class="fas fa-star" aria-hidden="true"></i></button>
                <button type="button" class="product-star-btn" data-star="3" aria-label="3 estrellas"><i class="fas fa-star" aria-hidden="true"></i></button>
                <button type="button" class="product-star-btn" data-star="4" aria-label="4 estrellas"><i class="fas fa-star" aria-hidden="true"></i></button>
                <button type="button" class="product-star-btn" data-star="5" aria-label="5 estrellas"><i class="fas fa-star" aria-hidden="true"></i></button>
              </div>
              <span class="product-rating-user-msg" id="product-rating-user-msg" aria-live="polite"></span>
            </div>` : ''}
          </div>

          <div class="product-ficha-section product-ficha-section--comment product-comment-block" id="product-comment-block">
            <label class="product-comment-label" for="product-comment-text">Envíanos un comentario sobre este producto</label>
            <textarea id="product-comment-text" class="product-comment-textarea" maxlength="500" rows="3" placeholder="Escribe tu comentario..."></textarea>
            <div class="product-comment-actions">
              <button type="button" class="btn btn-product-comment-send" id="btn-product-comment-send">Enviar comentario</button>
              <span class="product-comment-feedback" id="product-comment-feedback" aria-live="polite"></span>
            </div>
          </div>

          <div class="product-share-modern product-share-modern--ficha">
            <div class="share-container">
                <span class="share-label">Compartir producto</span>
                <div class="share-buttons-row">
                    <button type="button" class="btn-share-outline" data-network="facebook" title="Facebook"><i class="fa-brands fa-facebook-f"></i></button>
                    <button type="button" class="btn-share-outline" data-network="x" title="X"><i class="fa-brands fa-x-twitter"></i></button>
                    <button type="button" class="btn-share-outline" data-network="email" title="Correo"><i class="fa-solid fa-envelope"></i></button>
                    <button type="button" class="btn-share-outline" data-network="pinterest" title="Pinterest"><i class="fa-brands fa-pinterest-p"></i></button>
                    <button type="button" class="btn-share-outline" data-network="linkedin" title="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></button>
                </div>
            </div>
          </div>
          </div>
        </div>

        <div class="product-ficha-col product-ficha-col--cta">
          <div class="product-detail-price-stock product-detail-price-stock--cta">
            ${prod.hasDiscount ? `
              <div class="price-discount-wrapper">
                <div class="price-discount-line-main">
                  <span class="product-detail-price product-detail-price--destacado">S/ ${prod.price.toFixed(2)}</span>
                  <span class="product-detail-price-old">S/ ${prod.oldPrice.toFixed(2)}</span>
                </div>
                <span class="product-detail-ahorras">Ahorras: S/ ${(prod.oldPrice - prod.price).toFixed(2)}</span>
              </div>
            ` : `
              <span class="product-detail-price product-detail-price--destacado">S/ ${prod.price.toFixed(2)}</span>
            `}
            <span class="product-price-online-note">Precio al comprar online</span>
            <span class="product-detail-stock">Stock: ${prod.stock}</span>
            <span class="product-detail-views" id="product-detail-views"><i class="fas fa-eye" aria-hidden="true"></i> ${prod.visitas} visita${prod.visitas === 1 ? '' : 's'}</span>

            <div class="product-detail-actions product-detail-actions--cta product-detail-actions--en-bloque-precio">
              <div class="pedido">
                  <input type="number" min="1" value="1" id="qty-${prod.id}" class="qty-input">
                  <button type="button" class="btn btn-add-cart-ficha" id="btn-add-cart-product-detail">Agregar al carrito</button>
              </div>
              ${userIsLoggedIn ? `
              <div class="whatsapp-consult-container">
                  <a href="https://api.whatsapp.com/send?phone=${wsNumCentral}&text=Hola,%20deseo%20consultar%20por%20este%20producto%20${encodeURIComponent(prod.name)}" 
                    class="btn-whatsapp-consult" target="_blank" rel="noopener noreferrer">
                      <i class="fa-brands fa-whatsapp"></i> Consultar en WhatsApp
                  </a>
              </div>
              ` : ''}
            </div>
          </div>
        </div>
      </div>
      </div>
    `;

    initProductGallery(container, galleryUrls, prod.name);

    window.CaracteristicasUI.initProductDetailCaracteristicas(
      container.querySelector('#product-detail-caracteristicas'),
      caracteristicas
    );

    const charWrap = container.querySelector('#product-detail-caracteristicas');
    const basePrice = prod.price;
    const priceEl = container.querySelector('.product-detail-price--destacado');
    const updatePriceConExtras = () => {
      const extras =
        typeof window.calcularExtrasCaracteristicas === 'function'
          ? window.calcularExtrasCaracteristicas(charWrap)
          : 0;
      if (priceEl) {
        priceEl.textContent = `S/ ${(basePrice + extras).toFixed(2)}`;
      }
    };
    if (charWrap) {
      charWrap.addEventListener('producto-caracteristicas-change', updatePriceConExtras);
    }

    const btnCart = container.querySelector('#btn-add-cart-product-detail');
    if (btnCart) {
      btnCart.addEventListener('click', () => {
        if (
          typeof window.validateProductoCaracteristicasObligatorias === 'function' &&
          !window.validateProductoCaracteristicasObligatorias()
        ) {
          return;
        }
        addToCart(prod.id);
      });
    }

    initProductImageZoom();
    initShareButtons(prod);
    initProductRating(prod.id);
    initProductComment(prod.id);
    if (userIsLoggedIn) initProductFavorite(prod.id);

    registrarVisitaProducto(prod.id);

    document.dispatchEvent(
      new CustomEvent('producto:layout-ready', { detail: { id_producto: prod.id } })
    );
  } catch (err) {
    console.error(err);
    container.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Error al cargar el producto.', 'fa-solid fa-triangle-exclamation')
      : '<p class="empty">Error al cargar el producto.</p>';
  }
});