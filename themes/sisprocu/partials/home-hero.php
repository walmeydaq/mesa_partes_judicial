<?php
declare(strict_types=1);

?>
<section class="home-hero" aria-label="Inicio">
    <div class="home-hero__inner container">
        <aside class="hero-categories-panel" aria-label="Categorías">
            <div class="hero-categories-panel__head">
                <i class="fa-solid fa-bars-staggered" aria-hidden="true"></i>
                <span>Categorías</span>
            </div>
            <div class="hero-categories-panel__body">
                <nav id="hero-categories-list" class="hero-categories-list">
                    <p class="hero-categories-loading">Cargando categorías...</p>
                </nav>
                <div id="hero-category-flyout" class="hero-category-flyout" hidden aria-hidden="true"></div>
            </div>
            <a href="/catalogo.php" class="hero-categories-panel__all">Ver todas las categorías</a>
        </aside>
        <div class="hero-banners-panel">
            <div class="banner banner--hero">
                <?php include __DIR__ . '/carousel-principal.php'; ?>
            </div>
        </div>
    </div>
</section>
