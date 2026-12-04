// js/destacados_lateral.js

const DEST_LATERAL_VISIBLE = 4; // Mostrar 3 a la vez (ajustado para sidebar)
const DEST_LATERAL_INTERVAL = 5000; // 5 segundos

let destacadosLateral = [];
let destLateralOffset = 0;
let destLateralTimer = null;

function destacadosLateralModelsUrl(filename) {
  if (typeof window.modelsUrl === 'function') {
    return window.modelsUrl(filename);
  }
  const clean = String(filename || '').replace(/^models\//, '').replace(/^\//, '');
  return `${window.location.origin}/models/${clean}`;
}

async function fetchDestacadosLateral() {
  try {
    const res = await fetch(destacadosLateralModelsUrl('productos_destacados_lateral.php'), {
      credentials: 'same-origin',
      cache: 'no-store',
    });
    if (!res.ok) {
      console.warn('productos_destacados_lateral HTTP', res.status);
      return [];
    }
    const text = await res.text();
    
    // Intentar parsear JSON
    let json;
    try {
        json = JSON.parse(text);
    } catch (e) {
        console.error("Error JSON Lateral:", text);
        return [];
    }

    // Normalizar datos
    const items = Array.isArray(json) ? json : (json.data || []);
    
    return items.map(r => {
        const precioOriginal = Number(r.precio);
        const dVal = Number(r.descuento_valor || 0);
        const dTipo = r.descuento_tipo || 'ninguno';
        let precioFinal = precioOriginal;

        if (dTipo === 'soles') precioFinal -= dVal;
        else if (dTipo === 'porcentaje') precioFinal -= (precioOriginal * (dVal / 100));

        let imgUrl = r.url_imagen || '/img/no-image.png';
        if (imgUrl && !imgUrl.startsWith('/') && !/^https?:\/\//i.test(imgUrl)) {
          imgUrl = '/' + imgUrl.replace(/^\//, '');
        }
        if (imgUrl && !imgUrl.includes('no-image')) {
            imgUrl = imgUrl.replace(/(\.[\w\d]+)$/i, '_small$1');
        }

        return {
            id: Number(r.id_producto),
            slug: r.slug || '',
            name: r.nombre,
            oldPrice: precioOriginal,
            price: precioFinal,
            hasDiscount: dTipo !== 'ninguno' && dVal > 0,
            img: imgUrl,
            stock: Number(r.stock || 0)
        };
    });
  } catch (err) {
    console.error("Error fetch lateral:", err);
    return [];
  }
}

function renderDestacadosLateral() {
  const cont = document.getElementById('destacados-lateral');
  if (!cont) return;

  // Si no hay datos
  if (!destacadosLateral.length) {
    cont.innerHTML = '<p style="text-align:center; font-size:0.8rem; color:#888;">Sin destacados.</p>';
    return;
  }

  // Calcular visibles con lógica circular
  const total = destacadosLateral.length;
  let html = '';

  for (let i = 0; i < Math.min(DEST_LATERAL_VISIBLE, total); i++) {
    // Índice circular
    const idx = (destLateralOffset + i) % total;
    const p = destacadosLateral[idx];

    const urlDetalle = (typeof window.productoPublicUrl === 'function')
      ? window.productoPublicUrl(p)
      : `/producto.php?id=${encodeURIComponent(p.id)}`;
    html += `
      <a class="destacado-lateral-item" href="${urlDetalle}" style="text-decoration:none;color:inherit;display:block;">
        <div class="destacado-lateral-img">
          <img src="${p.img}" alt="${p.name}" loading="lazy" data-fallback="/img/no-image.png">
        </div>
        <div class="destacado-lateral-info">
          <p class="destacado-lateral-name">${p.name}</p>
          ${typeof window.buildCardPriceMetaHtml === 'function'
            ? window.buildCardPriceMetaHtml(p, {
                metaClass: 'destacado-lateral-meta',
                stockClass: 'destacado-lateral-stock',
                priceClass: 'destacado-lateral-price',
              })
            : `<div class="destacado-lateral-meta">
                <div class="price-container">
                  ${p.hasDiscount
                    ? `<span class="destacado-lateral-price destacado-lateral-price--discount">S/ ${p.price.toFixed(2)}</span>
                       <span class="price-old">S/ ${p.oldPrice.toFixed(2)}</span>`
                    : `<span class="destacado-lateral-price">S/ ${p.price.toFixed(2)}</span>`}
                </div>
                <span class="destacado-lateral-stock">Stock: ${p.stock}</span>
              </div>`}
        </div>
      </a>
    `;
  }

  cont.innerHTML = html;
  cont.querySelectorAll('img[data-fallback]').forEach((img) => {
    img.addEventListener('error', () => {
      if (img.dataset.fallbackApplied === '1') return;
      img.dataset.fallbackApplied = '1';
      img.src = img.getAttribute('data-fallback') || '/img/no-image.png';
    });
  });
}

function nextDestacadosLateral() {
  if (destacadosLateral.length <= DEST_LATERAL_VISIBLE) return;
  destLateralOffset = (destLateralOffset + 1) % destacadosLateral.length;
  renderDestacadosLateral();
}

function prevDestacadosLateral() {
  if (destacadosLateral.length <= DEST_LATERAL_VISIBLE) return;
  destLateralOffset = (destLateralOffset - 1 + destacadosLateral.length) % destacadosLateral.length;
  renderDestacadosLateral();
}

let destacadosLateralHooksBound = false;

async function initDestacadosLateral() {
  const cont = document.getElementById('destacados-lateral');
  if (!cont) return;

  destacadosLateral = await fetchDestacadosLateral();
  window.destacadosLateral = destacadosLateral;
  destLateralOffset = 0;
  renderDestacadosLateral();

  if (!destacadosLateralHooksBound) {
    destacadosLateralHooksBound = true;
    const btnPrev = document.getElementById('destacados-lateral-prev');
    const btnNext = document.getElementById('destacados-lateral-next');

    if (btnPrev) {
      btnPrev.addEventListener('click', () => {
        prevDestacadosLateral();
        resetTimer();
      });
    }
    if (btnNext) {
      btnNext.addEventListener('click', () => {
        nextDestacadosLateral();
        resetTimer();
      });
    }
  }

  clearInterval(destLateralTimer);
  startTimer();
}

document.addEventListener('DOMContentLoaded', initDestacadosLateral);
document.addEventListener('producto:layout-ready', initDestacadosLateral);
window.initDestacadosLateral = initDestacadosLateral;

function startTimer() {
  if (destacadosLateral.length > DEST_LATERAL_VISIBLE) {
    destLateralTimer = setInterval(nextDestacadosLateral, DEST_LATERAL_INTERVAL);
  }
}

function resetTimer() {
    clearInterval(destLateralTimer);
    startTimer();
}