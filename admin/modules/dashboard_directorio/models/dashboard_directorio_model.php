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

date_default_timezone_set('America/Lima');

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/pwa_helper.php';

$perPageAllowed = [15, 25, 50, 100];

/**
 * @return array{0:int,1:int}
 */
function dd_pagination_request(): array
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
function dd_json_list(string $itemsKey, array $items, array $meta): void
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

/**
 * @return array{where:string,params:array<string,mixed>}
 */
function dd_busquedas_filter(): array
{
    $where = ['1=1'];
    $params = [];

    $termino = trim((string) ($_GET['termino'] ?? $_GET['q'] ?? ''));
    if ($termino !== '') {
        $where[] = 'b.termino LIKE :termino';
        $params[':termino'] = '%' . $termino . '%';
    }

    $fechaDesde = trim((string) ($_GET['fecha_desde'] ?? ''));
    if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
        $where[] = 'DATE(b.fecha_busqueda) >= :fecha_desde';
        $params[':fecha_desde'] = $fechaDesde;
    }

    $fechaHasta = trim((string) ($_GET['fecha_hasta'] ?? ''));
    if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
        $where[] = 'DATE(b.fecha_busqueda) <= :fecha_hasta';
        $params[':fecha_hasta'] = $fechaHasta;
    }

    return [
        'where' => implode(' AND ', $where),
        'params' => $params,
    ];
}

try {
    $action = (string) ($_GET['action'] ?? 'kpis');

    if ($action === 'kpis') {
        $kpi = [];

        $kpi['afiliados_activos'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM directorio_afiliados WHERE estado = 'activo' AND origen_listado = 'directorio'"
        )->fetchColumn();

        // Última suscripción por afiliado con saldo > 0 (Importe − Descuento, o saldo de venta).
        $kpi['afiliados_pendiente_pago'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM (
                SELECT s.id_afiliado
                FROM directorio_suscripcion s
                INNER JOIN (
                    SELECT id_afiliado, MAX(id_suscripcion) AS max_id
                    FROM directorio_suscripcion
                    WHERE estado IN ('activo','pendiente','vencido')
                    GROUP BY id_afiliado
                ) latest ON latest.max_id = s.id_suscripcion
                LEFT JOIN directorio_plan p ON p.id_plan = s.id_plan
                LEFT JOIN (
                    SELECT v1.id_suscripcion, v1.id_venta, v1.saldo_pendiente
                    FROM ventas v1
                    INNER JOIN (
                        SELECT id_suscripcion, MAX(id_venta) AS max_id
                        FROM ventas
                        WHERE estado <> 'anulado' AND id_suscripcion IS NOT NULL
                        GROUP BY id_suscripcion
                    ) vx ON vx.max_id = v1.id_venta
                ) v ON v.id_suscripcion = s.id_suscripcion
                WHERE CASE
                    WHEN v.id_venta IS NOT NULL THEN COALESCE(v.saldo_pendiente, 0)
                    ELSE GREATEST(
                        0,
                        ROUND(
                            COALESCE(
                                NULLIF(s.precio_lista, 0),
                                CASE
                                    WHEN s.periodo_facturacion = 'anual' THEN COALESCE(p.precio_anual, 0)
                                    WHEN s.periodo_facturacion = 'trimestral' THEN COALESCE(p.precio_trimestral, 0)
                                    ELSE COALESCE(p.precio_mensual, 0)
                                END
                            ) - COALESCE(s.descuento, 0),
                            2
                        )
                    )
                END > 0
            ) t"
        )->fetchColumn();

        $kpi['eventos_activos'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM evento_local WHERE estado = 'publicado'"
        )->fetchColumn();
        $kpi['solicitudes_eventos_pendientes'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM evento_local_solicitud WHERE estado = 'pendiente'"
        )->fetchColumn();
        $kpi['visitas_afiliados_total'] = (int) $pdo->query(
            "SELECT COALESCE(SUM(visitas), 0) FROM directorio_afiliados WHERE origen_listado = 'directorio'"
        )->fetchColumn();

        $kpi['usuarios_registrados'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM usuario WHERE rol = 'usuario' AND estado = 'activo'"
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
                "SELECT COUNT(DISTINCT ip) FROM directorio_afiliado_visita_historial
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
            error_log('dashboard_directorio visitas KPI: ' . $e->getMessage());
        }

        echo json_encode(['ok' => true, 'kpi' => $kpi], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'pwa_stats') {
        echo json_encode(['ok' => true, 'pwa' => pwa_estadisticas_kpis($pdo)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    [$pageReq, $perPage] = dd_pagination_request();

    if ($action === 'pwa_plataformas') {
        $items = pwa_resumen_por_plataforma($pdo);
        $meta = admin_pagination_meta($pageReq, $perPage, count($items));
        $items = array_slice($items, $meta['offset'], $meta['per_page']);
        dd_json_list('pwa_plataformas', $items, $meta);
    }

    if ($action === 'pwa_ultimas') {
        $total = pwa_contar_instalaciones($pdo);
        $meta = admin_pagination_meta($pageReq, $perPage, $total);
        $items = pwa_listar_instalaciones($pdo, $meta['offset'], $meta['per_page']);
        dd_json_list('pwa_ultimas', $items, $meta);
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
        dd_json_list('web_usuarios', $items, $meta);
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
        dd_json_list('web_visitantes', $items, $meta);
    }

    if ($action === 'visitas_afiliados') {
        $stmtCount = $pdo->query(
            'SELECT COUNT(*)
             FROM directorio_afiliado_visita_historial h
             INNER JOIN directorio_afiliados a ON a.id_afiliado = h.id_afiliado'
        );
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT h.fecha_visita, h.ip, h.id_afiliado,
                       a.nombre_comercial, a.slug,
                       CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
                FROM directorio_afiliado_visita_historial h
                INNER JOIN directorio_afiliados a ON a.id_afiliado = h.id_afiliado
                LEFT JOIN usuario u ON u.id_usuario = h.id_usuario
                ORDER BY h.fecha_visita DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dd_json_list('visitas_afiliados', $items, $meta);
    }

    if ($action === 'busquedas') {
        $filter = dd_busquedas_filter();
        $where = $filter['where'];
        $params = $filter['params'];

        $stmtCount = $pdo->prepare(
            "SELECT COUNT(*)
             FROM directorio_busqueda_log b
             LEFT JOIN usuario u ON u.id_usuario = b.id_usuario
             WHERE {$where}"
        );
        $stmtCount->execute($params);
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT b.id_busqueda, b.termino, b.resultados, b.origen, b.fecha_busqueda, b.ip,
                       CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
                FROM directorio_busqueda_log b
                LEFT JOIN usuario u ON u.id_usuario = b.id_usuario
                WHERE {$where}
                ORDER BY b.fecha_busqueda DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        dd_json_list('busquedas', $items, $meta);
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
