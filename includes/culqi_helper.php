<?php
declare(strict_types=1);

/**
 * Helper de integración con Culqi (https://www.culqi.com).
 * Requiere extensión cURL. Lee llaves desde core/culqi_config.php.
 */

require_once __DIR__ . '/../core/culqi_config.php';

/**
 * Devuelve la llave pública para usar en el frontend con Culqi.js.
 */
function culqi_get_public_key(): string {
    return defined('CULQI_PUBLIC_KEY') ? (string) CULQI_PUBLIC_KEY : '';
}

/**
 * Indica si la integración está configurada con llaves válidas.
 */
function culqi_esta_configurado(): bool {
    $pk = culqi_get_public_key();
    $sk = defined('CULQI_SECRET_KEY') ? (string) CULQI_SECRET_KEY : '';
    if ($pk === '' || $sk === '') return false;
    if (strpos($pk, 'REEMPLAZAR') !== false || strpos($sk, 'REEMPLAZAR') !== false) return false;
    return preg_match('/^pk_(test|live)_/', $pk) === 1
        && preg_match('/^sk_(test|live)_/', $sk) === 1;
}

/**
 * Crea un cargo en Culqi.
 *
 * @param string $tokenId       Token generado por Culqi.js en el frontend.
 * @param int    $montoCentimos Monto en céntimos (p.ej. 1550 = S/ 15.50).
 * @param string $email         Email del cliente.
 * @param array  $metadata      Metadata libre (id_pedido, etc.).
 * @return array{ok:bool, msg:string, charge?:array}
 */
function culqi_crear_cargo(
    string $tokenId,
    int $montoCentimos,
    string $email,
    array $metadata = []
): array {
    if (!culqi_esta_configurado()) {
        return ['ok' => false, 'msg' => 'Culqi no está configurado. Revisa core/culqi_config.php'];
    }
    if ($tokenId === '' || $montoCentimos <= 0 || $email === '') {
        return ['ok' => false, 'msg' => 'Datos incompletos para procesar el pago'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'msg' => 'La extensión cURL no está disponible en el servidor'];
    }

    $payload = [
        'amount'            => $montoCentimos,
        'currency_code'     => defined('CULQI_CURRENCY') ? CULQI_CURRENCY : 'PEN',
        'email'             => $email,
        'source_id'         => $tokenId,
        'description'       => isset($metadata['descripcion']) ? (string) $metadata['descripcion'] : 'Pedido Delivery',
        'metadata'          => array_map('strval', $metadata),
    ];

    $ch = curl_init('https://api.culqi.com/v2/charges');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . CULQI_SECRET_KEY,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
    ]);

    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return ['ok' => false, 'msg' => 'No se pudo conectar con Culqi: ' . $err];
    }

    $data = json_decode((string) $resp, true);
    if (!is_array($data)) {
        return ['ok' => false, 'msg' => 'Respuesta inválida de Culqi'];
    }

    if ($http >= 200 && $http < 300 && isset($data['id'])) {
        return ['ok' => true, 'msg' => 'Cargo aprobado', 'charge' => $data];
    }

    $msg = (string) ($data['merchant_message'] ?? $data['user_message'] ?? $data['message'] ?? 'Cargo rechazado');
    return ['ok' => false, 'msg' => $msg, 'charge' => $data];
}
