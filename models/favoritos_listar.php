<?php
declare(strict_types=1);


require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debe iniciar sesión', 'productos' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/favoritos_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$idUsuario = favoritos_id_usuario_sesion();

try {
    favoritos_migrar_sesion_a_bd($pdo, $idUsuario);

    $pageReq = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = admin_pagination_allowed_per_page(
        isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
    );

    $countSql = "SELECT COUNT(*)
            FROM usuario_favorito uf
            INNER JOIN producto p ON p.id_producto = uf.id_producto
            INNER JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE uf.id_usuario = :uid
              AND p.estado = 'activo'
              AND c.estado = 'activo'";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute([':uid' => $idUsuario]);
    $totalRecords = (int) $stmtCount->fetchColumn();
    $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

    $sql = "SELECT 
                p.id_producto,
                p.slug,
                p.nombre,
                p.precio,
                p.descuento_valor,
                p.descuento_tipo,
                p.url_imagen,
                p.stock,
                c.nombre AS categoria
            FROM usuario_favorito uf
            INNER JOIN producto p ON p.id_producto = uf.id_producto
            INNER JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE uf.id_usuario = :uid
              AND p.estado = 'activo'
              AND c.estado = 'activo'
            ORDER BY uf.fecha_creado DESC, p.nombre ASC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid', $idUsuario, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'productos' => $rows,
        'page' => $meta['page'],
        'per_page' => $meta['per_page'],
        'total' => $meta['total_items'],
        'total_items' => $meta['total_items'],
        'total_pages' => $meta['total_pages'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar favoritos', 'productos' => []], JSON_UNESCAPED_UNICODE);
}
