<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

$idPublicacion = (int) ($_GET['id_publicacion'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));

if ($idPublicacion <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Publicación inválida']);
    exit;
}

try {
    $stCount = $pdo->prepare(
        "SELECT COUNT(*) FROM directorio_publicacion_comentario
         WHERE id_publicacion = ? AND estado = 'activo'"
    );
    $stCount->execute([$idPublicacion]);
    $total = (int) $stCount->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $st = $pdo->prepare(
        "SELECT c.id_comentario, c.comentario, c.fecha_comentario,
                u.nombres, u.apellidos, u.url_imagen
         FROM directorio_publicacion_comentario c
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE c.id_publicacion = ? AND c.estado = 'activo'
         ORDER BY c.fecha_comentario ASC
         LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset
    );
    $st->execute([$idPublicacion]);

    $items = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $avatar = trim((string) ($row['url_imagen'] ?? ''));
        $items[] = [
            'id_comentario' => (int) $row['id_comentario'],
            'comentario' => (string) $row['comentario'],
            'fecha_comentario' => (string) $row['fecha_comentario'],
            'fecha_relativa' => directorio_publicacion_fecha_relativa((string) $row['fecha_comentario']),
            'autor' => trim((string) ($row['nombres'] ?? '') . ' ' . (string) ($row['apellidos'] ?? '')),
            'avatar' => $avatar !== '' ? '/' . ltrim($avatar, '/') : '',
        ];
    }

    echo json_encode([
        'ok' => true,
        'items' => $items,
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar comentarios']);
}
