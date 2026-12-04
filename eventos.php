<?php
  $currentPage = 'eventos';
  require_once 'core/config_load.php';
  require_once __DIR__ . '/includes/portal_assets.php';
  portal_prepare_page_assets([], portal_styles_celebraciones());
?>
<?php include 'themes/'.THEME_NAME.'/header.php'; ?>

<div class="evento-landing-wrapper">
    
    <div class="evt-landing-banner">
        <h1 class="module-section-title module-section-title--eventos">Celebraciones</h1>
        <p>Encuentra la lista de regalos de una celebración o crea una nueva</p>
    </div>

    <div class="evt-search-container">
        
        <div class="evt-search-box">
            <h2>¿Buscas una celebración?</h2>
            <p>Ingresa el código que te compartieron los organizadores.</p>
            <form action="ver_evento.php" method="GET" class="evt-search-form" id="evt-search-form">
                <input type="text" name="cod" class="evt-input-code" placeholder="Código (Ej: ADA962)" required>
                <button type="submit" class="evt-btn-search">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </form>
        </div>

        <div class="evt-recent-section" id="container-eventos-recientes" style="display:none;">
            <h3 class="module-section-title module-section-title--eventos-recientes evt-section-title">Eventos recientes</h3>
            <div class="evt-recent-grid" id="grid-eventos-recientes"></div>
        </div>

        <div class="evt-options-grid">
            <div class="evt-option-card">

                <div class="evt-promo-container">
                    <h2 class="evt-promo-title">👶🎉 ¡Disfruta tu celebración, nosotros nos encargamos de los regalos!</h2>
                    <p class="evt-promo-text">
                        Sabemos que organizar un <strong>Baby Shower, Revelación de Sexo, Cumple Mes o el Primer Añito</strong> requiere tiempo y amor.<br>
                        💕 ¡No dejes que los regalos sean una preocupación más!<br>
                        En <strong>Ternurita.pe</strong> hemos creado la herramienta perfecta para ti:
                    </p>
                    <ul class="evt-list">
                        <li>🚫 <strong>Adiós a los regalos repetidos:</strong> Selecciona los regalos que deseas recibir a tus gustos.</li>
                        <li>📉 <strong>Tus invitados ahorran:</strong> Obtienen descuentos especiales al reservar el regalo de tu lista.</li>
                        <li>🚚 <strong>Entrega a tu medida:</strong> Tú eliges la fecha exacta y nosotros te llevamos todo junto.</li>
                        <li>🔒 <strong>Privacidad y Control:</strong> Comparte un enlace seguro a tus invitados y verás las reservas en tiempo real.</li>
                    </ul>
                    <div class="evt-bonus-box">
                        🎁 ¡BONUS ESPECIAL!<br>
                        <span style="font-weight: normal;">Crea tu lista de regalos hoy y recibe un <strong>REGALO SORPRESA</strong> de nuestra parte al finalizar.</span>
                    </div>
                        <?php if(isset($_SESSION['usuario'])): ?>
                            <a href="<?= site_url_cuenta('mis_celebraciones') ?>" class="evt-btn">✨ CREAR MI CELEBRACIÓN AHORA</a>
                        <?php else: ?>
                            <a href="registro.php" class="evt-btn">✨ CREAR MI EVENTO AHORA</a>
                        <?php endif; ?>

                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'themes/'.THEME_NAME.'/footer.php'; ?>