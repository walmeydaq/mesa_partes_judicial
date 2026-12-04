// js/search.js – Buscador en cabecera con categoría y enlace a catálogo

const API_CATEGORIAS = "/models/catalogo_categorias.php";

let headerSearchProducts = null;
let headerSearchInitialized = false;
let headerCategoriasLoaded = false;

/**
 * Función auxiliar para eliminar tildes y diacríticos (Insensible a tildes)
 */
function normalizeString(str) {
  if (!str) return "";
  return str
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase();
}

async function fetchHeaderCategorias() {
  const res = await fetch(API_CATEGORIAS);
  if (!res.ok) return [];
  const data = await res.json();
  return Array.isArray(data) ? data : (data.categorias || []);
}

async function loadHeaderCategoriasSelect() {
  const sel = document.getElementById("header-search-categoria");
  if (!sel || headerCategoriasLoaded) return;

  try {
    const cats = await fetchHeaderCategorias();
    while (sel.options.length > 1) {
      sel.remove(1);
    }
    cats.forEach((c) => {
      const opt = document.createElement("option");
      opt.value = String(c.id_categoria);
      opt.textContent = c.nombre;
      opt.dataset.slug = c.slug || '';
      sel.appendChild(opt);
    });
    headerCategoriasLoaded = true;
  } catch (e) {
    console.error("Error cargando categorías en cabecera", e);
  }
}

// Cargar productos específicamente para el buscador
async function loadHeaderSearchProducts() {
  if (headerSearchProducts && headerSearchProducts.length) return headerSearchProducts;

  try {
    const params = new URLSearchParams();
    params.set("page", "1");
    params.set("per_page", "200");

    const res = await fetch("/models/productos_detalle.php?" + params.toString());
    if (!res.ok) throw new Error("No se pudo cargar productos para búsqueda");

    const json = await res.json();

    const arr = Array.isArray(json)
      ? json
      : json && Array.isArray(json.productos)
        ? json.productos
        : [];

    headerSearchProducts = arr.map((r) => {
      const precioOriginal = Number(r.precio ?? r.price ?? 0);
      const dVal = Number(r.descuento_valor || 0);
      const dTipo = r.descuento_tipo || "ninguno";
      let precioFinal = precioOriginal;

      if (dTipo === "soles") {
        precioFinal = precioOriginal - dVal;
      } else if (dTipo === "porcentaje") {
        precioFinal = precioOriginal - precioOriginal * (dVal / 100);
      }

      return {
        id: Number(r.id_producto ?? r.id),
        slug: r.slug ?? r.url_slug ?? '',
        id_categoria: Number(r.id_categoria ?? 0),
        name: r.nombre ?? r.name ?? "",
        id_interno: r.id_interno != null ? String(r.id_interno) : "",
        description: r.descripcion ?? "",
        oldPrice: precioOriginal,
        price: precioFinal,
        hasDiscount: dTipo !== "ninguno" && dVal > 0,
        discountLabel: dTipo === "porcentaje" ? `-${dVal}%` : `-S/${dVal}`,
        img: r.url_imagen ?? r.img ?? "",
        categoria: r.categoria ?? r.category ?? "",
      };
    });
  } catch (err) {
    console.error("Error cargando productos para búsqueda", err);
    headerSearchProducts = [];
  }
  return headerSearchProducts;
}

function getSelectedCategoryId() {
  const sel = document.getElementById("header-search-categoria");
  if (!sel || !sel.value) return null;
  const n = parseInt(sel.value, 10);
  return Number.isNaN(n) || n <= 0 ? null : n;
}

function productMatchesCategory(p, catId) {
  if (catId == null) return true;
  return Number(p.id_categoria) === Number(catId);
}

function goToCatalogoSearch() {
  const input = document.getElementById("header-search");
  const cat = document.getElementById("header-search-categoria");
  const q = input ? input.value.trim() : "";
  const c = cat && cat.value ? cat.value : "";
  const cSlug = cat && cat.selectedOptions && cat.selectedOptions[0]
    ? (cat.selectedOptions[0].dataset.slug || '')
    : '';
  const params = new URLSearchParams();
  if (q) params.set("q", q);
  const target = new URL(cSlug ? `/categoria/${encodeURIComponent(cSlug)}` : "/catalogo.php", window.location.origin);
  if (!cSlug && c) params.set("categoria", c);
  const qs = params.toString();
  if (qs) target.search = qs;
  window.location.href = target.href;
}

