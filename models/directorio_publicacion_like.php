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
if ($idPublicacion <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Publicación inválida']);
    exit;
}

try {
    if (!directorio_publicacion_existe_activa($pdo, $idPublicacion)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Publicación no encontrada']);
        exit;
    }

    $stLike = $pdo->prepare(
        'SELECT id_like FROM directorio_publicacion_like WHERE id_publicacion = ? AND id_usuario = ? LIMIT 1'
    );
    $stLike->execute([$idPublicacion, $idUsuario]);
    $existing = $stLike->fetchColumn();

    if ($existing) {
        $pdo->prepare('DELETE FROM directorio_publicacion_like WHERE id_like = ?')->execute([(int) $existing]);
        $liked = false;
    } else {
        $pdo->prepare(
            'INSERT INTO directorio_publicacion_like (id_publicacion, id_usuario) VALUES (?, ?)'
        )->execute([$idPublicacion, $idUsuario]);
        $liked = true;
    }

    directorio_publicacion_sync_contadores($pdo, $idPublicacion);

    $stCount = $pdo->prepare('SELECT likes FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1');
    $stCount->execute([$idPublicacion]);
    $likes = (int) $stCount->fetchColumn();

    echo json_encode(['ok' => true, 'liked' => $liked, 'likes' => $likes], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar me gusta']);
}
