<?php
/**
 * Configuración Culqi.
 *
 * Llaves desde C:\xampp\sisprocu.env (CULQI_PUBLIC_KEY, CULQI_SECRET_KEY, CULQI_MODE).
 * Este archivo no debe contener secretos reales.
 *
 * https://culqi.com — en producción: CULQI_MODE=live y llaves pk_live_/sk_live_.
 */
declare(strict_types=1);

require_once __DIR__ . '/env_load.php';

chincha_env_load();

if (!defined('CULQI_PUBLIC_KEY')) {
    $pk = trim((string) (chincha_env('CULQI_PUBLIC_KEY') ?? ''));
    define('CULQI_PUBLIC_KEY', $pk !== '' ? $pk : 'pk_test_REEMPLAZAR_CON_LLAVE_PUBLICA');
}

if (!defined('CULQI_SECRET_KEY')) {
    $sk = trim((string) (chincha_env('CULQI_SECRET_KEY') ?? ''));
    define('CULQI_SECRET_KEY', $sk !== '' ? $sk : 'sk_test_REEMPLAZAR_CON_LLAVE_SECRETA');
}

if (!defined('CULQI_MODE')) {
    $mode = strtolower(trim((string) (chincha_env('CULQI_MODE') ?? 'test')));
    define('CULQI_MODE', in_array($mode, ['test', 'live'], true) ? $mode : 'test');
}

if (!defined('CULQI_CURRENCY')) {
    define('CULQI_CURRENCY', 'PEN');
}
