<?php
declare(strict_types=1);

/**
 * Clave de la API de Google Maps.
 *
 * Fuente: GOOGLE_MAPS_API_KEY en C:\xampp\sisprocu.env (fuera de webroot).
 */
require_once __DIR__ . '/../core/env_load.php';

if (!function_exists('google_maps_api_key')) {
    function google_maps_api_key(): string
    {
        chincha_env_load();

        return trim((string) (chincha_env('GOOGLE_MAPS_API_KEY') ?? ''));
    }
}

if (!function_exists('google_maps_api_key_attr')) {
    /**
     * Clave lista para incrustar en un atributo HTML (escapada).
     */
    function google_maps_api_key_attr(): string
    {
        return htmlspecialchars(google_maps_api_key(), ENT_QUOTES);
    }
}

if (!function_exists('google_maps_api_key_js')) {
    /**
     * Clave lista para incrustar dentro de un bloque <script> (contexto JS).
     * Devuelve un literal JSON seguro (string entrecomillado o "" si no hay key).
     */
    function google_maps_api_key_js(): string
    {
        return json_encode(
            google_maps_api_key(),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        );
    }
}

if (!function_exists('google_maps_enqueue')) {
    /**
     * Carga la API de Google Maps respetando consentimiento de terceros.
     * - Sin preferencia o con «terceros»: script directo (como antes; mapas visibles).
     * - Con «necessary»: solo encola para ChinchaMaps tras «Activar mapa» / «Entendido».
     *
     * @param string $callback Nombre de función global a invocar cuando la API esté lista
     * @param string $libraries Librerías (p. ej. "places"); vacío si no aplica
     */
    function google_maps_enqueue(string $callback = '', string $libraries = ''): void
    {
        $key = google_maps_api_key();
        $payload = [
            'key' => $key,
            'callback' => $callback,
            'libraries' => $libraries,
        ];
        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        );

        $consent = isset($_COOKIE['chincha_consent']) ? (string) $_COOKIE['chincha_consent'] : '';
        $blockMaps = ($consent === 'necessary');

        echo '<script>(function(){'
            . 'window.GOOGLE_MAPS_KEY=window.GOOGLE_MAPS_KEY||' . google_maps_api_key_js() . ';'
            . 'window.__chinchaMapsQueue=window.__chinchaMapsQueue||[];'
            . 'window.__chinchaMapsQueue.push(' . $json . ');'
            . 'window.__chinchaMapsLast=' . $json . ';'
            . 'if(window.ChinchaMaps&&typeof window.ChinchaMaps.flush==="function"){window.ChinchaMaps.flush();}'
            . '})();</script>' . "\n";

        if ($blockMaps || $key === '') {
            return;
        }

        $src = 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode($key)
            . '&callback=' . rawurlencode($callback !== '' ? $callback : 'chinchaMapsBoot');
        if ($libraries !== '') {
            $src .= '&libraries=' . rawurlencode($libraries);
        }
        echo '<script async defer src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" id="chincha-google-maps-script"></script>' . "\n";
    }
}
