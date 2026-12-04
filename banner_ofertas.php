<?php
declare(strict_types=1);

// banner_ofertas.php
    
    require_once __DIR__ . '/models/banner_ofertas_model.php'; 

    if (isset($pdo)) {
        $bannersOfertas = getBannersOfertas($pdo);
    } else {
        $bannersOfertas = [];
    }
?>

<?php if (!empty($bannersOfertas)): ?>
    <section class="home-section home-section--offers">
        <section class="publicidad-ofertas-wrapper">
            <div id="bannerOfertasCarousel">
                <?php foreach ($bannersOfertas as $ban): ?>
                    <div class="banner-item-oferta">
                        <?php if (!empty($ban['url_seccion'])): ?>
                            <a href="<?= htmlspecialchars($ban['url_seccion']) ?>">
                        <?php endif; ?>
                        <img src="<?= htmlspecialchars($ban['url_imagen']) ?>" alt="<?= htmlspecialchars($ban['titulo']) ?>">
                        <?php if (!empty($ban['url_seccion'])): ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </section>
<?php endif; ?>