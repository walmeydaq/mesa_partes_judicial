<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

header('Content-Type: application/json; charset=utf-8');

security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debe iniciar sesión'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tokenPost = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenPost === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idProducto = (int) ($_POST['id_producto'] ?? 0);
$comentario = (string) ($_POST['comentario'] ?? '');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/producto_comentario_helper.php';

$idUsuario = producto_comentario_usuario_id();
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debe iniciar sesión'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $result = producto_comentario_guardar($pdo, $idUsuario, $idProducto, $comentario);
    if (!$result['ok']) {
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('producto_comentario_guardar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo guardar el comentario'], JSON_UNESCAPED_UNICODE);
}
