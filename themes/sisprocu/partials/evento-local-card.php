<?php
declare(strict_types=1);

/**
 * Tarjeta de evento local (listado público).
 * Mismo diseño que las tarjetas de /noticias.
 *
 * @param array<string,mixed> $item
 */
function render_evento_local_card(array $item): void
{
    $url = htmlspecialchars((string) ($item['url'] ?? '#'), ENT_QUOTES, 'UTF-8');
    $titulo = htmlspecialchars((string) ($item['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $img = htmlspecialchars((string) ($item['url_imagen'] ?? ''), ENT_QUOTES, 'UTF-8');
    $categoria = htmlspecialchars((string) ($item['categoria_nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars(
        mb_substr(strip_tags((string) ($item['descripcion'] ?? '')), 0, 160, 'UTF-8'),
        ENT_QUOTES,
        'UTF-8'
    );
    $fechaLabel = htmlspecialchars((string) ($item['fecha_label'] ?? ''), ENT_QUOTES, 'UTF-8');
    $lugar = htmlspecialchars((string) ($item['lugar'] ?? ''), ENT_QUOTES, 'UTF-8');
    $idEvento = (int) ($item['id_evento'] ?? 0);
    $esFestividad = !empty($item['es_festividad']);
    $visitasTexto = htmlspecialchars(
        (string) ($item['visitas_texto'] ?? evento_local_format_visitas_label((int) ($item['visitas'] ?? 0))),
        ENT_QUOTES,
        'UTF-8'
    );
    $ariaLabel = $titulo !== '' ? $titulo : 'Ver evento';
    $metaParts = [];
    if ($fechaLabel !== '') {
        $metaParts[] = $fechaLabel;
    }
    if ($lugar !== '') {
        $metaParts[] = $lugar;
    }
    $mediaClass = 'noticias-card__media' . ($img === '' ? ' noticias-card__media--empty' : '');
    ?>
<article class="noticias-card eventos-card" data-id-evento="<?= $idEvento ?>" data-href="<?= $url ?>" tabindex="0" role="listitem" aria-label="<?= $ariaLabel ?>">
  <a class="<?= $mediaClass ?>" href="<?= $url ?>">
    <?php if ($img !== ''): ?>
    <img src="<?= $img ?>" alt="<?= $titulo ?>" loading="lazy" decoding="async">
    <?php else: ?>
    Sin imagen
    <?php endif; ?>
  </a>
  <div class="noticias-card__body">
    <?php if ($esFestividad || $categoria !== ''): ?>
    <div class="noticias-card__top">
      <?php if ($esFestividad): ?>
      <span class="noticias-card__cat">Festividades</span>
      <?php endif; ?>
      <?php if ($categoria !== ''): ?>
      <span class="noticias-card__cat"><?= $categoria ?></span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <h2 class="noticias-card__title"><a href="<?= $url ?>"><?= $titulo !== '' ? $titulo : 'Sin título' ?></a></h2>
    <?php if ($desc !== ''): ?>
    <p class="noticias-card__excerpt"><a href="<?= $url ?>"><?= $desc ?></a></p>
    <?php endif; ?>
    <p class="noticias-card__meta">
      <span><?= implode(' · ', $metaParts) ?></span>
      <span class="noticias-card__visits" data-evento-visits="<?= $idEvento ?>">
        <i class="fa-regular fa-eye" aria-hidden="true"></i>
        <span class="dir-card__visits-count"><?= $visitasTexto ?></span>
      </span>
    </p>
    <div class="noticias-card__actions" role="group" aria-label="Acciones">
      <a class="noticias-card__more-link" href="<?= $url ?>">
        Leer más <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</article>
    <?php
}
