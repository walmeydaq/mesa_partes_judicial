<?php
declare(strict_types=1);

$enviosFeatures = [
    [
        'icon' => 'fa-truck-fast',
        'title' => 'Envío a domicilio',
        'text' => 'Llevamos tu pedido hasta tu casa en Chincha y zonas de cobertura.',
    ],
    [
        'icon' => 'fa-store',
        'title' => 'Recojo en tienda',
        'text' => 'Retira tu compra en nuestra sede cuando más te convenga.',
    ],
    [
        'icon' => 'fa-clock',
        'title' => 'Envío programado',
        'text' => 'Elige el día y la franja horaria que prefieras para recibir.',
    ],
    [
        'icon' => 'fa-location-dot',
        'title' => 'Entrega rápida',
        'text' => 'Despachamos tu pedido en el menor tiempo según tu ubicación.',
    ],
];
?>
<section class="home-envios-features" aria-label="Tipos de envío">
    <div class="home-envios-features__inner">
        <?php foreach ($enviosFeatures as $feature): ?>
            <article class="envio-feature-card">
                <div class="envio-feature-card__icon" aria-hidden="true">
                    <i class="fa-solid <?= htmlspecialchars($feature['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                </div>
                <div class="envio-feature-card__body">
                    <h3 class="envio-feature-card__title"><?= htmlspecialchars($feature['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="envio-feature-card__text"><?= htmlspecialchars($feature['text'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
