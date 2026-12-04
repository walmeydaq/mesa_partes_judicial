<?php
/**
 * Aterrizaje 404: enlace no encontrado + promo Comunidad.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWebEsc = htmlspecialchars((string) ($tituloWeb ?? $webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$mensajeEsc = htmlspecialchars((string) ($mensaje ?? 'Este enlace no existe o ya no está disponible.'), ENT_QUOTES, 'UTF-8');
$detalleEsc = htmlspecialchars((string) ($detalle ?? ''), ENT_QUOTES, 'UTF-8');
$rutaSolicitada = trim((string) ($rutaSolicitada ?? ''));
$rutaEsc = $rutaSolicitada !== '' ? htmlspecialchars($rutaSolicitada, ENT_QUOTES, 'UTF-8') : '';

$comuMiembros = (int) ($comuMiembros ?? 0);
$comuPrecio = (float) ($comuPrecio ?? 0);
$comuPrecioMensual = (float) ($comuPrecioMensual ?? 0);
$comuPrecioLabel = 'S/ ' . number_format($comuPrecio, 2) . ' x año';
$comuPrecioMensualLabel = 'S/ ' . number_format($comuPrecioMensual, 2) . ' x mes';
$comuBeneficios = is_array($comuBeneficios ?? null) ? $comuBeneficios : [];
$comuEsMiembro = !empty($comuEsMiembro);
$comuUnido = !empty($comuUnido);
$idUsuario = (int) ($idUsuario ?? 0);

$urlInicio = htmlspecialchars(site_url('/'), ENT_QUOTES, 'UTF-8');
$urlDirectorio = htmlspecialchars(site_url('directorio'), ENT_QUOTES, 'UTF-8');
$urlComunidad = htmlspecialchars(site_url('comunidad'), ENT_QUOTES, 'UTF-8');
$urlRegistro = htmlspecialchars(site_url('registro'), ENT_QUOTES, 'UTF-8');
$urlCuentaComu = htmlspecialchars(site_url_cuenta('comunidad'), ENT_QUOTES, 'UTF-8');

if ($comuBeneficios === []) {
    $comuBeneficios = [
        'Publica contenido en la comunidad y en el feed del portal',
        'Participa automáticamente en los sorteos vigentes',
        'Publica anuncios en el Marketplace',
        'Envía eventos y vacantes de empleo locales',
        'Apoya el directorio digital de Chincha',
    ];
}
$comuBeneficiosCortos = array_slice($comuBeneficios, 0, 4);

$ctaHref = $urlCuentaComu;
$ctaLabel = 'Quiero unirme';
if ($idUsuario > 0) {
    if ($comuEsMiembro) {
        $ctaLabel = 'Ver mi membresía';
    } elseif ($comuUnido) {
        $ctaLabel = 'Completar mi suscripción';
    } else {
        $ctaLabel = 'Unirme ahora';
    }
}
?>
<main class="module-static-page pagina-404">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel pagina-404-panel">
      <div class="pagina-404-hero" aria-labelledby="pagina-404-title">
        <p class="pagina-404-hero__code" aria-hidden="true">404</p>
        <h1 id="pagina-404-title"><?= $mensajeEsc ?></h1>
        <?php if ($rutaEsc !== ''): ?>
        <p class="pagina-404-hero__path"><span>Ruta solicitada:</span> <code><?= $rutaEsc ?></code></p>
        <?php endif; ?>
        <?php if ($detalleEsc !== ''): ?>
        <p class="pagina-404-hero__detalle"><?= $detalleEsc ?></p>
        <?php endif; ?>
        <div class="pagina-404-actions">
          <a href="<?= $urlInicio ?>" class="btn comu-landing-btn comu-landing-btn--outline pagina-404-btn-dark">Ir al inicio</a>
          <a href="<?= $urlDirectorio ?>" class="btn comu-landing-btn comu-landing-btn--outline pagina-404-btn-dark">Ver directorio</a>
        </div>
      </div>

      <section class="comu-landing-hero pagina-404-comu" aria-labelledby="pagina-404-comu-title">
        <div class="comu-landing-hero__text">
          <p class="comu-landing-hero__eyebrow">Mientras estás aquí</p>
          <h2 id="pagina-404-comu-title">Únete a la Comunidad de <?= $tituloWebEsc ?></h2>
          <p>
            Forma parte de la red digital de Chincha: publica, conecta, participa en sorteos
            y apoya el directorio local con membresía mensual o anual.
          </p>
          <div class="comu-landing-hero__meta">
            <span class="comu-landing-stat">
              <i class="fas fa-users" aria-hidden="true"></i>
              <strong><?= (int) $comuMiembros ?></strong>
              <span><?= $comuMiembros === 1 ? 'miembro activo' : 'miembros activos' ?></span>
            </span>
            <?php if ($comuPrecioMensual > 0): ?>
            <span class="comu-landing-price">
              <i class="fas fa-tag" aria-hidden="true"></i>
              <strong><?= htmlspecialchars($comuPrecioMensualLabel, ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
            <?php endif; ?>
            <?php if ($comuPrecio > 0): ?>
            <span class="comu-landing-price">
              <i class="fas fa-tag" aria-hidden="true"></i>
              <strong><?= htmlspecialchars($comuPrecioLabel, ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
            <?php endif; ?>
          </div>
          <?php if ($comuBeneficiosCortos !== []): ?>
          <ul class="pagina-404-beneficios">
            <?php foreach ($comuBeneficiosCortos as $beneficio): ?>
            <li>
              <i class="fas fa-check" aria-hidden="true"></i>
              <span><?= htmlspecialchars((string) $beneficio, ENT_QUOTES, 'UTF-8') ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <div class="comu-landing-cta">
            <a href="<?= $ctaHref ?>" class="btn comu-landing-btn comu-landing-btn--primary"><?= htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <a href="<?= $urlComunidad ?>" class="btn comu-landing-btn comu-landing-btn--outline">Conocer la Comunidad</a>
            <?php if ($idUsuario <= 0): ?>
            <a href="<?= $urlRegistro ?>" class="btn comu-landing-btn comu-landing-btn--outline">Crear cuenta</a>
            <?php elseif (!$comuEsMiembro): ?>
            <a href="<?= $urlCuentaComu ?>" class="btn comu-landing-btn comu-landing-btn--outline">Ir a mi cuenta</a>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </article>
  </div>
</main>
