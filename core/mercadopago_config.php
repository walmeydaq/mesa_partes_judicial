<?php
/**
 * Configuración Mercado Pago (Checkout Pro).
 *
 * Llaves desde C:\xampp\sisprocu.env (MP_ACCESS_TOKEN, MP_PUBLIC_KEY, MP_MODE, MP_WEBHOOK_SECRET).
 * Este archivo no debe contener secretos reales.
 *
 * https://www.mercadopago.com.pe/developers/panel
 * - ACCESS_TOKEN: credenciales de producción o test
 * - PUBLIC_KEY: opcional (Checkout Bricks / SDK JS); Checkout Pro usa Access Token
 * - WEBHOOK_SECRET: firma x-signature (Webhooks → Configurar notificaciones)
 */
declare(strict_types=1);

require_once __DIR__ . '/env_load.php';

chincha_env_load();

if (!defined('MP_ACCESS_TOKEN')) {
    $token = trim((string) (chincha_env('MP_ACCESS_TOKEN') ?? ''));
    define('MP_ACCESS_TOKEN', $token !== '' ? $token : 'TEST-REEMPLAZAR_CON_ACCESS_TOKEN');
}

if (!defined('MP_PUBLIC_KEY')) {
    $pk = trim((string) (chincha_env('MP_PUBLIC_KEY') ?? ''));
    define('MP_PUBLIC_KEY', $pk !== '' ? $pk : 'TEST-REEMPLAZAR_CON_PUBLIC_KEY');
}

/** test | live */
if (!defined('MP_MODE')) {
    $mode = strtolower(trim((string) (chincha_env('MP_MODE') ?? 'test')));
    define('MP_MODE', in_array($mode, ['test', 'live'], true) ? $mode : 'test');
}

if (!defined('MP_CURRENCY')) {
    define('MP_CURRENCY', 'PEN');
}

/** Secret de firma de webhooks (vacío = no validar x-signature). */
if (!defined('MP_WEBHOOK_SECRET')) {
    define('MP_WEBHOOK_SECRET', trim((string) (chincha_env('MP_WEBHOOK_SECRET') ?? '')));
}
