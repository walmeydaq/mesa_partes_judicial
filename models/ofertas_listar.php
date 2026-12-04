<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

try {
    $imagePrioritySql = "
        CASE 
            WHEN p.url_imagen IS NOT NULL 
                AND p.url_imagen != '' 
                AND p.url_imagen NOT LIKE '%imagen-no-disponible%' 
            THEN 0 
            ELSE 1 
        END ASC
    ";

    $sql = "SELECT p.*, p.slug, c.nombre AS categoria_nombre
            FROM producto p
            JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE p.estado = 'activo' 
              AND p.descuento_valor > 0 
              AND p.descuento_tipo != 'ninguno'
              AND p.stock > 1
            ORDER BY $imagePrioritySql, p.descuento_valor DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $hasMore = count($rows) > $limit;
    if ($hasMore) array_pop($rows);

    echo json_encode(['ok' => true, 'productos' => $rows, 'hasMore' => $hasMore]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar ofertas']);
}