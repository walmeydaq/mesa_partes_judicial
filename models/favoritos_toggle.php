<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/security_helper.php';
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

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

$idProducto = (int) ($_POST['id_producto'] ?? 0);

if ($idProducto <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Producto inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/favoritos_helper.php';

$idUsuario = favoritos_id_usuario_sesion();

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM producto p
        INNER JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE p.id_producto = :id AND p.estado = 'activo' AND c.estado = 'activo'");
    $stmt->execute([':id' => $idProducto]);
    if ((int) $stmt->fetchColumn() === 0) {
        echo json_encode(['ok' => false, 'msg' => 'Producto no disponible'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = favoritos_toggle($pdo, $idUsuario, $idProducto);

    if (!$result['ok']) {
        echo json_encode([
            'ok' => false,
            'msg' => $result['msg'] ?? 'No se pudo actualizar favoritos.',
            'favorito' => false,
            'ids' => $result['ids'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'favorito' => $result['favorito'],
        'ids' => $result['ids'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al actualizar favoritos'], JSON_UNESCAPED_UNICODE);
}
