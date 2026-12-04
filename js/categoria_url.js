(() => {
  function cleanSlug(value) {
    return String(value || '').trim();
  }

  function categoriaPublicUrl({ id, slug, subId, subSlug } = {}) {
    const catSlug = cleanSlug(slug);
    const subCatSlug = cleanSlug(subSlug);
    const catId = Number(id || 0);
    const subcategoriaId = Number(subId || 0);

    if (catSlug) {
      if (subCatSlug) {
        return `/categoria/${encodeURIComponent(catSlug)}/${encodeURIComponent(subCatSlug)}`;
      }
      return `/categoria/${encodeURIComponent(catSlug)}`;
    }

    const params = new URLSearchParams();
    if (catId > 0) params.set('categoria', String(catId));
    if (subcategoriaId > 0) params.set('subcategoria', String(subcategoriaId));
    const qs = params.toString();
    return `/catalogo.php${qs ? `?${qs}` : ''}`;
  }

  window.categoriaPublicUrl = categoriaPublicUrl;
})();
