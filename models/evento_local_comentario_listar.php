<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/evento_local_helper.php';

$idEvento = (int) ($_GET['id_evento'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));

if ($idEvento <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Evento inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stEv = $pdo->prepare(
        "SELECT id_evento, estado, permitir_comentarios FROM evento_local WHERE id_evento = ? LIMIT 1"
    );
    $stEv->execute([$idEvento]);
    $ev = $stEv->fetch(PDO::FETCH_ASSOC);
    if (!$ev || !evento_local_comentarios_permitidos($ev)) {
        echo json_encode(['ok' => true, 'items' => [], 'total' => 0, 'enabled' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stCount = $pdo->prepare(
        "SELECT COUNT(*) FROM evento_local_comentario
         WHERE id_evento = ? AND estado = 'activo'"
    );
    $stCount->execute([$idEvento]);
    $total = (int) $stCount->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $st = $pdo->prepare(
        "SELECT c.id_comentario, c.comentario, c.fecha_comentario,
                u.nombres, u.apellidos
         FROM evento_local_comentario c
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE c.id_evento = ? AND c.estado = 'activo'
         ORDER BY c.fecha_comentario ASC
         LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset
    );
    $st->execute([$idEvento]);

    $items = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $fecha = (string) ($row['fecha_comentario'] ?? '');
        $items[] = [
            'id_comentario' => (int) $row['id_comentario'],
            'comentario' => (string) $row['comentario'],
            'fecha_comentario' => $fecha,
            'fecha_label' => $fecha !== '' ? date('d/m/Y H:i', strtotime($fecha)) : '',
            'autor' => trim((string) ($row['nombres'] ?? '') . ' ' . (string) ($row['apellidos'] ?? '')),
        ];
    }

    echo json_encode([
        'ok' => true,
        'enabled' => true,
        'items' => $items,
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('evento_local_comentario_listar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar comentarios'], JSON_UNESCAPED_UNICODE);
}
