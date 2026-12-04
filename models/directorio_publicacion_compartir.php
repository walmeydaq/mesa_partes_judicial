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
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para compartir']);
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

    $pdo->prepare(
        'INSERT INTO directorio_publicacion_compartido (id_publicacion, id_usuario) VALUES (?, ?)'
    )->execute([$idPublicacion, $idUsuario]);

    directorio_publicacion_sync_contadores($pdo, $idPublicacion);

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $stMeta = $pdo->prepare(
        "SELECT tipo_contenido, slug FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1"
    );
    $stMeta->execute([$idPublicacion]);
    $meta = $stMeta->fetch(PDO::FETCH_ASSOC) ?: [];
    $tipo = (string) ($meta['tipo_contenido'] ?? 'social');
    $slugNoticia = trim((string) ($meta['slug'] ?? ''));
    if ($tipo === 'noticia' && $slugNoticia !== '' && function_exists('noticia_public_url')) {
        $sharePath = noticia_public_url($slugNoticia);
    } else {
        $sharePath = '/?pub=' . $idPublicacion . '#pub-' . $idPublicacion;
    }
    if (str_starts_with($sharePath, 'http://') || str_starts_with($sharePath, 'https://')) {
        $shareUrl = $sharePath;
    } else {
        $shareUrl = $scheme . '://' . $host . (str_starts_with($sharePath, '/') ? $sharePath : '/' . $sharePath);
    }

    $stCount = $pdo->prepare('SELECT compartidos FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1');
    $stCount->execute([$idPublicacion]);
    $compartidos = (int) $stCount->fetchColumn();

    echo json_encode([
        'ok' => true,
        'compartidos' => $compartidos,
        'share_url' => $shareUrl,
        'mensaje' => 'Publicación compartida',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo registrar compartido']);
}
