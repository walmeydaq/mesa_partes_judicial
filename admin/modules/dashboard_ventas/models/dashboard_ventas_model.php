<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array(
    'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../../includes/producto_comentario_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$perPageAllowed = [15, 25, 50, 100];

/**
 * @return array{0:int,1:int}
 */
function dv_pagination_request(): array
{
    global $perPageAllowed;
    $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
    $perPage = admin_pagination_allowed_per_page(
        $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
        $perPageAllowed
    );
    $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
    return [$page, $perPage];
}

/**
 * @param array<int, array<string, mixed>> $items
 * @param array{page:int,per_page:int,offset:int,total_pages:int,total_items:int} $meta
 */
function dv_json_list(string $itemsKey, array $items, array $meta): void
{
    echo json_encode([
        'ok' => true,
        $itemsKey => $items,
        'total' => $meta['total_items'],
        'total_items' => $meta['total_items'],
        'page' => $meta['page'],
        'per_page' => $meta['per_page'],
        'limit' => $meta['per_page'],
        'total_pages' => $meta['total_pages'],
        'pages' => $meta['total_pages'],
        'current' => $meta['page'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $action = (string) ($_GET['action'] ?? 'kpis');

    if ($action === 'kpis') {
        $kpi = [];

        $kpi['productos'] = (int) $pdo->query('SELECT COUNT(*) FROM producto')->fetchColumn();
        $kpi['categorias'] = (int) $pdo->query('SELECT COUNT(*) FROM categoria')->fetchColumn();
        $kpi['clientes'] = (int) $pdo->query("SELECT COUNT(*) FROM usuario WHERE rol = 'usuario'")->fetchColumn();
        $kpi['pedidos_pendientes'] = (int) $pdo->query("SELECT COUNT(*) FROM pedido WHERE estado = 'pendiente'")->fetchColumn();
        $kpi['pedidos_mes'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM pedido
             WHERE YEAR(fecha_pedido) = YEAR(CURDATE()) AND MONTH(fecha_pedido) = MONTH(CURDATE())"
        )->fetchColumn();

        $kpi['usuarios_conectados'] = 0;
        $kpi['visitantes_activos'] = 0;
        $kpi['usuarios_hoy'] = 0;
        $kpi['visitantes_hoy'] = 0;
        $kpi['usuarios_mes'] = 0;
        $kpi['visitantes_mes'] = 0;

        try {
            $kpi['usuarios_conectados'] = (int) $pdo->query(
                "SELECT COUNT(*) FROM usuario
                 WHERE estado = 'activo'
                   AND fecha_ult_acceso >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
            )->fetchColumn();

            $kpi['usuarios_hoy'] = (int) $pdo->query(
                "SELECT COUNT(DISTINCT id_usuario) FROM web_visita_diaria
                 WHERE fecha = CURDATE() AND id_usuario IS NOT NULL"
            )->fetchColumn();
            $kpi['visitantes_hoy'] = (int) $pdo->query(
                "SELECT COUNT(*) FROM web_visita_diaria
                 WHERE fecha = CURDATE() AND id_usuario IS NULL"
            )->fetchColumn();
            $kpi['usuarios_mes'] = (int) $pdo->query(
                "SELECT COUNT(DISTINCT id_usuario) FROM web_visita_diaria
                 WHERE fecha >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND id_usuario IS NOT NULL"
            )->fetchColumn();
            $kpi['visitantes_mes'] = (int) $pdo->query(
                "SELECT COUNT(DISTINCT ip) FROM web_visita_diaria
                 WHERE fecha >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND id_usuario IS NULL"
            )->fetchColumn();

            $kpi['visitantes_activos'] = (int) $pdo->query(
                "SELECT COUNT(DISTINCT ip) FROM producto_visita_historial
                 WHERE id_usuario IS NULL
                   AND fecha_visita >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
            )->fetchColumn();
            if ($kpi['visitantes_activos'] === 0) {
                $kpi['visitantes_activos'] = (int) $pdo->query(
                    "SELECT COUNT(*) FROM web_visita_diaria
                     WHERE id_usuario IS NULL
                       AND fecha = CURDATE()
                       AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
                )->fetchColumn();
            }
        } catch (Throwable $e) {
            error_log('dashboard_ventas visitas KPI: ' . $e->getMessage());
        }

        try {
            $kpi['comentarios_pendientes'] = producto_comentario_count_pendientes($pdo);
        } catch (Throwable $e) {
            error_log('dashboard_ventas comentarios KPI: ' . $e->getMessage());
            $kpi['comentarios_pendientes'] = 0;
        }

        echo json_encode(['ok' => true, 'kpi' => $kpi], JSON_UNESCAPED_UNICODE);
        exit;
    }

    [$pageReq, $perPage] = dv_pagination_request();

    if ($action === 'ultimos_pedidos') {
        $where = "p.estado = 'pendiente'";

        $stmtCount = $pdo->query("SELECT COUNT(*) FROM pedido p WHERE {$where}");
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT p.id_pedido,
                       COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—') AS cliente,
                       p.fecha_pedido, p.total, p.estado
                FROM pedido p
                LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
                LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
                WHERE {$where}
                ORDER BY p.fecha_pedido DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('ultimos_pedidos', $items, $meta);
    }

    if ($action === 'comentarios_pendientes') {
        $stmtCount = $pdo->query("SELECT COUNT(*) FROM producto_comentario WHERE estado = 'pendiente'");
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT c.id_comentario, c.comentario, c.fecha_comentario,
                       p.nombre AS producto,
                       CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
                FROM producto_comentario c
                INNER JOIN producto p ON p.id_producto = c.id_producto
                INNER JOIN usuario u ON u.id_usuario = c.id_usuario
                WHERE c.estado = 'pendiente'
                ORDER BY c.fecha_comentario ASC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('comentarios_pendientes', $items, $meta);
    }

    if ($action === 'web_usuarios') {
        $where = 'w.id_usuario IS NOT NULL';

        $stmtCount = $pdo->query(
            "SELECT COUNT(*)
             FROM web_visita_diaria w
             INNER JOIN usuario u ON u.id_usuario = w.id_usuario
             WHERE {$where}"
        );
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT w.ip, w.fecha, w.created_at,
                       CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
                FROM web_visita_diaria w
                INNER JOIN usuario u ON u.id_usuario = w.id_usuario
                WHERE {$where}
                ORDER BY w.created_at DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('web_usuarios', $items, $meta);
    }

    if ($action === 'web_visitantes') {
        $where = 'w.id_usuario IS NULL';

        $stmtCount = $pdo->query("SELECT COUNT(*) FROM web_visita_diaria w WHERE {$where}");
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT w.ip, w.fecha, w.created_at
                FROM web_visita_diaria w
                WHERE {$where}
                ORDER BY w.created_at DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('web_visitantes', $items, $meta);
    }

    if ($action === 'visitas_usuarios') {
        $where = 'h.id_usuario IS NOT NULL';

        $stmtCount = $pdo->query(
            "SELECT COUNT(*)
             FROM producto_visita_historial h
             INNER JOIN producto p ON p.id_producto = h.id_producto
             INNER JOIN usuario u ON u.id_usuario = h.id_usuario
             WHERE {$where}"
        );
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT h.fecha_visita, h.id_producto, p.nombre AS producto,
                       CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
                FROM producto_visita_historial h
                INNER JOIN producto p ON p.id_producto = h.id_producto
                INNER JOIN usuario u ON u.id_usuario = h.id_usuario
                WHERE {$where}
                ORDER BY h.fecha_visita DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('visitas_usuarios', $items, $meta);
    }

    if ($action === 'visitas_visitantes') {
        $where = 'h.id_usuario IS NULL';

        $stmtCount = $pdo->query(
            "SELECT COUNT(*)
             FROM producto_visita_historial h
             INNER JOIN producto p ON p.id_producto = h.id_producto
             WHERE {$where}"
        );
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT h.fecha_visita, h.id_producto, h.ip, p.nombre AS producto
                FROM producto_visita_historial h
                INNER JOIN producto p ON p.id_producto = h.id_producto
                WHERE {$where}
                ORDER BY h.fecha_visita DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dv_json_list('visitas_visitantes', $items, $meta);
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
