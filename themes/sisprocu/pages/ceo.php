<?php
/**
 * Perfil público del CEO. Incluido desde /ceo.php.
 * Hero (nombre, lead, intro, chips + fotos) desde BD/img/ceo; el resto es contenido fijo.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once dirname(__DIR__, 3) . '/includes/ceo_helper.php';

/** @var PDO $pdo */
$tituloWebPlain = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$tituloWeb = htmlspecialchars($tituloWebPlain, ENT_QUOTES, 'UTF-8');
$urlNosotros = htmlspecialchars(site_url('nosotros'), ENT_QUOTES, 'UTF-8');
$urlDirectorio = htmlspecialchars(site_url('directorio'), ENT_QUOTES, 'UTF-8');
$urlContacto = htmlspecialchars(site_url('contacto'), ENT_QUOTES, 'UTF-8');
$urlComunidad = htmlspecialchars(site_url('comunidad'), ENT_QUOTES, 'UTF-8');

$ceo = ceo_contenido_cargar($pdo);
$ceoPerfilEsc = htmlspecialchars(ceo_perfil_preview_url(), ENT_QUOTES, 'UTF-8');
$ceoGaleria = ceo_galeria_listar();

$ceoNombre = htmlspecialchars((string) ($ceo['nombre'] ?? 'Walter Almeyda'), ENT_QUOTES, 'UTF-8');
$ceoLeadHtml = ceo_html_con_destacado(
    (string) ($ceo['lead'] ?? ''),
    (string) ($ceo['lead_destacado'] ?? '')
);
$ceoIntroPlano = ceo_texto_con_titulo((string) ($ceo['intro'] ?? ''), $tituloWebPlain);
$ceoIntroHtml = ceo_html_con_destacado($ceoIntroPlano, (string) ($ceo['intro_destacado'] ?? ''));

$chipIcons = ['fa-solid fa-code', 'fa-solid fa-building', 'fa-solid fa-server'];
$chips = [];
foreach ([1, 2, 3] as $i) {
    $t = trim((string) ($ceo['chip' . $i] ?? ''));
    if ($t !== '') {
        $chips[] = [
            'icon' => $chipIcons[$i - 1],
            'texto' => $t,
        ];
    }
}
?>

<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="<?= $urlNosotros ?>">Nosotros</a>
    <span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">CEO</span>
  </div>
</nav>

