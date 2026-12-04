// --- PRODUCTOS POR CATEGORÍAS DESTACADAS: réplica exacta de diseño de nuevos ---

const PROD_CAT_VISIBLE = 6;
const PROD_CAT_INTERVAL = 17000; // Mismo intervalo que nuevos_productos.js

let prodCatDest = [];
let prodCatOffset = 0;
let btnPrevPC, btnNextPC;
let prodCatTimer = null;

// Lógica de extracción (Mantenemos tu endpoint específico)
async function fetchProductosPorCatDestacada() {
  const res = await fetch('models/productos_categorias_destacadas.php');
  if (!res.ok) throw new Error('No se pudo cargar productos de categorías');

  const json = await res.json();
  const items = Array.isArray(json) ? json : (Array.isArray(json.data) ? json.data : []);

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
        categoria: r.categoria_nombre ?? r.categoria ?? '',
        oldPrice: precioOriginal,
        price: precioFinal,
        hasDiscount: dTipo !== 'ninguno' && dVal > 0,
        discountLabel: dTipo === 'porcentaje' ? `-${dVal}%` : `-S/${dVal}`,
        img: imgUrl,
        stock: Number(r.stock ?? 0)
    };
  });
}

// Renderizado: Réplica exacta de renderNuevos()
function renderProdCatDest() {
  const cont = document.getElementById('prod-cat-destacados');
  const header = document.getElementById('header-prod-cat-dest');
  if (!cont) return;

  cont.classList.remove('fade');

  const visibles = prodCatDest.slice(
    prodCatOffset,
    prodCatOffset + PROD_CAT_VISIBLE
  );

  if (!visibles.length) {
    cont.style.display = 'none';
    if (header) header.style.display = 'none';
    return;
  }

  // Activar visualización idéntica
  cont.style.display = 'grid'; 
  if (header) header.style.display = 'flex';

  cont.innerHTML = visibles.map(p => buildHomeProductCardHtml(p)).join('');

  void cont.offsetWidth;
  cont.classList.add('fade');
  if (window.Favoritos) window.Favoritos.syncAll(cont);
  updatePCButtons();
}

function updatePCButtons() {
  if (!btnPrevPC || !btnNextPC) return;
  btnPrevPC.disabled = (prodCatOffset === 0);
  btnNextPC.disabled = (prodCatOffset + PROD_CAT_VISIBLE >= prodCatDest.length);
}

function autoNextProdCat() {
  if (!prodCatDest.length) return;
  if (prodCatDest.length <= PROD_CAT_VISIBLE) return;

  prodCatOffset += PROD_CAT_VISIBLE;

  if (prodCatOffset >= prodCatDest.length) {
    prodCatOffset = 0;
  }
  renderProdCatDest();
}

function startProdCatAutoSlider() {
  if (prodCatTimer) clearInterval(prodCatTimer);
  prodCatTimer = setInterval(autoNextProdCat, PROD_CAT_INTERVAL);
}

document.addEventListener('DOMContentLoaded', async () => {
  btnPrevPC = document.getElementById('prod-cat-prev');
  btnNextPC = document.getElementById('prod-cat-next');

  const cont = document.getElementById('prod-cat-destacados');
  if (!cont) return;

  try {
    prodCatDest = await fetchProductosPorCatDestacada();
    
    // Sincronizar con el carrito global
    if (!window.loadedProducts) window.loadedProducts = [];
    prodCatDest.forEach(p => {
        if(!window.loadedProducts.some(x => x.id === p.id)) window.loadedProducts.push(p);
    });

    prodCatOffset = 0;
    renderProdCatDest();
    startProdCatAutoSlider();   
  } catch (e) {
    console.error(e);
    if (cont) cont.style.display = 'none';
    return;
  }

  if (btnPrevPC) {
    btnPrevPC.addEventListener('click', () => {
      if (prodCatOffset === 0) return;
      prodCatOffset -= PROD_CAT_VISIBLE;
      if (prodCatOffset < 0) prodCatOffset = 0;
      renderProdCatDest();
      startProdCatAutoSlider();
    });
  }

  if (btnNextPC) {
    btnNextPC.addEventListener('click', () => {
      if (prodCatOffset + PROD_CAT_VISIBLE >= prodCatDest.length) return;
      prodCatOffset += PROD_CAT_VISIBLE;
      const maxOffset = Math.max(prodCatDest.length - PROD_CAT_VISIBLE, 0);
      if (prodCatOffset > maxOffset) prodCatOffset = maxOffset;
      renderProdCatDest();
      startProdCatAutoSlider();
    });
  }
});