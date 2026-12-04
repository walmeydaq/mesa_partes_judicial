<?php
declare(strict_types=1);

// banner_pie.php

require_once __DIR__ . '/models/banner_pie_model.php'; 

if (isset($pdo)) {
    $bannersPie = getBannersPie($pdo);
} else {
    $bannersPie = [];
}

$normalizeBannerUrl = static function (string $url): string {
    $url = trim($url);

    if ($url === '') {
        return '';
    }

    if (strncmp($url, '#', 1) === 0) {
        return $url;
    }

    if (preg_match('/^(https?:)?\/\//i', $url) === 1) {
        return $url;
    }

    if (preg_match('/^(javascript|data|vbscript):/i', $url) === 1) {
        return '';
    }

    return '/' . ltrim($url, '/');
};
?>

<style>
    /* Contenedor principal */
    .publicidad-pie-wrapper {
        max-width: 1200px;
        margin: 8px auto 10px;
        padding: 0 15px;
        box-sizing: border-box;
        overflow: hidden;
    }

    /* Escritorio */
    .banner-item-pie-carousel {
        width: 650px; 
        height: 150px;
        margin: 0 10px;
        outline: none;
    }

    .banner-item-pie-carousel img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 8px;
        display: block;
    }

    /* Móvil: Ajuste para evitar que se agrande con múltiples imágenes */
    @media (max-width: 768px) {
        .publicidad-pie-wrapper {
            padding: 0 10px;
            margin: 6px auto 8px;
        }

        /* Forzamos al contenedor de Slick a no estirarse */
        #bannerPieCarousel .slick-track {
            display: flex;
            align-items: center;
        }

        .banner-item-pie-carousel {
            width: 100% !important; /* Forzamos ancho completo del dispositivo */
            height: auto !important; /* Eliminamos los 150px de escritorio */
            margin: 0;
            padding: 0 5px; 
        }
        
        .banner-item-pie-carousel img {
            width: 100% !important;
            height: auto !important;
            /* Esta proporción (650/150) mantiene la forma alargada sin distorsión */
            aspect-ratio: 650 / 150; 
            object-fit: cover;
            border-radius: 6px;
        }

        .slick-dots {
            bottom: -20px;
        }
    }
</style>

<?php if (!empty($bannersPie)): ?>
    <section class="publicidad-pie-wrapper">
        <div id="bannerPieCarousel">
            <?php foreach ($bannersPie as $ban): ?>
                <div class="banner-item-pie-carousel">
                    <?php if (!empty($ban['url_seccion'])): ?>
                        <a href="<?= htmlspecialchars($normalizeBannerUrl((string)$ban['url_seccion']), ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <img
                        src="<?= htmlspecialchars($normalizeBannerUrl((string)($ban['url_imagen'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)($ban['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        loading="lazy"
                        decoding="async"
                    >
                    <?php if (!empty($ban['url_seccion'])): ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>