<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

$slug = trim((string) ($_GET['slug'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);

try {
    $row = null;
    if ($slug !== '') {
        $row = noticia_por_slug($pdo, $slug);
    } elseif ($id > 0) {
        $st = $pdo->prepare(
            directorio_publicacion_select_base()
            . " WHERE p.id_publicacion = ? AND p.tipo_contenido = 'noticia' AND p.estado = 'activo' LIMIT 1"
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Noticia no encontrada'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'data' => directorio_publicacion_formatear_feed($row),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('noticias_obtener: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al obtener noticia'], JSON_UNESCAPED_UNICODE);
}
