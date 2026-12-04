<?php
declare(strict_types=1);

/**
 * Enlaces públicos a Google Maps (ubicación y direcciones).
 */

function maps_destination_query(?float $lat, ?float $lng, ?string $address = null): string
{
    if ($lat !== null && $lng !== null && ($lat != 0.0 || $lng != 0.0)) {
        return (string) $lat . ',' . (string) $lng;
    }

    return trim((string) $address);
}

function maps_place_url(?float $lat, ?float $lng, ?string $address = null): string
{
    $dest = maps_destination_query($lat, $lng, $address);
    if ($dest === '') {
        return '';
    }

    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($dest);
}

function maps_directions_url(
    ?float $lat,
    ?float $lng,
    ?string $address = null,
    string $travelMode = 'driving'
): string {
    $dest = maps_destination_query($lat, $lng, $address);
    if ($dest === '') {
        return '';
    }

    return 'https://www.google.com/maps/dir/?api=1&destination='
        . rawurlencode($dest)
        . '&travelmode=' . rawurlencode($travelMode);
}

/**
 * Botones: Cómo llegar + Abrir en Google Maps.
 */
function render_maps_action_links(?float $lat, ?float $lng, ?string $address = null): void
{
    $placeUrl = maps_place_url($lat, $lng, $address);
    $directionsUrl = maps_directions_url($lat, $lng, $address);
    if ($placeUrl === '' && $directionsUrl === '') {
        return;
    }
    ?>
<div class="afiliado-map-actions">
  <?php if ($directionsUrl !== ''): ?>
  <a href="<?= htmlspecialchars($directionsUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="dir-btn dir-btn--gold">
    <i class="fa-solid fa-route" aria-hidden="true"></i> Cómo llegar
  </a>
  <?php endif; ?>
  <?php if ($placeUrl !== ''): ?>
  <a href="<?= htmlspecialchars($placeUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="dir-btn dir-btn--outline">
    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Abrir en Google Maps
  </a>
  <?php endif; ?>
</div>
    <?php
}
