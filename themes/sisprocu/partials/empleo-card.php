<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/oferta_trabajo_helper.php';
require_once __DIR__ . '/../../../includes/directorio_horario_helper.php';

/**
 * @param array<string,mixed> $o
 */
function render_empleo_card(array $o): string
{
    $titulo = htmlspecialchars((string) ($o['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $empresa = htmlspecialchars((string) ($o['empresa_nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars(oferta_trabajo_public_url((string) ($o['slug'] ?? '')), ENT_QUOTES, 'UTF-8');
    $img = !empty($o['url_imagen'])
        ? oferta_trabajo_imagen_url($o['url_imagen'])
        : directorio_imagen_url($o['logotipo'] ?? null);
    $img = htmlspecialchars($img, ENT_QUOTES, 'UTF-8');
    $cat = htmlspecialchars((string) ($o['categoria_nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $modalidad = htmlspecialchars(oferta_trabajo_label_modalidad((string) ($o['modalidad'] ?? '')), ENT_QUOTES, 'UTF-8');
    $contrato = htmlspecialchars(oferta_trabajo_label_contrato((string) ($o['tipo_contrato'] ?? '')), ENT_QUOTES, 'UTF-8');
    $salario = htmlspecialchars(oferta_trabajo_label_salario($o), ENT_QUOTES, 'UTF-8');
    $ubicacion = htmlspecialchars((string) ($o['ubicacion'] ?? ''), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars(mb_substr(strip_tags((string) ($o['descripcion'] ?? '')), 0, 140, 'UTF-8'), ENT_QUOTES, 'UTF-8');
    $visitas = oferta_trabajo_format_visitas_label((int) ($o['visitas'] ?? 0));
    $idOferta = (int) ($o['id_oferta'] ?? 0);
    $fechaCierre = !empty($o['fecha_cierre'])
        ? htmlspecialchars(date('d/m/Y', strtotime((string) $o['fecha_cierre'])), ENT_QUOTES, 'UTF-8')
        : '';

    ob_start();
    ?>
<article class="dir-card dir-card--empleo"
       data-href="<?= $url ?>"
       tabindex="0"
       role="link"
       aria-label="<?= $titulo !== '' ? $titulo : 'Ver vacante' ?>">
  <div class="dir-card__media">
    <?php if ($cat !== ''): ?>
    <span class="dir-card__rubro dir-card__rubro--media"><?= $cat ?></span>
    <?php endif; ?>
    <a href="<?= $url ?>">
      <img src="<?= $img ?>" alt="<?= $titulo ?>" loading="lazy" decoding="async">
    </a>
  </div>
  <div class="dir-card__body">
    <h3 class="dir-card__title">
      <a href="<?= $url ?>"><?= $titulo ?></a>
    </h3>
    <?php if ($empresa !== ''): ?>
    <p class="dir-card__subtitle ot-card-empresa"><?= $empresa ?></p>
    <?php endif; ?>
    <p class="dir-card__desc"><a href="<?= $url ?>"><?= $desc ?></a></p>
    <div class="ot-card-badges">
      <span class="ot-badge"><?= $modalidad ?></span>
      <span class="ot-badge"><?= $contrato ?></span>
      <?php if ($salario !== ''): ?><span class="ot-badge ot-badge--salario"><?= $salario ?></span><?php endif; ?>
    </div>
    <?php if ($ubicacion !== '' || $fechaCierre !== ''): ?>
    <p class="dir-card__rating">
      <?php if ($ubicacion !== ''): ?>
      <span class="dir-card__meta-item"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $ubicacion ?></span>
      <?php endif; ?>
      <?php if ($fechaCierre !== ''): ?>
      <span class="dir-card__meta-item"><i class="fa-regular fa-clock" aria-hidden="true"></i> Cierra <?= $fechaCierre ?></span>
      <?php endif; ?>
    </p>
    <?php endif; ?>
  </div>
  <div class="dir-card__footer">
    <span class="dir-card__visits" data-empleo-visits="<?= $idOferta ?>">
      <i class="fa-regular fa-eye" aria-hidden="true"></i>
      <span class="dir-card__visits-count"><?= htmlspecialchars($visitas, ENT_QUOTES, 'UTF-8') ?></span>
    </span>
    <a href="<?= $url ?>" class="dir-card__link">Ver vacante</a>
  </div>
</article>
    <?php
    return (string) ob_get_clean();
}
