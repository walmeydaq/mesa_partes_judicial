<?php
declare(strict_types=1);

/**
 * Página de contenido estático con panel al ancho de /sorteos.
 * Variables: $moduleStaticTitle, $moduleStaticHtml, $moduleStaticBreadcrumb (opcional, default = título)
 */
$moduleStaticBreadcrumb = $moduleStaticBreadcrumb ?? ($moduleStaticTitle ?? '');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current"><?= htmlspecialchars((string) $moduleStaticBreadcrumb, ENT_QUOTES, 'UTF-8') ?></span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel">
      <h1><?= htmlspecialchars((string) ($moduleStaticTitle ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
      <?= $moduleStaticHtml ?? '' ?>
    </article>
  </div>
</main>
