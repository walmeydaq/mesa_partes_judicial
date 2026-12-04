<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

// Siempre máximo 12 productos nuevos
$limit = 12;

try {
    // Últimos productos por fecha_creacion QUE TENGAN IMAGEN
    $sql = "
        SELECT 
            p.id_producto,
            p.slug,
            p.nombre,
            p.precio,
            p.descuento_valor,
            p.descuento_tipo,
            p.url_imagen,
            c.nombre AS categoria,
            p.stock,
            p.id_interno,
            p.fecha_creacion
        FROM producto p
        JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE 
            p.estado = 'activo' 
            AND c.estado = 'activo'
            -- FILTRO ESTRICTO DE IMAGEN:
            AND p.url_imagen IS NOT NULL 
            AND p.url_imagen != '' 
            AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
            AND p.stock > 1
            AND p.precio > 0
        ORDER BY p.fecha_creacion DESC, p.id_producto DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error al cargar productos nuevos'
    ], JSON_UNESCAPED_UNICODE);
}