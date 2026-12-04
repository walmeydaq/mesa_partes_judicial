// --- PRODUCTOS NUEVOS: slider 4 en 4 sobre últimos por fecha_creacion ---

const NUEVOS_VISIBLE = 6;
const NUEVOS_INTERVAL = 17000;   // 15s

let nuevos = [];
let nuevosOffset = 0;
let btnPrevNuevos, btnNextNuevos;
let nuevosTimer = null;

async function fetchNuevos() {
  const res = await fetch('models/productos_nuevos_listar.php');
  if (!res.ok) throw new Error('No se pudo cargar productos nuevos');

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

function renderNuevos() {
  const cont = document.getElementById('nuevos');
  if (!cont) return;

  cont.classList.remove('fade');

  const visibles = nuevos.slice(
    nuevosOffset,
    nuevosOffset + NUEVOS_VISIBLE
  );

  if (!visibles.length) {
    cont.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('No hay productos nuevos para mostrar.', 'fa-solid fa-sparkles')
      : '<p class="empty">No hay productos nuevos para mostrar.</p>';
    if (btnPrevNuevos) btnPrevNuevos.disabled = true;
    if (btnNextNuevos) btnNextNuevos.disabled = true;
    return;
  }

  cont.innerHTML = visibles.map(p => buildHomeProductCardHtml(p)).join('');

  void cont.offsetWidth;
  cont.classList.add('fade');
  if (window.Favoritos) window.Favoritos.syncAll(cont);
  updateNuevosButtons();
}

function updateNuevosButtons() {
  if (!btnPrevNuevos || !btnNextNuevos) return;
  btnPrevNuevos.disabled = (nuevosOffset === 0);
  btnNextNuevos.disabled = (nuevosOffset + NUEVOS_VISIBLE >= nuevos.length);
}

function autoNextNuevos() {
  if (!nuevos.length) return;
  if (nuevos.length <= NUEVOS_VISIBLE) return;

  nuevosOffset += NUEVOS_VISIBLE;

  if (nuevosOffset >= nuevos.length) {
    nuevosOffset = 0;
  }
  renderNuevos();
}

function startNuevosAutoSlider() {
  if (nuevosTimer) clearInterval(nuevosTimer);
  nuevosTimer = setInterval(autoNextNuevos, NUEVOS_INTERVAL);
}

document.addEventListener('DOMContentLoaded', async () => {
  btnPrevNuevos = document.getElementById('nuevos-prev');
  btnNextNuevos = document.getElementById('nuevos-next');

  const cont = document.getElementById('nuevos');
  if (!cont) return;

  try {
    nuevos = await fetchNuevos();
    window.nuevos = nuevos; 

    nuevosOffset = 0;
    renderNuevos();
    startNuevosAutoSlider();   
  } catch (e) {
    console.error(e);
    if (cont) {
      cont.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('No se pudieron cargar los productos nuevos.', 'fa-solid fa-triangle-exclamation')
        : '<p class="empty">No se pudieron cargar los productos nuevos.</p>';
    }
    if (btnPrevNuevos) btnPrevNuevos.disabled = true;
    if (btnNextNuevos) btnNextNuevos.disabled = true;
    return;
  }

  if (btnPrevNuevos) {
    btnPrevNuevos.addEventListener('click', () => {
      if (nuevosOffset === 0) return;
      nuevosOffset -= NUEVOS_VISIBLE;
      if (nuevosOffset < 0) nuevosOffset = 0;
      renderNuevos();
      startNuevosAutoSlider();
    });
  }

  if (btnNextNuevos) {
    btnNextNuevos.addEventListener('click', () => {
      if (nuevosOffset + NUEVOS_VISIBLE >= nuevos.length) return;
      nuevosOffset += NUEVOS_VISIBLE;
      const maxOffset = Math.max(nuevos.length - NUEVOS_VISIBLE, 0);
      if (nuevosOffset > maxOffset) {
        nuevosOffset = maxOffset;
      }
      renderNuevos();
      startNuevosAutoSlider();
    });
  }
});