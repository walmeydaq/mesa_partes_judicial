<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_session_start();
} else {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_csrf_token();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('validar_carrito_asociados', 40, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes. Espera un momento.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_delivery_helper.php';

$itemsJson = $_POST['items'] ?? '';
$itemsInput = json_decode((string) $itemsJson, true);

if (!is_array($itemsInput) || $itemsInput === []) {
    echo json_encode([
        'ok' => false,
        'mensaje' => 'No hay productos en el carrito.',
        'productos_sin_asociado' => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = pedido_items_disponibilidad_asociados($pdo, $itemsInput);

echo json_encode([
    'ok' => (bool) $result['ok'],
    'mensaje' => $result['mensaje'] ?? ($result['msg'] ?? ''),
    'solo_programado' => (bool) ($result['solo_programado'] ?? false),
    'productos_sin_asociado' => $result['productos_sin_asociado'] ?? [],
    'productos_afectados' => $result['productos_afectados'] ?? [],
    'productos_detalle' => $result['productos_detalle'] ?? [],
    'asociados' => $result['asociados'] ?? [],
], JSON_UNESCAPED_UNICODE);
