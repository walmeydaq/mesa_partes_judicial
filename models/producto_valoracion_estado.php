<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

header('Content-Type: application/json; charset=utf-8');

security_session_start();

$idProducto = (int) ($_GET['id_producto'] ?? $_GET['id'] ?? 0);

if ($idProducto <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Producto inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/producto_valoracion_helper.php';

try {
    if (!producto_valoracion_producto_publico($pdo, $idProducto)) {
        echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resumen = producto_valoracion_resumen($pdo, $idProducto);
    $idUsuario = producto_valoracion_usuario_id();
    $miPuntuacion = $idUsuario > 0
        ? producto_valoracion_usuario($pdo, $idUsuario, $idProducto)
        : null;

    echo json_encode([
        'ok' => true,
        'promedio' => $resumen['promedio'],
        'total' => $resumen['total'],
        'mi_puntuacion' => $miPuntuacion,
        'logueado' => $idUsuario > 0,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('producto_valoracion_estado: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al consultar valoración'], JSON_UNESCAPED_UNICODE);
}
