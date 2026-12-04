<?php
/**
 * Configuración Facturador PRO.
 *
 * URL y token desde C:\xampp\sisprocu.env (FACTURADORPRO_API_URL, FACTURADORPRO_API_TOKEN).
 * Series por defecto (deben existir también en ventas_series).
 */
declare(strict_types=1);

require_once __DIR__ . '/env_load.php';

chincha_env_load();

if (!defined('FACTURADORPRO_API_URL')) {
    $url = trim((string) (chincha_env('FACTURADORPRO_API_URL') ?? ''));
    if ($url !== '' && !str_ends_with($url, '/')) {
        $url .= '/';
    }
    define('FACTURADORPRO_API_URL', $url);
}

if (!defined('FACTURADORPRO_API_TOKEN')) {
    define('FACTURADORPRO_API_TOKEN', trim((string) (chincha_env('FACTURADORPRO_API_TOKEN') ?? '')));
}

if (!defined('FACTURADORPRO_SERIE_FACTURA')) {
    define('FACTURADORPRO_SERIE_FACTURA', 'F001');
}

if (!defined('FACTURADORPRO_SERIE_BOLETA')) {
    define('FACTURADORPRO_SERIE_BOLETA', 'B001');
}
