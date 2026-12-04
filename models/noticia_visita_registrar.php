<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('noticia_visita', 30, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'msg' => 'Demasiadas solicitudes. Intente más tarde.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/visita_helper.php';

$idPublicacion = isset($_POST['id_publicacion']) ? (int) $_POST['id_publicacion'] : 0;

if ($idPublicacion <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'id_publicacion inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idUsuario = visita_usuario_sesion_id();

try {
    $resultado = visita_registrar_noticia($pdo, $idPublicacion, $idUsuario);
    if ($resultado === null) {
        echo json_encode(['ok' => false, 'msg' => 'Noticia no encontrada'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'visitas' => $resultado['visitas'],
        'registrada' => $resultado['registrada'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e, 500, 'Error al registrar visita');
}
