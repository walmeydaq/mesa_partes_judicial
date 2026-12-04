<?php
/**
 * Mapa del sitio — índice de módulos públicos.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWebEsc = htmlspecialchars((string) ($tituloWeb ?? $webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$mapaSecciones = is_array($mapaSecciones ?? null) ? $mapaSecciones : [];
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Mapa del sitio</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel mapa-sitio-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1><i class="fas fa-sitemap" aria-hidden="true"></i> Mapa del sitio</h1>
      </div>

      <p class="legal-page-panel__intro">
        Todos los módulos y páginas principales de <?= $tituloWebEsc ?>.
        Elige un enlace para ir directamente a esa sección.
      </p>

      <?php if ($mapaSecciones !== []): ?>
      <div class="mapa-sitio-body">
        <?php foreach ($mapaSecciones as $sec): ?>
        <?php
          $secId = preg_replace('/[^a-z0-9_-]/i', '', (string) ($sec['id'] ?? '')) ?: 'seccion';
          $secTitulo = (string) ($sec['titulo'] ?? 'Sección');
          $secIcon = (string) ($sec['icon'] ?? 'fa-folder');
          $items = is_array($sec['items'] ?? null) ? $sec['items'] : [];
          if ($items === []) {
              continue;
          }
        ?>
        <section class="mapa-sitio-sec" id="mapa-<?= htmlspecialchars($secId, ENT_QUOTES, 'UTF-8') ?>">
          <h2 class="mapa-sitio-sec__title">
            <i class="fas <?= htmlspecialchars($secIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
            <?= htmlspecialchars($secTitulo, ENT_QUOTES, 'UTF-8') ?>
          </h2>
          <ul class="mapa-sitio-grid">
            <?php foreach ($items as $item): ?>
            <?php
              $itemTitulo = trim((string) ($item['titulo'] ?? ''));
              $itemUrl = trim((string) ($item['url'] ?? ''));
              $itemIcon = (string) ($item['icon'] ?? 'fa-link');
              $itemDesc = trim((string) ($item['desc'] ?? ''));
              if ($itemTitulo === '' || $itemUrl === '') {
                  continue;
              }
            ?>
            <li>
              <a class="mapa-sitio-card" href="<?= htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8') ?>">
                <span class="mapa-sitio-card__icon" aria-hidden="true">
                  <i class="fas <?= htmlspecialchars($itemIcon, ENT_QUOTES, 'UTF-8') ?>"></i>
                </span>
                <span class="mapa-sitio-card__text">
                  <span class="mapa-sitio-card__title"><?= htmlspecialchars($itemTitulo, ENT_QUOTES, 'UTF-8') ?></span>
                  <?php if ($itemDesc !== ''): ?>
                  <span class="mapa-sitio-card__desc"><?= htmlspecialchars($itemDesc, ENT_QUOTES, 'UTF-8') ?></span>
                  <?php endif; ?>
                </span>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
        </section>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/mapa-sitio.css'), ENT_QUOTES, 'UTF-8') ?>">
