<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/directorio_publicacion_moderacion_helper.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$idUsuario = directorio_publicacion_usuario_id();
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión']);
    exit;
}

$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!security_csrf_validate($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$idPublicacion = (int) ($_POST['id_publicacion'] ?? 0);
$motivo = trim((string) ($_POST['motivo'] ?? 'contenido_inapropiado'));
$comentario = isset($_POST['comentario']) ? trim((string) $_POST['comentario']) : null;

if ($idPublicacion <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Publicación inválida']);
    exit;
}

try {
    $result = pub_moderacion_registrar_reporte($pdo, $idPublicacion, $idUsuario, $motivo, $comentario);
    if (!$result['ok']) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $result['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($result['auto_oculto']) {
        cache_invalidate_publicaciones_feed();
    }
    echo json_encode([
        'ok' => true,
        'msg' => $result['msg'],
        'auto_oculto' => $result['auto_oculto'],
        'reportes_count' => $result['reportes_count'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo registrar el reporte']);
}
