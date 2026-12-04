<?php
declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../../../core/db.php';
}
require_once __DIR__ . '/../../../models/banner_portada_model.php';

$bannersPortada = $bannersPortada ?? (isset($pdo) ? getBannersPortadaPrincipal($pdo) : []);
?>
<section class="home-directorio-hero home-directorio-hero--carousel" aria-label="Banner principal">
<?php if ($bannersPortada !== []): ?>
  <div class="carousel hero-carousel portada-carousel" id="mainCarousel">
    <?php foreach ($bannersPortada as $index => $ban): ?>
      <?php
        $href = trim((string) ($ban['url_seccion'] ?? ''));
        $active = $index === 0 ? ' active' : '';
        $img = '<img src="' . htmlspecialchars((string) ($ban['url_imagen'] ?? ''), ENT_QUOTES, 'UTF-8')
            . '" alt="' . htmlspecialchars((string) ($ban['titulo'] ?? ''), ENT_QUOTES, 'UTF-8')
            . '" width="1340" height="400" decoding="async" loading="'
            . ($index === 0 ? 'eager' : 'lazy') . '">';
      ?>
      <?php if ($href !== ''): ?>
      <a class="carousel-item<?= $active ?>" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"><?= $img ?></a>
      <?php else: ?>
      <div class="carousel-item<?= $active ?>"><?= $img ?></div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (count($bannersPortada) > 1): ?>
    <button type="button" class="prev" aria-label="Anterior">&#10094;</button>
    <button type="button" class="next" aria-label="Siguiente">&#10095;</button>
    <div class="carousel-dots" aria-label="Paginación del carrusel"></div>
    <?php endif; ?>
  </div>
<?php endif; ?>
</section>
