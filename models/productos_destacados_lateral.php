<?php
declare(strict_types=1);
ob_start();

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

try {
    $cacheKey = 'productos_destacados_lateral:' . date('Y-m-d-H');
    $rows = cache_remember($cacheKey, 3600, static function () use ($pdo): array {
        $sql = "SELECT
                p.id_producto,
                p.slug,
                p.nombre,
                p.precio,
                p.descuento_valor,
                p.descuento_tipo,
                p.url_imagen,
                c.nombre AS categoria,
                p.stock
            FROM producto p
            JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE p.estado = 'activo'
              AND c.estado = 'activo'
              AND p.destacado = 1
              AND p.stock > 1
              AND p.precio > 0
            ORDER BY
                CASE
                    WHEN p.url_imagen IS NOT NULL
                         AND p.url_imagen != ''
                         AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
                    THEN 0
                    ELSE 1
                END ASC,
                p.id_producto DESC
            LIMIT 40";

        $candidates = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        if (count($candidates) <= 6) {
            return $candidates;
        }

        shuffle($candidates);

        return array_slice($candidates, 0, 6);
    });

    ob_end_clean();
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([]);
}
