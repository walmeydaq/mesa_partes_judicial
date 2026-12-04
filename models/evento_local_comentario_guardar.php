<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

$idUsuario = (int) ($_SESSION['usuario']['id'] ?? 0);
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para comentar'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!security_rate_limit('evento_local_comentario', 20, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiados comentarios. Intente más tarde.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/evento_local_helper.php';

$idEvento = (int) ($_POST['id_evento'] ?? 0);
$comentario = evento_local_comentario_sanitizar((string) ($_POST['comentario'] ?? ''));

if ($idEvento <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Evento inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($comentario === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Escribe un comentario'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stEv = $pdo->prepare(
        "SELECT id_evento, estado, permitir_comentarios FROM evento_local WHERE id_evento = ? LIMIT 1"
    );
    $stEv->execute([$idEvento]);
    $ev = $stEv->fetch(PDO::FETCH_ASSOC);
    if (!$ev || !evento_local_comentarios_permitidos($ev)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Los comentarios no están habilitados en esta ficha'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stCd = $pdo->prepare(
        'SELECT id_comentario FROM evento_local_comentario
         WHERE id_usuario = ? AND id_evento = ?
           AND fecha_comentario >= DATE_SUB(NOW(), INTERVAL ? SECOND)
         ORDER BY fecha_comentario DESC LIMIT 1'
    );
    $stCd->execute([$idUsuario, $idEvento, EVENTO_LOCAL_COMENTARIO_COOLDOWN_SEC]);
    if ($stCd->fetchColumn()) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Espera unos segundos antes de comentar de nuevo'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare(
        "INSERT INTO evento_local_comentario (id_evento, id_usuario, comentario, estado)
         VALUES (?, ?, ?, 'activo')"
    )->execute([$idEvento, $idUsuario, $comentario]);

    $idComentario = (int) $pdo->lastInsertId();
    $stCount = $pdo->prepare(
        "SELECT COUNT(*) FROM evento_local_comentario WHERE id_evento = ? AND estado = 'activo'"
    );
    $stCount->execute([$idEvento]);
    $total = (int) $stCount->fetchColumn();

    echo json_encode([
        'ok' => true,
        'id_comentario' => $idComentario,
        'total' => $total,
        'mensaje' => 'Comentario publicado',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('evento_local_comentario_guardar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el comentario'], JSON_UNESCAPED_UNICODE);
}
