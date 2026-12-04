<?php
declare(strict_types=1);
$currentPage = 'guia_turistica';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/guia_turistica_helper.php';
require_once __DIR__ . '/includes/maps_link_helper.php';
require_once __DIR__ . '/includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/includes/guia_card_helper.php';
require_once __DIR__ . '/themes/' . THEME_NAME . '/partials/guia-detail-hero.php';
require_once __DIR__ . '/themes/' . THEME_NAME . '/partials/guia-detail-inicio.php';
require_once __DIR__ . '/themes/' . THEME_NAME . '/partials/guia-videos-gallery.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/guia_asociacion_email_helper.php';
security_session_start();

$guiaSlug = trim((string) ($_GET['slug'] ?? ''));
if ($guiaSlug === '') {
    header('Location: ' . site_url('guia_turistica'));
    exit;
}

require_once __DIR__ . '/core/db.php';

$st = $pdo->prepare("SELECT * FROM guia_punto WHERE estado = 'activo' AND slug = ? LIMIT 1");
$st->execute([$guiaSlug]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    $seoMetaTitle = 'Lugar no encontrado';
    include 'themes/' . THEME_NAME . '/header.php';
    echo '<main class="afiliado-page dir-container"><p>Lugar no encontrado.</p></main>';
    include 'themes/' . THEME_NAME . '/footer.php';
    exit;
}

$idPunto = (int) $row['id_punto'];
$galeria = guia_punto_galeria_listar($pdo, $idPunto, true);
$videos = guia_punto_videos_para_ficha($pdo, $idPunto, $row);
$punto = guia_punto_formatear($row, $galeria, $videos);
$punto['tipo_icono'] = guia_tipo_icono((string) ($punto['tipo'] ?? 'turismo'));
$idUsuarioSesion = directorio_publicacion_usuario_id();
$punto['tiene_gestor'] = (int) ($row['id_usuario'] ?? 0) > 0;
$punto['usuario_logueado'] = $idUsuarioSesion > 0;
$guiaAsociarRedirect = guia_punto_public_url($guiaSlug) . '?asociar=1';
$punto['url_login_asociar'] = site_url('login') . '?redirect=' . rawurlencode($guiaAsociarRedirect);
$abrirModalAsociar = isset($_GET['asociar']) && (string) $_GET['asociar'] === '1' && !$punto['tiene_gestor'];
$guiaAsociarNeedCaptcha = security_login_requires_captcha(
    'guia_asociar_fail',
    (int) ($_SESSION['guia_asociar_attempts'] ?? 0),
    3
);
$guiaSolicitarCooldownRestante = $idUsuarioSesion > 0
    ? guia_solicitar_codigo_cooldown_restante($idPunto)
    : 0;
$guiaSolicitarCooldownTotal = guia_solicitar_codigo_cooldown_segundos();

$guiaPuedePublicar = $idUsuarioSesion > 0
    && (int) ($row['id_usuario'] ?? 0) === $idUsuarioSesion
    && (string) ($row['estado'] ?? '') === 'activo';
$guiaCsrfToken = security_csrf_token();

$seoMetaTitle = ($punto['nombre'] ?? 'Lugar') . ' | Guía Turística | ' . ($webConfig['titulo_web'] ?? '');
$seoMetaDescription = mb_substr(strip_tags((string) ($punto['descripcion'] ?? '')), 0, 155, 'UTF-8');
require_once __DIR__ . '/includes/seo_helper.php';
$baseUrl = seo_base_url();
$linkCanonical = seo_absolute_url(guia_punto_public_url($guiaSlug), $baseUrl);
$seoMetaImage = (string) ($row['url_imagen'] ?? '');
$seoMetaImageAlt = (string) ($punto['nombre'] ?? '');
$seoJsonLd = seo_json_ld_encode([
    seo_schema_tourist_attraction(array_merge($row, $punto), $baseUrl),
    seo_schema_breadcrumb([
        ['name' => 'Inicio', 'url' => $baseUrl],
        ['name' => 'Guía Turística', 'url' => site_url('guia_turistica')],
        ['name' => (string) ($punto['nombre'] ?? 'Lugar'), 'url' => $linkCanonical],
    ], $baseUrl),
]);

