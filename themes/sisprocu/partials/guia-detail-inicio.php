<?php
declare(strict_types=1);

require_once __DIR__ . '/guia-videos-gallery.php';

/**
 * Pestaña Inicio — resumen en bloques del punto turístico.
 *
 * @param array<string,mixed> $punto
 */
function render_guia_inicio_block(string $title, string $iconClass, string $tabId, string $bodyHtml): string
{
    $titleEsc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $iconEsc = htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8');
    $tabEsc = htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8');
    ob_start();
    ?>
<section class="afiliado-inicio-block">
  <header class="afiliado-inicio-block__head">
    <h2 class="afiliado-inicio-block__title">
      <i class="<?= $iconEsc ?>" aria-hidden="true"></i> <?= $titleEsc ?>
    </h2>
    <button type="button" class="afiliado-inicio-block__link" data-goto-tab="<?= $tabEsc ?>">
      Ver sección <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </button>
  </header>
  <div class="afiliado-inicio-block__body"><?= $bodyHtml ?></div>
</section>
    <?php
    return (string) ob_get_clean();
}

/**
 * @param list<string> $blocks
 */
function render_guia_inicio_grid(array $blocks): void
{
    echo '<div class="afiliado-inicio-grid__col afiliado-inicio-grid__col--main">';
    if ($blocks === []) {
        echo '</div>';
        return;
    }

    foreach ($blocks as $i => $html) {
        $ordered = preg_replace(
            '/class="afiliado-inicio-block"/',
            'class="afiliado-inicio-block" style="order:' . (int) $i . '"',
            $html,
            1
        ) ?? $html;
        echo $ordered;
    }
    echo '</div>';
}

/**
 * @param array<string,mixed> $punto
 */
function render_guia_detail_inicio(
    array $punto,
    string $nombreEsc,
    string $descHtml,
    int $fotosCount
): void {
    $videosGuia = is_array($punto['videos'] ?? null) ? $punto['videos'] : [];
    $tieneVideo = count($videosGuia) > 0;
    ob_start();

    if (trim((string) ($punto['descripcion'] ?? '')) !== '') {
        echo '<div class="guia-lugar-panel__text">' . $descHtml . '</div>';
    } else {
        echo '<p class="guia-lugar-panel__empty">Próximamente más información sobre este punto de interés.</p>';
    }
    ?>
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
    <?php
    $acercaHtml = (string) ob_get_clean();

    ob_start();
    if ($tieneVideo) {
        render_guia_videos_gallery($videosGuia, $nombreEsc, ['mode' => 'preview', 'id' => 'guia-yt-gallery-inicio']);
    }
    $videoHtml = (string) ob_get_clean();

    ob_start();
    $maps360EmbedInicio = (string) ($punto['maps_360_embed'] ?? '');
    $maps360ShareInicio = (string) ($punto['url_maps_360'] ?? '');
    if ($maps360EmbedInicio !== ''): ?>
    <div class="guia-360-wrap guia-360-wrap--preview" data-chincha-map-host>
      <iframe
        class="guia-360-embed"
        data-src="<?= htmlspecialchars($maps360EmbedInicio, ENT_QUOTES, 'UTF-8') ?>"
        title="Vista 360° de <?= $nombreEsc ?>"
        allow="accelerometer; gyroscope; fullscreen; geolocation"
        allowfullscreen
        loading="lazy"
        referrerpolicy="strict-origin-when-cross-origin"
      ></iframe>
    </div>
    <?php if ($maps360ShareInicio !== ''): ?>
    <p class="guia-360-link">
      <a href="<?= htmlspecialchars($maps360ShareInicio, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
        <i class="fa-solid fa-street-view" aria-hidden="true"></i> Abrir en Google Maps
      </a>
    </p>
    <?php endif; ?>
    <?php endif;
    $maps360Html = (string) ob_get_clean();

    ob_start();
    if ($fotosCount > 0): ?>
    <div class="afiliado-gallery guia-gallery">
      <?php foreach ($punto['imagenes'] as $idx => $imgUrl): ?>
      <button type="button" class="afiliado-gallery__slide" data-src="<?= htmlspecialchars((string) $imgUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver imagen <?= (int) $idx + 1 ?>">
        <img src="<?= htmlspecialchars((string) $imgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $nombreEsc ?>" loading="lazy" decoding="async" width="320" height="200">
      </button>
      <?php endforeach; ?>
    </div>
    <?php endif;
    $galeriaHtml = (string) ob_get_clean();

    ob_start();
    if ($punto['latitud'] !== null && $punto['longitud'] !== null): ?>
    <div class="afiliado-map-wrap">
    <div id="guia-lugar-mapa-inicio" class="afiliado-map guia-map-inicio" role="application" aria-label="Mapa del lugar"></div>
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
    <?php endif;
    $ubicacionHtml = (string) ob_get_clean();

    $blocks = [
        render_guia_inicio_block('Acerca de', 'fa-solid fa-circle-info', 'acerca', $acercaHtml),
    ];
    if ($tieneVideo) {
        $blocks[] = render_guia_inicio_block('Galería de videos', 'fa-brands fa-youtube', 'video', $videoHtml);
    }
    if ($maps360EmbedInicio !== '') {
        $blocks[] = render_guia_inicio_block('Vista 360°', 'fa-solid fa-street-view', 'vista360', $maps360Html);
    }
    if ($fotosCount > 0) {
        $blocks[] = render_guia_inicio_block('Galeria de Fotos', 'fa-solid fa-images', 'galeria', $galeriaHtml);
    }
    $blocks[] = render_guia_inicio_block('Ubicación', 'fa-solid fa-location-dot', 'ubicacion', $ubicacionHtml);

    render_guia_inicio_grid($blocks);
}
