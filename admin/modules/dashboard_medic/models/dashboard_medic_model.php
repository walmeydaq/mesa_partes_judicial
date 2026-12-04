<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array(
    'auth' => 'admin',
));

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$perPageAllowed = [15, 25, 50, 100];

/**
 * @return array{0:int,1:int}
 */
function dm_pagination_request(): array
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
function dm_json_list(string $itemsKey, array $items, array $meta): void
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
    if (!isset($_SESSION['usuario'])) {
        throw new Exception('Sesión expirada.');
    }

    $id_establecimiento = (int) ($_SESSION['id_establecimiento'] ?? 0);
    $fechaHoy = date('Y-m-d');
    $mesHoy = date('m');
    $anioHoy = date('Y');
    $action = (string) ($_GET['action'] ?? 'kpis');

    if ($action === 'kpis') {
        $stmtConf = $pdo->query('SELECT titulo_web FROM configuracion LIMIT 1');
        $config = $stmtConf->fetch(PDO::FETCH_ASSOC);
        $nombreEmpresa = $config['titulo_web'] ?? 'Nuestra Clínica';

        $stmtCitasHoy = $pdo->prepare(
            "SELECT COUNT(*) FROM programar_cita
             WHERE DATE(fecha_cita) = ? AND estado IN ('PROGRAMADO', 'REPROGRAMADO') AND id_establecimiento = ?"
        );
        $stmtCitasHoy->execute([$fechaHoy, $id_establecimiento]);
        $citas_hoy_count = (int) $stmtCitasHoy->fetchColumn();

        $stmtCitasPend = $pdo->prepare(
            "SELECT COUNT(*) FROM programar_cita
             WHERE estado IN ('PROGRAMADO', 'REPROGRAMADO') AND id_establecimiento = ?"
        );
        $stmtCitasPend->execute([$id_establecimiento]);
        $citas_pendientes = (int) $stmtCitasPend->fetchColumn();

        $stmtAtHoy = $pdo->prepare(
            'SELECT COUNT(*) FROM atenciones WHERE DATE(fecha_atencion) = ? AND id_establecimiento = ?'
        );
        $stmtAtHoy->execute([$fechaHoy, $id_establecimiento]);
        $atenciones_hoy = (int) $stmtAtHoy->fetchColumn();

        $stmtAtMes = $pdo->prepare(
            'SELECT COUNT(*) FROM atenciones
             WHERE MONTH(fecha_atencion) = ? AND YEAR(fecha_atencion) = ? AND id_establecimiento = ?'
        );
        $stmtAtMes->execute([$mesHoy, $anioHoy, $id_establecimiento]);
        $atenciones_mes = (int) $stmtAtMes->fetchColumn();

        $stmtSesHoy = $pdo->prepare(
            "SELECT COUNT(*) FROM atencion_sesiones s
             JOIN atencion_detalles ad ON s.id_detalle = ad.id_detalle
             JOIN atenciones a ON ad.id_atencion = a.id_atencion
             WHERE DATE(s.fecha_programada) = ? AND s.estado = 'pendiente' AND a.id_establecimiento = ?"
        );
        $stmtSesHoy->execute([$fechaHoy, $id_establecimiento]);
        $sesiones_hoy_count = (int) $stmtSesHoy->fetchColumn();

        $stmtRegHoy = $pdo->prepare(
            'SELECT COUNT(*) FROM programar_cita WHERE DATE(fecha_registro) = ? AND id_establecimiento = ?'
        );
        $stmtRegHoy->execute([$fechaHoy, $id_establecimiento]);
        $registradas_hoy_count = (int) $stmtRegHoy->fetchColumn();

        echo json_encode([
            'ok' => true,
            'nombre_empresa' => $nombreEmpresa,
            'kpi' => [
                'citas_hoy' => $citas_hoy_count,
                'citas_pendientes' => $citas_pendientes,
                'atenciones_hoy' => $atenciones_hoy,
                'atenciones_mes' => $atenciones_mes,
                'sesiones_hoy' => $sesiones_hoy_count,
                'registradas_hoy' => $registradas_hoy_count,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    [$pageReq, $perPage] = dm_pagination_request();

    if ($action === 'citas_hoy') {
        $where = "DATE(fecha_cita) = ? AND estado IN ('PROGRAMADO', 'REPROGRAMADO') AND id_establecimiento = ?";
        $params = [$fechaHoy, $id_establecimiento];

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM programar_cita WHERE {$where}");
        $stmtCount->execute($params);
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT id_cita, consultante, fecha_cita, celular, estado
                FROM programar_cita
                WHERE {$where}
                ORDER BY fecha_cita ASC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        dm_json_list('citas_hoy_lista', $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], $meta);
    }

    if ($action === 'citas_registradas_hoy') {
        $where = 'DATE(fecha_registro) = ? AND id_establecimiento = ?';
        $params = [$fechaHoy, $id_establecimiento];

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM programar_cita WHERE {$where}");
        $stmtCount->execute($params);
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT id_cita, consultante, fecha_cita, celular, estado, fecha_registro
                FROM programar_cita
                WHERE {$where}
                ORDER BY fecha_registro DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        dm_json_list('citas_registradas_hoy_lista', $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], $meta);
    }

    if ($action === 'sesiones_hoy') {
        $where = "DATE(s.fecha_programada) = ? AND s.estado = 'pendiente' AND a.id_establecimiento = ?";
        $params = [$fechaHoy, $id_establecimiento];

        $sqlCount = "SELECT COUNT(*)
                     FROM atencion_sesiones s
                     JOIN atencion_detalles d ON s.id_detalle = d.id_detalle
                     JOIN atenciones a ON d.id_atencion = a.id_atencion
                     WHERE {$where}";
        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT s.id_sesion, p.nombres, p.apellidos, s.numero_sesion, s.estado, s.fecha_programada
                FROM atencion_sesiones s
                JOIN atencion_detalles d ON s.id_detalle = d.id_detalle
                JOIN atenciones a ON d.id_atencion = a.id_atencion
                JOIN pacientes p ON a.id_paciente = p.id_paciente
                WHERE {$where}
                ORDER BY s.id_sesion ASC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        dm_json_list('sesiones_hoy_lista', $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], $meta);
    }

    if ($action === 'cumpleaneros') {
        $whereCumple = 'id_establecimiento = ? AND fecha_nacimiento IS NOT NULL AND (
            DATE_FORMAT(fecha_nacimiento, \'%m%d\') BETWEEN DATE_FORMAT(?, \'%m%d\') AND DATE_FORMAT(DATE_ADD(?, INTERVAL 30 DAY), \'%m%d\')
            OR (
                DATE_FORMAT(?, \'%m%d\') > DATE_FORMAT(DATE_ADD(?, INTERVAL 30 DAY), \'%m%d\')
                AND (
                    DATE_FORMAT(fecha_nacimiento, \'%m%d\') >= DATE_FORMAT(?, \'%m%d\')
                    OR DATE_FORMAT(fecha_nacimiento, \'%m%d\') <= DATE_FORMAT(DATE_ADD(?, INTERVAL 30 DAY), \'%m%d\')
                )
            )
        )';
        $paramsCumple = [
            $id_establecimiento,
            $fechaHoy, $fechaHoy,
            $fechaHoy, $fechaHoy,
            $fechaHoy, $fechaHoy,
        ];

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM pacientes WHERE {$whereCumple}");
        $stmtCount->execute($paramsCumple);
        $meta = admin_pagination_meta($pageReq, $perPage, (int) $stmtCount->fetchColumn());

        $sql = "SELECT nombres, apellidos, celular, fecha_nacimiento,
                       DATE_FORMAT(fecha_nacimiento, '%d/%m') AS dia_mes
                FROM pacientes
                WHERE {$whereCumple}
                ORDER BY MONTH(fecha_nacimiento) ASC, DAY(fecha_nacimiento) ASC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($paramsCumple);
        dm_json_list('cumpleaneros', $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], $meta);
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
