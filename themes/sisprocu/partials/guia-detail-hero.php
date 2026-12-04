<?php
declare(strict_types=1);

/**
 * Portada estilo perfil de entidad — punto turístico.
 *
 * @param array<string,mixed> $punto
 */
function render_guia_detail_hero(array $punto): void
{
    $nombre = htmlspecialchars((string) ($punto['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $tipo = (string) ($punto['tipo'] ?? 'turismo');
    $tipoLabel = htmlspecialchars((string) ($punto['tipo_label'] ?? ''), ENT_QUOTES, 'UTF-8');
    $tipoIcon = htmlspecialchars(guia_tipo_icono($tipo), ENT_QUOTES, 'UTF-8');
    $tipoUrl = site_url('guia_turistica/' . rawurlencode($tipo));
    $portadaUrl = (string) ($punto['url_imagen'] ?? '');
    $hasPortada = $portadaUrl !== '' && $portadaUrl !== '/img/imagen-no-disponible.webp';
    $coverStyle = $hasPortada
        ? '--afiliado-cover-bg:url(\'' . htmlspecialchars($portadaUrl, ENT_QUOTES, 'UTF-8') . '\')'
        : '';
    $lat = $punto['latitud'] ?? null;
    $lng = $punto['longitud'] ?? null;
    $coordsTxt = ($lat !== null && $lng !== null)
        ? htmlspecialchars(number_format((float) $lat, 6, '.', '') . ', ' . number_format((float) $lng, 6, '.', ''), ENT_QUOTES, 'UTF-8')
        : '';
    $fotosCount = count($punto['imagenes'] ?? []);
    $videosGuia = is_array($punto['videos'] ?? null) ? $punto['videos'] : [];
    $videosCount = count($videosGuia);
    $tieneVideo = $videosCount > 0;
    $desc = trim((string) ($punto['descripcion'] ?? ''));
    $fechaActualizacionTexto = (string) ($punto['fecha_actualizacion_texto'] ?? '');
    $visitas = (int) ($punto['visitas'] ?? 0);
    $visitasLabel = guia_format_visitas_hero_label($visitas);
    $tieneGestor = !empty($punto['tiene_gestor']);
    $puedeSolicitarGestion = !$tieneGestor;
    $usuarioLogueado = !empty($punto['usuario_logueado']);
    $urlLoginAsociar = (string) ($punto['url_login_asociar'] ?? site_url('login'));
    $slugQr = trim((string) ($punto['slug'] ?? ''));
    $urlPublicaQr = $slugQr !== '' ? guia_punto_public_url($slugQr) : '';
    ?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="guia-lugar-page__inner">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="<?= site_url('guia_turistica') ?>">Guía Turística</a><span class="dir-breadcrumb__sep">•</span>
    <?php if ($tipoLabel !== ''): ?>
    <a href="<?= htmlspecialchars($tipoUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $tipoLabel ?></a><span class="dir-breadcrumb__sep">•</span>
    <?php endif; ?>
    <span class="dir-breadcrumb__current"><?= $nombre ?></span>
  </div>
</nav>

<section class="afiliado-cover guia-lugar-cover<?= $hasPortada ? '' : ' afiliado-cover--no-image' ?><?= $hasPortada ? ' afiliado-cover--has-logo' : '' ?>"
         aria-label="Portada del punto turístico"<?= $coverStyle !== '' ? ' style="' . $coverStyle . '"' : '' ?>>
  <div class="afiliado-cover__overlay" aria-hidden="true"></div>
  <?php if ($hasPortada): ?>
  <figure class="afiliado-cover__logo guia-lugar-cover__emblem">
    <img src="<?= htmlspecialchars($portadaUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $nombre ?>" width="112" height="112" loading="eager" decoding="async">
  </figure>
  <?php endif; ?>
  <div class="guia-lugar-page__inner afiliado-cover__grid">
    <div class="afiliado-cover__main">
      <div class="afiliado-cover__top">
        <div class="afiliado-cover__tags">
          <?php if ($tipoLabel !== ''): ?>
          <a href="<?= htmlspecialchars($tipoUrl, ENT_QUOTES, 'UTF-8') ?>" class="afiliado-cover__pill guia-lugar-cover__tipo-pill">
            <i class="fa-solid <?= $tipoIcon ?>" aria-hidden="true"></i> <?= $tipoLabel ?>
          </a>
          <?php endif; ?>
          <span class="afiliado-cover__pill guia-lugar-cover__badge">Punto de interés</span>
        </div>
        <span class="afiliado-cover__status afiliado-cover__status--open">— Sitio turístico</span>
      </div>

      <div class="afiliado-cover__title-row">
        <h1 class="afiliado-cover__title"><?= $nombre ?></h1>
      </div>
      <span class="afiliado-cover__title-line" aria-hidden="true"></span>

      <?php if ($desc !== ''): ?>
      <p class="guia-lugar-cover__lead"><?= htmlspecialchars(mb_substr(strip_tags($desc), 0, 180, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($desc, 'UTF-8') > 180 ? '…' : '' ?></p>
      <?php endif; ?>

      <ul class="afiliado-cover__contact">
        <?php if ($coordsTxt !== ''): ?>
        <li>
          <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
          <span><?= $coordsTxt ?> · Chincha, Perú</span>
        </li>
        <?php endif; ?>
        <?php if ($fotosCount > 0): ?>
        <li>
          <i class="fa-solid fa-images" aria-hidden="true"></i>
          <span><?= (int) $fotosCount ?> foto<?= $fotosCount === 1 ? '' : 's' ?> en galería</span>
        </li>
        <?php endif; ?>
        <?php if ($tieneVideo): ?>
        <li>
          <i class="fa-brands fa-youtube" aria-hidden="true"></i>
          <span><?= $videosCount === 1 ? '1 video disponible' : $videosCount . ' videos disponibles' ?></span>
        </li>
        <?php endif; ?>
      </ul>

      <div class="afiliado-cover__actions">
        <div class="afiliado-cover__actions-group">
        <span class="afiliado-cover__views" id="guia-detail-views">
          <i class="fa-regular fa-eye" aria-hidden="true"></i> <?= htmlspecialchars($visitasLabel, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <?php if ($fechaActualizacionTexto !== ''): ?>
        <span class="afiliado-cover__updated" title="Última actualización de la información">
          <i class="fa-regular fa-clock" aria-hidden="true"></i> Actualizado el <?= htmlspecialchars($fechaActualizacionTexto, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <?php endif; ?>
        <?php if ($slugQr !== '' && $urlPublicaQr !== ''): ?>
        <button type="button"
                class="afiliado-cover__btn afiliado-cover__btn--ghost afiliado-qr-btn"
                data-guia-qr
                data-slug="<?= htmlspecialchars($slugQr, ENT_QUOTES, 'UTF-8') ?>"
                data-nombre="<?= $nombre ?>"
                data-url="<?= htmlspecialchars($urlPublicaQr, ENT_QUOTES, 'UTF-8') ?>">
          <i class="fa-solid fa-qrcode" aria-hidden="true"></i> Código QR
        </button>
        <?php endif; ?>
        <button type="button" class="afiliado-cover__btn afiliado-cover__btn--share" data-guia-action="share" data-share-title="<?= $nombre ?>">
          <span>Compartir</span>
          <span class="afiliado-cover__share-icon" aria-hidden="true"><i class="fa-solid fa-share"></i></span>
        </button>
        </div>
        <?php if ($puedeSolicitarGestion): ?>
        <div class="afiliado-cover__actions-group afiliado-cover__actions-group--end">
        <button type="button" class="afiliado-cover__btn afiliado-cover__btn--gestionar" data-guia-action="claim" data-login-url="<?= htmlspecialchars($urlLoginAsociar, ENT_QUOTES, 'UTF-8') ?>" data-usuario-logueado="<?= $usuarioLogueado ? '1' : '0' ?>">
          <span>Solicitar gestionar perfil</span>
          <span class="afiliado-cover__share-icon" aria-hidden="true"><i class="fa-solid fa-user-pen"></i></span>
        </button>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
    <?php
}
