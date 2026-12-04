<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';

function directorio_card_partial_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }

    $theme = defined('THEME_NAME') ? (string) THEME_NAME : 'chincha';
    $candidate = __DIR__ . '/../themes/' . $theme . '/partials/directorio-card.php';
    if (!is_file($candidate)) {
        $candidate = __DIR__ . '/../themes/chincha/partials/directorio-card.php';
    }

    $path = $candidate;
    return $path;
}

/**
 * @param array<string,mixed> $item
 */
function directorio_card_html(array $item): string
{
    static $loaded = false;
    if (!$loaded) {
        require_once directorio_card_partial_path();
        $loaded = true;
    }

    ob_start();
    render_directorio_card($item);
    return (string) ob_get_clean();
}
