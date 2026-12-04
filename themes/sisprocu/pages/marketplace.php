<?php
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
/** @var list<array<string,mixed>> $productos */
/** @var list<array<string,mixed>> $categorias */
/** @var array $meta */
/** @var array $cfg */
/** @var string $q */
/** @var int $idCategoria */
/** @var string $condicion */
/** @var int $idDistrito */
/** @var float|null $precioMin */
/** @var float|null $precioMax */
/** @var list<array<string,mixed>> $distritosLista */
$pubMpCuentaUrl = site_url_cuenta('publicar_producto');
$pubMpUrl = !empty($_SESSION['usuario']['id'])
    ? $pubMpCuentaUrl
    : site_url('login', ['redir' => $pubMpCuentaUrl]);
$distritosLista = is_array($distritosLista ?? null) ? $distritosLista : [];
$idDistrito = max(0, (int) ($idDistrito ?? 0));
$precioMin = isset($precioMin) && $precioMin !== '' && $precioMin !== null ? (float) $precioMin : null;
$precioMax = isset($precioMax) && $precioMax !== '' && $precioMax !== null ? (float) $precioMax : null;
$idUsuarioSesion = (int) ($_SESSION['usuario']['id'] ?? 0);
$mpFiltrosActivos = $q !== '' || $idCategoria > 0 || $condicion !== '' || $idDistrito > 0
    || $precioMin !== null || $precioMax !== null;

$fmtPrecioFiltro = static function (?float $v): string {
    if ($v === null) {
        return '';
    }
    if ($v == floor($v)) {
        return (string) (int) $v;
    }
    return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
};
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Marketplace</span>
  </div>
</nav>

