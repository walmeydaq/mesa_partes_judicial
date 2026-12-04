<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../../../includes/directorio_social_helper.php';

/**
 * Renderiza una tarjeta de afiliado del directorio.
 *
 * @param array<string,mixed> $item
 */
function render_directorio_card(array $item): void
{
    $sinPerfil = !empty($item['sin_perfil_publico']) || trim((string) ($item['url'] ?? '')) === '';
    $url = htmlspecialchars((string) ($item['url'] ?? ''), ENT_QUOTES, 'UTF-8');
    $nombre = htmlspecialchars((string) ($item['nombre_comercial'] ?? ''), ENT_QUOTES, 'UTF-8');
    $img = htmlspecialchars((string) ($item['logotipo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $rubro = htmlspecialchars((string) ($item['rubro'] ?? ''), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars((string) ($item['detalle'] ?? ''), ENT_QUOTES, 'UTF-8');
    $mostrarHorario = !empty($item['plan_features']['horarios']);
    $estadoClass = !empty($item['abierto']) ? 'dir-card__status--open' : 'dir-card__status--closed';
    $estadoTxt = htmlspecialchars((string) ($item['estado_texto'] ?? ''), ENT_QUOTES, 'UTF-8');
    $visitas = (int) ($item['visitas'] ?? 0);
    $promedio = isset($item['promedio_valoracion']) && $item['promedio_valoracion'] !== null
        ? (float) $item['promedio_valoracion']
        : null;
    $idAf = (int) ($item['id_afiliado'] ?? 0);
    $favActive = !empty($item['es_favorito']) ? ' active' : '';
    $favCount = (int) ($item['favoritos_count'] ?? 0);
    $rubroIcon = htmlspecialchars((string) ($item['rubro_icono'] ?? 'fa-store'), ENT_QUOTES, 'UTF-8');
    $esRecomendado = !empty($item['recomendado']);
    $esBusquedaInternet = !empty($item['es_busqueda_internet']);
    $etiquetaInternet = $esBusquedaInternet ? directorio_afiliado_etiqueta_busqueda_internet() : '';
    $urlFuente = trim((string) ($item['url_fuente'] ?? ''));
    $urlFuenteEsc = $urlFuente !== '' ? htmlspecialchars($urlFuente, ENT_QUOTES, 'UTF-8') : '';
    $whatsapp = trim((string) ($item['whatsapp'] ?? ''));
    $celular = trim((string) ($item['celular'] ?? ''));
    $correo = trim((string) ($item['correo'] ?? ''));
    $tieneMapa = !empty($item['tiene_mapa']);
    $redesSociales = !empty($item['plan_features']['datos_contacto']) ? ($item['redes_sociales'] ?? []) : [];
    ?>
<article class="dir-card<?= !empty($item['verificado']) ? ' dir-card--verified' : '' ?><?= $sinPerfil ? ' dir-card--no-profile' : '' ?><?= $esBusquedaInternet ? ' dir-card--internet' : '' ?>" data-id-afiliado="<?= $idAf ?>">
  <div class="dir-card__media">
    <?php if ($esRecomendado): ?><span class="dir-card__recomendado">Recomendado</span><?php endif; ?>
    <?php if ($esBusquedaInternet): ?>
    <span class="dir-card__media-static dir-card__media-icon" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
    <?php elseif ($sinPerfil): ?>
    <span class="dir-card__media-static"><img src="<?= $img ?>" alt="<?= $nombre ?>" loading="lazy" width="280" height="175"></span>
    <?php else: ?>
    <a href="<?= $url ?>"><img src="<?= $img ?>" alt="<?= $nombre ?>" loading="lazy" width="280" height="175"></a>
    <?php endif; ?>
    <?php if ($rubro !== ''): ?><span class="dir-card__rubro dir-card__rubro--media"><i class="fa-solid <?= $rubroIcon ?>" aria-hidden="true"></i> <?= $rubro ?></span><?php endif; ?>
    <button type="button" class="dir-card__fav dir-card__fav--media dir-fav-btn<?= $favActive ?>" data-id-afiliado="<?= $idAf ?>" aria-label="Favorito">
      <i class="fa-regular fa-heart" aria-hidden="true"></i>
      <?php if ($favCount > 0): ?><span class="dir-card__fav-count"><?= $favCount ?></span><?php endif; ?>
    </button>
  </div>
  <?php if (!empty($item['verificado'])): ?>
  <div class="dir-card__verified-slot">
    <span class="dir-card__verified" title="Verificado"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
  </div>
  <?php endif; ?>
  <div class="dir-card__body">
    <div class="dir-card__title-row">
      <h3 class="dir-card__title">
        <?php if ($sinPerfil): ?>
        <span><?= $nombre ?></span>
        <?php else: ?>
        <a href="<?= $url ?>"><?= $nombre ?></a>
        <?php endif; ?>
      </h3>
      <div class="dir-card__title-actions dir-card__title-actions--list">
        <?php if (!empty($item['verificado'])): ?>
        <span class="dir-card__verified dir-card__verified--inline" title="Verificado"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
        <?php endif; ?>
        <button type="button" class="dir-card__fav dir-card__fav--inline dir-fav-btn<?= $favActive ?>" data-id-afiliado="<?= $idAf ?>" aria-label="Favorito">
          <i class="fa-regular fa-heart" aria-hidden="true"></i>
          <?php if ($favCount > 0): ?><span class="dir-card__fav-count"><?= $favCount ?></span><?php endif; ?>
        </button>
      </div>
    </div>
    <?php if ($desc !== ''): ?>
    <p class="dir-card__desc"><?= $desc ?></p>
    <?php elseif (!$esBusquedaInternet): ?>
    <p class="dir-card__desc"></p>
    <?php endif; ?>
    <?php if ($esBusquedaInternet): ?>
    <p class="dir-card__internet-meta">
      <span class="dir-card__unconfirmed">Información sin confirmar</span>
      <?php if ($urlFuenteEsc !== ''): ?>
      <a class="dir-card__fuente" href="<?= $urlFuenteEsc ?>" target="_blank" rel="noopener noreferrer nofollow">Ver fuente</a>
      <?php endif; ?>
    </p>
    <?php endif; ?>
    <?php if ($sinPerfil && $correo !== ''): ?>
    <p class="dir-card__contact-inline">
      <span><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?></span>
    </p>
    <?php endif; ?>
    <div class="dir-card__rating-row">
      <?= directorio_render_estrellas_calificacion($promedio) ?>
      <?php if ($rubro !== ''): ?><span class="dir-card__rubro dir-card__rubro--inline"><i class="fa-solid <?= $rubroIcon ?>" aria-hidden="true"></i> <?= $rubro ?></span><?php endif; ?>
    </div>
  </div>
  <div class="dir-card__footer">
    <?php if ($esBusquedaInternet): ?>
    <span class="dir-card__internet"><?= htmlspecialchars($etiquetaInternet, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
    <?php if ($mostrarHorario && $estadoTxt !== ''): ?>
    <span class="<?= $estadoClass ?>"><?= $estadoTxt ?></span>
    <?php endif; ?>
    <span class="dir-card__visits" data-id-afiliado="<?= $idAf ?>">
      <i class="fa-regular fa-eye" aria-hidden="true"></i>
      <span class="dir-card__visits-count"><?= htmlspecialchars(directorio_format_visitas_label($visitas), ENT_QUOTES, 'UTF-8') ?></span>
    </span>
    <div class="dir-card__actions">
      <?php
      $redesHtml = directorio_render_redes_iconos_html($redesSociales);
      if ($redesHtml !== ''): ?>
      <span class="dir-card__social"><?= $redesHtml ?></span>
      <?php endif; ?>
      <?php if ($whatsapp !== ''): ?>
        <a href="<?= htmlspecialchars(directorio_afiliado_whatsapp_url($whatsapp, (string) ($item['nombre_comercial'] ?? '')), ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
      <?php endif; ?>
      <?php if ($celular !== ''): ?>
        <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $celular) ?: $celular, ENT_QUOTES, 'UTF-8') ?>" aria-label="Celular"><i class="fa-solid fa-mobile-screen-button"></i></a>
      <?php endif; ?>
      <?php if (!$sinPerfil && $tieneMapa): ?>
      <a href="<?= $url ?>#afiliado-map" aria-label="Ubicación"><i class="fa-solid fa-location-dot"></i></a>
      <?php endif; ?>
      <?php if (!$sinPerfil): ?>
      <a href="<?= $url ?>" aria-label="Ver detalle"><i class="fa-solid fa-arrow-right"></i></a>
      <?php endif; ?>
    </div>
  </div>
</article>
    <?php
}
