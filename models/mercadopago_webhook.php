<?php
declare(strict_types=1);

/**
 * Webhook IPN / Webhooks de Mercado Pago.
 * No requiere CSRF (llamada desde MP).
 * Si MP_WEBHOOK_SECRET está definido, valida header x-signature.
 * Siempre revalida el pago consultando la API.
 */

require_once __DIR__ . '/../includes/security_helper.php';
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/mercadopago_helper.php';
require_once __DIR__ . '/../includes/mercadopago_pago_helper.php';

if (!mercadopago_esta_configurado()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'msg' => 'Mercado Pago no configurado'], JSON_UNESCAPED_UNICODE);
    exit;
}

$topic = (string) ($_GET['topic'] ?? $_GET['type'] ?? '');
$id = (string) ($_GET['id'] ?? $_GET['data.id'] ?? $_GET['data_id'] ?? '');

$raw = file_get_contents('php://input');
$body = [];
if (is_string($raw) && $raw !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $body = $decoded;
    }
}

if ($id === '' && isset($body['data']['id'])) {
    $id = (string) $body['data']['id'];
}
if ($topic === '' && isset($body['type'])) {
    $topic = (string) $body['type'];
}
if ($topic === '' && isset($body['action'])) {
    $topic = (string) $body['action'];
}

$topicNorm = strtolower($topic);
$esPago = $topicNorm === 'payment'
    || $topicNorm === 'payment.created'
    || $topicNorm === 'payment.updated'
    || str_contains($topicNorm, 'payment');

if (!$esPago || $id === '' || !preg_match('/^\d+$/', $id)) {
    // ACK genérico para topics que no procesamos (merchant_order, etc.)
    echo json_encode(['ok' => true, 'msg' => 'ignored', 'topic' => $topic], JSON_UNESCAPED_UNICODE);
    exit;
}

$xSignature = (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? '');
$xRequestId = (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '');
if (!mercadopago_validar_webhook_firma($xSignature, $xRequestId, $id)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Firma de webhook inválida'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $resp = mercadopago_obtener_pago($id);
    if (!$resp['ok'] || empty($resp['payment'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => $resp['msg'] ?? 'Pago no encontrado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $payment = $resp['payment'];
    if (!mercadopago_pago_esta_aprobado($payment)) {
        echo json_encode([
            'ok' => true,
            'msg' => 'Pago aún no aprobado',
            'status' => $payment['status'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = mercadopago_aplicar_pago_aprobado($pdo, $payment);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('mercadopago_webhook: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error interno'], JSON_UNESCAPED_UNICODE);
}
