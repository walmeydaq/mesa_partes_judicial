<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tokenPost    = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida (CSRF).'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require __DIR__ . '/../includes/pedido_crear_helper.php';

$idUsuario = (int) $usuario['id'];

try {
    $stmtDni = $pdo->prepare('SELECT dni FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stmtDni->execute([$idUsuario]);
    if (trim((string) ($stmtDni->fetchColumn() ?: '')) === '') {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Debes registrar tu DNI en tu perfil antes de continuar.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo validar el usuario.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$items = json_decode((string) ($_POST['items'] ?? ''), true);
$payload = [
    'tipo_entrega' => 'delivery',
    'id_envio_tipo' => (int) ($_POST['id_envio_tipo'] ?? 0),
    'id_direccion' => (int) ($_POST['id_direccion'] ?? 0),
    'id_establecimiento' => (int) ($_POST['id_establecimiento'] ?? 0),
    'comentarios' => trim((string) ($_POST['comentarios'] ?? '')),
    'direccion_envio' => trim((string) ($_POST['direccion_envio'] ?? '')),
    'items' => is_array($items) ? $items : [],
];

$val = pedido_checkout_validar_payload($pdo, $payload);
if (!$val['ok']) {
    echo json_encode(['ok' => false, 'mensaje' => $val['mensaje'] ?? 'Datos inválidos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$resumen = pedido_resumen_desde_payload($pdo, $idUsuario, $payload);
if (!$resumen['ok']) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $resumen['mensaje'] ?? 'No se pudo preparar el pedido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

pedido_checkout_guardar_sesion($idUsuario, $val['payload']);

echo json_encode([
    'ok' => true,
    'mensaje' => 'Continúa con el pago.',
    'resumen' => $resumen['resumen'],
], JSON_UNESCAPED_UNICODE);
