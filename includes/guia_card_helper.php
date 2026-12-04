<?php
declare(strict_types=1);

/**
 * @return array<string, array{label:string,icon:string}>
 */
function guia_tipos_catalogo(): array
{
    return [
        'turismo' => ['label' => 'Turismo', 'icon' => 'fa-umbrella-beach'],
        'arqueologico' => ['label' => 'Arqueológico', 'icon' => 'fa-landmark'],
        'comercial' => ['label' => 'Gastronómico', 'icon' => 'fa-utensils'],
        'estatal' => ['label' => 'Estatal', 'icon' => 'fa-building-columns'],
        'otro' => ['label' => 'Otro', 'icon' => 'fa-map-location-dot'],
    ];
}

function guia_tipo_es_valido(string $tipo): bool
{
    return array_key_exists($tipo, guia_tipos_catalogo());
}

function guia_tipo_icono(string $tipo): string
{
    return guia_tipos_catalogo()[$tipo]['icon'] ?? 'fa-map-location-dot';
}

function guia_card_partial_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $theme = defined('THEME_NAME') ? (string) THEME_NAME : 'chincha';
    $candidate = __DIR__ . '/../themes/' . $theme . '/partials/guia-card.php';
    if (!is_file($candidate)) {
        $candidate = __DIR__ . '/../themes/chincha/partials/guia-card.php';
    }
    $path = $candidate;
    return $path;
}

/**
 * @param array<string,mixed> $item
 */
function guia_card_html(array $item): string
{
    static $loaded = false;
    if (!$loaded) {
        require_once guia_card_partial_path();
        $loaded = true;
    }
    ob_start();
    render_guia_card($item);
    return (string) ob_get_clean();
}
