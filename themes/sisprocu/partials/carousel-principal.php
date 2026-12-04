<?php
declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../../../core/db.php';
}

$banners = [];
try {
    $stmt = $pdo->query("SELECT * FROM banner WHERE estado = 'activo' AND ubicacion = 'principal' ORDER BY orden ASC, id_banner DESC");
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $banners = [];
}
?>

<div class="carousel hero-carousel" id="mainCarousel">
    <?php if (count($banners) > 0): ?>
        <?php foreach ($banners as $index => $ban): ?>
            <?php
                $link = !empty($ban['url_seccion']) ? htmlspecialchars($ban['url_seccion']) : '#';
                $style = empty($ban['url_seccion']) ? 'style="cursor: default;"' : '';
                $activeClass = ($index === 0) ? 'active' : '';
            ?>
            <a href="<?= $link ?>" class="carousel-item <?= $activeClass ?>" <?= $style ?>>
                <img
                    src="<?= htmlspecialchars($ban['url_imagen']) ?>"
                    alt="<?= htmlspecialchars($ban['titulo']) ?>"
                    loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                >
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <a href="#" class="carousel-item active" style="cursor: default;">
            <img src="/img/banner/banner_publicidad1.jpg" alt="Bienvenidos">
        </a>
    <?php endif; ?>

    <?php if (count($banners) > 1): ?>
        <button type="button" class="prev" aria-label="Anterior">&#10094;</button>
        <button type="button" class="next" aria-label="Siguiente">&#10095;</button>
        <div class="carousel-dots" id="carouselDots" aria-label="Paginación del carrusel"></div>
    <?php endif; ?>
</div>
