<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/clima_chincha_helper.php';
$climaPortadaResumen = clima_chincha_obtener_resumen_portada();
?>
<section class="home-section home-section--portada-grid" aria-label="Contenido destacado">
  <button
    type="button"
    class="home-portada-scroll-btn home-portada-scroll-btn--up"
    id="btn-home-portada-up"
    hidden
    aria-label="Volver al banner principal"
    title="Volver arriba"
  >
    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
  </button>
  <div class="container">
    <div class="home-portada-grid home-portada-grid--3col">
      <div class="home-portada-grid__col home-portada-grid__col--left">
        <section class="home-portada-block home-portada-block--recomendados" id="home-block-recomendados" aria-labelledby="recomendados-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="recomendados-title">
              <i class="fa-solid fa-star" aria-hidden="true"></i> ¡Recomendados!
            </h2>
            <a href="<?= site_url('directorio') ?>" class="home-portada-block__link">Ver directorio <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body home-portada-block__body--carousel">
            <div class="dir-carousel-wrap">
              <button type="button" class="dir-carousel__nav dir-carousel__nav--prev" id="dir-rec-prev" aria-label="Anterior" disabled>&#8249;</button>
              <div class="dir-carousel" id="dir-recomendados" role="list"></div>
              <button type="button" class="dir-carousel__nav dir-carousel__nav--next" id="dir-rec-next" aria-label="Siguiente">&#8250;</button>
            </div>
          </div>
        </section>

        <section class="home-portada-block" id="home-block-empleos" aria-labelledby="home-empleos-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-empleos-title">
              <i class="fa-solid fa-briefcase" aria-hidden="true"></i> Empleos
            </h2>
            <a href="<?= site_url('empleos') ?>" class="home-portada-block__link">Ver todos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-empleos-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando vacantes…</p>
          </div>
        </section>

        <section class="home-portada-block" id="home-block-eventos" aria-labelledby="home-eventos-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-eventos-title">
              <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Eventos
            </h2>
            <a href="<?= site_url('eventos_locales') ?>" class="home-portada-block__link">Ver todos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-eventos-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando eventos…</p>
          </div>
        </section>

        <section class="home-portada-block" id="home-block-alertas" aria-labelledby="home-alertas-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-alertas-title">
              <i class="fa-solid fa-bell" aria-hidden="true"></i> Alerta Ciudadana
            </h2>
            <a href="<?= site_url('alertas_ciudadanas') ?>" class="home-portada-block__link">Ver mapa <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-alertas-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando alertas…</p>
          </div>
        </section>
      </div>

      <div class="home-portada-grid__col home-portada-grid__col--pub">
        <section class="home-portada-block home-portada-block--publicaciones" aria-labelledby="pub-feed-heading">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="pub-feed-heading">
              <i class="fa-solid fa-newspaper" aria-hidden="true"></i> Publicaciones Comunidad
            </h2>
          </header>
          <div class="home-portada-block__body home-portada-block__body--pub">
            <?php
            require_once __DIR__ . '/../../../includes/usuario_avatar_helper.php';
            require_once __DIR__ . '/../../../includes/security_helper.php';
            if (function_exists('security_session_start')) {
                security_session_start();
            }
            $rsUsuarioSesion = $_SESSION['usuario'] ?? null;
            $rsUsuarioLogueado = is_array($rsUsuarioSesion) && (
                !empty($rsUsuarioSesion['id']) ||
                !empty($rsUsuarioSesion['id_usuario'])
            );
            if ($rsUsuarioLogueado):
                $rsNombres = trim((string) ($rsUsuarioSesion['nombres'] ?? ''));
                $rsNombrePub = $rsNombres !== '' ? explode(' ', $rsNombres)[0] : 'Usuario';
                $rsTieneFoto = usuario_tiene_foto_avatar($rsUsuarioSesion['url_imagen'] ?? null);
                $rsAvatarSrc = $rsTieneFoto
                    ? '/' . ltrim((string) $rsUsuarioSesion['url_imagen'], '/')
                    : '';
                $rsInicial = usuario_avatar_inicial($rsNombres, 'U');
                $rsCsrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
                $rsNombreEsc = htmlspecialchars($rsNombrePub, ENT_QUOTES, 'UTF-8');
                $rsInicialEsc = htmlspecialchars($rsInicial, ENT_QUOTES, 'UTF-8');
            ?>
            <div id="home-pub-composer-slot" class="home-pub-composer-slot" aria-live="polite" data-ready="1">
              <div class="home-pub-composer-wrap">
                <div id="home-pub-msg" class="panel-message" style="display:none;" role="alert"></div>
                <div class="cuenta-pub-composer" id="home-pub-composer">
                  <form id="home-pub-form" class="cuenta-pub-composer__form" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $rsCsrf ?>">
                    <input type="hidden" name="id_publicacion" id="home-pub-id" value="0">
                    <input type="hidden" name="imagen_actual" id="home-pub-imagen-actual" value="">
                    <input type="hidden" name="tipo_autor" value="usuario">
                    <input type="hidden" name="id_afiliado" value="0">
                    <div class="cuenta-pub-composer__head">
                      <div class="cuenta-pub-composer__avatar-wrap" aria-hidden="true">
                        <?php if ($rsTieneFoto): ?>
                        <img src="<?= htmlspecialchars($rsAvatarSrc, ENT_QUOTES, 'UTF-8') ?>" alt="" class="cuenta-pub-composer__avatar">
                        <?php else: ?>
                        <span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial"><?= $rsInicialEsc ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="cuenta-pub-composer__meta">
                        <span class="cuenta-pub-composer__autor-label">Publicando como</span>
                        <span class="cuenta-pub-composer__autor-name"><?= $rsNombreEsc ?></span>
                      </div>
                    </div>
                    <label class="sr-only" for="home-pub-contenido">Contenido de la publicación</label>
                    <textarea id="home-pub-contenido" name="contenido" rows="2" maxlength="2000" required placeholder="¿Qué novedades quieres compartir?"></textarea>
                    <div id="home-pub-preview" class="cuenta-pub-preview" hidden></div>
                    <div class="cuenta-pub-composer__actions">
                      <div class="cuenta-pub-composer__actions-left">
                        <span class="cuenta-pub-composer__toolbar-label">Agregar a tu publicación</span>
                        <label for="home-pub-imagen" class="cuenta-pub-composer__tool" title="Foto">
                          <i class="fa-solid fa-image" aria-hidden="true"></i>
                          <span class="sr-only">Foto</span>
                        </label>
                        <input type="file" id="home-pub-imagen" name="imagen" accept="image/jpeg,image/png,image/webp" class="cuenta-pub-composer__file" hidden>
                      </div>
                      <div class="cuenta-pub-composer__footer">
                        <button type="submit" class="cuenta-pub-composer__submit" id="home-pub-submit" disabled>Publicar</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <div id="pub-feed-root" class="pub-feed" data-infinite="0" data-per-page="15" aria-live="polite"></div>
            <div id="pub-feed-sentinel" class="pub-feed__sentinel" aria-hidden="true"></div>
            <p id="pub-feed-more-status" class="pub-feed__more-status" hidden></p>
            <div id="pagination-container" class="panel-pagination-wrap home-portada-pub__pagination" aria-label="Paginación de publicaciones"></div>
          </div>
        </section>
      </div>

      <div class="home-portada-grid__col home-portada-grid__col--right">
        <section class="home-portada-block" id="home-block-marketplace" aria-labelledby="home-marketplace-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-marketplace-title">
              <i class="fa-solid fa-store" aria-hidden="true"></i> Marketplace
            </h2>
            <a href="<?= site_url('marketplace') ?>" class="home-portada-block__link">Ver todos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-marketplace-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando productos…</p>
          </div>
        </section>

        <section class="home-portada-block" id="home-block-sorteos" aria-labelledby="home-sorteos-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-sorteos-title">
              <i class="fa-solid fa-ticket" aria-hidden="true"></i> Sorteos
            </h2>
            <a href="<?= site_url('sorteos') ?>" class="home-portada-block__link">Ver todos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-sorteos-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando sorteos…</p>
          </div>
        </section>

        <section class="home-portada-block" id="home-block-guia" aria-labelledby="home-guia-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-guia-title">
              <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Guía Turística
            </h2>
            <a href="<?= site_url('guia_turistica') ?>" class="home-portada-block__link">Ver todos <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body" id="home-guia-list" aria-live="polite">
            <p class="home-portada-block__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando puntos…</p>
          </div>
        </section>

        <?php if (is_array($climaPortadaResumen)): ?>
        <section class="home-portada-block home-portada-block--clima" id="home-block-clima" aria-labelledby="home-clima-title">
          <header class="home-portada-block__head">
            <h2 class="home-portada-block__title" id="home-clima-title">
              <i class="fa-solid fa-cloud-sun" aria-hidden="true"></i> Clima <?= htmlspecialchars((string) ($climaPortadaResumen['lugar'] ?? 'Lima, Lima, Lima'), ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <a href="<?= htmlspecialchars((string) $climaPortadaResumen['url'], ENT_QUOTES, 'UTF-8') ?>" class="home-portada-block__link">Ver detalle <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </header>
          <div class="home-portada-block__body home-portada-block__body--clima">
            <a href="<?= htmlspecialchars((string) $climaPortadaResumen['url'], ENT_QUOTES, 'UTF-8') ?>" class="home-portada-clima__card">
              <div class="home-portada-clima__top">
                <span class="home-portada-clima__flag" role="img" aria-label="Bandera de Perú">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 6" width="22" height="15" aria-hidden="true" focusable="false">
                    <rect width="3" height="6" x="0" fill="#D91023"/>
                    <rect width="3" height="6" x="3" fill="#FFFFFF"/>
                    <rect width="3" height="6" x="6" fill="#D91023"/>
                  </svg>
                </span>
                <i class="fa-solid <?= htmlspecialchars((string) $climaPortadaResumen['icon'], ENT_QUOTES, 'UTF-8') ?> home-portada-clima__icon" aria-hidden="true"></i>
                <span class="home-portada-clima__temp"><?= (int) $climaPortadaResumen['temp'] ?>°C</span>
              </div>
              <p class="home-portada-clima__desc"><?= htmlspecialchars((string) $climaPortadaResumen['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
              <p class="home-portada-clima__date"><?= htmlspecialchars((string) $climaPortadaResumen['fecha_texto'], ENT_QUOTES, 'UTF-8') ?></p>
              <?php if ($climaPortadaResumen['humedad'] !== null || $climaPortadaResumen['sensacion'] !== null || $climaPortadaResumen['viento_kmh'] !== null): ?>
              <ul class="home-portada-clima__stats">
                <?php if ($climaPortadaResumen['sensacion'] !== null): ?>
                <li><span>Sensación</span><strong><?= (int) $climaPortadaResumen['sensacion'] ?>°C</strong></li>
                <?php endif; ?>
                <?php if ($climaPortadaResumen['humedad'] !== null): ?>
                <li><span>Humedad</span><strong><?= (int) $climaPortadaResumen['humedad'] ?>%</strong></li>
                <?php endif; ?>
                <?php if ($climaPortadaResumen['viento_kmh'] !== null): ?>
                <li><span>Viento</span><strong><?= (int) $climaPortadaResumen['viento_kmh'] ?> km/h <?= htmlspecialchars((string) $climaPortadaResumen['viento_dir'], ENT_QUOTES, 'UTF-8') ?></strong></li>
                <?php endif; ?>
              </ul>
              <?php endif; ?>
              <?php if (!empty($climaPortadaResumen['daily_preview']) && is_array($climaPortadaResumen['daily_preview'])): ?>
              <ul class="home-portada-clima__daily" aria-label="Próximos días">
                <?php foreach ($climaPortadaResumen['daily_preview'] as $dia): ?>
                <li>
                  <span class="home-portada-clima__daily-day"><?= htmlspecialchars((string) ($dia['dia_corto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                  <i class="fa-solid <?= htmlspecialchars((string) ($dia['icon'] ?? 'fa-cloud'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                  <span class="home-portada-clima__daily-temps">
                    <strong><?= (int) ($dia['temp_max'] ?? 0) ?>°</strong>
                    <span><?= (int) ($dia['temp_min'] ?? 0) ?>°</span>
                  </span>
                </li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </a>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
