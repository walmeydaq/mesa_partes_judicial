<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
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
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para comentar']);
    exit;
}

$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!security_csrf_validate($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$idPublicacion = (int) ($_POST['id_publicacion'] ?? 0);
$comentario = directorio_publicacion_sanitizar_comentario((string) ($_POST['comentario'] ?? ''));

if ($idPublicacion <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Publicación inválida']);
    exit;
}
if ($comentario === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Escribe un comentario']);
    exit;
}

try {
    if (!directorio_publicacion_existe_activa($pdo, $idPublicacion)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Publicación no encontrada']);
        exit;
    }

    $stCd = $pdo->prepare(
        'SELECT id_comentario FROM directorio_publicacion_comentario
         WHERE id_usuario = ? AND id_publicacion = ?
           AND fecha_comentario >= DATE_SUB(NOW(), INTERVAL ? SECOND)
         ORDER BY fecha_comentario DESC LIMIT 1'
    );
    $stCd->execute([$idUsuario, $idPublicacion, DIRECTORIO_PUBLICACION_COMENTARIO_COOLDOWN_SEC]);
    if ($stCd->fetchColumn()) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Espera unos segundos antes de comentar de nuevo']);
        exit;
    }

    $pdo->prepare(
        "INSERT INTO directorio_publicacion_comentario (id_publicacion, id_usuario, comentario, estado)
         VALUES (?, ?, ?, 'activo')"
    )->execute([$idPublicacion, $idUsuario, $comentario]);

    $idComentario = (int) $pdo->lastInsertId();
    directorio_publicacion_sync_contadores($pdo, $idPublicacion);

    $stCount = $pdo->prepare('SELECT comentarios FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1');
    $stCount->execute([$idPublicacion]);
    $total = (int) $stCount->fetchColumn();

    echo json_encode([
        'ok' => true,
        'id_comentario' => $idComentario,
        'comentarios' => $total,
        'mensaje' => 'Comentario publicado',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el comentario']);
}
