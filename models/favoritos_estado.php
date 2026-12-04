<?php
declare(strict_types=1);


require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

$idProducto = (int) ($_GET['id_producto'] ?? 0);

if ($idProducto <= 0) {
    echo json_encode(['ok' => false, 'favorito' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => true, 'favorito' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/favoritos_helper.php';

$idUsuario = favoritos_id_usuario_sesion();

try {
    $favorito = favoritos_es_favorito($pdo, $idUsuario, $idProducto);
    echo json_encode(['ok' => true, 'favorito' => $favorito], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'favorito' => false], JSON_UNESCAPED_UNICODE);
}
