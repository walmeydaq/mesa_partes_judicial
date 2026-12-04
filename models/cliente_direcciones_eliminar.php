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

$idDireccion = (int) ($_POST['id_direccion'] ?? 0);
$idUsuario   = (int) $usuario['id'];

try {
    $stmtC = $pdo->prepare("SELECT id_cliente FROM clientes WHERE id_usuario_web = ? LIMIT 1");
    $stmtC->execute([$idUsuario]);
    $idCliente = (int) ($stmtC->fetchColumn() ?: 0);
    if ($idCliente <= 0 || $idDireccion <= 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Dirección inválida.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $stmt = $pdo->prepare(
        "UPDATE clientes_direcciones SET estado = 'inactivo'
          WHERE id_direccion = ? AND id_cliente = ?"
    );
    $stmt->execute([$idDireccion, $idCliente]);
    echo json_encode(['ok' => true, 'mensaje' => 'Dirección eliminada.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al eliminar.'], JSON_UNESCAPED_UNICODE);
}
