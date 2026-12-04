<?php
/**
 * Landing promocional pública de la Comunidad.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWebEsc = htmlspecialchars((string) ($tituloWeb ?? $webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$comuMiembros = (int) ($comuMiembros ?? 0);
$comuPrecio = (float) ($comuPrecio ?? 0);
$comuPrecioMensual = (float) ($comuPrecioMensual ?? 0);
$comuPrecioLabel = 'S/ ' . number_format($comuPrecio, 2) . ' x año';
$comuPrecioMensualLabel = 'S/ ' . number_format($comuPrecioMensual, 2) . ' x mes';
$comuBeneficios = is_array($comuBeneficios ?? null) ? $comuBeneficios : [];
$comuEsMiembro = !empty($comuEsMiembro);
$comuUnido = !empty($comuUnido);
$idUsuario = (int) ($idUsuario ?? 0);

$urlRegistro = htmlspecialchars(site_url('registro'), ENT_QUOTES, 'UTF-8');
$urlCuentaComu = htmlspecialchars(site_url_cuenta('comunidad'), ENT_QUOTES, 'UTF-8');
$urlLoginNext = htmlspecialchars(site_url('login', ['redir' => '/cuenta/comunidad']), ENT_QUOTES, 'UTF-8');

$miembrosLabel = $comuMiembros === 1
    ? '1 miembro activo'
    : number_format($comuMiembros, 0, '.', ',') . ' miembros activos';

if ($comuBeneficios === []) {
    $comuBeneficios = [
        'Publica contenido en la comunidad y en el feed del portal',
        'Participa automáticamente en los sorteos vigentes',
        'Publica anuncios en el Marketplace',
        'Envía eventos y vacantes de empleo locales',
        'Apoya el directorio digital de Chincha',
    ];
}

$ctaHref = $urlCuentaComu;
$ctaLabel = 'Quiero unirme';
$ctaSecHref = $urlRegistro;
$ctaSecLabel = 'Crear cuenta';

if ($idUsuario > 0) {
    $ctaHref = $urlCuentaComu;
    $ctaSecHref = $urlCuentaComu;
    if ($comuEsMiembro) {
        $ctaLabel = 'Ver mi membresía';
        $ctaSecLabel = 'Ir a mi cuenta';
    } elseif ($comuUnido) {
        $ctaLabel = 'Completar mi suscripción';
        $ctaSecLabel = 'Ver estado de membresía';
    } else {
        $ctaLabel = 'Unirme ahora';
        $ctaSecLabel = 'Gestionar membresía';
    }
}
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Comunidad</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel comu-landing-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Comunidad</h1>
      </div>

      <p class="legal-page-panel__intro">
        Forma parte de la red digital de Chincha en <?= $tituloWebEsc ?>: publica, conecta y participa en sorteos con membresía mensual o anual.
      </p>

      <section class="comu-landing-hero" aria-labelledby="comu-landing-hero-title">
        <div class="comu-landing-hero__text">
          <p class="comu-landing-hero__eyebrow">Membresía mensual o anual</p>
          <h2 id="comu-landing-hero-title">Comunidad Digital de Chincha</h2>
          <p>
            La Comunidad te da voz en el portal: publica novedades, ofrece productos en el Marketplace,
            propone eventos o vacantes y entra a los sorteos. Todo pensado para vecinos, emprendedores y negocios locales.
          </p>
          <div class="comu-landing-hero__meta">
            <span class="comu-landing-stat" aria-label="<?= htmlspecialchars($miembrosLabel, ENT_QUOTES, 'UTF-8') ?>">
              <i class="fas fa-users" aria-hidden="true"></i>
              <strong id="comu-miembros-count"><?= (int) $comuMiembros ?></strong>
              <span><?= $comuMiembros === 1 ? 'miembro activo' : 'miembros activos' ?></span>
            </span>
            <?php if ($comuPrecioMensual > 0 || $comuPrecio > 0): ?>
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
            <?php endif; ?>
          </div>
          <div class="comu-landing-cta">
            <a href="<?= $ctaHref ?>" class="btn comu-landing-btn comu-landing-btn--primary"><?= htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php if ($idUsuario <= 0): ?>
            <a href="<?= $ctaSecHref ?>" class="btn comu-landing-btn comu-landing-btn--outline"><?= htmlspecialchars($ctaSecLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php elseif (!$comuEsMiembro): ?>
            <a href="<?= $ctaSecHref ?>" class="btn comu-landing-btn comu-landing-btn--outline"><?= htmlspecialchars($ctaSecLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
          </div>
          <?php if ($comuEsMiembro): ?>
          <p class="comu-landing-note comu-landing-note--ok"><i class="fas fa-circle-check" aria-hidden="true"></i> Ya eres miembro activo. ¡Gracias por apoyar Chincha.pe!</p>
          <?php elseif ($comuUnido): ?>
          <p class="comu-landing-note"><i class="fas fa-clock" aria-hidden="true"></i> Ya iniciaste tu unión: completa el pago en tu cuenta para verificar la membresía.</p>
          <?php else: ?>
          <p class="comu-landing-note">Puedes unirte desde tu cuenta y luego subir el comprobante Yape/Plin para activar tu membresía.</p>
          <?php endif; ?>
        </div>
      </section>

      <section class="comu-landing-section" aria-labelledby="comu-beneficios-title">
        <header class="comu-landing-section__head">
          <h2 id="comu-beneficios-title">Beneficios de la membresía</h2>
          <p>Todo lo que desbloqueas al suscribirte a la Comunidad.</p>
        </header>
        <ul class="comu-landing-benefits">
          <?php foreach ($comuBeneficios as $beneficio): ?>
          <li>
            <i class="fas fa-check" aria-hidden="true"></i>
            <span><?= htmlspecialchars((string) $beneficio, ENT_QUOTES, 'UTF-8') ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="comu-landing-section" aria-labelledby="comu-pilares-title">
        <header class="comu-landing-section__head">
          <h2 id="comu-pilares-title">Qué puedes hacer como miembro</h2>
          <p>Herramientas del portal pensadas para la vida cotidiana en Chincha.</p>
        </header>
        <div class="comu-landing-grid">
          <article class="comu-landing-card">
            <div class="comu-landing-card__icon"><i class="fas fa-pen-to-square" aria-hidden="true"></i></div>
            <h3>Publicaciones</h3>
            <p>Comparte novedades y contenidos a nombre de tu usuario en el feed de la comunidad.</p>
          </article>
          <article class="comu-landing-card">
            <div class="comu-landing-card__icon"><i class="fas fa-store" aria-hidden="true"></i></div>
            <h3>Marketplace</h3>
            <p>Publica anuncios de productos o artículos y contacta compradores con cuenta iniciada.</p>
          </article>
          <article class="comu-landing-card">
            <div class="comu-landing-card__icon"><i class="fas fa-gift" aria-hidden="true"></i></div>
            <h3>Sorteos</h3>
            <p>Recibe ticket automático en sorteos vigentes y participa de las dinámicas del portal.</p>
          </article>
          <article class="comu-landing-card">
            <div class="comu-landing-card__icon"><i class="fas fa-calendar-week" aria-hidden="true"></i></div>
            <h3>Eventos y empleos</h3>
            <p>Propón eventos locales y publica vacantes para conectar con más vecinos y negocios.</p>
          </article>
        </div>
      </section>

      <section class="comu-landing-cta-final" aria-labelledby="comu-final-title">
        <h2 id="comu-final-title">Sé parte de los <?= (int) $comuMiembros ?> miembros</h2>
        <p>
          Únete a la Comunidad de <?= $tituloWebEsc ?> y ayuda a potenciar el directorio digital de Chincha.
          <?php if ($comuPrecioMensual > 0 || $comuPrecio > 0): ?>
          Membresía disponible en dos periodos:
          <?php if ($comuPrecioMensual > 0): ?>
          <strong><?= htmlspecialchars($comuPrecioMensualLabel, ENT_QUOTES, 'UTF-8') ?></strong>
          <?php endif; ?>
          <?php if ($comuPrecioMensual > 0 && $comuPrecio > 0): ?><span class="comu-landing-price-sep"> · </span><?php endif; ?>
          <?php if ($comuPrecio > 0): ?>
          <strong><?= htmlspecialchars($comuPrecioLabel, ENT_QUOTES, 'UTF-8') ?></strong>
          <?php endif; ?>.
          <?php endif; ?>
        </p>
        <div class="comu-landing-cta">
          <a href="<?= $ctaHref ?>" class="btn comu-landing-btn comu-landing-btn--light"><?= htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') ?></a>
          <?php if ($idUsuario <= 0): ?>
          <a href="<?= $urlLoginNext ?>" class="btn comu-landing-btn comu-landing-btn--ghost">Iniciar sesión</a>
          <?php endif; ?>
        </div>
      </section>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/comunidad.css'), ENT_QUOTES, 'UTF-8') ?>">
