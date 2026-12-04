<?php
/**
 * Página "Nosotros" del tema chincha.
 *
 * Este archivo solo contiene el contenido visual de la página.
 * Se incluye desde /nosotros.php (raíz), que se encarga de cargar
 * la configuración, el header y el footer del tema.
 *
 * No debe accederse directamente por URL.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWeb = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$descripcionWeb = trim((string) ($webConfig['descripcion_web'] ?? ''));
if ($descripcionWeb === '') {
    $descripcionWeb = 'El directorio virtual de Chincha';
}
$descripcionWebEsc = htmlspecialchars($descripcionWeb, ENT_QUOTES, 'UTF-8');
$logoNosotros = trim((string) ($webConfig['url_logo'] ?? ''));
if ($logoNosotros === '' || !is_file(__DIR__ . '/../../../' . ltrim(str_replace('\\', '/', $logoNosotros), '/'))) {
    $logoNosotros = 'img/favicon.webp';
}
$logoNosotrosEsc = htmlspecialchars($logoNosotros, ENT_QUOTES, 'UTF-8');
$urlDirectorio = htmlspecialchars(site_url('directorio'), ENT_QUOTES, 'UTF-8');
$urlAfiliate = htmlspecialchars(site_url('afiliate'), ENT_QUOTES, 'UTF-8');
$urlContacto = htmlspecialchars(site_url('contacto'), ENT_QUOTES, 'UTF-8');
$urlGuia = htmlspecialchars(site_url('guia_turistica'), ENT_QUOTES, 'UTF-8');
$urlEventos = htmlspecialchars(site_url('eventos'), ENT_QUOTES, 'UTF-8');
$urlEmpleos = htmlspecialchars(site_url('empleos'), ENT_QUOTES, 'UTF-8');
$urlMarketplace = htmlspecialchars(site_url('marketplace'), ENT_QUOTES, 'UTF-8');
$urlComunidad = htmlspecialchars(site_url('comunidad'), ENT_QUOTES, 'UTF-8');
$urlCeo = htmlspecialchars(site_url('ceo'), ENT_QUOTES, 'UTF-8');
?>

<style>
  /* ============================================
     NOSOTROS - Estilos específicos de la página
     ============================================ */
  .nosotros-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 18px 20px 50px;
  }

  /* --- Botón Regresar --- */
  .nosotros-page .btn-back-page {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: transparent;
    border: 1px solid var(--color-input-border);
    border-radius: 999px;
    color: var(--color-text-dark);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: background-color .15s ease, border-color .15s ease;
  }
  .nosotros-page .btn-back-page:hover {
    background: var(--color-background);
    border-color: var(--color-primary);
    color: var(--color-primary);
  }

  /* --- Hero --- */
  .nosotros-hero {
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 40px;
    align-items: center;
    margin-top: 24px;
    padding: 44px;
    background: linear-gradient(135deg, var(--color-surface) 0%, #f3f8ec 100%);
    border: 1px solid var(--color-input-border);
    border-radius: 24px;
    position: relative;
    overflow: hidden;
  }
  .nosotros-hero::before {
    content: "";
    position: absolute;
    top: -80px;
    right: -80px;
    width: 240px;
    height: 240px;
    background: radial-gradient(closest-side, rgba(100,168,78,0.18), transparent 70%);
    pointer-events: none;
  }
  .nosotros-hero .eyebrow {
    display: inline-block;
    font-size: 0.78rem;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--color-primary);
    font-weight: 700;
    margin-bottom: 10px;
  }
  .nosotros-hero h1 {
    font-size: 2.4rem;
    line-height: 1.15;
    margin: 0 0 12px;
    color: var(--color-text-dark);
  }
  .nosotros-hero h1 span {
    color: var(--color-primary);
  }
  .nosotros-hero .lead {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--color-secondary);
    margin: 0 0 16px;
  }
  .nosotros-hero p {
    color: var(--color-text-medium);
    line-height: 1.7;
    margin: 0 0 24px;
  }
  .nosotros-hero .hero-cta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
  }
  .nosotros-hero .btn-hero {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.95rem;
    text-decoration: none;
    transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
  }
  .nosotros-hero .btn-hero.primary {
    background: var(--color-primary);
    color: #fff;
    border: 2px solid var(--color-primary);
  }
  .nosotros-hero .btn-hero.outline {
    background: transparent;
    color: var(--color-primary);
    border: 2px solid var(--color-primary);
  }
  .nosotros-hero .btn-hero:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(80, 133, 63, 0.22);
  }
  .nosotros-hero .btn-hero.outline:hover {
    background: var(--color-primary);
    color: #fff;
  }
  .nosotros-hero-img {
    position: relative;
  }
  .nosotros-hero-img img {
    width: 100%;
    height: auto;
    aspect-ratio: 4 / 3;
    object-fit: contain;
    object-position: center;
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 16px 32px rgba(0, 0, 0, 0.14);
    padding: clamp(16px, 4vw, 36px);
    box-sizing: border-box;
  }

  /* --- Sección Pilares --- */
  .nosotros-pilares {
    margin-top: 48px;
    display: flex;
    flex-direction: column;
    gap: 48px;
  }
  .pilares-header {
    text-align: center;
    margin: 0;
    padding: clamp(40px, 5vw, 56px) clamp(18px, 3vw, 28px);
    background: var(--color-surface);
    border: 1px solid var(--color-input-border);
    border-radius: 18px;
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
    box-sizing: border-box;
  }
  .pilares-header h2 {
    font-size: 2rem;
    color: var(--color-text-dark);
    margin: 0 0 8px;
  }
  .pilares-header p {
    color: var(--color-text-medium);
    margin: 0;
    font-size: 1.02rem;
    line-height: 1.55;
  }
  .pilares-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
    margin: 0;
  }
  .pilar-card {
    background: var(--color-surface);
    border: 1px solid var(--color-input-border);
    border-radius: 18px;
    padding: 28px 24px;
    transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
  }
  .pilar-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(80, 133, 63, 0.12);
    border-color: var(--color-primary);
  }
  .pilar-icon {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    margin-bottom: 16px;
    box-shadow: 0 6px 16px rgba(80, 133, 63, 0.25);
  }
  .pilar-card--accent .pilar-icon {
    background: linear-gradient(135deg, #ffc107, #ff9800);
    box-shadow: 0 6px 16px rgba(255, 152, 0, 0.30);
  }
  .pilar-card h3 {
    font-size: 1.1rem;
    color: var(--color-text-dark);
    margin: 0 0 8px;
  }
  .pilar-card p {
    color: var(--color-text-medium);
    line-height: 1.65;
    font-size: 0.95rem;
    margin: 0;
  }

  /* --- CTA final --- */
  .nosotros-cta {
    margin-top: 48px;
    background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-secondary) 100%);
    color: #fff;
    text-align: center;
    padding: 50px 30px;
    border-radius: 24px;
    position: relative;
    overflow: hidden;
  }
  .nosotros-cta::before {
    content: "";
    position: absolute;
    top: -60px;
    left: -60px;
    width: 220px;
    height: 220px;
    background: radial-gradient(closest-side, rgba(255,255,255,0.18), transparent 70%);
    pointer-events: none;
  }
  .nosotros-cta h2 {
    font-size: 1.8rem;
    margin: 0 0 12px;
    color: #fff;
  }
  .nosotros-cta p {
    font-size: 1.02rem;
    line-height: 1.6;
    margin: 0 auto 26px;
    max-width: 620px;
    color: rgba(255,255,255,0.95);
  }
  .cta-actions {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
  }
  .btn-cta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 28px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.95rem;
    text-decoration: none;
    transition: transform .15s ease, background-color .15s ease, border-color .15s ease;
  }
  .btn-cta.primary {
    background: #fff;
    color: var(--color-secondary);
    border: 2px solid #fff;
  }
  .btn-cta.outline {
    background: transparent;
    color: #fff;
    border: 2px solid rgba(255,255,255,0.6);
  }
  .btn-cta:hover {
    transform: translateY(-2px);
  }
  .btn-cta.primary:hover {
    background: #f3f8ec;
  }
  .btn-cta.outline:hover {
    background: rgba(255,255,255,0.12);
    border-color: #fff;
  }

  /* --- Responsive --- */
  @media (max-width: 900px) {
    .nosotros-hero {
      grid-template-columns: 1fr;
      gap: 28px;
      padding: 32px 24px;
    }
    .nosotros-hero-img { order: -1; }
    .nosotros-hero h1 { font-size: 2rem; }
    .pilares-grid { grid-template-columns: repeat(2, 1fr); }
  }

  @media (max-width: 600px) {
    .nosotros-page { padding: 12px 14px 36px; }
    .nosotros-hero {
      padding: 24px 18px;
      border-radius: 18px;
      margin-top: 16px;
    }
    .nosotros-hero h1 { font-size: 1.6rem; }
    .nosotros-hero .lead { font-size: 1rem; }
    .nosotros-pilares {
      margin-top: 48px;
      gap: 48px;
    }
    .pilares-header h2 { font-size: 1.5rem; }
    .pilares-grid { grid-template-columns: 1fr; }
    .nosotros-cta {
      padding: 36px 18px;
      border-radius: 18px;
      margin-top: 48px;
    }
    .nosotros-cta h2 { font-size: 1.4rem; }
  }
