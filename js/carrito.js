// =====================
// Helpers de carrito (LocalStorage)
// =====================
function getCart() {
  try { return JSON.parse(localStorage.getItem("cart") || "[]"); } 
  catch (e) { return []; }
}
function saveCart(cart) { localStorage.setItem("cart", JSON.stringify(cart)); }

function getSorteoTokenForPedido() {
  const hidden = document.getElementById("sorteo-vinculo-token");
  if (hidden && hidden.value) return String(hidden.value).trim();
  try { return String(sessionStorage.getItem("sorteo_token") || "").trim(); } catch (e) { return ""; }
}

/** Ruta absoluta desde la raíz del sitio (evita errores en URLs amigables /producto/...). */
function siteUrl(path) {
  const clean = String(path || '').replace(/^\//, '');
  return '/' + clean;
}

function absoluteAssetUrl(url) {
  const u = String(url || '').trim();
  if (!u || u.includes('no-image')) return siteUrl('img/no-image.png');
  if (/^https?:\/\//i.test(u) || u.startsWith('/')) return u;
  return '/' + u.replace(/^\//, '');
}

function escapeHtmlText(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

/** Pie de tarjeta: cantidad + botón Agregar (mismo markup que catálogo). */
function buildCardCartFoot(productId) {
  const id = Number(productId);
  return `
    <div class="catalogo-card-foot">
      <div class="catalogo-card-qty">
        <input type="number" min="1" value="1" id="qty-${id}" class="js-card-qty" inputmode="numeric">
      </div>
      <button type="button" class="catalogo-add-cart-btn" data-product-id="${id}" aria-label="Agregar al carrito">
        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
        <span class="catalogo-add-cart-label">Agregar</span>
      </button>
    </div>
  `;
}
window.buildCardCartFoot = buildCardCartFoot;

/** Fila precio (nuevo + tachado) a la izquierda y stock a la derecha. */
function buildCardPriceMetaHtml(p, opts = {}) {
  const metaClass = opts.metaClass || 'catalogo-card-meta';
  const stockClass = opts.stockClass || 'catalogo-card-stock';
  const priceClass = opts.priceClass || 'catalogo-card-price';
  const stock = Number(p.stock ?? 0);
  const price = Number(p.price ?? 0);
  const oldPrice = Number(p.oldPrice ?? p.precio ?? price);

  let priceHtml;
  if (p.hasDiscount) {
    priceHtml = `
      <span class="${priceClass} ${priceClass}--discount">S/ ${price.toFixed(2)}</span>
      <span class="price-old">S/ ${oldPrice.toFixed(2)}</span>
    `;
  } else {
    priceHtml = `<span class="${priceClass}">S/ ${price.toFixed(2)}</span>`;
  }

  return `
    <div class="${metaClass}">
      <div class="price-container">
        ${priceHtml}
      </div>
      <span class="${stockClass}">Stock: ${stock}</span>
    </div>
  `;
}
window.buildCardPriceMetaHtml = buildCardPriceMetaHtml;

/** Tarjeta portada: misma estructura visual que catálogo (imagen + body + pie). */
function buildHomeProductCardHtml(p) {
  const name = escapeHtmlText(p.name);
  const categoria = escapeHtmlText(p.categoria);
  const img = escapeHtmlText(p.img);

  const discountBadge = p.hasDiscount ? `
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
    ">${escapeHtmlText(p.discountLabel)}</div>` : '';

  return `
    <div class="producto js-product-card" data-product-id="${p.id}" data-product-slug="${escapeHtmlText(p.slug || '')}">
      <div class="catalogo-card-img">
        ${discountBadge}
        ${window.Favoritos ? window.Favoritos.buildHeartButton(p.id) : ''}
        <img src="${img}" alt="${name}" loading="lazy">
      </div>
      <div class="catalogo-card-body">
        <div class="catalogo-card-name">${name}</div>
        ${p.categoria ? `<div class="catalogo-card-category">${categoria}</div>` : ''}
        ${buildCardPriceMetaHtml(p)}
        ${buildCardCartFoot(p.id)}
      </div>
    </div>
  `;
}
window.buildHomeProductCardHtml = buildHomeProductCardHtml;

function clearCart() { 
  saveCart([]); 
  if(typeof render === "function") render(); 
  updateCartBadge(); 
}

function computeCartTotalSoles() {
  const cart = getCart();
  return cart.reduce((sum, item) => sum + Number(item.price || 0), 0);
}

function updateCartHeaderTotal() {
  const el = document.getElementById("cart-header-total");
  if (!el) return;
  const total = computeCartTotalSoles();
  el.textContent =
    "S/ " +
    total.toLocaleString("es-PE", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
}

function updateCartBadge() {
  const badge = document.getElementById("cart-count-badge");
  if (badge) {
    const cart = getCart();
    const count = cart.length;
    badge.textContent = count > 99 ? "99+" : String(count);
    if (count > 0) {
      badge.classList.remove("cart-badge--hidden");
      badge.setAttribute("aria-hidden", "false");
    } else {
      badge.classList.add("cart-badge--hidden");
      badge.setAttribute("aria-hidden", "true");
    }
  }
  updateCartHeaderTotal();
}

// =====================
// ESTABLECIMIENTOS (Cache)
// =====================
let ESTABLECIMIENTOS_CACHE = [];
async function loadPublicEstablecimientos() {
  if (ESTABLECIMIENTOS_CACHE.length) return ESTABLECIMIENTOS_CACHE;
  try {
    const res = await fetch("models/establecimientos_publicos_listar.php");
    const text = await res.text();
    let data; try { data = JSON.parse(text); } catch (e) { data = []; }
    ESTABLECIMIENTOS_CACHE = Array.isArray(data) ? data : [];
  } catch (e) { ESTABLECIMIENTOS_CACHE = []; }
  return ESTABLECIMIENTOS_CACHE;
}
function findEstablecimientoById(id) {
  return ESTABLECIMIENTOS_CACHE.find(e => String(e.id_establecimiento) === String(id));
}

// =====================
// MODAL DE CARRITO (Nuevo bloque)
// =====================
function openCartModal(productName, productImg) {
    const modal = document.getElementById('cart-modal');
    const msg = document.getElementById('cart-modal-text');
    const imgEl = document.getElementById('cart-modal-img'); // Referencia a la imagen
    
    if (modal && msg) {
        msg.innerHTML = `¡<strong>${escapeHtmlText(productName)}</strong> fue agregado a tu pedido!`;
        
        // Asignar imagen si existe elemento en el HTML
        if (imgEl) {
            imgEl.src = absoluteAssetUrl(productImg);
        }

        modal.style.display = 'flex'; // Usamos flex para centrar
        
        const btnGo = document.getElementById('go-to-cart-btn');
        const btnContinue = document.getElementById('continue-shopping-btn');
        
        if(btnGo) btnGo.onclick = () => { window.location.href = siteUrl('pedido_previo.php'); };
        if(btnContinue) btnContinue.onclick = () => modal.style.display = 'none';
        
        // Cerrar al hacer clic fuera
        modal.onclick = (e) => {
            if (e.target === modal) modal.style.display = 'none';
        };
    } else {
        // Fallback si no existe el modal en el footer
        alert(`${productName} agregado al carrito`);
    }
}

// =====================
// Línea de carrito (producto + opciones / características)
// =====================
function stableCaracteristicasKey(car) {
  if (!car || typeof car !== "object") return "";
  const keys = Object.keys(car).sort((a, b) => Number(a) - Number(b));
  const norm = {};
  for (const k of keys) {
    const v = car[k];
    if (!v || typeof v !== "object") continue;
    const { _titulo, ...rest } = v;
    norm[k] = rest;
  }
  return JSON.stringify(norm);
}

function formatoCaracteristicasLegible(car) {
  if (!car || typeof car !== "object") return "";
  const ids = Object.keys(car).sort((a, b) => Number(a) - Number(b));
  const parts = [];
  for (const id of ids) {
    const v = car[id];
    if (!v || !v.tipo) continue;
    const titulo = v._titulo || "#" + id;
    let val = "";
    if (v.tipo === "casillas") val = (v.valores || []).join(", ");
    else if (v.tipo === "parrafo") val = v.texto || "";
    else val = v.valor || "";
    parts.push(`${titulo}: ${val}`);
  }
  return parts.join(" · ");
}

function escapeHtmlCart(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function cartLineKeyFromItem(item) {
  const name = item.name || "";
  const sig =
    item.caracteristicas_sig != null && item.caracteristicas_sig !== ""
      ? item.caracteristicas_sig
      : stableCaracteristicasKey(item.caracteristicas);
  return `${name}@@${sig || ""}`;
}

// =====================
// Funciones Globales del Carrito (Render, Add, Remove, etc.)
// =====================

function resolveProductForCart(id) {
  const prodId = String(id);
  const allProducts = [];
  if (Array.isArray(window.destacados)) allProducts.push(...window.destacados);
  if (Array.isArray(window.nuevos)) allProducts.push(...window.nuevos);
  if (Array.isArray(window.loadedProducts)) allProducts.push(...window.loadedProducts);
  if (Array.isArray(window.similaresProducts)) allProducts.push(...window.similaresProducts);
  if (Array.isArray(window.destacadosLateral)) allProducts.push(...window.destacadosLateral);
  return allProducts.find((p) => String(p.id_producto || p.id) === prodId) || null;
}

function mediumThumbForCartModal(url) {
  let displayImg = url || "";
  if (displayImg && !displayImg.includes("no-image") && displayImg.includes(".webp")) {
    if (!displayImg.includes("_medium")) {
      displayImg = displayImg.replace(".webp", "_medium.webp");
    }
  }
  return absoluteAssetUrl(displayImg);
}

/** Agrega líneas al carrito y muestra el modal "seguir comprando / ir al carrito". */
function addToCartWithOptions(prod, caracteristicas, quantity, extrasWrap) {
  let car = caracteristicas;
  if (car && typeof car === "object" && Object.keys(car).length === 0) {
    car = null;
  }

  const basePrice = Number(prod.price || prod.precio || 0);
  let extras = 0;
  if (extrasWrap && typeof window.calcularExtrasCaracteristicas === "function") {
    extras = window.calcularExtrasCaracteristicas(extrasWrap);
  }
  const finalPrice = Math.round((basePrice + extras) * 100) / 100;

  const cart = getCart();
  const sig = stableCaracteristicasKey(car || {});
  const itemToSave = {
    id: prod.id_producto || prod.id,
    name: prod.name || prod.nombre || "Producto",
    price: finalPrice,
    img: prod.url_imagen || prod.img || "img/no-image.png",
    categoria: prod.categoria || "",
    caracteristicas: car || undefined,
    caracteristicas_sig: sig,
    caracteristicas_texto: formatoCaracteristicasLegible(car || {}),
  };

  const qty = Math.max(1, parseInt(String(quantity), 10) || 1);
  for (let i = 0; i < qty; i++) {
    cart.push({ ...itemToSave });
  }

  saveCart(cart);
  updateCartBadge();

  const displayImg = mediumThumbForCartModal(itemToSave.img);
  openCartModal(itemToSave.name, displayImg);
}

function closeCartCaracteristicasModal() {
  if (typeof window.__cartCharEscHandler === "function") {
    document.removeEventListener("keydown", window.__cartCharEscHandler);
    window.__cartCharEscHandler = null;
  }
  const modal = document.getElementById("cart-caracteristicas-modal");
  if (modal) {
    modal.style.display = "none";
    modal.onclick = null;
  }
  const body = document.getElementById("cart-char-modal-body");
  if (body) body.innerHTML = "";
}

function openCartCaracteristicasModal(prod, caracteristicasList, qtyHint) {
  if (typeof window.__cartCharEscHandler === "function") {
    document.removeEventListener("keydown", window.__cartCharEscHandler);
    window.__cartCharEscHandler = null;
  }

  const modal = document.getElementById("cart-caracteristicas-modal");
  const body = document.getElementById("cart-char-modal-body");
  const title = document.getElementById("cart-char-modal-title");
  const qtyEl = document.getElementById("cart-char-modal-qty");
  const btnAdd = document.getElementById("cart-char-modal-add");
  const btnClose = document.getElementById("cart-char-modal-close");

  if (!modal || !body || !window.CaracteristicasUI) {
    addToCartWithOptions(prod, null, qtyHint);
    return;
  }

  const escapeHtml = window.CaracteristicasUI.escapeHtml;
  const html = window.CaracteristicasUI.armarHtmlCaracteristicas(
    caracteristicasList,
    prod.id_producto || prod.id,
    escapeHtml,
    {
      wrapId: "cart-caracteristicas-modal-fields",
      wrapClass: "product-detail-caracteristicas cart-caracteristicas-modal-fields",
    }
  );
  body.innerHTML = html;
  if (title) title.textContent = prod.name || prod.nombre || "Producto";
  if (qtyEl) qtyEl.value = String(Math.max(1, qtyHint || 1));

  const fieldsRoot = document.getElementById("cart-caracteristicas-modal-fields");
  window.CaracteristicasUI.initProductDetailCaracteristicas(fieldsRoot, caracteristicasList, {
    skipGlobalDef: true,
  });

  modal.style.display = "flex";

  modal.onclick = (e) => {
    if (e.target === modal) closeCartCaracteristicasModal();
  };

  const content = modal.querySelector(".cart-caracteristicas-modal-content");
  if (content) {
    content.onclick = (e) => e.stopPropagation();
  }

  if (btnClose) {
    btnClose.onclick = (e) => {
      e.preventDefault();
      e.stopPropagation();
      closeCartCaracteristicasModal();
    };
  }

  if (btnAdd) {
    btnAdd.onclick = (e) => {
      e.preventDefault();
      e.stopPropagation();
      const wrap = document.getElementById("cart-caracteristicas-modal-fields");
      if (
        typeof window.validateProductoCaracteristicasObligatorias === "function" &&
        !window.validateProductoCaracteristicasObligatorias(wrap)
      ) {
        return;
      }
      const sel =
        typeof window.collectProductoCaracteristicasSeleccion === "function"
          ? window.collectProductoCaracteristicasSeleccion(wrap)
          : {};
      let caracteristicas = sel && Object.keys(sel).length ? sel : null;
      const q = parseInt((qtyEl && qtyEl.value) || "1", 10) || 1;
      closeCartCaracteristicasModal();
      addToCartWithOptions(prod, caracteristicas, q, wrap);
    };
  }

  window.__cartCharEscHandler = (ev) => {
    if (ev.key === "Escape") closeCartCaracteristicasModal();
  };
  document.addEventListener("keydown", window.__cartCharEscHandler);
}

async function addToCartFromListingAsync(prod, quantityHint) {
  const pid = String(prod.id_producto || prod.id);
  let chars = [];
  try {
    const res = await fetch(
      `models/producto_caracteristicas.php?id_producto=${encodeURIComponent(pid)}`
    );
    const json = await res.json();
    if (json.ok && Array.isArray(json.caracteristicas)) chars = json.caracteristicas;
  } catch (e) {
    console.warn(e);
  }

  if (!chars.length) {
    addToCartWithOptions(prod, null, quantityHint);
    return;
  }

  if (typeof window.CaracteristicasUI === "undefined") {
    addToCartWithOptions(prod, null, quantityHint);
    return;
  }

  openCartCaracteristicasModal(prod, chars, quantityHint);
}

function addToCart(id) {
  const prodId = String(id);
  const qtyInput = document.getElementById(`qty-${prodId}`);
  const quantity = parseInt((qtyInput && qtyInput.value) || "1", 10) || 1;

  const prod = resolveProductForCart(prodId);
  if (!prod) {
    console.warn("Producto no encontrado en memoria:", prodId);
    return;
  }

  const wrapDet = document.getElementById("product-detail-caracteristicas");
  const onDetailSameProduct =
    wrapDet &&
    String(wrapDet.dataset.productId) === prodId &&
    typeof window.collectProductoCaracteristicasSeleccion === "function";

  if (onDetailSameProduct) {
    let caracteristicas = window.collectProductoCaracteristicasSeleccion(wrapDet);
    if (caracteristicas && Object.keys(caracteristicas).length === 0) {
      caracteristicas = null;
    }
    addToCartWithOptions(prod, caracteristicas, quantity, wrapDet);
    return;
  }

  void addToCartFromListingAsync(prod, quantity);
}

window.addToCart = addToCart;

/** Delegación de clics en tarjetas (compatible con CSP script-src-attr 'none'). */
document.addEventListener('click', (e) => {
  const target = e.target;
  if (!target || !target.closest) return;

  const favBtn = target.closest('.btn-card-fav');
  if (favBtn) {
    e.preventDefault();
    e.stopPropagation();
    const favId = Number(favBtn.dataset.favId || 0);
    if (favId && window.Favoritos && typeof window.Favoritos.handleClick === 'function') {
      void window.Favoritos.handleClick(favId);
    }
    return;
  }

  const addBtn = target.closest('.catalogo-add-cart-btn');
  if (addBtn) {
    e.preventDefault();
    e.stopPropagation();
    const rawId = addBtn.dataset.productId
      || addBtn.closest('[data-product-id]')?.dataset.productId;
    if (rawId) addToCart(Number(rawId));
    return;
  }

  if (target.closest('.catalogo-card-qty')) {
    e.stopPropagation();
    return;
  }

  const card = target.closest('.js-product-card, .catalogo-card[data-product-id]');
  if (!card || !card.dataset.productId) return;
  if (target.closest('button, a, input, select, label')) return;

  const slug = card.dataset.productSlug || '';
  if (typeof window.goToProductoDetalle === 'function') {
    window.goToProductoDetalle(Number(card.dataset.productId), slug);
  } else {
    window.location.href = '/producto.php?id=' + encodeURIComponent(card.dataset.productId);
  }
}, true);

function updateCartItemQty(lineKeyEncoded, newQty) {
  const lineKey = decodeURIComponent(lineKeyEncoded);
  let qty = parseInt(newQty, 10);
  if (isNaN(qty) || qty < 1) qty = 1;
  let cart = getCart();
  const currentCount = cart.filter((item) => cartLineKeyFromItem(item) === lineKey).length;
  if (qty > currentCount) {
    const sample = cart.find((item) => cartLineKeyFromItem(item) === lineKey);
    if (!sample) return;
    for (let i = 0; i < (qty - currentCount); i++) cart.push({ ...sample });
  } else if (qty < currentCount) {
    const toRemove = currentCount - qty;
    let remaining = toRemove;
    for (let i = cart.length - 1; i >= 0 && remaining > 0; i--) {
      if (cartLineKeyFromItem(cart[i]) === lineKey) {
        cart.splice(i, 1);
        remaining--;
      }
    }
  }
  saveCart(cart);
  render();
  updateCartBadge();
}

function removeAll(lineKeyEncoded) {
  const lineKey = decodeURIComponent(lineKeyEncoded);
  const cart = getCart().filter((item) => cartLineKeyFromItem(item) !== lineKey);
  saveCart(cart);
  render();
  updateCartBadge();
}

window.updateCartItemQty = updateCartItemQty;
window.removeAll = removeAll;

/** Delegación de eventos en la tabla del carrito (compatible con CSP). */
function bindCartAreaEvents() {
  const cartArea = document.getElementById('cart-area');
  if (!cartArea || cartArea.dataset.cartEventsBound === '1') return;
  cartArea.dataset.cartEventsBound = '1';

  cartArea.addEventListener('change', (e) => {
    const input = e.target.closest('.js-cart-qty-input');
    if (!input) return;
    const lineKey = input.getAttribute('data-line-key') || '';
    if (lineKey) updateCartItemQty(lineKey, input.value);
  });

  cartArea.addEventListener('click', (e) => {
    if (e.target.closest('#btn-clear-cart')) {
      e.preventDefault();
      clearCart();
      return;
    }

    const minusBtn = e.target.closest('.js-cart-qty-minus');
    if (minusBtn) {
      e.preventDefault();
      const lineKey = minusBtn.getAttribute('data-line-key') || '';
      const stepper = minusBtn.closest('.cart-qty-stepper');
      const input = stepper?.querySelector('.js-cart-qty-input');
      const current = parseInt(input?.value, 10) || 1;
      if (lineKey && current > 1) updateCartItemQty(lineKey, current - 1);
      return;
    }

    const plusBtn = e.target.closest('.js-cart-qty-plus');
    if (plusBtn) {
      e.preventDefault();
      const lineKey = plusBtn.getAttribute('data-line-key') || '';
      const stepper = plusBtn.closest('.cart-qty-stepper');
      const input = stepper?.querySelector('.js-cart-qty-input');
      const current = parseInt(input?.value, 10) || 1;
      if (lineKey) updateCartItemQty(lineKey, current + 1);
      return;
    }

    const btn = e.target.closest('.js-cart-remove-btn');
    if (!btn) return;
    e.preventDefault();
    const lineKey = btn.getAttribute('data-line-key') || '';
    if (lineKey) removeAll(lineKey);
  });
}

function render() {
  const cartArea = document.getElementById("cart-area");
  const actions = document.getElementById("cart-actions");
  
  if (!cartArea) return;

  const cart = getCart();
  const isCheckoutPage = !!document.getElementById("checkout-establecimiento");
  const isCartPage = !!document.getElementById("cart-actions");
  const useUnifiedLayout = isCheckoutPage || isCartPage;

  // Carrito Vacío
  if (!cart.length) {
    cartArea.innerHTML = `
      <div class="section-empty-block">
        <i class="fa-solid fa-cart-shopping section-empty-block__icon" aria-hidden="true"></i>
        <p class="section-empty-block__text">Tu carrito está vacío.</p>
        <a href="/catalogo.php" class="btn">Ir al catálogo</a>
      </div>
    `;
    if (actions) actions.style.display = "none";
    updateCartHeaderTotal();
    return;
  }

  if (actions) actions.style.display = useUnifiedLayout ? "none" : "flex";

  // Agrupar items (mismo producto + mismas opciones = una fila)
  const grouped = {};
  cart.forEach((item) => {
    const key = cartLineKeyFromItem(item);
    if (!grouped[key]) grouped[key] = { ...item, qty: 1 };
    else grouped[key].qty++;
  });

  let total = 0;
  const rows = Object.values(grouped).map((item) => {
      const price = Number(item.price) || 0;
      const subtotal = price * item.qty;
      total += subtotal;

      const lineKeyEnc = encodeURIComponent(cartLineKeyFromItem(item));
      const optsTxt = item.caracteristicas_texto || formatoCaracteristicasLegible(item.caracteristicas);

      // Limpieza de imagen
      let displayImg = item.img || "";
      if (displayImg && !displayImg.includes('no-image')) {
        displayImg = displayImg.replace(/(_medium|_small)(\.[\w\d]+)$/i, '$2');
        displayImg = displayImg.replace(/(\.[\w\d]+)$/i, '_small$1');
      }
      const imgHtml = displayImg
        ? `<img src="${absoluteAssetUrl(displayImg)}" class="cart-img" alt="">`
        : `<div class="cart-img-placeholder">Sin img</div>`;

      const qtyCell = isCheckoutPage
        ? `<span class="cart-qty-static">${item.qty}</span>`
        : `<div class="cart-qty-stepper">
            <button type="button" class="cart-qty-stepper__btn js-cart-qty-minus" data-line-key="${escapeHtmlText(lineKeyEnc)}" aria-label="Disminuir cantidad"><i class="fas fa-minus" aria-hidden="true"></i></button>
            <input type="number" min="1" value="${item.qty}" class="cart-qty-input qty-input js-cart-qty-input" data-line-key="${escapeHtmlText(lineKeyEnc)}" inputmode="numeric" aria-label="Cantidad">
            <button type="button" class="cart-qty-stepper__btn js-cart-qty-plus" data-line-key="${escapeHtmlText(lineKeyEnc)}" aria-label="Aumentar cantidad"><i class="fas fa-plus" aria-hidden="true"></i></button>
          </div>`;

      const removeMobileBtn = isCartPage
        ? `<button type="button" class="cart-remove-mobile js-cart-remove-btn" data-line-key="${escapeHtmlText(lineKeyEnc)}" aria-label="Eliminar"><i class="fas fa-times" aria-hidden="true"></i></button>`
        : '';

      const actionCell = isCartPage
        ? `<td class="cart-table__td--center cart-action--desktop"><button type="button" class="btn btn-danger btn-sm js-cart-remove-btn" data-line-key="${escapeHtmlText(lineKeyEnc)}" aria-label="Eliminar">X</button></td>`
        : '';

      const pricesInline = useUnifiedLayout
        ? `<div class="cart-checkout-prices-inline" aria-hidden="false">
            <div class="cart-price-inline"><span class="cart-price-label">Precio</span> S/ ${price.toFixed(2)}</div>
            <div class="cart-subtotal-inline"><span class="cart-price-label">Subtotal</span> S/ ${subtotal.toFixed(2)}</div>
          </div>`
        : '';

      const productCell = `
          <td class="cart-table__td--product">
            <div class="cart-product-head">
              <div class="cart-product-name">${escapeHtmlCart(item.name)}</div>
              ${removeMobileBtn}
            </div>
            ${optsTxt ? `<div class="cart-product-opts">${escapeHtmlCart(optsTxt)}</div>` : ''}
            ${pricesInline}
          </td>`;
      const imgCell = `<td class="cart-table__td--img">${imgHtml}</td>`;
      const qtyCellTd = `<td class="cart-table__td--center"><div class="cart-checkout-qty-stack">${qtyCell}</div></td>`;
      const priceCell = `<td class="cart-table__td--right cart-price cart-price--desktop">S/ ${price.toFixed(2)}</td>`;
      const subtotalCell = `<td class="cart-table__td--right cart-subtotal cart-subtotal--table-cell">S/ ${subtotal.toFixed(2)}</td>`;

      if (useUnifiedLayout) {
        return `
        <tr class="cart-table__row" data-product-id="${Number(item.id) || 0}">
          ${imgCell}
          ${qtyCellTd}
          ${productCell}
          ${priceCell}
          ${subtotalCell}
          ${actionCell}
        </tr>`;
      }

      return `
        <tr class="cart-table__row" data-product-id="${Number(item.id) || 0}">
          <td class="cart-table__td--product">
            <div class="cart-product-name">${escapeHtmlCart(item.name)}</div>
            ${optsTxt ? `<div class="cart-product-opts">${escapeHtmlCart(optsTxt)}</div>` : ''}
          </td>
          ${imgCell}
          ${qtyCellTd}
          ${priceCell}
          ${subtotalCell}
          ${actionCell}
        </tr>`;
    }).join("");

  const headerAction = isCartPage ? `<th class="cart-table__th--center">Acción</th>` : '';
  const headerUnified = `
            <th>Imagen</th>
            <th class="cart-table__th--center">Cant.</th>
            <th>Producto</th>
            <th class="cart-table__th--right">Precio</th>
            <th class="cart-table__th--right">Subtotal</th>
            ${headerAction}`;

  const footerCheckout = `
          <tr class="cart-table__total cart-table__total--checkout">
            <td colspan="2" class="cart-table__total-label cart-table__total-label--checkout">Total</td>
            <td class="cart-table__total-action">
              <a href="/carrito.php" class="btn checkout-back-btn">&larr; Modificar Pedido</a>
            </td>
            <td class="cart-table__total-spacer"></td>
            <td class="cart-table__td--right cart-table__total-value">S/ ${total.toFixed(2)}</td>
          </tr>`;

  const footerCart = `
          <tr class="cart-table__total cart-table__total--checkout">
            <td colspan="2" class="cart-table__total-label cart-table__total-label--checkout">Total</td>
            <td class="cart-table__total-action cart-table__total-action--cart">
              <div class="cart-tfoot-actions">
                <button type="button" class="btn btn-danger btn-sm" id="btn-clear-cart">Vaciar Carrito</button>
                <a href="/pedido_previo.php" class="btn cart-finish-link">Finalizar Pedido <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
              </div>
            </td>
            <td class="cart-table__total-spacer"></td>
            <td class="cart-table__td--right cart-table__total-value">S/ ${total.toFixed(2)}</td>
            <td class="cart-table__total-action-col" aria-hidden="true"></td>
          </tr>`;

  const footerHtml = isCheckoutPage
    ? footerCheckout
    : (isCartPage ? footerCart : `
          <tr class="cart-table__total">
            <td colspan="5" class="cart-table__total-label">Total</td>
            <td class="cart-table__total-value">S/ ${total.toFixed(2)}</td>
            <td></td>
          </tr>`);

  cartArea.innerHTML = `
    <div class="cart-panel">
      <table class="cart-table${useUnifiedLayout ? ' cart-table--checkout' : ''}">
        <thead>
          <tr>
            ${useUnifiedLayout ? headerUnified : `
            <th>Producto</th>
            <th>Imagen</th>
            <th class="cart-table__th--center">Cant.</th>
            <th class="cart-table__th--right">Precio</th>
            <th class="cart-table__th--right">Subtotal</th>
            <th class="cart-table__th--center">Acción</th>`}
          </tr>
        </thead>
        <tbody>${rows}</tbody>
        <tfoot>${footerHtml}</tfoot>
      </table>
    </div>`;

  updateCartHeaderTotal();
  if (isCheckoutPage) {
    pintarMarcadoresProductosResumen();
    if (typeof validarAsociadosCarritoCheckout === 'function') {
      void validarAsociadosCarritoCheckout();
    }
  }
}

function groupCartItems() {
  const cart = getCart();
  const grouped = {};
  cart.forEach((item) => {
    const key = cartLineKeyFromItem(item);
    if (!grouped[key]) grouped[key] = { ...item, qty: 1 };
    else grouped[key].qty++;
  });
  const items = Object.values(grouped).map((item) => {
    let cleanImg = item.img || "";
    if (cleanImg && !cleanImg.includes('no-image')) {
      cleanImg = cleanImg.replace(/(_medium|_small)(\.[\w\d]+)$/i, '$2');
    }
    const opcionesJson =
      item.caracteristicas && Object.keys(item.caracteristicas).length > 0
        ? JSON.stringify(item.caracteristicas)
        : null;
    return {
      id_producto: item.id,
      name: item.name,
      precio_unitario: item.price,
      cantidad: item.qty,
      img: cleanImg,
      categoria: item.categoria || "",
      subtotal: item.price * item.qty,
      opciones_json: opcionesJson,
    };
  });
  return { items };
}
window.groupCartItems = groupCartItems;

// =====================
// LÓGICA DE PEDIDO PREVIO (CHECKOUT)
// =====================
let checkoutAsociadosOk = true;
let checkoutAsociadosMsg = '';
let checkoutSoloProgramado = false;
let checkoutProductosDetalle = [];
let checkoutSoloProgramadoPrev = false;

const MSG_PRODUCTO_SOLO_PROGRAMADO = 'No disponible, solo con envío programado';

function mensajeAvisoProductoResumen(d, esBloqueo) {
  if (esBloqueo) {
    if (d.motivo === 'sin_asociado') return 'Sin asociado asignado';
    if (d.motivo === 'inactivo') return 'Asociado inactivo';
    return 'No se puede procesar este producto';
  }
  return MSG_PRODUCTO_SOLO_PROGRAMADO;
}

function pintarMarcadoresProductosResumen() {
  const cartArea = document.getElementById('cart-area');
  if (!cartArea || !document.getElementById('checkout-establecimiento')) return;

  cartArea.querySelectorAll('.cart-product-aviso-asoc').forEach((el) => el.remove());
  cartArea.querySelectorAll('.cart-table__row--afectado').forEach((tr) => {
    tr.classList.remove('cart-table__row--afectado');
  });

  const avisoBox = document.getElementById('cart-resumen-asoc-aviso');
  if (avisoBox) avisoBox.remove();

  const detalles = Array.isArray(checkoutProductosDetalle) ? checkoutProductosDetalle : [];
  if (!detalles.length) return;

  const esBloqueo = checkoutAsociadosOk === false;

    detalles.forEach((d) => {
    const id = Number(d.id_producto);
    if (!id) return;
    const tr = cartArea.querySelector(`tr.cart-table__row[data-product-id="${id}"]`);
    if (!tr) return;
    tr.classList.add('cart-table__row--afectado');
    const td = tr.querySelector('.cart-table__td--product');
    if (!td || td.querySelector('.cart-product-aviso-asoc')) return;
    const motivoTxt = mensajeAvisoProductoResumen(d, esBloqueo);
    const avisoHtml = `<div class="cart-product-aviso-asoc" role="note"><i class="fas fa-clock" aria-hidden="true"></i> ${escapeHtmlCart(motivoTxt)}</div>`;
    const pricesInline = td.querySelector('.cart-checkout-prices-inline');
    if (pricesInline) {
      pricesInline.insertAdjacentHTML('afterend', avisoHtml);
    } else {
      td.insertAdjacentHTML('beforeend', avisoHtml);
    }
  });
}

function checkoutItemsPayload() {
  const { items } = groupCartItems();
  return items.map((it) => ({
    id_producto: it.id_producto,
    cantidad: it.cantidad,
    opciones_json: it.opciones_json,
  }));
}

function panelCotizacionVisible() {
  const panel = document.getElementById('cotizacion-panel');
  if (!panel) return false;
  return window.getComputedStyle(panel).display !== 'none';
}

function pintarAvisoAsociadosEnCotizacion(msg) {
  const sec = document.getElementById('checkout-cotizacion-section');
  const panel = document.getElementById('cotizacion-panel');
  const av = document.getElementById('ct-aviso-repartidor');
  if (!av || !msg) return;
  if (sec) sec.style.display = 'flex';
  if (panel) panel.style.display = 'block';
  av.style.display = 'block';
  av.className = 'cotizacion-aviso error';
  av.textContent = msg;
}

function pintarAvisoAsociadosEnBanner(msg) {
  const banner = document.getElementById('checkout-asociados-aviso');
  if (!banner || !msg) return;
  banner.innerHTML = `<i class="fas fa-exclamation-triangle" aria-hidden="true"></i>${escapeHtmlCart(msg)}`;
  banner.style.display = 'block';
}

function ocultarAvisoAsociadosBanner() {
  const banner = document.getElementById('checkout-asociados-aviso');
  if (banner) banner.style.display = 'none';
}

function aplicarEstadoValidacionAsociados(ok, msg, soloProgramado, productosDetalle) {
  checkoutAsociadosOk = !!ok;
  checkoutAsociadosMsg = msg || '';
  checkoutSoloProgramado = !!soloProgramado && !!ok;
  checkoutProductosDetalle = Array.isArray(productosDetalle) ? productosDetalle : [];
  window.checkoutAsociadosOk = checkoutAsociadosOk;
  window.checkoutAsociadosMsg = checkoutAsociadosMsg;
  window.checkoutSoloProgramado = checkoutSoloProgramado;
  window.checkoutProductosDetalle = checkoutProductosDetalle;

  const btn = document.getElementById('btn-finalizar-proceso');
  const textoBloqueo = !ok ? (msg || 'Hay productos en el carrito que no pueden procesarse. Revisa tu pedido.') : '';
  const textoAviso = checkoutSoloProgramado
    ? (msg || 'Solo puede enviar el pedido con envío programado porque el asociado no se encuentra disponible, está en descanso o fuera de horario.')
    : '';

  if (!ok && textoBloqueo) {
    if (panelCotizacionVisible()) {
      pintarAvisoAsociadosEnCotizacion(textoBloqueo);
      ocultarAvisoAsociadosBanner();
    } else {
      pintarAvisoAsociadosEnBanner(textoBloqueo);
    }
    if (btn) btn.disabled = true;
  } else if (checkoutSoloProgramado && textoAviso) {
    if (panelCotizacionVisible()) {
      pintarAvisoAsociadosEnCotizacion(textoAviso);
      ocultarAvisoAsociadosBanner();
    } else {
      pintarAvisoAsociadosEnBanner(textoAviso);
    }
    if (btn) btn.disabled = false;
  } else {
    ocultarAvisoAsociadosBanner();
    if (btn) btn.disabled = false;
  }

  pintarMarcadoresProductosResumen();

  const soloCambio = checkoutSoloProgramado !== checkoutSoloProgramadoPrev;
  checkoutSoloProgramadoPrev = checkoutSoloProgramado;
  if ((soloCambio || !checkoutAsociadosOk) && typeof window.asegurarEnvioProgramadoCheckout === 'function') {
    window.asegurarEnvioProgramadoCheckout();
  }
}

function refrescarUbicacionAvisoAsociados() {
  const btn = document.getElementById('btn-finalizar-proceso');
  if (!checkoutAsociadosOk && checkoutAsociadosMsg) {
    const texto = checkoutAsociadosMsg;
    if (panelCotizacionVisible()) {
      pintarAvisoAsociadosEnCotizacion(texto);
      ocultarAvisoAsociadosBanner();
    } else {
      pintarAvisoAsociadosEnBanner(texto);
    }
    if (btn) btn.disabled = true;
  } else if (checkoutSoloProgramado && checkoutAsociadosMsg) {
    const texto = checkoutAsociadosMsg;
    if (panelCotizacionVisible()) {
      pintarAvisoAsociadosEnCotizacion(texto);
      ocultarAvisoAsociadosBanner();
    } else {
      pintarAvisoAsociadosEnBanner(texto);
    }
    if (btn) btn.disabled = false;
  } else {
    ocultarAvisoAsociadosBanner();
    if (btn) btn.disabled = false;
  }
}
window.refrescarUbicacionAvisoAsociados = refrescarUbicacionAvisoAsociados;

async function validarAsociadosCarritoCheckout() {
  const items = checkoutItemsPayload();
  if (!items.length) {
    aplicarEstadoValidacionAsociados(true, '', false, []);
    return true;
  }

  try {
    const fd = new FormData();
    fd.append('items', JSON.stringify(items));
    fd.append('csrf_token', window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));
    const res = await fetch('models/pedido_validar_carrito_asociados.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    const j = await res.json();
    aplicarEstadoValidacionAsociados(!!j.ok, j.mensaje || '', !!j.solo_programado, j.productos_detalle || []);
    return !!j.ok;
  } catch (e) {
    console.error('validarAsociadosCarritoCheckout', e);
    aplicarEstadoValidacionAsociados(false, 'No se pudo validar los asociados del carrito. Intenta de nuevo.', false, []);
    return false;
  }
}
window.validarAsociadosCarritoCheckout = validarAsociadosCarritoCheckout;

async function initPedidoPrevioPage() {
  const selEst = document.getElementById("checkout-establecimiento");
  const infoBadge = document.getElementById("checkout-establecimiento-info");
  const entregaSection = document.getElementById("checkout-entrega-section");
  const dirGroup = document.getElementById("pedido-direccion-group");
  const btnFinalizar = document.getElementById("btn-finalizar-proceso");
  const htmlCheckoutBtnDefault = btnFinalizar ? btnFinalizar.innerHTML : "";
  const radioGuest = document.querySelector('input[name="checkout_mode"][value="guest"]');
  const radioReg = document.querySelector('input[name="checkout_mode"][value="registered"]');
  const divGuest = document.getElementById("guest-data-fields");
  const divReg = document.getElementById("registered-data-info");
  const txtGuest = document.getElementById("btn-text-guest");
  const txtReg = document.getElementById("btn-text-registered");
  const isLoggedIn = document.getElementById("is-logged-in").value === '1';
  const btnConsultar = document.getElementById("btn-consultar-dni");
  const inputDni = document.getElementById("guest-dni");
  const inputNombre = document.getElementById("guest-nombre");

  if (btnConsultar) {
    btnConsultar.addEventListener("click", async () => {
        const dni = inputDni.value.trim();
        if (dni.length !== 8) {
            alert("Por favor, ingrese un DNI válido de 8 dígitos.");
            return;
        }

        btnConsultar.disabled = true;
        btnConsultar.innerHTML = '<i class="fas fa-spinner fa-spin"></i>...';

        try {
            // Consumimos tu archivo api_dni.php
            const response = await fetch(`includes/api_dni.php?dni=${dni}`);
            const data = await response.json();

            if (data.success) {
                // Ajusta estas claves según la respuesta exacta de apiperu.dev[cite: 9]
                inputNombre.value = data.data.nombre_completo || `${data.data.nombres} ${data.data.apellido_paterno} ${data.data.apellido_materno}`;
            } else {
                alert(data.message || "No se encontró el DNI.");
                inputNombre.value = "";
            }
        } catch (error) {
            console.error("Error consulta DNI:", error);
            alert("Error al conectar con el servicio de consulta.");
        } finally {
            btnConsultar.disabled = false;
            btnConsultar.innerHTML = '<i class="fas fa-search"></i> Consultar';
        }
    });
  }

  // 1. Manejo del cambio de modo
  function updateModeUI() {
      // 1. Obtener referencias frescas de los elementos
      const radioGuest = document.querySelector('input[name="checkout_mode"][value="guest"]');
      const radioReg = document.querySelector('input[name="checkout_mode"][value="registered"]');
      const divGuest = document.getElementById("guest-data-fields");
      const divReg = document.getElementById("registered-data-info");
      const txtGuest = document.getElementById("btn-text-guest");
      const txtReg = document.getElementById("btn-text-registered");
      const btnFinalizar = document.getElementById("btn-finalizar-proceso");
      
      const isWhatsAppConfig = parseInt(document.getElementById("pedido-por-whatsapp")?.value || "0", 10);

      // 2. Determinar el modo seleccionado
      const isGuest = radioGuest ? radioGuest.checked : false;

      if (isGuest) {
          // --- MODO INVITADO SELECCIONADO ---
          if (divGuest) divGuest.style.display = 'block';
          if (divReg) divReg.style.display = 'none';
          
          if (txtGuest) txtGuest.style.display = 'inline';
          if (txtReg) txtReg.style.display = 'none';

          // Estilo dinámico del botón según la configuración de la BD
          if (isWhatsAppConfig === 1) {
              btnFinalizar.style.backgroundColor = '#25D366'; // Verde WhatsApp
              btnFinalizar.style.color = '#fff';
          } else {
              btnFinalizar.style.backgroundColor = '#007bff'; // Azul Sistema
              btnFinalizar.style.color = '#fff';
          }
      } else {
          // --- MODO REGISTRADO (COMO CLIENTE) SELECCIONADO ---
          if (divGuest) divGuest.style.display = 'none';
          if (divReg) divReg.style.display = 'block';
          
          if (txtGuest) txtGuest.style.display = 'none';
          if (txtReg) txtReg.style.display = 'inline';

          // Estilo original del botón
          btnFinalizar.style.backgroundColor = ''; 
          btnFinalizar.style.color = '';
      }
  }

  if(radioGuest && radioReg) {
      radioGuest.addEventListener('change', updateModeUI);
      radioReg.addEventListener('change', updateModeUI);
      updateModeUI(); // Estado inicial
  }

  // 2. Cargar Locales y reaccionar al establecimiento elegido
  await loadPublicEstablecimientos();
  const estSection = document.getElementById("checkout-establecimiento-section");

  function aplicarEstablecimientoSeleccionado() {
    const id = selEst.value;
    const est = findEstablecimientoById(id);

    if (!est) {
      infoBadge.style.display = "none";
      if (entregaSection) entregaSection.style.display = "none";
      if (dirGroup) dirGroup.style.display = "none";
      const metodoGridOff = document.getElementById("checkout-metodo-entrega-grid");
      const tituloOff = document.getElementById("checkout-entrega-section-title-text");
      if (metodoGridOff) metodoGridOff.style.display = "";
      if (tituloOff) tituloOff.textContent = "Método de entrega";
      return;
    }

    let opts = [];
    if(est.tiene_tienda_fisica == 1) opts.push("Recojo en tienda");
    if(est.envio_domicilio == 1) opts.push("Envío a domicilio");
    infoBadge.textContent = opts.length ? opts.join(" / ") : "Sin entregas";
    infoBadge.style.display = "inline-block";

    const rbTienda = document.getElementById("pedido-tipo-tienda");
    const rbDelivery = document.getElementById("pedido-tipo-delivery");
    const metodoGrid = document.getElementById("checkout-metodo-entrega-grid");
    const tituloEntrega = document.getElementById("checkout-entrega-section-title-text");
    const tf = Number(est.tiene_tienda_fisica) === 1;
    const ed = Number(est.envio_domicilio) === 1;
    const soloDelivery = !tf && ed;

    if (entregaSection) {
      entregaSection.style.display = "block";
    }

    if (metodoGrid) {
      metodoGrid.style.display = soloDelivery ? "none" : "";
    }
    if (tituloEntrega) {
      tituloEntrega.textContent = soloDelivery ? "Envío a domicilio" : "Método de entrega";
    }

    // Mostrar/ocultar opciones según disponibilidad del local (solo invitado)
    if (!isLoggedIn && rbTienda && rbTienda.parentElement) {
      rbTienda.parentElement.style.display = tf ? "block" : "none";
    }
    if (!isLoggedIn && rbDelivery && rbDelivery.parentElement) {
      rbDelivery.parentElement.style.display = ed ? "block" : "none";
    }

    // Auto selección inteligente
    if (tf && !ed) {
        if(rbTienda) {
          rbTienda.checked = true;
          if (dirGroup) dirGroup.style.display = "none";
          rbTienda.dispatchEvent(new Event('change', {bubbles:true}));
        }
    } else if(!tf && ed) {
        if(rbDelivery) {
          if (!isLoggedIn && dirGroup) dirGroup.style.display = "block";
          rbDelivery.checked = true;
          rbDelivery.dispatchEvent(new Event('change', {bubbles:true}));
        }
    } else if (isLoggedIn && ed) {
        if(rbDelivery) {
          rbDelivery.checked = true;
          rbDelivery.dispatchEvent(new Event('change', {bubbles:true}));
        }
    } else {
        if(rbTienda) {
          rbTienda.checked = true;
          if (dirGroup) dirGroup.style.display = "none";
          rbTienda.dispatchEvent(new Event('change', {bubbles:true}));
        }
    }
    refrescarUbicacionAvisoAsociados();
  }

  selEst.addEventListener("change", aplicarEstablecimientoSeleccionado);

  if (ESTABLECIMIENTOS_CACHE.length === 0) {
    selEst.innerHTML = '<option value="">No hay locales activos</option>';
    if (estSection) estSection.style.display = "";
  } else if (ESTABLECIMIENTOS_CACHE.length === 1) {
    const only = ESTABLECIMIENTOS_CACHE[0];
    const id = String(only.id_establecimiento);
    selEst.innerHTML = "";
    const optUnico = document.createElement("option");
    optUnico.value = id;
    optUnico.textContent = `${only.nombre} - ${only.direccion}`;
    selEst.appendChild(optUnico);
    selEst.value = id;
    if (estSection) estSection.style.display = "none";
    aplicarEstablecimientoSeleccionado();
  } else {
    selEst.innerHTML = '<option value="">Seleccione un local...</option>' +
      ESTABLECIMIENTOS_CACHE.map(e => `<option value="${e.id_establecimiento}">${e.nombre} - ${e.direccion}</option>`).join("");
    if (estSection) estSection.style.display = "";
  }

  // 3. Evento Radio Entrega
  const radiosEntrega = document.querySelectorAll('input[name="pedido_tipo_entrega"]');
  radiosEntrega.forEach(r => {
      r.addEventListener("change", (e) => {
          if (isLoggedIn) {
            return;
          }
          if(e.target.value === 'delivery') {
              dirGroup.style.display = "block";
              setTimeout(() => document.getElementById("pedido-direccion").focus(), 100);
          } else {
              dirGroup.style.display = "none";
          }
      });
  });

  // 4. CLICK FINALIZAR
  btnFinalizar.addEventListener("click", async () => {
    const cart = getCart();
    if(cart.length === 0) { 
        alert("Tu carrito está vacío."); 
        window.location.href = siteUrl('carrito.php'); 
        return; 
    }

    const asocOk = await validarAsociadosCarritoCheckout();
    if (!asocOk) {
        return;
    }

    const isGuestMode = radioGuest ? radioGuest.checked : false;

    // --- MODO A: INVITADO (WhatsApp) ---
    if (isGuestMode) {
        // Captura de datos del formulario
        const dni = inputDni.value.trim();
        const nombre = inputNombre.value.trim();
        const cel = document.getElementById("guest-celular").value.trim();
        const direccion = document.getElementById("pedido-direccion").value.trim();
        const tipoEntregaEl = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
        const tipoEntrega = tipoEntregaEl ? tipoEntregaEl.value : null;
        if (!tipoEntrega) {
            alert("Por favor, seleccione un método de entrega (tienda o delivery).");
            return;
        }

        // 1. Validar DNI[cite: 5]
        if(!dni || dni.length < 8) { 
            alert("Ingrese un DNI válido (8 dígitos)."); 
            document.getElementById("guest-dni").focus(); 
            return; 
        }       

        // 2. Validar Nombre/Identidad (Consulta previa)[cite: 5]
        if (!nombre) {
            alert("Debe consultar su DNI primero para validar su identidad.");
            inputDni.focus();
            return;
        }

        // 3. Validar Celular (Antes que el establecimiento)[cite: 5]
        if(!cel || cel.length < 9) { 
            alert("Ingrese un celular válido."); 
            document.getElementById("guest-celular").focus(); 
            return;
        }

        // 4. Validar Establecimiento (Ahora advierte después del celular)[cite: 5]
        const idEst = selEst.value;
        if(!idEst) { 
            alert("Seleccione un establecimiento de compra"); 
            selEst.focus(); 
            return; 
        }

        const est = findEstablecimientoById(idEst);
        
        // 5. Validaciones de tipo de entrega[cite: 5]
        if(tipoEntrega === 'delivery') {
            if(est.envio_domicilio != 1) { 
                alert("Este local no tiene envío a domicilio."); 
                return; 
            }
            if(direccion.length < 5) { 
                alert("Ingrese una dirección válida."); 
                document.getElementById("pedido-direccion").focus(); 
                return; 
            }
        }

        const pedidoPorWhatsapp = parseInt(document.getElementById("pedido-por-whatsapp")?.value || "0", 10);

        if (pedidoPorWhatsapp === 1) {
            const wsCentral = document.getElementById("whatsapp-central-config")?.value || "";
            let phoneParaEnvio = est.telefono ? String(est.telefono).trim() : "";
            if (phoneParaEnvio === "") {
                console.log("Establecimiento sin número, usando WhatsApp Central.");
                phoneParaEnvio = wsCentral;
            }
            if (phoneParaEnvio === "") {
                phoneParaEnvio = "51959840452";
            }
            phoneParaEnvio = phoneParaEnvio.replace(/\D/g, "");        
            if (phoneParaEnvio.length === 9) {
                phoneParaEnvio = "51" + phoneParaEnvio;
            }        

            const { items } = groupCartItems();
            let total = 0;
            let msg = `*Hola, deseo realizar un pedido (Sin Registrar):*\n\n`;
            msg += `🏪 *Local:* ${est.nombre}\n`;
            msg += `👤 *Identidad:* DNI ${dni}\n`;
            msg += `👤 *Cliente:* ${nombre}\n`;
            msg += `👤 *Celular:* ${cel}\n`;        
            msg += `🚚 *Entrega:* ${tipoEntrega === 'delivery' ? 'Envío a domicilio' : 'Recojo en tienda'}\n`;
            
            if(tipoEntrega === 'delivery') {
                msg += `📍 *Dirección:* ${direccion}\n`;
            }
            
            msg += `\n🛒 *Detalle:*\n`;

            items.forEach(it => {
                msg += `- ${it.name} (x${it.cantidad}) S/ ${it.subtotal.toFixed(2)}\n`;
                if (it.opciones_json) {
                  try {
                    const o = JSON.parse(it.opciones_json);
                    const t = formatoCaracteristicasLegible(o);
                    if (t) msg += `    └ ${t}\n`;
                  } catch (e) { /* ignore */ }
                }
                total += it.subtotal;
            });
            
            msg += `\n💰 *TOTAL A PAGAR: S/ ${total.toFixed(2)}*`;

            const url = `https://api.whatsapp.com/send?phone=${phoneParaEnvio}&text=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');

            clearCart();
            window.location.href = siteUrl('index.php');
            return;
        }

        btnFinalizar.disabled = true;
        btnFinalizar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

        try {
            const { items } = groupCartItems();
            const fd = new FormData();
            fd.append("dni", dni);
            fd.append("nombre_completo", nombre);
            fd.append("telefono", cel);
            fd.append("id_establecimiento", idEst);
            fd.append("tipo_entrega", tipoEntrega);
            fd.append("direccion_envio", tipoEntrega === 'delivery' ? direccion : "");
            fd.append("items", JSON.stringify(items));
            fd.append("comentarios", "");
            fd.append("csrf_token", window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));

            const res = await fetch("models/pedido_crear_invitado.php", { method: "POST", body: fd, credentials: 'same-origin' });
            const text = await res.text();
            let json;
            try {
                json = JSON.parse(text);
            } catch (e) {
                throw new Error("Respuesta del servidor no es JSON válido: " + text);
            }

            if (json.ok) {
                clearCart();
                window.location.href = `pedido_confirmado.php?id=${json.id_pedido}`;
            } else {
                alert(json.mensaje || "Error al crear pedido");
                btnFinalizar.disabled = false;
                btnFinalizar.innerHTML = htmlCheckoutBtnDefault;
            }
        } catch (e) {
            console.error("Error en pedido_crear_invitado:", e);
            alert("Error de conexión al procesar el pedido.");
            btnFinalizar.disabled = false;
            btnFinalizar.innerHTML = htmlCheckoutBtnDefault;
        }
    }
    
    else {
        // --- MODO B: REGISTRADO (Logueado) ---
        const idEst = selEst.value;
        const tipoEntregaElement = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
        const tipoEntrega = tipoEntregaElement ? tipoEntregaElement.value : null;
        const direccion = document.getElementById("pedido-direccion").value.trim();

        // 1. Validar si está logueado (doble check)
        if(!isLoggedIn) {
            alert("Debes iniciar sesión para poder enviar el pedido.");
            return;
        }

        const tieneDniEl = document.getElementById("usuario-tiene-dni");
        const usuarioTieneDni = tieneDniEl ? tieneDniEl.value === "1" : true;
        if (!usuarioTieneDni) {
            alert("Para confirmar tu pedido debes registrar tu DNI. Serás redirigido para completar tus datos.");
            window.location.href = siteUrl('completar_datos.php') + '?redir=' + encodeURIComponent('/pedido_previo.php');
            return;
        }

        // 2. Validar Establecimiento
        if(!idEst) { 
            alert("Seleccione un establecimiento de compra"); 
            selEst.focus(); 
            return; 
        }

        // 3. VALIDACIÓN CRÍTICA: Tipo de Entrega
        if(!tipoEntrega) {
            alert("Por favor, seleccione si desea Recojo en Tienda o Envío a Domicilio.");
            return;
        }

        // 4. Validar dirección si es Delivery
        if(tipoEntrega === 'delivery' && direccion.length < 5) {
            alert("Por favor, ingrese una dirección de envío válida.");
            document.getElementById("pedido-direccion").focus();
            return;
        }

        // Bloquear botón para evitar doble click (conservar estructura de spans guest/registrado)
        const checkoutBtnHtmlSnapshot = btnFinalizar.innerHTML;
        btnFinalizar.disabled = true;
        btnFinalizar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

        try {
            const { items } = groupCartItems();
            const fd = new FormData();
            fd.append("csrf_token", window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));
            fd.append("id_establecimiento", idEst);
            fd.append("tipo_entrega", tipoEntrega);
            fd.append("direccion_envio", (tipoEntrega === 'delivery') ? direccion : "");
            fd.append("items", JSON.stringify(items));
            fd.append("comentarios", "");
            const sorteoTok = getSorteoTokenForPedido();
            if (sorteoTok) fd.append("sorteo_token", sorteoTok);

            const res = await fetch("models/pedido_crear.php", { method: "POST", body: fd });
            const text = await res.text(); // Usar text primero por si hay errores de PHP (warnings)
            
            let json;
            try {
                json = JSON.parse(text);
            } catch (e) {
                throw new Error("Respuesta del servidor no es JSON válido: " + text);
            }

            if(json.ok) {
                clearCart();
                window.location.href = `pedido_confirmado.php?id=${json.id_pedido}`;
            } else {
                alert(json.mensaje || "Error al crear pedido");
                btnFinalizar.disabled = false;
                btnFinalizar.innerHTML = checkoutBtnHtmlSnapshot;
                if (typeof window.syncRegisteredFinalizeLabel === 'function') window.syncRegisteredFinalizeLabel();
            }
        } catch(e) {
            console.error("Error en pedido_crear:", e);
            alert("Error de conexión al procesar el pedido.");
            btnFinalizar.disabled = false;
            btnFinalizar.innerHTML = checkoutBtnHtmlSnapshot;
            if (typeof window.syncRegisteredFinalizeLabel === 'function') window.syncRegisteredFinalizeLabel();
        }
    }
  });

  await validarAsociadosCarritoCheckout();
}

// INICIALIZACIÓN
document.addEventListener("DOMContentLoaded", () => {
  bindCartAreaEvents();
  if (typeof updateCartBadge === "function") updateCartBadge();
  if (typeof updateCartHeaderTotal === "function") updateCartHeaderTotal();
  if (document.getElementById("checkout-establecimiento")) {
      initPedidoPrevioPage();
  } 
  if (typeof render === "function") render();
});