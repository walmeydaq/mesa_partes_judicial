<?php
declare(strict_types=1);

/**
 * Helper Mercado Pago — Checkout Pro (preferencias + consulta de pagos).
 * Usa cURL; lee tokens desde core/mercadopago_config.php.
 */

require_once __DIR__ . '/../core/mercadopago_config.php';
require_once __DIR__ . '/seo_helper.php';

function mercadopago_get_public_key(): string
{
    return defined('MP_PUBLIC_KEY') ? (string) MP_PUBLIC_KEY : '';
}

function mercadopago_get_access_token(): string
{
    return defined('MP_ACCESS_TOKEN') ? (string) MP_ACCESS_TOKEN : '';
}

function mercadopago_esta_configurado(): bool
{
    $token = mercadopago_get_access_token();
    if ($token === '' || str_contains($token, 'REEMPLAZAR')) {
        return false;
    }
    return (bool) preg_match('/^(TEST|APP_USR)-/', $token);
}

/**
 * @param array<string,mixed> $payload
 * @return array{ok:bool,msg:string,http?:int,data?:array}
 */
function mercadopago_api_request(string $method, string $path, ?array $payload = null): array
{
    if (!mercadopago_esta_configurado()) {
        return ['ok' => false, 'msg' => 'Mercado Pago no está configurado. Define MP_ACCESS_TOKEN en sisprocu.env'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'msg' => 'La extensión cURL no está disponible en el servidor'];
    }

    $url = 'https://api.mercadopago.com/' . ltrim($path, '/');
    $ch = curl_init($url);
    $headers = [
        'Authorization: Bearer ' . mercadopago_get_access_token(),
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
    ];
    if ($payload !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opts);

    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return ['ok' => false, 'msg' => 'No se pudo conectar con Mercado Pago: ' . $err, 'http' => $http];
    }

    $data = json_decode($resp, true);
    if (!is_array($data)) {
        return ['ok' => false, 'msg' => 'Respuesta inválida de Mercado Pago', 'http' => $http];
    }

    if ($http < 200 || $http >= 300) {
        $msg = (string) ($data['message'] ?? $data['error'] ?? 'Error Mercado Pago');
        if (!empty($data['cause'][0]['description'])) {
            $msg = (string) $data['cause'][0]['description'];
        }
        return ['ok' => false, 'msg' => $msg, 'http' => $http, 'data' => $data];
    }

    return ['ok' => true, 'msg' => 'OK', 'http' => $http, 'data' => $data];
}

/**
 * Crea una preferencia Checkout Pro.
 *
 * @param list<array{title:string,quantity:int,unit_price:float,currency_id?:string}> $items
 * @param array{success:string,failure:string,pending:string} $backUrls
 * @return array{ok:bool,msg:string,preference_id?:string,init_point?:string,sandbox_init_point?:string,data?:array}
 */
function mercadopago_crear_preferencia(
    array $items,
    string $externalReference,
    array $backUrls,
    string $notificationUrl,
    ?string $payerEmail = null
): array {
    $payload = [
        'items' => array_map(static function (array $item): array {
            return [
                'title' => mb_substr((string) ($item['title'] ?? 'Pago'), 0, 256),
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'unit_price' => round((float) ($item['unit_price'] ?? 0), 2),
                'currency_id' => (string) ($item['currency_id'] ?? (defined('MP_CURRENCY') ? MP_CURRENCY : 'PEN')),
            ];
        }, $items),
        'external_reference' => mb_substr($externalReference, 0, 256),
        'back_urls' => [
            'success' => $backUrls['success'],
            'failure' => $backUrls['failure'],
            'pending' => $backUrls['pending'],
        ],
        'notification_url' => $notificationUrl,
        'statement_descriptor' => 'DIRECTORIO',
    ];

    // auto_return exige HTTPS; en localhost HTTP no se incluye.
    if (str_starts_with($backUrls['success'], 'https://')) {
        $payload['auto_return'] = 'approved';
    }

    if ($payerEmail !== null && $payerEmail !== '') {
        $payload['payer'] = ['email' => $payerEmail];
    }

    $resp = mercadopago_api_request('POST', 'checkout/preferences', $payload);
    if (!$resp['ok']) {
        return ['ok' => false, 'msg' => $resp['msg'], 'data' => $resp['data'] ?? null];
    }

    $data = $resp['data'] ?? [];
    $preferenceId = (string) ($data['id'] ?? '');
    $initPoint = (string) ($data['init_point'] ?? '');
    $sandbox = (string) ($data['sandbox_init_point'] ?? '');
    $mode = defined('MP_MODE') ? (string) MP_MODE : 'test';
    $redirect = ($mode === 'live' || $sandbox === '') ? $initPoint : $sandbox;

    if ($preferenceId === '' || $redirect === '') {
        return ['ok' => false, 'msg' => 'Preferencia creada sin URL de pago', 'data' => $data];
    }

    return [
        'ok' => true,
        'msg' => 'Preferencia creada',
        'preference_id' => $preferenceId,
        'init_point' => $redirect,
        'sandbox_init_point' => $sandbox,
        'data' => $data,
    ];
}

