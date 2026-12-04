// Helper global para URL pública de producto (slug preferido, id como fallback).
(function () {
  function productoPublicUrl(prod) {
    const src = prod || {};
    const slug = String(src.slug || src.url_slug || '').trim();
    const idRaw = src.id_producto ?? src.id;
    const id = Number(idRaw);

    if (slug) {
      return '/producto/' + encodeURIComponent(slug);
    }
    if (Number.isFinite(id) && id > 0) {
      return '/producto.php?id=' + encodeURIComponent(String(id));
    }
    return '/catalogo.php';
  }

  window.productoPublicUrl = productoPublicUrl;
})();