<main class="ceo-page">
  <section class="ceo-hero" aria-labelledby="ceo-name">
    <div class="ceo-hero__photo">
      <div class="ceo-avatar-ring">
        <img
          class="ceo-avatar"
          src="<?= $ceoPerfilEsc ?>"
          alt="<?= $ceoNombre ?>, CEO de <?= $tituloWeb ?>"
          width="528"
          height="528"
          loading="eager"
          decoding="async"
        >
      </div>
    </div>
    <div class="ceo-hero__copy">
      <h1 id="ceo-name"><?= $ceoNombre ?></h1>
      <p class="ceo-eyebrow">CEO de <?= $tituloWeb ?></p>
      <p class="ceo-lead"><?= $ceoLeadHtml ?></p>
      <p class="ceo-intro"><?= $ceoIntroHtml ?></p>
      <?php if ($chips !== []): ?>
      <ul class="ceo-chips" aria-label="Datos clave">
        <?php foreach ($chips as $chip): ?>
          <li>
            <i class="<?= htmlspecialchars($chip['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
            <?= htmlspecialchars($chip['texto'], ENT_QUOTES, 'UTF-8') ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </section>

  <section class="ceo-grid" aria-labelledby="ceo-historia-title">
    <header class="ceo-section-head ceo-section-head--block">
      <h2 id="ceo-historia-title">El camino</h2>
      <p>Mi código, mi trabajo y un compromiso con Chincha que no se negocia.</p>
    </header>
    <div class="ceo-cards">
      <article class="ceo-card">
        <div class="ceo-card__icon" aria-hidden="true"><i class="fa-solid fa-laptop-code"></i></div>
        <h3>Aplicaciones web y móviles</h3>
        <p>
          Programo aplicaciones web y móviles. Cada línea de
          <?= $tituloWeb ?> nace de ese oficio: construir software que la gente pueda usar de verdad,
          en el navegador y en el bolsillo.
        </p>
      </article>
      <article class="ceo-card">
        <div class="ceo-card__icon" aria-hidden="true"><i class="fa-solid fa-briefcase"></i></div>
        <h3>SISMYPE y soporte</h3>
        <p>
          Con SISMYPE, mi empresa, doy soporte de sistemas a más de 500 empresas en el Perú.
          Esa disciplina —atender, resolver y no soltar el problema— es la misma con la que sostengo el portal.
        </p>
      </article>
      <article class="ceo-card">
        <div class="ceo-card__icon" aria-hidden="true"><i class="fa-solid fa-futbol"></i></div>
        <h3>Deporte y tecnología</h3>
        <p>
          El fútbol y la tecnología son mis dos pasiones. En la cancha aprendo equipo, ritmo y resiliencia;
          en la pantalla, a transformar ideas en herramientas. Las dos se parecen: hay que entrenar todos los días.
        </p>
      </article>
      <article class="ceo-card">
        <div class="ceo-card__icon" aria-hidden="true"><i class="fa-solid fa-heart"></i></div>
        <h3>Chinchano de corazón</h3>
        <p>
          Me dicen «El Chalan». No construyo el portal desde afuera. Lo hago porque Chincha es mi casa.
          Quiero que un negocio, un evento o una noticia local tengan el mismo brillo digital que cualquier capital.
        </p>
      </article>
    </div>
  </section>

  <section class="ceo-quote" aria-labelledby="ceo-quote-title">
    <h2 id="ceo-quote-title" class="sr-only">Propósito</h2>
    <blockquote>
      <p>
        Chincha no tiene que esperar a que la tecnología llegue de otra ciudad.
        Podemos construirla aquí, con talento local, constancia y el orgullo de ser chinchano.
      </p>
      <footer>— <?= $ceoNombre ?></footer>
    </blockquote>
  </section>

  <section class="ceo-fortaleza" aria-labelledby="ceo-fortaleza-title">
    <h2 id="ceo-fortaleza-title">Superación y fortaleza</h2>
    <p>
      Programar, impulsar SISMYPE con soporte a cientos de empresas y, al mismo tiempo, levantar un portal
      para mi provincia no es un atajo: es mi ritmo de vida. La fortaleza no es no cansarse,
      sino volver a empezar al día siguiente. Así nació <?= $tituloWeb ?>: con pasos diarios, sin esperar
      permiso para soñar en grande por Chincha.
    </p>
    <p>
      Mi mensaje a quien emprende o estudia en la provincia es simple: el origen no limita el alcance.
      Si el código se escribe en Chincha, Chincha también puede ser vanguardia.
    </p>
  </section>

  <?php if ($ceoGaleria !== []): ?>
  <section class="ceo-gallery-block" aria-labelledby="ceo-gallery-title">
    <header class="ceo-section-head">
      <h2 id="ceo-gallery-title">Galería</h2>
      <p>Un vistazo más cercano. Pulsa una foto para ampliarla.</p>
    </header>
    <div class="ceo-gallery" role="list">
      <?php foreach ($ceoGaleria as $i => $item): ?>
        <?php
          $srcEsc = htmlspecialchars((string) ($item['url'] ?? ''), ENT_QUOTES, 'UTF-8');
          $n = $i + 1;
        ?>
        <button
          type="button"
          class="ceo-gallery__card"
          role="listitem"
          style="--i: <?= (int) $i ?>;"
          data-ceo-lightbox
          data-src="<?= $srcEsc ?>"
          aria-label="Ampliar foto <?= $n ?> de la galería"
        >
          <img src="<?= $srcEsc ?>" alt="Galería de <?= $ceoNombre ?>, foto <?= $n ?>" width="480" height="640" loading="lazy" decoding="async">
        </button>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="ceo-cta">
    <h2>Chincha primero</h2>
    <p>
      Este portal es mi proyecto: decidí construir la ciudad digital que quiero ver.
      Únete a la Comunidad para impulsarlo, explora <?= $tituloWeb ?> o vuelve a Nosotros.
    </p>
    <div class="ceo-cta__actions">
      <a class="ceo-btn ceo-btn--primary" href="<?= $urlComunidad ?>"><i class="fas fa-users" aria-hidden="true"></i> Unirme a la Comunidad</a>
      <a class="ceo-btn ceo-btn--ghost" href="<?= $urlDirectorio ?>"><i class="fas fa-store" aria-hidden="true"></i> Ver directorio</a>
      <a class="ceo-btn ceo-btn--ghost" href="<?= $urlNosotros ?>"><i class="fas fa-handshake" aria-hidden="true"></i> Nosotros</a>
      <a class="ceo-btn ceo-btn--ghost" href="<?= $urlContacto ?>"><i class="fas fa-envelope" aria-hidden="true"></i> Contacto</a>
    </div>
  </section>
</main>

<div id="ceo-lightbox" class="ceo-lightbox" hidden role="dialog" aria-modal="true" aria-label="Foto ampliada">
  <div class="ceo-lightbox__backdrop" data-ceo-lightbox-close></div>
  <div class="ceo-lightbox__box">
    <button type="button" class="ceo-lightbox__close" data-ceo-lightbox-close aria-label="Cerrar">
      <i class="fas fa-times" aria-hidden="true"></i>
    </button>
    <img id="ceo-lightbox-img" class="ceo-lightbox__img" alt="">
  </div>
</div>