/**
 * @return array{ok:bool,msg:string,payment?:array}
 */
function mercadopago_obtener_pago(string $paymentId): array
{
    $paymentId = trim($paymentId);
    if ($paymentId === '' || !preg_match('/^\d+$/', $paymentId)) {
        return ['ok' => false, 'msg' => 'payment_id inválido'];
    }
    $resp = mercadopago_api_request('GET', 'v1/payments/' . rawurlencode($paymentId));
    if (!$resp['ok']) {
        return ['ok' => false, 'msg' => $resp['msg'], 'payment' => $resp['data'] ?? null];
    }
    return ['ok' => true, 'msg' => 'OK', 'payment' => $resp['data']];
}

/**
 * Busca pagos por external_reference.
 *
 * @return array{ok:bool,msg:string,results?:list<array>}
 */
function mercadopago_buscar_por_referencia(string $externalReference): array
{
    $ref = trim($externalReference);
    if ($ref === '') {
        return ['ok' => false, 'msg' => 'Referencia vacía'];
    }
    $path = 'v1/payments/search?external_reference=' . rawurlencode($ref) . '&sort=date_created&criteria=desc';
    $resp = mercadopago_api_request('GET', $path);
    if (!$resp['ok']) {
        return ['ok' => false, 'msg' => $resp['msg']];
    }
    $results = $resp['data']['results'] ?? [];
    return ['ok' => true, 'msg' => 'OK', 'results' => is_array($results) ? $results : []];
}

function mercadopago_pago_esta_aprobado(?array $payment): bool
{
    if ($payment === null) {
        return false;
    }
    $status = strtolower((string) ($payment['status'] ?? ''));
    return $status === 'approved';
}

function mercadopago_url_absoluta(string $path): string
{
    return seo_absolute_url($path, seo_base_url());
}

/**
 * URL de notificación con source_news=webhooks (firma x-signature).
 */
function mercadopago_notification_url(): string
{
    $url = mercadopago_url_absoluta('/models/mercadopago_webhook.php');
    $sep = str_contains($url, '?') ? '&' : '?';
    return $url . $sep . 'source_news=webhooks';
}

function mercadopago_get_webhook_secret(): string
{
    return defined('MP_WEBHOOK_SECRET') ? trim((string) MP_WEBHOOK_SECRET) : '';
}

/**
 * Valida x-signature de webhooks MP.
 * Si MP_WEBHOOK_SECRET está vacío, no exige firma (compatible con entornos sin secret).
 *
 * @see https://www.mercadopago.com.pe/developers/es/docs/your-integrations/notifications/webhooks
 */
function mercadopago_validar_webhook_firma(?string $xSignature, ?string $xRequestId, string $dataId): bool
{
    $secret = mercadopago_get_webhook_secret();
    if ($secret === '') {
        return true;
    }

    $xSignature = trim((string) $xSignature);
    $xRequestId = trim((string) $xRequestId);
    $dataId = strtolower(trim($dataId));

    if ($xSignature === '' || $dataId === '') {
        return false;
    }

    $ts = null;
    $v1 = null;
    foreach (explode(',', $xSignature) as $part) {
        $part = trim($part);
        if (str_starts_with($part, 'ts=')) {
            $ts = substr($part, 3);
        } elseif (str_starts_with($part, 'v1=')) {
            $v1 = substr($part, 3);
        }
    }

    if ($ts === null || $ts === '' || $v1 === null || $v1 === '') {
        return false;
    }

    $manifest = 'id:' . $dataId . ';';
    if ($xRequestId !== '') {
        $manifest .= 'request-id:' . $xRequestId . ';';
    }
    $manifest .= 'ts:' . $ts . ';';

    $computed = hash_hmac('sha256', $manifest, $secret);
    return hash_equals($computed, $v1);
}

function mercadopago_ref_pedido(int $idPedido): string
{
    return 'pedido:' . $idPedido;
}

function mercadopago_ref_recarga(int $idRecarga): string
{
    return 'recarga:' . $idRecarga;
}

/**
 * @return array{tipo:?string,id:int}
 */
function mercadopago_parse_external_reference(string $ref): array
{
    $ref = trim($ref);
    if (preg_match('/^pedido:(\d+)$/', $ref, $m)) {
        return ['tipo' => 'pedido', 'id' => (int) $m[1]];
    }
    if (preg_match('/^recarga:(\d+)$/', $ref, $m)) {
        return ['tipo' => 'recarga', 'id' => (int) $m[1]];
    }
    return ['tipo' => null, 'id' => 0];
}
