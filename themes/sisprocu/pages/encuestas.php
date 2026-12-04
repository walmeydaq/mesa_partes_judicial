<?php
declare(strict_types=1);
$ambitoFiltro = trim((string) ($_GET['ambito'] ?? ''));
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Encuestas</span>
  </div>
</nav>

<main class="encuestas-page">
  <div class="encuestas-page__panel">
    <div class="encuestas-page__inner">
      <header class="encuestas-page__header">
        <div class="encuestas-page__intro">
          <h1 class="encuestas-page__title">Encuestas</h1>
          <p class="encuestas-page__subtitle">
            Participa en sondeos sobre temas de Chincha y ayúdanos a mejorar el portal. Se requiere cuenta iniciada.
          </p>
        </div>
      </header>

      <div class="enc-tabs" role="tablist">
        <a class="enc-tab<?= $ambitoFiltro === '' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(site_url('encuestas'), ENT_QUOTES, 'UTF-8') ?>">Todas</a>
        <a class="enc-tab<?= $ambitoFiltro === 'publico' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(site_url('encuestas') . '?ambito=publico', ENT_QUOTES, 'UTF-8') ?>">Temas públicos</a>
        <a class="enc-tab<?= $ambitoFiltro === 'portal' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(site_url('encuestas') . '?ambito=portal', ENT_QUOTES, 'UTF-8') ?>">Sobre el portal</a>
      </div>

      <div id="enc-list" class="enc-list" data-ambito="<?= htmlspecialchars($ambitoFiltro, ENT_QUOTES, 'UTF-8') ?>" aria-live="polite">
        <div class="section-empty-block" role="status">
          <i class="fa-solid fa-spinner section-empty-block__icon" aria-hidden="true"></i>
          <p class="section-empty-block__text">Cargando encuestas...</p>
        </div>
      </div>
      <div id="pagination-container" class="panel-pagination-wrap encuestas-page__pagination" aria-label="Paginación de encuestas"></div>
    </div>
  </div>
</main>

<script>
  window.ENC_PUBLIC = {
    api: '/models/encuesta_model.php',
    baseDetalle: <?= json_encode(site_url('encuesta'), JSON_UNESCAPED_UNICODE) ?>
  };
</script>
