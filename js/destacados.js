// --- DESTACADOS: slider 4 en 4 sobre máximo 8 productos ---
const DESTACADOS_VISIBLE = 6;
const DESTACADOS_INTERVAL = 15000;

let destacados = [];
let destacadosOffset = 0;
let destacadosTimer = null;
let btnPrevDest = null;
let btnNextDest = null;

function goToProductoDetalle(id, slug = '') {
  if (typeof window.productoPublicUrl === 'function') {
    window.location.href = window.productoPublicUrl({ id, slug });
    return;
  }
  window.location.href = '/producto.php?id=' + encodeURIComponent(id);
}

async function fetchDestacados() {
  const res = await fetch('models/productos_destacados_listar.php');
  if (!res.ok) throw new Error('No se pudo cargar destacados');
  const json = await res.json();

  const items = Array.isArray(json)
    ? json
    : (Array.isArray(json.data) ? json.data : []);

  return items.map(r => {
    const precioOriginal = Number(r.precio);
    const dVal = Number(r.descuento_valor || 0);
    const dTipo = r.descuento_tipo || 'ninguno';
    let precioFinal = precioOriginal;

    if (dTipo === 'soles') precioFinal -= dVal;
    else if (dTipo === 'porcentaje') precioFinal -= (precioOriginal * (dVal / 100));

    let imgUrl = r.url_imagen || 'img/no-image.png';
    
    if (imgUrl && !imgUrl.includes('no-image')) {
        imgUrl = imgUrl.replace(/(\.[\w\d]+)$/i, '_medium$1');
    }

    return {
        id: Number(r.id_producto),
        slug: r.slug || '',
        name: r.nombre,
        categoria: r.categoria ?? '',
        oldPrice: precioOriginal,
        price: precioFinal,
        hasDiscount: dTipo !== 'ninguno' && dVal > 0,
        discountLabel: dTipo === 'porcentaje' ? `-${dVal}%` : `-S/${dVal}`,
        img: imgUrl,
        stock: Number(r.stock ?? 0)
    };
  });
}

function updateDestacadosButtons() {
  if (!btnPrevDest || !btnNextDest) return;

  btnPrevDest.disabled = (destacadosOffset === 0);
  btnNextDest.disabled = (destacadosOffset + DESTACADOS_VISIBLE >= destacados.length);
}

function renderDestacados() {
  const cont = document.getElementById('destacados');
  if (!cont) return;

  cont.classList.remove('fade');

  if (!destacados.length) {
    cont.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('No hay productos destacados para mostrar.', 'fa-solid fa-star')
      : '<p class="empty">No hay productos destacados para mostrar.</p>';
    if (btnPrevDest) btnPrevDest.disabled = true;
    if (btnNextDest) btnNextDest.disabled = true;
    return;
  }

  const visibles = destacados.slice(
    destacadosOffset,
    destacadosOffset + DESTACADOS_VISIBLE
  );

  cont.innerHTML = visibles.map(p => buildHomeProductCardHtml(p)).join('');

  void cont.offsetWidth;
  cont.classList.add('fade');
  if (window.Favoritos) window.Favoritos.syncAll(cont);
  updateDestacadosButtons();
}

function autoNextDestacados() {
  if (!destacados.length) return;
  if (destacados.length <= DESTACADOS_VISIBLE) return;

  destacadosOffset += DESTACADOS_VISIBLE;

  if (destacadosOffset >= destacados.length) {
    destacadosOffset = 0;
  }
  renderDestacados();
}

function startDestacadosAutoSlider() {
  if (destacadosTimer) clearInterval(destacadosTimer);
  destacadosTimer = setInterval(autoNextDestacados, DESTACADOS_INTERVAL);
}

document.addEventListener('DOMContentLoaded', async () => {
  const container = document.getElementById('destacados');
  if (!container) return;

  btnPrevDest = document.getElementById('destacados-prev');
  btnNextDest = document.getElementById('destacados-next');

  try {
    destacados = await fetchDestacados();
    window.destacados = destacados;

    destacadosOffset = 0;
    renderDestacados(); 
    startDestacadosAutoSlider();
  } catch (e) {
    console.error(e);
    const container = document.getElementById('destacados');
    if (container) {
      container.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('No se pudieron cargar los productos destacados.', 'fa-solid fa-triangle-exclamation')
        : '<p class="empty">No se pudieron cargar los productos destacados.</p>';
    }
    if (btnPrevDest) btnPrevDest.disabled = true;
    if (btnNextDest) btnNextDest.disabled = true;
    return;
  }

  if (btnPrevDest) {
    btnPrevDest.addEventListener('click', () => {
      if (destacadosOffset === 0) return;
      destacadosOffset -= DESTACADOS_VISIBLE;
      if (destacadosOffset < 0) destacadosOffset = 0;
      renderDestacados();
      startDestacadosAutoSlider();
    });
  }

  if (btnNextDest) {
    btnNextDest.addEventListener('click', () => {
      if (destacadosOffset + DESTACADOS_VISIBLE >= destacados.length) return;
      destacadosOffset += DESTACADOS_VISIBLE;
      const maxOffset = Math.max(destacados.length - DESTACADOS_VISIBLE, 0);
      if (destacadosOffset > maxOffset) destacadosOffset = maxOffset;
      renderDestacados();
      startDestacadosAutoSlider();
    });
  }
});