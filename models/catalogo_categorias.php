<?php
declare(strict_types=1);
ob_start();

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

try {
    $sql = "SELECT id_categoria, nombre, slug
            FROM categoria
            WHERE estado = 'activo'
            ORDER BY nombre ASC";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_end_clean();
    echo json_encode(['ok' => true, 'categorias' => $rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar categorías'], JSON_UNESCAPED_UNICODE);
}
