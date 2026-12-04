<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Debes iniciar sesión para registrar el pedido.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require __DIR__ . '/../includes/pedido_crear_helper.php';
require __DIR__ . '/../includes/sorteo_vinculo_helper.php';

$idUsuario = (int) $usuario['id'];

$tokenPost    = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida (CSRF).'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtDni = $pdo->prepare('SELECT dni FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stmtDni->execute([$idUsuario]);
    $dniUsuario = trim((string) ($stmtDni->fetchColumn() ?: ''));
    if ($dniUsuario === '') {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Debes registrar tu DNI en tu perfil antes de confirmar el pedido.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo validar el usuario.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$items = json_decode((string) ($_POST['items'] ?? ''), true);
$tipoEntrega = trim((string) ($_POST['tipo_entrega'] ?? 'delivery'));
$tokenSorteo = trim((string) ($_POST['sorteo_token'] ?? ''));
if ($tokenSorteo !== '') {
    sorteo_vinculo_guardar_token($tokenSorteo);
}
$idSorteo = sorteo_vinculo_id_para_pedido($pdo, $tipoEntrega);

$payload = [
    'tipo_entrega' => $tipoEntrega,
    'id_envio_tipo' => (int) ($_POST['id_envio_tipo'] ?? 0),
    'id_direccion' => (int) ($_POST['id_direccion'] ?? 0),
    'id_establecimiento' => (int) ($_POST['id_establecimiento'] ?? 0),
    'comentarios' => trim((string) ($_POST['comentarios'] ?? '')),
    'direccion_envio' => trim((string) ($_POST['direccion_envio'] ?? '')),
    'items' => is_array($items) ? $items : [],
    'id_sorteo' => $idSorteo,
];

$result = pedido_crear_desde_payload($pdo, $idUsuario, $payload);

if (!$result['ok']) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => $result['mensaje'] ?? 'Error al crear pedido',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'id_pedido' => $result['id_pedido'],
    'total' => $result['total'],
    'estado' => $result['estado'],
    'requiere_confirmacion' => $result['requiere_confirmacion'] ?? 0,
    'mensaje' => ($payload['tipo_entrega'] ?? '') === 'delivery'
        ? 'Pedido registrado. Procede con el pago.'
        : 'Pedido registrado correctamente.',
], JSON_UNESCAPED_UNICODE);