function attachHeaderSearchEvents() {
  if (headerSearchInitialized) return;

  const input = document.getElementById("header-search");
  const resultsBox = document.getElementById("header-search-results");
  const catSelect = document.getElementById("header-search-categoria");
  const btnSubmit = document.getElementById("header-search-submit");

  if (!input || !resultsBox) return;

  headerSearchInitialized = true;

  loadHeaderCategoriasSelect();

  async function handleInput() {
    const termRaw = input.value.trim();
    const term = normalizeString(termRaw);
    const catId = getSelectedCategoryId();

    if (!term) {
      resultsBox.style.display = "none";
      resultsBox.innerHTML = "";
      return;
    }

    if (!headerSearchProducts) {
      resultsBox.innerHTML = '<div class="search-result-empty">Cargando...</div>';
      resultsBox.style.display = "block";
    }

    const products = await loadHeaderSearchProducts();

    if (!products.length) {
      resultsBox.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('No se encontraron productos.', 'fa-solid fa-magnifying-glass', 'section-empty-block--compact')
        : '<div class="search-result-empty">No se encontraron productos</div>';
      resultsBox.style.display = "block";
      return;
    }

    const filtered = products
      .filter((p) => productMatchesCategory(p, catId))
      .filter(
        (p) =>
          normalizeString(p.name).includes(term) ||
          (p.categoria && normalizeString(p.categoria).includes(term)) ||
          (p.description && normalizeString(p.description).includes(term)) ||
          normalizeString(p.id_interno || "").includes(term)
      )
      .slice(0, 8);

    if (!filtered.length) {
      resultsBox.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('Sin resultados para tu búsqueda.', 'fa-solid fa-magnifying-glass', 'section-empty-block--compact')
        : '<div class="search-result-empty">Sin resultados</div>';
      resultsBox.style.display = "block";
      return;
    }

    resultsBox.innerHTML = filtered
      .map(
        (p) => `
      <div class="search-result-item" data-id="${p.id}" data-slug="${String(p.slug || '').replace(/"/g, '&quot;')}" style="position: relative;">
        <div style="position: relative; width: 50px; height: 50px; flex-shrink: 0;">
          <img src="${p.img}" alt="${p.name}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;">
          ${p.hasDiscount ? `
            <div style="position: absolute; top: -5px; left: -5px; background: var(--color-desc-badge); color: #fff; width: 22px; height: 22px; border-radius: 50%; font-size: 0.6rem; display: flex; align-items: center; justify-content: center; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 2;">
              -
            </div>` : ""}
        </div>
        <div class="search-result-info" style="display: flex; flex-direction: column; margin-left: 10px; justify-content: center;">
          <span class="search-result-name" style="font-size: 0.9rem; font-weight: 500;">${p.name}</span>
          <div class="search-result-price-wrapper" style="display: flex; align-items: baseline; gap: 6px;">
            ${p.hasDiscount ? `
              <span class="search-result-price search-result-price--discount" style="color: var(--color-desc-badge); font-weight: bold; font-size: 0.85rem;">
                S/ ${p.price.toFixed(2)}
              </span>
              <span class="search-result-price-old" style="text-decoration: line-through; color: #9ca3af; font-size: 0.75rem;">
                S/ ${p.oldPrice.toFixed(2)}
              </span>
            ` : `
              <span class="search-result-price" style="font-size: 0.85rem; font-weight: bold;">S/ ${p.price.toFixed(2)}</span>
            `}
          </div>
        </div>
      </div>
    `
      )
      .join("");
    resultsBox.style.display = "block";

    resultsBox.querySelectorAll(".search-result-item").forEach((el) => {
      el.addEventListener("click", () => {
        const id = el.getAttribute("data-id");
        const slug = el.getAttribute("data-slug") || '';
        if (typeof window.productoPublicUrl === 'function') {
          window.location.href = window.productoPublicUrl({ id, slug });
        } else {
          window.location.href = "/producto.php?id=" + encodeURIComponent(id);
        }
      });
    });
  }

  input.addEventListener("input", () => {
    if (input._searchTimer) clearTimeout(input._searchTimer);
    input._searchTimer = setTimeout(handleInput, 200);
  });

  input.addEventListener("focus", handleInput);

  input.addEventListener("keydown", (ev) => {
    if (ev.key === "Enter") {
      ev.preventDefault();
      goToCatalogoSearch();
    }
  });

  if (catSelect) {
    catSelect.addEventListener("change", () => {
      if (input.value.trim()) handleInput();
    });
  }

  if (btnSubmit) {
    btnSubmit.addEventListener("click", () => goToCatalogoSearch());
  }

  document.addEventListener("click", (ev) => {
    const pill = document.querySelector(".header-search-pill");
    if (
      ev.target === input ||
      resultsBox.contains(ev.target) ||
      (catSelect && ev.target === catSelect) ||
      (btnSubmit && ev.target.closest("#header-search-submit")) ||
      (pill && pill.contains(ev.target))
    ) {
      return;
    }
    resultsBox.style.display = "none";
  });
}

document.addEventListener("DOMContentLoaded", attachHeaderSearchEvents);