</style>

<main class="nosotros-page">
  <!-- ===================== HERO ===================== -->
  <section class="nosotros-hero">
    <div class="nosotros-hero-text">
      <span class="eyebrow">Conócenos</span>
      <h1>Bienvenido a <span><?= $tituloWeb ?></span></h1>
      <p class="lead"><?= $descripcionWebEsc ?></p>
      <p>
        Somos el portal digital de <strong>Chincha</strong>: un espacio para descubrir negocios locales, lugares turísticos, eventos, empleos, noticias y servicios de la comunidad. Conectamos a vecinos, visitantes y emprendedores en una sola plataforma clara y cercana.
      </p>
      <div class="hero-cta">
        <a href="<?= $urlDirectorio ?>" class="btn-hero primary">
          <i class="fas fa-store"></i> Ver directorio
        </a>
        <a href="<?= $urlCeo ?>" class="btn-hero outline">
          <i class="fas fa-user-tie"></i> Conocer al CEO
        </a>
        <a href="<?= $urlAfiliate ?>" class="btn-hero outline">
          <i class="fas fa-handshake"></i> Afíliate
        </a>
      </div>
    </div>
    <div class="nosotros-hero-img">
      <img src="<?= $logoNosotrosEsc ?>" alt="<?= $tituloWeb ?> — Nosotros" width="640" height="480" loading="eager" decoding="async">
    </div>
  </section>

  <!-- ===================== PILARES ===================== -->
  <section class="nosotros-pilares">
    <div class="pilares-header">
      <h2>Lo que nos define</h2>
      <p>Los pilares del portal que acercan Chincha a tu día a día.</p>
    </div>

    <div class="pilares-grid">

      <article class="pilar-card">
        <div class="pilar-icon"><i class="fa-solid fa-store"></i></div>
        <h3>Directorio de negocios</h3>
        <p>
          Encuentra comercios, servicios y afiliados de Chincha con datos de contacto, ubicación y horarios. Si tienes un negocio, <a href="<?= $urlAfiliate ?>">afíliate</a> y haz visible tu marca en el directorio.
        </p>
      </article>

      <article class="pilar-card">
        <div class="pilar-icon"><i class="fa-solid fa-map-location-dot"></i></div>
        <h3>Guía turística</h3>
        <p>
          Explora puntos de interés, rutas y recomendaciones para vivir y conocer Chincha. Una guía pensada para locales y visitantes, disponible en la sección <a href="<?= $urlGuia ?>">Guía turística</a>.
        </p>
      </article>

      <article class="pilar-card pilar-card--accent">
        <div class="pilar-icon"><i class="fa-solid fa-calendar-week"></i></div>
        <h3>Eventos y agenda local</h3>
        <p>
          Mantente al día con lo que ocurre en la provincia: ferias, actividades y convocatorias publicadas en <a href="<?= $urlEventos ?>">Eventos</a>, para que no te pierdas lo que pasa cerca de ti.
        </p>
      </article>

      <article class="pilar-card">
        <div class="pilar-icon"><i class="fa-solid fa-briefcase"></i></div>
        <h3>Bolsa de empleos</h3>
        <p>
          Consulta vacantes locales y postula con facilidad. Negocios y miembros de la comunidad pueden publicar oportunidades de trabajo en <a href="<?= $urlEmpleos ?>">Empleos</a>.
        </p>
      </article>

      <article class="pilar-card">
        <div class="pilar-icon"><i class="fa-solid fa-people-group"></i></div>
        <h3>Comunidad y Marketplace</h3>
        <p>
          Únete a la <a href="<?= $urlComunidad ?>">Comunidad</a> para publicar, participar y aprovechar el <a href="<?= $urlMarketplace ?>">Marketplace</a>: anuncios entre vecinos y afiliados, con contacto directo entre comprador y vendedor.
        </p>
      </article>

      <article class="pilar-card">
        <div class="pilar-icon"><i class="fa-solid fa-heart"></i></div>
        <h3>Hecho para Chincha</h3>
        <p>
          Diseñamos <?= $tituloWeb ?> para la vida cotidiana de nuestra provincia: información útil, herramientas digitales y un espacio donde vecinos, negocios y visitantes se encuentran.
        </p>
      </article>

    </div>
  </section>

  <!-- ===================== CTA FINAL ===================== -->
  <section class="nosotros-cta">
    <h2>Sé parte de <?= $tituloWeb ?></h2>
    <p>
      Explora el directorio, afilia tu negocio o escríbenos si tienes una consulta. Estamos para conectar Chincha, de forma simple y cercana.
    </p>
    <div class="cta-actions">
      <a href="<?= $urlDirectorio ?>" class="btn-cta primary">
        <i class="fas fa-store"></i> Ir al directorio
      </a>
      <a href="<?= $urlContacto ?>" class="btn-cta outline">
        <i class="fas fa-envelope"></i> Contáctanos
      </a>
    </div>
  </section>

</main>