<main class="mp-page">
  <div class="mp-page__panel">
    <div class="mp-page__inner">
      <header class="mp-page__header">
        <div class="mp-page__intro">
          <h1 class="mp-page__title">Marketplace</h1>
          <p class="mp-page__subtitle">Compra y vende con nuestra tienda, contacta al vendedor por WhatsApp.</p>
        </div>
        <a href="<?= htmlspecialchars($pubMpUrl, ENT_QUOTES, 'UTF-8') ?>" class="mp-page__cta afiliado-btn-gold">
          <i class="fas fa-plus" aria-hidden="true"></i> Publicar Artículo
        </a>
      </header>

      <?php if (empty($cfg['activo'])): ?>
      <p class="mp-empty">El Marketplace está temporalmente desactivado.</p>
      <?php else: ?>

      <div class="mp-page__layout">
        <aside class="mp-page__sidebar" aria-label="Filtros">
          <form class="mp-filters<?= $mpFiltrosActivos ? ' has-active' : '' ?>" method="get" action="/marketplace" id="mp-filters">
            <div class="mp-filters__head">
              <h2 class="mp-filters__title">Filtros</h2>
              <button type="button" class="mp-filters__toggle" id="mp-filters-toggle" aria-controls="mp-filters-panel" aria-expanded="true" aria-label="Ocultar filtros">
                <i class="fas fa-sliders-h" aria-hidden="true"></i>
                <i class="fas fa-chevron-up" data-mp-filter-icon aria-hidden="true"></i>
              </button>
            </div>
            <div class="mp-filters__panel" id="mp-filters-panel">
            <?php if ((int) ($meta['per_page'] ?? 15) !== 15): ?>
            <input type="hidden" name="per_page" value="<?= (int) $meta['per_page'] ?>">
            <?php endif; ?>
            <label class="mp-filters__field">
              <span class="mp-filters__label">Buscar</span>
              <input type="search" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar…" class="mp-filters__q">
            </label>
            <label class="mp-filters__field">
              <span class="mp-filters__label">Categoría</span>
              <select name="categoria">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                <option value="<?= (int) $cat['id_categoria'] ?>"<?= $idCategoria === (int) $cat['id_categoria'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $cat['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="mp-filters__field">
              <span class="mp-filters__label">Condición</span>
              <select name="condicion">
                <option value="">Todas</option>
                <option value="nuevo"<?= $condicion === 'nuevo' ? ' selected' : '' ?>>Nuevo</option>
                <option value="usado"<?= $condicion === 'usado' ? ' selected' : '' ?>>Usado</option>
              </select>
            </label>
            <label class="mp-filters__field">
              <span class="mp-filters__label">Distrito</span>
              <select name="distrito" id="mp-f-distrito">
                <option value="0">Todos los distritos</option>
                <?php foreach ($distritosLista as $d): ?>
                <option value="<?= (int) $d['id_distrito'] ?>"<?= $idDistrito === (int) $d['id_distrito'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $d['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="mp-filters__field mp-filters__field--precio">
              <span class="mp-filters__label">Precio (S/)</span>
              <div class="mp-filters__precio-row">
                <label class="mp-filters__precio-item">
                  <span class="sr-only">Precio mínimo</span>
                  <input type="number" name="precio_min" id="mp-f-precio-min" min="0" step="0.01" inputmode="decimal"
                         placeholder="Mín." value="<?= htmlspecialchars($fmtPrecioFiltro($precioMin), ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <span class="mp-filters__precio-sep" aria-hidden="true">–</span>
                <label class="mp-filters__precio-item">
                  <span class="sr-only">Precio máximo</span>
                  <input type="number" name="precio_max" id="mp-f-precio-max" min="0" step="0.01" inputmode="decimal"
                         placeholder="Máx." value="<?= htmlspecialchars($fmtPrecioFiltro($precioMax), ENT_QUOTES, 'UTF-8') ?>">
                </label>
              </div>
            </div>
            <div class="mp-filters__actions">
              <button type="submit" class="btn primary">Filtrar</button>
              <a href="/marketplace" class="btn secondary">Limpiar</a>
            </div>
            </div>
          </form>
        </aside>

        <section class="mp-page__results" aria-label="Resultados">
          <?php if (!$productos): ?>
          <div class="mp-empty"><i class="fas fa-box-open" aria-hidden="true"></i><p>No hay anuncios con esos filtros.</p></div>
          <?php else: ?>
          <div class="mp-grid">
            <?php foreach ($productos as $p):
              $esMio = $idUsuarioSesion > 0 && (int) ($p['id_usuario'] ?? 0) === $idUsuarioSesion;
              $idProd = (int) ($p['id_producto'] ?? 0);
              $editarUrl = site_url_cuenta('publicar_producto') . '?id=' . $idProd;
            ?>
            <article class="mp-card<?= !empty($p['destacado']) ? ' mp-card--destacado' : '' ?>">
              <?php if ($esMio): ?>
              <div class="mp-card__more">
                <button type="button" class="mp-card__more-btn" aria-label="Más opciones" aria-haspopup="menu" aria-expanded="false">
                  <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
                <div class="mp-card__more-menu" role="menu" hidden>
                  <a role="menuitem" class="mp-card__more-item" href="<?= htmlspecialchars($editarUrl, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fas fa-pencil-alt" aria-hidden="true"></i> Editar
                  </a>
                </div>
              </div>
              <?php endif; ?>
              <a class="mp-card__link" href="<?= htmlspecialchars((string) $p['url_publica'], ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($p['imagen_principal_url'])): ?>
                <span class="mp-card__media is-loading">
                  <span class="mp-card__loader" aria-hidden="true"><i class="fas fa-spinner fa-spin"></i></span>
                  <img src="<?= htmlspecialchars((string) $p['imagen_principal_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                </span>
                <?php else: ?>
                <div class="mp-card__placeholder"><i class="fas fa-image" aria-hidden="true"></i></div>
                <?php endif; ?>
                <div class="mp-card__body">
                  <h2><?= htmlspecialchars((string) $p['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                  <p class="mp-card__price"><?= htmlspecialchars(marketplace_precio_label($p), ENT_QUOTES, 'UTF-8') ?></p>
                  <p class="mp-card__meta"><?= htmlspecialchars(marketplace_condicion_label((string) ($p['condicion'] ?? 'usado')), ENT_QUOTES, 'UTF-8') ?><?php if (!empty($p['distrito'])): ?> · <?= htmlspecialchars((string) $p['distrito'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></p>
                </div>
              </a>
            </article>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <div
            id="pagination-container"
            class="panel-pagination-wrap mp-page__pagination"
            aria-label="Paginación"
            data-page="<?= (int) ($meta['page'] ?? 1) ?>"
            data-per-page="<?= (int) ($meta['per_page'] ?? 15) ?>"
            data-total-pages="<?= (int) ($meta['total_pages'] ?? 1) ?>"
            data-total-items="<?= (int) ($meta['total_items'] ?? 0) ?>"
          ></div>
        </section>
      </div>

      <?php endif; ?>
    </div>
  </div>
</main>

<script>
window.MARKETPLACE_PAGINATION = <?= json_encode([
    'page' => (int) ($meta['page'] ?? 1),
    'per_page' => (int) ($meta['per_page'] ?? 15),
    'total_pages' => (int) ($meta['total_pages'] ?? 1),
    'total_items' => (int) ($meta['total_items'] ?? 0),
    'query' => $queryBase ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
