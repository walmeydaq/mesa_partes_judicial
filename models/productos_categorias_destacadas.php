<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

$limit = 12;

$whereSql = "
            FROM producto p
            JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE p.estado = 'activo'
              AND c.estado = 'activo'
              AND c.destacado = 1
              AND p.stock > 1
              AND p.precio > 0
              AND p.url_imagen IS NOT NULL
              AND p.url_imagen != ''
              AND p.url_imagen NOT LIKE '%imagen-no-disponible%'";

try {
    $cacheKey = 'productos_categorias_destacadas:' . date('Y-m-d-H');
    $rows = cache_remember($cacheKey, 3600, static function () use ($pdo, $limit, $whereSql): array {
        $total = (int) $pdo->query('SELECT COUNT(*) ' . $whereSql)->fetchColumn();
        $offset = $total > $limit ? random_int(0, $total - $limit) : 0;

        $sql = 'SELECT p.id_producto, p.slug, p.nombre, p.precio, p.descuento_valor, p.descuento_tipo, p.url_imagen, p.stock, c.nombre AS categoria_nombre '
            . $whereSql
            . ' ORDER BY p.id_producto ASC LIMIT :lim OFFSET :off';

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al cargar productos de categorías destacadas']);
}
