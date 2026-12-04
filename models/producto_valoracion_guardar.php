<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

header('Content-Type: application/json; charset=utf-8');

security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debe iniciar sesión'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tokenPost = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenPost === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Sesión inválida'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idProducto = (int) ($_POST['id_producto'] ?? 0);
$puntuacion = (int) ($_POST['puntuacion'] ?? 0);

if ($idProducto <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Producto inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($puntuacion < 1 || $puntuacion > 5) {
    echo json_encode(['ok' => false, 'msg' => 'Selecciona entre 1 y 5 estrellas'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/producto_valoracion_helper.php';

$idUsuario = producto_valoracion_usuario_id();
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debe iniciar sesión'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if (!producto_valoracion_producto_publico($pdo, $idProducto)) {
        echo json_encode(['ok' => false, 'msg' => 'Producto no disponible'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    producto_valoracion_guardar($pdo, $idUsuario, $idProducto, $puntuacion);
    $resumen = producto_valoracion_resumen($pdo, $idProducto);

    echo json_encode([
        'ok' => true,
        'msg' => 'Calificación guardada',
        'promedio' => $resumen['promedio'],
        'total' => $resumen['total'],
        'mi_puntuacion' => $puntuacion,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('producto_valoracion_guardar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo guardar la calificación'], JSON_UNESCAPED_UNICODE);
}
