<?php
declare(strict_types=1);

require_once __DIR__ . '/evento_local_helper.php';

function evento_local_card_partial_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $theme = defined('THEME_NAME') ? (string) THEME_NAME : 'chincha';
    $candidate = __DIR__ . '/../themes/' . $theme . '/partials/evento-local-card.php';
    if (!is_file($candidate)) {
        $candidate = __DIR__ . '/../themes/chincha/partials/evento-local-card.php';
    }
    $path = $candidate;
    return $path;
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function evento_local_formatear_listado(array $row): array
{
    $slug = (string) ($row['slug'] ?? '');
    $fechaInicio = (string) ($row['fecha_inicio'] ?? '');
    $fechaEvento = evento_local_fecha_evento_valor($row);
    $visitas = (int) ($row['visitas'] ?? 0);
    $esFestividad = (int) ($row['es_festividad'] ?? 0) === 1;
    $mes = (int) ($row['mes'] ?? 0);
    $dia = (int) ($row['dia'] ?? 0);
    $fechaLabel = evento_local_format_datetime_label($fechaEvento);
    if ($esFestividad && $mes > 0 && $dia > 0) {
        $fechaLabel = evento_local_festividad_fecha_label($mes, $dia, true);
    }

    return [
        'id_evento' => (int) ($row['id_evento'] ?? 0),
        'titulo' => (string) ($row['titulo'] ?? ''),
        'slug' => $slug,
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'url' => evento_local_public_url($slug),
        'url_imagen' => evento_local_imagen_url($row['url_imagen'] ?? null),
        'fecha_inicio' => $fechaInicio,
        'fecha_evento' => $fechaEvento,
        'fecha_label' => $fechaLabel,
        'disponible_label' => evento_local_disponibilidad_label($row),
        'lugar' => (string) ($row['lugar'] ?? ''),
        'categoria_nombre' => (string) ($row['categoria_nombre'] ?? ''),
        'categoria_slug' => (string) ($row['categoria_slug'] ?? ''),
        'visitas' => $visitas,
        'visitas_texto' => evento_local_format_visitas_label($visitas),
        'latitud' => isset($row['latitud']) ? (float) $row['latitud'] : null,
        'longitud' => isset($row['longitud']) ? (float) $row['longitud'] : null,
        'es_festividad' => $esFestividad ? 1 : 0,
        'mes' => $mes,
        'dia' => $dia,
    ];
}

/**
 * Ítem liviano para marcadores / DirMapPopup de eventos.
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function evento_local_formatear_mapa(array $row): array
{
    $slug = (string) ($row['slug'] ?? '');
    $fechaInicio = (string) ($row['fecha_inicio'] ?? '');
    $fechaEvento = evento_local_fecha_evento_valor($row);
    $lat = evento_local_parse_coord($row['latitud'] ?? null);
    $lng = evento_local_parse_coord($row['longitud'] ?? null);
    $esFestividad = (int) ($row['es_festividad'] ?? 0) === 1;
    $mes = (int) ($row['mes'] ?? 0);
    $dia = (int) ($row['dia'] ?? 0);
    $fechaLabel = evento_local_format_datetime_label($fechaEvento);
    if ($esFestividad && $mes > 0 && $dia > 0) {
        $fechaLabel = evento_local_festividad_fecha_label($mes, $dia, true);
    }

    return [
        'id_evento' => (int) ($row['id_evento'] ?? 0),
        'titulo' => (string) ($row['titulo'] ?? ''),
        'slug' => $slug,
        'url' => evento_local_public_url($slug),
        'url_imagen' => evento_local_imagen_url($row['url_imagen'] ?? null),
        'fecha_inicio' => $fechaInicio,
        'fecha_evento' => $fechaEvento,
        'fecha_label' => $fechaLabel,
        'lugar' => (string) ($row['lugar'] ?? ''),
        'categoria_nombre' => (string) ($row['categoria_nombre'] ?? ''),
        'latitud' => $lat,
        'longitud' => $lng,
        'es_festividad' => (int) ($row['es_festividad'] ?? 0) === 1 ? 1 : 0,
    ];
}

/**
 * @param array<string,mixed> $item
 */
function evento_local_card_html(array $item): string
{
    static $loaded = false;
    if (!$loaded) {
        require_once evento_local_card_partial_path();
        $loaded = true;
    }
    ob_start();
    render_evento_local_card($item);
    return (string) ob_get_clean();
}
