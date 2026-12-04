<?php
declare(strict_types=1);

/**
 * Tarjeta de punto turístico (listado guía).
 *
 * @param array<string,mixed> $item
 */
function render_guia_card(array $item): void
{
    $url = htmlspecialchars((string) ($item['url'] ?? '#'), ENT_QUOTES, 'UTF-8');
    $nombre = htmlspecialchars((string) ($item['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $img = htmlspecialchars((string) ($item['url_imagen'] ?? ''), ENT_QUOTES, 'UTF-8');
    $tipo = htmlspecialchars((string) ($item['tipo_label'] ?? ''), ENT_QUOTES, 'UTF-8');
    $tipoIcon = htmlspecialchars((string) ($item['tipo_icono'] ?? 'fa-map-location-dot'), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars(
        mb_substr(strip_tags((string) ($item['descripcion'] ?? '')), 0, 120, 'UTF-8'),
        ENT_QUOTES,
        'UTF-8'
    );
    $idPunto = (int) ($item['id_punto'] ?? 0);
    $visitas = (int) ($item['visitas'] ?? 0);
    $visitasTexto = htmlspecialchars(
        (string) ($item['visitas_texto'] ?? ($visitas . ' visita' . ($visitas === 1 ? '' : 's'))),
        ENT_QUOTES,
        'UTF-8'
    );
    ?>
<article class="dir-card" data-id-punto="<?= $idPunto ?>">
  <div class="dir-card__media">
    <a href="<?= $url ?>"><img src="<?= $img ?>" alt="<?= $nombre ?>" loading="lazy" width="280" height="175"></a>
    <?php if ($tipo !== ''): ?>
    <span class="dir-card__rubro dir-card__rubro--media"><i class="fa-solid <?= $tipoIcon ?>" aria-hidden="true"></i> <?= $tipo ?></span>
    <?php endif; ?>
  </div>
  <div class="dir-card__body">
    <h3 class="dir-card__title"><a href="<?= $url ?>"><?= $nombre ?></a></h3>
    <?php if ($desc !== ''): ?><p class="dir-card__desc"><?= $desc ?></p><?php endif; ?>
    <?php if ($tipo !== ''): ?>
    <div class="dir-card__rating-row">
      <span class="dir-card__rubro dir-card__rubro--inline"><i class="fa-solid <?= $tipoIcon ?>" aria-hidden="true"></i> <?= $tipo ?></span>
    </div>
    <?php endif; ?>
  </div>
  <div class="dir-card__footer">
    <span class="dir-card__visits" data-guia-visits="<?= $idPunto ?>">
      <i class="fa-regular fa-eye" aria-hidden="true"></i>
      <span class="dir-card__visits-count"><?= $visitasTexto ?></span>
    </span>
    <span class="dir-card__status dir-card__status--open">Punto turístico</span>
    <div class="dir-card__actions">
      <a href="<?= $url ?>" aria-label="Ver detalle"><i class="fa-solid fa-arrow-right"></i></a>
      <a href="<?= $url ?>#ubicacion" aria-label="Ubicación"><i class="fa-solid fa-location-dot"></i></a>
    </div>
  </div>
</article>
    <?php
}
