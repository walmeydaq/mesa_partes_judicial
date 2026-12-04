<?php
/**
 * Preguntas frecuentes / manual del portal.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWebEsc = htmlspecialchars((string) ($tituloWeb ?? $webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$faqCategorias = is_array($faqCategorias ?? null) ? $faqCategorias : [];
$urlContacto = htmlspecialchars(site_url('contacto'), ENT_QUOTES, 'UTF-8');
$urlComunidad = htmlspecialchars(site_url('comunidad'), ENT_QUOTES, 'UTF-8');
$urlTerminos = htmlspecialchars(site_url('terminos'), ENT_QUOTES, 'UTF-8');
$urlPrivacidad = htmlspecialchars(site_url('privacidad'), ENT_QUOTES, 'UTF-8');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Preguntas frecuentes</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel faq-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Preguntas frecuentes</h1>
      </div>

      <p class="legal-page-panel__intro">
        Manual rápido de <?= $tituloWebEsc ?>: cómo usar la cuenta, el directorio, la comunidad, el marketplace y el resto de módulos.
        Si no encuentras tu duda, escríbenos por <a href="<?= $urlContacto ?>">Contacto</a>.
      </p>

      <?php if ($faqCategorias !== []): ?>
      <nav class="legal-toc faq-toc" aria-label="Índice de temas">
        <p class="legal-toc__title"><i class="fas fa-list" aria-hidden="true"></i> Temas</p>
        <ol class="legal-toc__list">
          <?php foreach ($faqCategorias as $cat): ?>
          <li><a href="#faq-<?= htmlspecialchars((string) $cat['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $cat['titulo'], ENT_QUOTES, 'UTF-8') ?></a></li>
          <?php endforeach; ?>
        </ol>
      </nav>
      <?php endif; ?>

      <div class="faq-search-wrap">
        <label class="visually-hidden" for="faq-search">Buscar en preguntas frecuentes</label>
        <input type="search" id="faq-search" class="faq-search" placeholder="Buscar una duda… (ej. marketplace, sorteos, afiliar)" autocomplete="off">
        <p class="faq-search-empty" id="faq-search-empty" hidden>No hay resultados para esa búsqueda.</p>
      </div>

      <div class="faq-body">
        <?php foreach ($faqCategorias as $cat): ?>
        <?php
          $catId = preg_replace('/[^a-z0-9_-]/i', '', (string) ($cat['id'] ?? '')) ?: 'tema';
          $catTitulo = (string) ($cat['titulo'] ?? 'Tema');
          $catIcon = (string) ($cat['icon'] ?? 'fa-circle-question');
          $items = is_array($cat['items'] ?? null) ? $cat['items'] : [];
        ?>
        <section class="faq-cat" id="faq-<?= htmlspecialchars($catId, ENT_QUOTES, 'UTF-8') ?>" data-faq-cat>
          <h2 class="faq-cat__title">
            <i class="fas <?= htmlspecialchars($catIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
            <?= htmlspecialchars($catTitulo, ENT_QUOTES, 'UTF-8') ?>
          </h2>
          <div class="faq-list">
            <?php foreach ($items as $i => $item): ?>
            <?php
              $q = trim((string) ($item['q'] ?? ''));
              $a = trim((string) ($item['a'] ?? ''));
              if ($q === '' || $a === '') {
                  continue;
              }
              $itemId = 'faq-' . $catId . '-' . ($i + 1);
            ?>
            <details class="faq-item" data-faq-item data-faq-text="<?= htmlspecialchars(mb_strtolower($q . ' ' . $a, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
              <summary id="<?= htmlspecialchars($itemId, ENT_QUOTES, 'UTF-8') ?>">
                <span class="faq-item__q"><?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?></span>
                <i class="fas fa-chevron-down faq-item__chevron" aria-hidden="true"></i>
              </summary>
              <div class="faq-item__a">
                <p><?= htmlspecialchars($a, ENT_QUOTES, 'UTF-8') ?></p>
              </div>
            </details>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endforeach; ?>
      </div>

      <section class="faq-cta" aria-labelledby="faq-cta-title">
        <h2 id="faq-cta-title">¿Sigues con dudas?</h2>
        <p>
          Revisa la <a href="<?= $urlComunidad ?>">Comunidad</a>, los
          <a href="<?= $urlTerminos ?>">Términos</a> y la
          <a href="<?= $urlPrivacidad ?>">Privacidad</a>, o envíanos un mensaje.
        </p>
        <a href="<?= $urlContacto ?>" class="btn faq-cta__btn">Ir a Contacto</a>
      </section>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/preguntas-frecuentes.css'), ENT_QUOTES, 'UTF-8') ?>">
<script src="<?= htmlspecialchars(autoVer('js/preguntas_frecuentes.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
