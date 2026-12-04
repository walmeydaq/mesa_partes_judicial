let ofertaPage = 1;
let ofertaLoading = false;
let ofertaHasMore = true;

function ofertasPageActive() {
    return !!(document.getElementById('lista-ofertas') || document.getElementById('ofertas-loader'));
}

async function cargarOfertas() {
    if (!ofertasPageActive() || ofertaLoading || !ofertaHasMore) return;
    ofertaLoading = true;
    const loader = document.getElementById('ofertas-loader');
    if (loader) loader.style.display = 'block';

    try {
        const res = await fetch(`models/ofertas_listar.php?page=${ofertaPage}`);
        const data = await res.json();

        if (data.ok) {
            const cont = document.getElementById('lista-ofertas');

            if (ofertaPage === 1 && (!data.productos || data.productos.length === 0)) {
                cont.innerHTML = typeof buildSectionEmptyBlock === 'function'
                    ? buildSectionEmptyBlock('No hay ofertas disponibles en este momento.', 'fa-solid fa-tags')
                    : '<p class="empty">No hay ofertas disponibles en este momento.</p>';
                ofertaHasMore = false;
                hideOfertasEnd();
                return;
            }

            hideOfertasEnd();
            // Sincronizar productos con el carrito global para que addToCart funcione
            if (!window.loadedProducts) window.loadedProducts = [];
            
            data.productos.forEach(p => {
                // Normalización de datos para compatibilidad con el carrito
                const pNorm = normalizarProductoOferta(p);
                if(!window.loadedProducts.some(x => x.id === pNorm.id)) {
                    window.loadedProducts.push(pNorm);
                }
                cont.appendChild(crearTarjetaOferta(pNorm));
            });

            if (window.Favoritos) window.Favoritos.syncAll(cont);

            ofertaHasMore = data.hasMore;
            ofertaPage++;

            const endEl = document.getElementById('ofertas-end');
            if (!ofertaHasMore && endEl) {
                endEl.classList.remove('is-hidden');
            }
        }
    } catch (e) { console.error('Error al cargar ofertas:', e); }
    
    ofertaLoading = false;
    if (loader) loader.style.display = 'none';
}

function hideOfertasEnd() {
    const endEl = document.getElementById('ofertas-end');
    if (endEl) endEl.classList.add('is-hidden');
}

// Función auxiliar para normalizar los datos según el estándar de tu web
function normalizarProductoOferta(p) {
    const precioOrig = Number(p.precio);
    const dVal = Number(p.descuento_valor);
    const precioFin = p.descuento_tipo === 'porcentaje' 
        ? precioOrig - (precioOrig * (dVal/100)) 
        : precioOrig - dVal;

    return {
        id: Number(p.id_producto),
        slug: p.slug || '',
        name: p.nombre,
        categoria: p.categoria_nombre ?? p.categoria ?? '',
        oldPrice: precioOrig,
        price: precioFin,
        img: p.url_imagen,
        hasDiscount: true,
        discountLabel: p.descuento_tipo === 'porcentaje' ? `-${dVal}%` : `-S/${dVal}`,
        stock: Number(p.stock ?? 0)
    };
}

function crearTarjetaOferta(p) {
    if (typeof window.buildHomeProductCardHtml === 'function') {
        const wrap = document.createElement('div');
        wrap.innerHTML = window.buildHomeProductCardHtml(p).trim();
        return wrap.firstElementChild;
    }

    const div = document.createElement('div');
    div.className = 'producto js-product-card';
    div.dataset.productId = String(p.id);
    if (p.slug) div.dataset.productSlug = String(p.slug);

    div.innerHTML = `
        <div class="catalogo-card-img">
            <div class="badge-discount-circle" style="position:absolute; top:10px; left:10px; background:var(--color-desc-badge); color:#fff; width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.8rem; font-weight:bold; z-index:5; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
                ${p.discountLabel}
            </div>
            ${(window.Favoritos ? window.Favoritos.buildHeartButton(p.id) : '')}
            <img src="${p.img}" alt="${p.name}" loading="lazy">
        </div>
        <div class="catalogo-card-body">
            <div class="catalogo-card-name">${p.name}</div>
            ${p.categoria ? `<div class="catalogo-card-category">${p.categoria}</div>` : ''}
            ${typeof window.buildCardPriceMetaHtml === 'function'
              ? window.buildCardPriceMetaHtml(p)
              : ''}
            ${typeof window.buildCardCartFoot === 'function'
              ? window.buildCardCartFoot(p.id)
              : ''}
        </div>
    `;
    return div;
}

// Inicializar Scroll Infinito
document.addEventListener('DOMContentLoaded', () => {
    if (!ofertasPageActive()) return;
    cargarOfertas();
    window.addEventListener('scroll', () => {
        if (!ofertasPageActive()) return;
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 600) {
            cargarOfertas();
        }
    });
});