$pageStyles = [
    'themes/' . THEME_NAME . '/styles/afiliado-detail.css',
    'themes/' . THEME_NAME . '/styles/afiliado-qr.css',
    'themes/' . THEME_NAME . '/styles/guia-turistica.css',
    'themes/' . THEME_NAME . '/styles/publicaciones-feed.css',
    'themes/' . THEME_NAME . '/styles/cuenta-publicaciones.css',
];
require_once __DIR__ . '/includes/portal_assets.php';
portal_prepare_page_assets(
    portal_merge_scripts(
        [
            portal_asset_ver('admin/includes/pagination_admin.js'),
            portal_asset_ver('js/afiliado_sticky_offset.js'),
            portal_asset_ver('js/publicaciones.js'),
            portal_asset_ver('js/guia_publicacion_composer.js'),
            portal_asset_ver('js/guia_publicaciones_feed.js'),
            portal_asset_ver('themes/' . THEME_NAME . '/assets/vendor/qrcode/qrcode.min.js'),
            portal_asset_ver('js/afiliado_qr.js'),
            portal_asset_ver('js/guia_lugar.js'),
        ]
    ),
    $pageStyles
);
$googleMapsKey = google_maps_api_key();

$nombreEsc = htmlspecialchars((string) $punto['nombre'], ENT_QUOTES, 'UTF-8');
$descHtml = nl2br(htmlspecialchars((string) ($punto['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8'));
$fotosCount = count($punto['imagenes'] ?? []);
$videosGuia = is_array($punto['videos'] ?? null) ? $punto['videos'] : [];
$videosCount = count($videosGuia);
$tieneVideo = $videosCount > 0;
$tieneMaps360 = !empty($punto['tiene_maps_360']) && !empty($punto['maps_360_embed']);
$maps360Embed = $tieneMaps360 ? (string) $punto['maps_360_embed'] : '';
$maps360Share = $tieneMaps360 ? (string) ($punto['url_maps_360'] ?? '') : '';
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<main class="afiliado-page guia-lugar-page" id="guia-lugar-root"
      data-id-punto="<?= (int) $idPunto ?>"
      data-puede-publicar="<?= $guiaPuedePublicar ? '1' : '0' ?>"
      data-abrir-asociar="<?= $abrirModalAsociar ? '1' : '0' ?>"
      data-need-captcha="<?= !empty($guiaAsociarNeedCaptcha) ? '1' : '0' ?>"
      data-solicitar-retry-after="<?= (int) $guiaSolicitarCooldownRestante ?>"
      data-solicitar-cooldown="<?= (int) $guiaSolicitarCooldownTotal ?>"
      data-lat="<?= htmlspecialchars((string) ($punto['latitud'] ?? ''), ENT_QUOTES) ?>"
      data-lng="<?= htmlspecialchars((string) ($punto['longitud'] ?? ''), ENT_QUOTES) ?>"
      data-nombre="<?= $nombreEsc ?>">

  <?php render_guia_detail_hero($punto); ?>

  <div class="afiliado-detail">
    <div class="afiliado-tabs afiliado-tabs--sticky" role="tablist" aria-label="Secciones del punto turístico">
      <div class="guia-lugar-page__inner afiliado-tabs__inner">
        <nav class="afiliado-tabs__nav">
            <button type="button" class="afiliado-tabs__btn is-active" role="tab" id="guia-tab-inicio" aria-selected="true" aria-controls="guia-panel-inicio" data-tab="inicio">Inicio</button>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-acerca" aria-selected="false" aria-controls="guia-panel-acerca" data-tab="acerca">Acerca de</button>
            <?php if ($tieneVideo): ?>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-video" aria-selected="false" aria-controls="guia-panel-video" data-tab="video">Galería de videos</button>
            <?php endif; ?>
            <?php if ($tieneMaps360): ?>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-vista360" aria-selected="false" aria-controls="guia-panel-vista360" data-tab="vista360">Vista 360°</button>
            <?php endif; ?>
            <?php if ($fotosCount > 0): ?>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-galeria" aria-selected="false" aria-controls="guia-panel-galeria" data-tab="galeria">
              Galeria de Fotos
            </button>
            <?php endif; ?>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-ubicacion" aria-selected="false" aria-controls="guia-panel-ubicacion" data-tab="ubicacion">Ubicación</button>
            <button type="button" class="afiliado-tabs__btn" role="tab" id="guia-tab-publicaciones" aria-selected="false" aria-controls="guia-panel-publicaciones" data-tab="publicaciones">Publicaciones</button>
        </nav>
      </div>
    </div>

    <div class="afiliado-tabs__panels">
      <div class="guia-lugar-page__inner">
        <div id="guia-panel-inicio" class="afiliado-tabs__panel is-active" role="tabpanel" aria-labelledby="guia-tab-inicio">
          <div class="afiliado-inicio-grid guia-inicio-pub-grid">
          <?php render_guia_detail_inicio($punto, $nombreEsc, $descHtml, $fotosCount); ?>
            <div class="afiliado-inicio-grid__col afiliado-inicio-grid__col--pub">
              <section class="afiliado-inicio-block afiliado-inicio-block--publicaciones" id="guia-inicio-pub-block">
                <header class="afiliado-inicio-block__head">
                  <h2 class="afiliado-inicio-block__title"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Publicaciones</h2>
                  <button type="button" class="afiliado-inicio-block__link" data-goto-tab="publicaciones">Ver sección <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </header>
                <div class="afiliado-inicio-block__body">
                  <?php if ($guiaPuedePublicar): ?>
                  <div id="guia-inicio-pub-composer-wrap"><?php /* composer injected by JS if needed — use static form */ ?></div>
                  <?php endif; ?>
                  <div id="guia-inicio-pub-feed" class="pub-feed" aria-live="polite">
                    <p class="pub-feed__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando publicaciones…</p>
                  </div>
                </div>
              </section>
            </div>
          </div>
        </div>

        <div id="guia-panel-acerca" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-acerca" hidden>
          <div class="afiliado-panel guia-lugar-panel">
            <h2 class="afiliado-panel__title">Sobre <?= $nombreEsc ?></h2>
            <?php if (trim((string) ($punto['descripcion'] ?? '')) !== ''): ?>
            <div class="guia-lugar-panel__text"><?= $descHtml ?></div>
            <?php else: ?>
            <p class="guia-lugar-panel__empty">Próximamente más información sobre este punto de interés.</p>
            <?php endif; ?>

            <div class="guia-lugar-facts">
              <div class="guia-lugar-fact">
                <span class="guia-lugar-fact__label">Categoría</span>
                <span class="guia-lugar-fact__value">
                  <i class="fa-solid <?= htmlspecialchars((string) $punto['tipo_icono'], ENT_QUOTES) ?>" aria-hidden="true"></i>
                  <?= htmlspecialchars((string) $punto['tipo_label'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>
              <?php if ($punto['latitud'] !== null && $punto['longitud'] !== null): ?>
              <div class="guia-lugar-fact">
                <span class="guia-lugar-fact__label">Coordenadas</span>
                <span class="guia-lugar-fact__value"><?= htmlspecialchars((string) $punto['latitud'], ENT_QUOTES) ?>, <?= htmlspecialchars((string) $punto['longitud'], ENT_QUOTES) ?></span>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($tieneVideo): ?>
        <div id="guia-panel-video" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-video" hidden>
          <div class="afiliado-panel guia-lugar-panel">
            <h2 class="afiliado-panel__title">Galería de videos</h2>
            <p class="guia-lugar-panel__hint">Selecciona un video para reproducirlo aquí o ábrelo en YouTube.</p>
            <?php render_guia_videos_gallery($videosGuia, $nombreEsc, ['mode' => 'full', 'id' => 'guia-yt-gallery-main']); ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($tieneMaps360): ?>
        <div id="guia-panel-vista360" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-vista360" hidden>
          <div class="afiliado-panel guia-lugar-panel">
            <h2 class="afiliado-panel__title">Vista 360°</h2>
            <p class="guia-lugar-panel__hint">Explora el lugar en Google Maps Street View. Arrastra para mirar alrededor.</p>
            <div class="guia-360-wrap" data-chincha-map-host>
              <iframe
                class="guia-360-embed"
                id="guia-360-iframe"
                data-src="<?= htmlspecialchars($maps360Embed, ENT_QUOTES, 'UTF-8') ?>"
                title="Vista 360° de <?= $nombreEsc ?>"
                allow="accelerometer; gyroscope; fullscreen; geolocation"
                allowfullscreen
                loading="lazy"
                referrerpolicy="strict-origin-when-cross-origin"
              ></iframe>
            </div>
            <?php if ($maps360Share !== ''): ?>
            <p class="guia-360-link">
              <a href="<?= htmlspecialchars($maps360Share, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-street-view" aria-hidden="true"></i> Abrir en Google Maps
              </a>
            </p>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($fotosCount > 0): ?>
        <div id="guia-panel-galeria" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-galeria" hidden>
          <div class="afiliado-panel guia-lugar-panel">
            <h2 class="afiliado-panel__title">Galería de fotos</h2>
            <p class="guia-lugar-panel__hint">Haz clic en una imagen para verla en tamaño completo.</p>
            <div class="afiliado-gallery" id="guia-galeria">
              <?php foreach ($punto['imagenes'] as $idx => $imgUrl): ?>
              <button type="button" class="afiliado-gallery__slide" data-src="<?= htmlspecialchars((string) $imgUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver imagen <?= (int) $idx + 1 ?>">
                <img src="<?= htmlspecialchars((string) $imgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $nombreEsc ?>" loading="lazy" decoding="async" width="320" height="200">
              </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div id="guia-panel-ubicacion" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-ubicacion" hidden>
          <div class="afiliado-panel guia-lugar-panel">
            <h2 class="afiliado-panel__title">Ubicación</h2>
            <?php if ($punto['latitud'] !== null && $punto['longitud'] !== null): ?>
            <div class="afiliado-map-wrap">
            <div id="guia-lugar-mapa" class="afiliado-map" role="application" aria-label="Mapa del lugar"></div>
            <?php
                render_maps_action_links(
                    isset($punto['latitud']) ? (float) $punto['latitud'] : null,
                    isset($punto['longitud']) ? (float) $punto['longitud'] : null
                );
            ?>
            </div>
            <ul class="afiliado-contact-list guia-lugar-contact">
              <li>
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <div>
                  <strong>Coordenadas GPS</strong><br>
                  <?= htmlspecialchars((string) $punto['latitud'], ENT_QUOTES) ?>, <?= htmlspecialchars((string) $punto['longitud'], ENT_QUOTES) ?>
                </div>
              </li>
            </ul>
            <?php else: ?>
            <p class="guia-lugar-panel__empty">Ubicación no registrada para este punto.</p>
            <?php endif; ?>
          </div>
        </div>

        <div id="guia-panel-publicaciones" class="afiliado-tabs__panel" role="tabpanel" aria-labelledby="guia-tab-publicaciones" hidden>
          <div class="afiliado-panel afiliado-panel--publicaciones guia-lugar-panel">
            <h2 class="afiliado-panel__title">Publicaciones</h2>
            <?php if ($guiaPuedePublicar):
                $guiaAvatar = guia_imagen_url($punto['url_imagen'] ?? null);
                $guiaInitial = mb_strtoupper(mb_substr((string) ($punto['nombre'] ?? 'G'), 0, 1, 'UTF-8'), 'UTF-8');
            ?>
            <div class="afiliado-pub-composer-wrap">
              <div id="guia-pub-msg" class="panel-message" style="display:none;" role="alert"></div>
              <div class="cuenta-pub-composer" id="guia-pub-composer">
                <h3 class="cuenta-pub-composer__title">Crear publicación</h3>
                <form id="guia-pub-form" class="cuenta-pub-composer__form" enctype="multipart/form-data">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($guiaCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="id_publicacion" id="guia-pub-id" value="0">
                  <input type="hidden" name="imagen_actual" id="guia-pub-imagen-actual" value="">
                  <input type="hidden" name="tipo_autor" value="guia">
                  <input type="hidden" name="id_punto" value="<?= (int) $idPunto ?>">
                  <input type="hidden" name="id_afiliado" value="0">
                  <div class="cuenta-pub-composer__head">
                    <div class="cuenta-pub-composer__avatar-wrap" aria-hidden="true">
                      <?php if ($guiaAvatar !== '/img/imagen-no-disponible.webp'): ?>
                      <img src="<?= htmlspecialchars($guiaAvatar, ENT_QUOTES) ?>" alt="" class="cuenta-pub-composer__avatar">
                      <?php else: ?>
                      <span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial"><?= htmlspecialchars($guiaInitial, ENT_QUOTES) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="cuenta-pub-composer__meta">
                      <span class="cuenta-pub-composer__autor-label">Publicando como</span>
                      <span class="cuenta-pub-composer__autor-name"><?= $nombreEsc ?></span>
                    </div>
                  </div>
                  <label class="sr-only" for="guia-pub-contenido">Contenido</label>
                  <textarea id="guia-pub-contenido" name="contenido" rows="2" maxlength="2000" required placeholder="¿Qué novedades de <?= $nombreEsc ?> quieres compartir?"></textarea>
                  <div id="guia-pub-preview" class="cuenta-pub-preview" hidden></div>
                  <div class="cuenta-pub-composer__actions">
                    <div class="cuenta-pub-composer__actions-left">
                      <label for="guia-pub-imagen" class="cuenta-pub-composer__tool" title="Foto"><i class="fa-solid fa-image" aria-hidden="true"></i><span class="sr-only">Foto</span></label>
                      <input type="file" id="guia-pub-imagen" name="imagen" accept="image/jpeg,image/png,image/webp" class="cuenta-pub-composer__file" hidden>
                    </div>
                    <div class="cuenta-pub-composer__footer">
                      <button type="submit" class="cuenta-pub-composer__submit" id="guia-pub-submit" disabled>Publicar</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            <?php endif; ?>
            <div id="guia-pub-feed" class="pub-feed" aria-live="polite">
              <p class="pub-feed__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando publicaciones…</p>
            </div>
            <div id="guia-pub-pagination" class="panel-pagination-wrap" role="navigation" aria-label="Paginación de publicaciones"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php
$guiaSolicitudEmailPrefill = '';
if ($idUsuarioSesion > 0 && !empty($_SESSION['usuario']['email'])) {
    $guiaSolicitudEmailPrefill = strtolower(trim((string) $_SESSION['usuario']['email']));
}
?>
<div id="guia-asociar-modal" class="guia-asociar-modal" hidden role="dialog" aria-modal="true" aria-labelledby="guia-asociar-title">
  <div class="guia-asociar-modal__backdrop" data-guia-asociar-close aria-hidden="true"></div>
  <div class="guia-asociar-modal__box">
    <button type="button" class="guia-asociar-modal__close" data-guia-asociar-close aria-label="Cerrar">&times;</button>
    <h2 id="guia-asociar-title" class="guia-asociar-modal__title">Gestionar perfil del punto</h2>

    <div id="guia-asociar-panel-codigo" class="guia-asociar-modal__panel">
      <p class="guia-asociar-modal__intro">Ingresa el código de asociación que te proporcionó la administración para vincular este lugar a tu cuenta.</p>
      <form id="guia-asociar-form" class="guia-asociar-modal__form" novalidate>
        <label for="guia-asociar-codigo" class="guia-asociar-modal__label">Código de asociación</label>
        <input type="text" id="guia-asociar-codigo" name="codigo" class="guia-asociar-modal__input" maxlength="16" autocomplete="off" inputmode="text" placeholder="Ej: AB12CD34" required>
        <div id="guia-asociar-captcha-wrap" class="guia-asociar-modal__captcha" hidden>
          <label for="guia-asociar-captcha" class="guia-asociar-modal__label">Código de seguridad</label>
          <div class="guia-asociar-modal__captcha-row">
            <img src="/includes/captcha.php" alt="Código de verificación" id="guia-asociar-captcha-img" width="120" height="40" loading="lazy">
            <button type="button" id="guia-asociar-captcha-refresh" class="guia-asociar-modal__captcha-refresh" title="Generar otro código" aria-label="Generar otro código">&#x21bb;</button>
            <input type="text" id="guia-asociar-captcha" name="captcha" class="guia-asociar-modal__captcha-input" maxlength="12" autocomplete="off" spellcheck="false" placeholder="Código">
          </div>
        </div>
        <p id="guia-asociar-msg" class="guia-asociar-modal__msg" hidden role="alert"></p>
        <div class="guia-asociar-modal__actions">
          <button type="button" class="btn btn-secondary" data-guia-asociar-close>Cancelar</button>
          <button type="submit" class="btn btn-primary" id="guia-asociar-submit">Asociar perfil</button>
        </div>
      </form>
      <div class="guia-asociar-modal__divider">
        <p class="guia-asociar-modal__hint">¿Aún no tienes código?</p>
        <button type="button" class="btn btn-secondary guia-asociar-modal__btn-solicitar" id="guia-asociar-show-solicitud">Solicitar código</button>
      </div>
    </div>

    <div id="guia-asociar-panel-solicitud" class="guia-asociar-modal__panel" hidden>
      <p class="guia-asociar-modal__intro">Indica tu correo para solicitar el código de asociación de este punto. La administración recibirá tus datos y te contactará.</p>
      <form id="guia-solicitar-codigo-form" class="guia-asociar-modal__form" novalidate>
        <label for="guia-solicitar-email" class="guia-asociar-modal__label">Correo electrónico</label>
        <input type="email" id="guia-solicitar-email" name="email" class="guia-asociar-modal__input" maxlength="255" autocomplete="email" placeholder="tu@correo.com" required value="<?= htmlspecialchars($guiaSolicitudEmailPrefill, ENT_QUOTES, 'UTF-8') ?>">
        <p id="guia-solicitar-msg" class="guia-asociar-modal__msg" hidden role="alert"></p>
        <div class="guia-asociar-modal__actions">
          <button type="button" class="btn btn-secondary" id="guia-solicitar-back">Volver</button>
          <button type="submit" class="btn btn-primary" id="guia-solicitar-submit">Enviar solicitud</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
window.initGuiaLugarGoogleMap = function () {
  window.__guiaLugarGoogleMapsReady = true;
  if (typeof window._onGuiaLugarGoogleMapsReady === 'function') {
    window._onGuiaLugarGoogleMapsReady();
  }
};
</script>
<?php google_maps_enqueue('initGuiaLugarGoogleMap'); ?>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>
