<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

$sql = "SELECT 
            p.id_producto,
            p.slug,
            p.id_categoria,
            p.nombre,
            p.id_interno,
            p.precio,
            p.descuento_valor, 
            p.descuento_tipo,
            p.url_imagen,
            p.descripcion,
            p.stock,
            c.nombre AS categoria
        FROM producto p
        JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE p.estado = 'activo' AND c.estado = 'activo'
            -- FILTRO ESTRICTO DE IMAGEN:
            AND p.url_imagen IS NOT NULL 
            AND p.url_imagen != '' 
            AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
            AND p.stock > 1
            AND p.precio > 0
        ORDER BY p.id_producto ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows, JSON_UNESCAPED_UNICODE);
