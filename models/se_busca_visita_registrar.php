<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/se_busca_helper.php';
require_once __DIR__ . '/../includes/client_ip.php';

$idAviso = (int) ($_POST['id_aviso'] ?? $_GET['id_aviso'] ?? 0);
if ($idAviso <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ID inválido']);
    exit;
}

try {
    $st = $pdo->prepare(
        "UPDATE se_busca_aviso SET visitas = visitas + 1
         WHERE id_aviso = ? AND estado = 'publicado'"
    );
    $st->execute([$idAviso]);
    if ($st->rowCount() < 1) {
        echo json_encode(['ok' => false]);
        exit;
    }
    $st2 = $pdo->prepare("SELECT visitas FROM se_busca_aviso WHERE id_aviso = ? LIMIT 1");
    $st2->execute([$idAviso]);
    $visitas = (int) $st2->fetchColumn();
    echo json_encode(['ok' => true, 'visitas' => $visitas]);
} catch (Throwable $e) {
    error_log('se_busca_visita: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
