<?php
declare(strict_types=1);
$currentPage = 'noticias';
require_once 'core/config_load.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/includes/banner_helper.php';
require_once __DIR__ . '/includes/seo_helper.php';

$seoMetaTitle = 'Noticias | ' . ($webConfig['titulo_web'] ?? 'Chincha');
$seoMetaDescription = 'Noticias locales de Chincha: deporte, política, cultura y más.';
$linkCanonical = seo_canonical_listado(site_url('noticias'));

$categorias = noticia_categorias_activas($pdo);
$bannersSidebar = banner_get_por_ubicacion($pdo, 'noticias_sidebar');
$categoriaActual = trim((string) ($_GET['categoria'] ?? ''));
$qActual = trim((string) ($_GET['q'] ?? ''));

$pageStyles = [
    'themes/' . THEME_NAME . '/styles/noticias.css',
    'themes/' . THEME_NAME . '/styles/publicaciones-feed.css',
];
require_once __DIR__ . '/includes/portal_assets.php';
$pageScripts = [
    portal_asset_ver('admin/includes/pagination_admin.js'),
    portal_asset_ver('js/noticias.js'),
];
$bodyPageClass = 'page-noticias';
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Noticias</span>
  </div>
</nav>

<main class="noticias-page" id="noticias-page"
  data-categoria="<?= htmlspecialchars($categoriaActual, ENT_QUOTES, 'UTF-8') ?>"
  data-q="<?= htmlspecialchars($qActual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="noticias-page__panel noticias-panel">
    <div class="noticias-page__inner">
      <div class="noticias-layout">
        <aside class="noticias-sidebar" aria-label="Filtros y publicidad">
          <section class="noticias-filters" aria-labelledby="noticias-filters-title">
            <h2 class="noticias-sidebar__title" id="noticias-filters-title">Filtros</h2>
            <form id="noticias-filter-form" class="noticias-filters__form" action="<?= site_url('noticias') ?>" method="get">
              <label class="noticias-filters__field">
                <span>Buscar</span>
                <input type="search" name="q" id="noticias-q" value="<?= htmlspecialchars($qActual, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar noticias…" autocomplete="off">
              </label>
              <label class="noticias-filters__field">
                <span>Categoría</span>
                <select name="categoria" id="noticias-categoria">
                  <option value="">Todas</option>
                  <?php foreach ($categorias as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['slug'], ENT_QUOTES, 'UTF-8') ?>"<?= $categoriaActual === $cat['slug'] ? ' selected' : '' ?>>
                      <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="noticias-filters__actions">
                <button type="submit" class="noticias-btn noticias-btn--primary">Aplicar</button>
                <a href="<?= site_url('noticias') ?>" class="noticias-btn noticias-btn--ghost" id="noticias-limpiar">Limpiar</a>
              </div>
            </form>
          </section>

          <a
            class="noticias-reporter-btn"
            href="<?= htmlspecialchars(site_url('contacto', ['asunto' => 'Quiero ser reportero']), ENT_QUOTES, 'UTF-8') ?>"
          >
            <i class="fas fa-pen-nib" aria-hidden="true"></i>
            Quiero ser reportero
          </a>

          <?php if ($bannersSidebar !== []): ?>
          <section class="noticias-banners" aria-label="Publicidad">
            <?php foreach ($bannersSidebar as $ban): ?>
              <?php
                $href = (string) ($ban['url_seccion'] ?? '');
                $img = (string) ($ban['url_imagen'] ?? '');
                $tit = (string) ($ban['titulo'] ?? 'Publicidad');
              ?>
              <?php if ($href !== ''): ?>
                <a class="noticias-banner" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" rel="noopener sponsored">
                  <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($tit, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" width="300" height="250">
                </a>
              <?php else: ?>
                <div class="noticias-banner">
                  <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($tit, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" width="300" height="250">
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </section>
          <?php endif; ?>
        </aside>

        <section class="noticias-main" aria-labelledby="noticias-heading">
          <header class="noticias-main__header">
            <div class="noticias-main__intro">
              <h1 class="noticias-main__title" id="noticias-heading">Noticias</h1>
              <p class="noticias-main__subtitle">Información local de Chincha</p>
            </div>
          </header>
          <div id="noticias-list" class="noticias-list" aria-live="polite">
            <div class="section-empty-block" role="status">
              <i class="fa-solid fa-spinner section-empty-block__icon" aria-hidden="true"></i>
              <p class="section-empty-block__text">Cargando noticias...</p>
            </div>
          </div>
          <div id="pagination-container" class="panel-pagination-wrap noticias-pagination" aria-label="Paginación"></div>
        </section>
      </div>
    </div>
  </div>
</main>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>
