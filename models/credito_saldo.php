<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/credito_helper.php';

$idUsuario = credito_usuario_id_sesion();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(5, min(50, (int) ($_GET['per_page'] ?? 15)));
$offset = ($page - 1) * $perPage;

try {
    $saldo = credito_obtener_saldo($pdo, $idUsuario);
    $hist = credito_listar_movimientos($pdo, $idUsuario, $perPage, $offset);
    echo json_encode([
        'ok' => true,
        'saldo' => $saldo,
        'movimientos' => $hist['items'],
        'total_movimientos' => $hist['total'],
        'page' => $page,
        'per_page' => $perPage,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al consultar saldo.'], JSON_UNESCAPED_UNICODE);
}
