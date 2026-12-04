<?php
declare(strict_types=1);


require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debe iniciar sesión', 'ids' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/favoritos_helper.php';

$idUsuario = favoritos_id_usuario_sesion();

try {
    $ids = favoritos_listar_ids($pdo, $idUsuario);
    echo json_encode(['ok' => true, 'ids' => $ids], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar favoritos', 'ids' => []], JSON_UNESCAPED_UNICODE);
}
