<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

try {
    $idProducto = (int)($_GET['id'] ?? 0);
    if ($idProducto <= 0) {
        echo json_encode([
            'ok' => false,
            'msg' => 'ID inválido',
            'productos' => [],
            'has_more' => false,
            'next_page' => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(48, (int)($_GET['per_page'] ?? 12)));
    $offset = ($page - 1) * $perPage;

    $sqlCat = 'SELECT p.id_categoria
               FROM producto p
               JOIN categoria c ON c.id_categoria = p.id_categoria
               WHERE p.id_producto = :id
                 AND p.estado = \'activo\'
                 AND c.estado = \'activo\'
                 AND p.stock > 1
                 AND p.precio > 0
               LIMIT 1';

    $stmtCat = $pdo->prepare($sqlCat);
    $stmtCat->execute([':id' => $idProducto]);
    $idCat = $stmtCat->fetchColumn();

    if (!$idCat || (int)$idCat <= 0) {
        echo json_encode([
            'ok' => true,
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => false,
            'next_page' => null,
            'productos' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $idCat = (int)$idCat;

    $sqlSim = "SELECT 
                    p.id_producto,
                    p.slug,
                    p.nombre,
                    p.descripcion,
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
               WHERE p.estado = 'activo'
                 AND c.estado = 'activo'
                 AND p.id_categoria = :id_cat
                 AND p.id_producto <> :id_prod
                 AND p.url_imagen IS NOT NULL 
                 AND p.url_imagen != '' 
                 AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
                 AND p.stock > 1
               ORDER BY p.fecha_creacion DESC, p.id_producto DESC
               LIMIT :lim OFFSET :off";

    $stmtSim = $pdo->prepare($sqlSim);
    $stmtSim->bindValue(':id_cat', $idCat, PDO::PARAM_INT);
    $stmtSim->bindValue(':id_prod', $idProducto, PDO::PARAM_INT);
    $stmtSim->bindValue(':lim', $perPage + 1, PDO::PARAM_INT);
    $stmtSim->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmtSim->execute();

    $rows = $stmtSim->fetchAll(PDO::FETCH_ASSOC);

    $hasMore = false;
    if (count($rows) > $perPage) {
        $hasMore = true;
        $rows = array_slice($rows, 0, $perPage);
    }

    echo json_encode([
        'ok' => true,
        'page' => $page,
        'per_page' => $perPage,
        'has_more' => $hasMore,
        'next_page' => $hasMore ? $page + 1 : null,
        'productos' => $rows,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'msg' => 'Error al cargar similares',
        'productos' => [],
        'has_more' => false,
        'next_page' => null,
    ], JSON_UNESCAPED_UNICODE);
}
