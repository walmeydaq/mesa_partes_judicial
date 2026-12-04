<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'roles',
  'roles' => 
  array (
    0 => 'admin',
    1 => 'repartidor',
  ),
));

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = $usuarioSesion['rol'] ?? '';
if (!$usuarioSesion || !in_array($rol, ['admin', 'repartidor'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../../../../includes/pedido_valoracion_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../includes/repartidor_descanso_helper.php';

$idUsuario = (int) ($usuarioSesion['id'] ?? $usuarioSesion['id_usuario'] ?? 0);
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/**
 * Devuelve el id_repartidor vinculado al usuario actual, o null si no aplica.
 */
function repartidor_del_usuario(PDO $pdo, int $idUsuario): ?int
{
    $stmt = $pdo->prepare("SELECT id_repartidor FROM repartidores
                            WHERE id_usuario = ? AND estado = 'activo' LIMIT 1");
    $stmt->execute([$idUsuario]);
    $val = $stmt->fetchColumn();
    return ($val !== false && $val !== null) ? (int) $val : null;
}

try {

    // ============== LIST ==============
    if ($action === 'list') {
        $estado = (string) ($_GET['estado'] ?? 'por_recoger');

        $whereExtra = '';
        $params = [];
        if ($estado === 'sin_asignar') {
            if ($rol === 'repartidor') {
                $idRep = repartidor_del_usuario($pdo, $idUsuario);
                if ($idRep === null) {
                    echo json_encode([
                        'ok' => true,
                        'pedidos' => [],
                        'conteos' => zeroConteosRep(),
                        'page' => 1,
                        'per_page' => 15,
                        'total_items' => 0,
                        'total_pages' => 1,
                    ]);
                    exit;
                }
            }
        } elseif ($rol === 'repartidor') {
            $idRep = repartidor_del_usuario($pdo, $idUsuario);
            if ($idRep === null) {
                echo json_encode([
                    'ok' => true,
                    'pedidos' => [],
                    'conteos' => zeroConteosRep(),
                    'page' => 1,
                    'per_page' => 15,
                    'total_items' => 0,
                    'total_pages' => 1,
                ]);
                exit;
            }
            if ($estado === 'listo_recoger') {
                $whereExtra = ' AND (p.id_repartidor = ? OR (p.id_repartidor IS NULL AND p.requiere_confirmacion = 1)) ';
            } else {
                $whereExtra = ' AND p.id_repartidor = ? ';
            }
            $params[] = $idRep;
        }

        switch ($estado) {
            case 'sin_asignar':
                $filtro = rep_tab_filtro('sin_asignar');
                break;
            case 'esperando_preparacion':
                $filtro = rep_tab_filtro('esperando_preparacion');
                break;
            case 'listo_recoger':
                $filtro = rep_tab_filtro('listo_recoger');
                break;
            case 'en_curso':
                $filtro = rep_tab_filtro('en_curso');
                break;
            case 'entregado_hoy':
                $filtro = "p.estado = 'entregado' AND DATE(p.fecha_actualizacion) = CURDATE()";
                break;
            default:
                $filtro = "1=1";
        }

        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $fechaEstadoSql = pedido_sql_subquery_fecha_estado_actual('p');
        $fechaEntregaSql = "(SELECT l.fecha FROM pedido_estados_log l
                              WHERE l.id_pedido = p.id_pedido AND l.estado_nuevo = 'entregado'
                              ORDER BY l.fecha DESC, l.id_log DESC LIMIT 1)";
        $sqlFrom = "FROM pedido p
                  LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
                  LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
                  LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo_asignado
                  LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
                  LEFT JOIN usuario ur ON ur.id_usuario = r.id_usuario
                 WHERE $filtro $whereExtra";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlFrom");
        $stmtCount->execute($params);
        $totalRecords = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $q = trim((string) ($_GET['q'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_pedido');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_pedido' => 'p.id_pedido',
            'fecha_pedido' => 'p.fecha_pedido',
            'cliente' => "COALESCE(NULLIF(TRIM(u.nombres), ''), NULLIF(TRIM(SUBSTRING_INDEX(TRIM(c.nombres_razon), ' ', 1)), ''), '—')",
            'total' => 'p.total',
            'estado' => 'p.estado',
            'codigo_seguimiento' => 'p.codigo_seguimiento',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_pedido';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }
        $searchExtra = '';
        $searchParams = [];
        if ($q !== '') {
            $searchExtra = " AND (p.id_pedido = ? OR p.codigo_seguimiento LIKE ?
                OR COALESCE(u.nombres, c.nombres_razon, '') LIKE ?
                OR COALESCE(u.apellidos, '') LIKE ?) ";
            $like = '%' . $q . '%';
            $searchParams = [ctype_digit($q) ? (int) $q : 0, $like, $like, $like];
        }

        if ($searchExtra !== '') {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlFrom $searchExtra");
            $stmtCount->execute(array_merge($params, $searchParams));
            $totalRecords = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
            $limit = $meta['per_page'];
            $offset = $meta['offset'];
        }

        $orderBy = ($estado === 'entregado_hoy')
            ? "{$fechaEntregaSql} DESC, p.id_pedido DESC"
            : $allowedSorts[$sortCol] . ' ' . $sortDir;

        $sql = "SELECT p.id_pedido, p.codigo_seguimiento, p.estado, p.pago_estado, p.tipo_entrega,
                       p.id_repartidor,
                       p.total, p.costo_productos, p.costo_delivery, p.costo_recargo, p.distancia_km,
                       p.direccion_envio, p.latitud_entrega, p.longitud_entrega, p.hora_recojo_programada,
                       p.fecha_pedido, p.fecha_actualizacion,
                       p.requiere_confirmacion,
                       $fechaEntregaSql AS fecha_entrega,
                       $fechaEstadoSql AS fecha_estado_actual,
                       v.nombre AS vehiculo_nombre,
                       r.placa AS repartidor_placa,
                       CONCAT(IFNULL(ur.nombres,''),' ',IFNULL(ur.apellidos,'')) AS repartidor_nombre,
                       COALESCE(NULLIF(TRIM(u.nombres), ''), NULLIF(TRIM(SUBSTRING_INDEX(TRIM(c.nombres_razon), ' ', 1)), ''), '—') AS cliente,
                       COALESCE(NULLIF(TRIM(u.whatsapp), ''), c.celular) AS cliente_celular
                  $sqlFrom $searchExtra
                 ORDER BY $orderBy
                 LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, $searchParams));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $idsP = array_map(static fn ($r) => (int) $r['id_pedido'], $rows);
        $asociadosByPed = [];
        if (!empty($idsP)) {
            $ph = implode(',', array_fill(0, count($idsP), '?'));
            $stmtA = $pdo->prepare(
                "SELECT pa.id_pedido, pa.id_asociado, pa.estado,
                        COALESCE(a.nombre_comercial, a.razon_social) AS nombre,
                        a.latitud, a.longitud, a.direccion, a.whatsapp
                   FROM pedido_asociados pa
                   LEFT JOIN asociados a ON a.id_asociado = pa.id_asociado
                  WHERE pa.id_pedido IN ($ph)"
            );
            $stmtA->execute($idsP);
            foreach ($stmtA->fetchAll(PDO::FETCH_ASSOC) as $a) {
                $asociadosByPed[(int) $a['id_pedido']][] = $a;
            }
        }

        $detallesByPed = [];
        if (!empty($idsP)) {
            $ph = implode(',', array_fill(0, count($idsP), '?'));
            $stmtD = $pdo->prepare(
                "SELECT pd.id_pedido_det, pd.id_pedido, pd.id_asociado, pd.cantidad, pd.precio_unitario,
                        pd.opciones_json, pr.nombre AS producto_nombre
                   FROM pedido_detalle pd
                   JOIN producto pr ON pr.id_producto = pd.id_producto
                  WHERE pd.id_pedido IN ($ph)
                  ORDER BY pd.id_pedido ASC, pd.id_pedido_det ASC"
            );
            $stmtD->execute($idsP);
            foreach ($stmtD->fetchAll(PDO::FETCH_ASSOC) as $d) {
                $detallesByPed[(int) $d['id_pedido']][] = $d;
            }

            $idsDet = [];
            foreach ($detallesByPed as $items) {
                foreach ($items as $it) {
                    $idDet = (int) ($it['id_pedido_det'] ?? 0);
                    if ($idDet > 0) {
                        $idsDet[] = $idDet;
                    }
                }
            }
            $idsDet = array_values(array_unique($idsDet));
            $pendByDet = [];
            if (!empty($idsDet)) {
                $phDet = implode(',', array_fill(0, count($idsDet), '?'));
                $stmtPend = $pdo->prepare(
                    "SELECT id_pedido_det, COALESCE(SUM(cantidad), 0) AS cant_pend
                     FROM pedido_devolucion
                     WHERE id_pedido_det IN ($phDet)
                       AND estado NOT IN ('rechazada', 'acreditada')
                     GROUP BY id_pedido_det"
                );
                $stmtPend->execute($idsDet);
                foreach ($stmtPend->fetchAll(PDO::FETCH_ASSOC) as $p) {
                    $pendByDet[(int) $p['id_pedido_det']] = (int) $p['cant_pend'];
                }
            }
            foreach ($detallesByPed as &$itemsRef) {
                foreach ($itemsRef as &$detRow) {
                    $idDet = (int) ($detRow['id_pedido_det'] ?? 0);
                    $cantLinea = (int) ($detRow['cantidad'] ?? 0);
                    $cantPend = $pendByDet[$idDet] ?? 0;
                    $cantAtender = max(0, $cantLinea - $cantPend);
                    $detRow['cantidad_dev_pendiente'] = $cantPend;
                    $detRow['cantidad_atender'] = $cantAtender;
                    $detRow['subtotal_entregar'] = round(
                        (float) ($detRow['precio_unitario'] ?? 0) * $cantAtender,
                        2
                    );
                }
                unset($detRow);
            }
            unset($itemsRef);
        }

        foreach ($rows as &$r) {
            $idPed = (int) $r['id_pedido'];
            $allDet = $detallesByPed[$idPed] ?? [];
            $costoProdEntregar = 0.0;
            foreach ($allDet as $det) {
                $costoProdEntregar += (float) ($det['subtotal_entregar'] ?? 0);
            }
            $r['costo_productos_entregar'] = round($costoProdEntregar, 2);
            $r['total_entregar'] = round(
                $costoProdEntregar
                + (float) ($r['costo_delivery'] ?? 0)
                + (float) ($r['costo_recargo'] ?? 0),
                2
            );
            $asocs = $asociadosByPed[$idPed] ?? [];
            foreach ($asocs as &$a) {
                $idAsoc = (int) $a['id_asociado'];
                $a['detalles'] = array_values(array_filter(
                    $allDet,
                    static function (array $d) use ($idAsoc): bool {
                        $idAsocDet = $d['id_asociado'] !== null && $d['id_asociado'] !== ''
                            ? (int) $d['id_asociado']
                            : null;
                        if ($idAsocDet !== null && $idAsocDet !== $idAsoc) {
                            return false;
                        }
                        return (int) ($d['cantidad_atender'] ?? 0) > 0;
                    }
                ));
            }
            unset($a);
            $r['asociados'] = $asocs;
            $r['detalles_entregar'] = array_values(array_filter(
                $allDet,
                static fn (array $d): bool => (int) ($d['cantidad_atender'] ?? 0) > 0
            ));
        }
        unset($r);

        $idsPedVal = array_map(static fn ($row) => (int) $row['id_pedido'], $rows);
        $valsBatch = pedido_valoracion_por_pedidos($pdo, $idsPedVal);
        foreach ($rows as &$r) {
            $idP = (int) $r['id_pedido'];
            $vr = $valsBatch['repartidor'][$idP] ?? null;
            $r['valoracion_repartidor'] = $vr ? (int) $vr['puntuacion'] : null;
            $r['valoracion_comentario'] = $vr && $vr['comentario'] ? (string) $vr['comentario'] : null;
        }
        unset($r);

        $conteos = calcular_conteos_rep($pdo, $rol, $idUsuario);

        echo json_encode([
            'ok' => true,
            'pedidos' => $rows,
            'conteos' => $conteos,
            'alertas_estado' => pedido_alertas_minutos(),
            'alerta_estado_default' => pedido_alerta_minutos_default(),
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ============== REPORTE DE TIEMPOS ==============
    if ($action === 'reporte_tiempos') {
        $whereOwner = '';
        $params = [];
        if ($rol === 'repartidor') {
            $idRep = repartidor_del_usuario($pdo, $idUsuario);
            if ($idRep === null) {
                echo json_encode(['ok' => true, 'promedios' => [], 'top' => []]);
                exit;
            }
            $whereOwner = ' AND p.id_repartidor = ? ';
            $params[] = $idRep;
        }

        // Promedios de transiciones (en minutos)
        $stmt = $pdo->prepare("
            SELECT
              AVG(TIMESTAMPDIFF(MINUTE, t_pagado.fecha, t_acept.fecha))      AS m_pagado_acept,
              AVG(TIMESTAMPDIFF(MINUTE, t_acept.fecha, t_porrec.fecha))      AS m_acept_porrec,
              AVG(TIMESTAMPDIFF(MINUTE, t_porrec.fecha, t_recog.fecha))      AS m_porrec_recog,
              AVG(TIMESTAMPDIFF(MINUTE, t_recog.fecha, t_entreg.fecha))      AS m_recog_entreg,
              AVG(TIMESTAMPDIFF(MINUTE, t_pagado.fecha, t_entreg.fecha))     AS m_total
            FROM pedido p
            LEFT JOIN pedido_estados_log t_pagado  ON t_pagado.id_pedido  = p.id_pedido AND t_pagado.estado_nuevo  = 'pagado'
            LEFT JOIN pedido_estados_log t_acept   ON t_acept.id_pedido   = p.id_pedido AND t_acept.estado_nuevo   = 'aceptado_asociado'
            LEFT JOIN pedido_estados_log t_porrec  ON t_porrec.id_pedido  = p.id_pedido AND t_porrec.estado_nuevo  = 'por_recoger'
            LEFT JOIN pedido_estados_log t_recog   ON t_recog.id_pedido   = p.id_pedido AND t_recog.estado_nuevo   = 'recogido'
            LEFT JOIN pedido_estados_log t_entreg  ON t_entreg.id_pedido  = p.id_pedido AND t_entreg.estado_nuevo  = 'entregado'
            WHERE p.estado = 'entregado' $whereOwner
        ");
        $stmt->execute($params);
        $prom = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $idRepCalif = null;
        if ($rol === 'repartidor') {
            $idRepCalif = repartidor_del_usuario($pdo, $idUsuario);
        }
        $calif = pedido_valoracion_promedio_repartidor($pdo, $idRepCalif);

        // Top 5 repartidores por tiempo total promedio (admin)
        $top = [];
        if ($rol === 'admin') {
            $stmtT = $pdo->query("
                SELECT p.id_repartidor,
                       CONCAT(IFNULL(ur.nombres,''),' ',IFNULL(ur.apellidos,'')) AS repartidor_nombre,
                       r.placa,
                       COUNT(*) AS entregas,
                       AVG(TIMESTAMPDIFF(MINUTE, t_pagado.fecha, t_entreg.fecha)) AS m_total,
                       (SELECT ROUND(AVG(prv.puntuacion), 1)
                          FROM pedido_repartidor_valoracion prv
                         WHERE prv.id_repartidor = p.id_repartidor) AS prom_calif
                  FROM pedido p
                  LEFT JOIN pedido_estados_log t_pagado ON t_pagado.id_pedido = p.id_pedido AND t_pagado.estado_nuevo = 'pagado'
                  LEFT JOIN pedido_estados_log t_entreg ON t_entreg.id_pedido = p.id_pedido AND t_entreg.estado_nuevo = 'entregado'
                  LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
                  LEFT JOIN usuario ur ON ur.id_usuario = r.id_usuario
                 WHERE p.estado = 'entregado' AND p.id_repartidor IS NOT NULL
                 GROUP BY p.id_repartidor
                 ORDER BY m_total ASC
                 LIMIT 5
            ");
            $top = $stmtT ? $stmtT->fetchAll(PDO::FETCH_ASSOC) : [];
        }

        $idRepStats = ($rol === 'repartidor') ? repartidor_del_usuario($pdo, $idUsuario) : null;
        $descansoStats = rep_descanso_stats($pdo, $idRepStats);

        echo json_encode([
            'ok' => true,
            'promedios' => [
                'pagado_acept' => round((float) ($prom['m_pagado_acept']  ?? 0), 1),
                'acept_porrec' => round((float) ($prom['m_acept_porrec']  ?? 0), 1),
                'porrec_recog' => round((float) ($prom['m_porrec_recog']  ?? 0), 1),
                'recog_entreg' => round((float) ($prom['m_recog_entreg']  ?? 0), 1),
                'total'        => round((float) ($prom['m_total']         ?? 0), 1),
            ],
            'calificacion' => [
                'promedio' => $calif['puntuacion'],
                'cantidad' => $calif['cantidad'],
            ],
            'descansos' => $descansoStats,
            'top' => $top,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list_descansos') {
        if (!rep_descanso_tabla_existe($pdo)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Ejecute la migración 2026_06_08_repartidor_descansos.sql para habilitar descansos.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $perPageAllowed = [15, 25, 50, 100];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : 50,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $where = '';
        $params = [];
        $idRep = null;

        if ($rol === 'repartidor') {
            $idRep = repartidor_del_usuario($pdo, $idUsuario);
            if ($idRep === null) {
                echo json_encode([
                    'ok' => true,
                    'descansos' => [],
                    'control' => [
                        'estado_logistico' => 'offline',
                        'puede_descansar' => false,
                        'puede_standby' => false,
                    ],
                    'page' => 1,
                    'per_page' => $perPage,
                    'total_items' => 0,
                    'total_pages' => 1,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $where = ' WHERE d.id_repartidor = ? ';
            $params[] = $idRep;
        }

        $sqlFrom = "FROM repartidor_descansos d
                    INNER JOIN repartidores r ON r.id_repartidor = d.id_repartidor
                    INNER JOIN usuario u ON u.id_usuario = r.id_usuario
                    $where";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlFrom");
        $stmtCount->execute($params);
        $totalRecords = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

        $sql = "SELECT d.id_descanso, d.id_repartidor, d.id_usuario, d.fecha_inicio, d.fecha_fin,
                       d.duracion_minutos, d.estado,
                       r.placa,
                       CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS repartidor_nombre,
                       r.estado_logistico
                $sqlFrom
                ORDER BY d.fecha_inicio DESC, d.id_descanso DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $control = ($idRep !== null)
            ? rep_descanso_payload_control($pdo, $idRep, $rol)
            : ['estado_logistico' => null, 'puede_descansar' => false, 'puede_standby' => false];

        echo json_encode([
            'ok' => true,
            'descansos' => $rows,
            'control' => $control,
            'es_admin' => ($rol === 'admin'),
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'iniciar_descanso') {
        if ($rol !== 'repartidor') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo el repartidor puede iniciar descanso.']);
            exit;
        }
        if (!rep_descanso_tabla_existe($pdo)) {
            echo json_encode(['ok' => false, 'msg' => 'Módulo de descansos no disponible.']);
            exit;
        }

        $idRep = repartidor_del_usuario($pdo, $idUsuario);
        if ($idRep === null) {
            echo json_encode(['ok' => false, 'msg' => 'No tienes perfil de repartidor activo.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmtRep = $pdo->prepare(
                "SELECT estado_logistico FROM repartidores WHERE id_repartidor = ? AND estado = 'activo' FOR UPDATE"
            );
            $stmtRep->execute([$idRep]);
            $estadoActual = (string) ($stmtRep->fetchColumn() ?: '');
            if ($estadoActual !== 'stand-by') {
                throw new RuntimeException('Solo puede descansar si su estado logístico está en stand-by.');
            }
            if (rep_descanso_activo($pdo, $idRep) !== null) {
                throw new RuntimeException('Ya tiene un descanso activo.');
            }

            $pdo->prepare("UPDATE repartidores SET estado_logistico = 'descanso' WHERE id_repartidor = ?")
                ->execute([$idRep]);
            $pdo->prepare(
                "INSERT INTO repartidor_descansos (id_repartidor, id_usuario, fecha_inicio, estado)
                 VALUES (?, ?, NOW(), 'activo')"
            )->execute([$idRep, $idUsuario]);

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Descanso iniciado. Estado: descanso.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($action === 'finalizar_descanso') {
        if ($rol !== 'repartidor') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo el repartidor puede volver a stand-by.']);
            exit;
        }
        if (!rep_descanso_tabla_existe($pdo)) {
            echo json_encode(['ok' => false, 'msg' => 'Módulo de descansos no disponible.']);
            exit;
        }

        $idRep = repartidor_del_usuario($pdo, $idUsuario);
        if ($idRep === null) {
            echo json_encode(['ok' => false, 'msg' => 'No tienes perfil de repartidor activo.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmtRep = $pdo->prepare(
                "SELECT estado_logistico FROM repartidores WHERE id_repartidor = ? AND estado = 'activo' FOR UPDATE"
            );
            $stmtRep->execute([$idRep]);
            $estadoActual = (string) ($stmtRep->fetchColumn() ?: '');
            if ($estadoActual !== 'descanso') {
                throw new RuntimeException('Solo puede volver a stand-by si está en descanso.');
            }

            $activo = rep_descanso_activo($pdo, $idRep);
            if ($activo !== null) {
                $pdo->prepare(
                    "UPDATE repartidor_descansos
                     SET fecha_fin = NOW(),
                         duracion_minutos = GREATEST(0, TIMESTAMPDIFF(MINUTE, fecha_inicio, NOW())),
                         estado = 'finalizado'
                     WHERE id_descanso = ?"
                )->execute([(int) $activo['id_descanso']]);
            }

            $pdo->prepare("UPDATE repartidores SET estado_logistico = 'stand-by' WHERE id_repartidor = ?")
                ->execute([$idRep]);

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Descanso finalizado. Estado: stand-by.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($action === 'tomar_pedido') {
        if ($rol !== 'repartidor') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo repartidores pueden tomar pedidos.']);
            exit;
        }
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        if ($idPedido <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }
        $idRep = repartidor_del_usuario($pdo, $idUsuario);
        if ($idRep === null) {
            echo json_encode(['ok' => false, 'msg' => 'No tienes perfil de repartidor activo.']);
            exit;
        }
        $stmt = $pdo->prepare(
            "SELECT id_pedido, tipo_entrega, pago_estado, estado, id_repartidor, requiere_confirmacion
               FROM pedido WHERE id_pedido = ? LIMIT 1"
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            echo json_encode(['ok' => false, 'msg' => 'Pedido no encontrado.']);
            exit;
        }
        if ((string) $ped['tipo_entrega'] !== 'delivery') {
            echo json_encode(['ok' => false, 'msg' => 'No es un pedido delivery.']);
            exit;
        }
        if ((int) ($ped['requiere_confirmacion'] ?? 0) !== 1) {
            echo json_encode(['ok' => false, 'msg' => 'Este pedido se asigna automáticamente al repartidor predeterminado.']);
            exit;
        }
        if ((string) $ped['pago_estado'] !== 'pagado') {
            echo json_encode(['ok' => false, 'msg' => 'El pedido aún no tiene pago aprobado.']);
            exit;
        }
        if (!empty($ped['id_repartidor'])) {
            echo json_encode(['ok' => false, 'msg' => 'El pedido ya tiene repartidor asignado.']);
            exit;
        }
        if (!in_array((string) $ped['estado'], ['pagado', 'aceptado_asociado', 'por_recoger'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'El pedido no está disponible para tomar.']);
            exit;
        }
        $res = pedido_delivery_asignar_repartidor(
            $pdo,
            $idPedido,
            $idRep,
            $idUsuario,
            'Repartidor tomó el pedido desde el panel',
            true
        );
        if (!$res['ok']) {
            http_response_code(400);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ============== ACCIONES ==============
    if (in_array($action, ['programar_recojo', 'recoger', 'entregar'], true)) {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        if ($idPedido <= 0) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); exit; }

        $stmt = $pdo->prepare("SELECT id_pedido, estado, id_repartidor, id_usuario, hora_recojo_programada
                                 FROM pedido WHERE id_pedido = ? LIMIT 1");
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) { echo json_encode(['ok' => false, 'msg' => 'No existe']); exit; }

        if ($rol === 'repartidor') {
            $idRep = repartidor_del_usuario($pdo, $idUsuario);
            if ($idRep === null || (int) $ped['id_repartidor'] !== $idRep) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No autorizado para este pedido']);
                exit;
            }
        }

        $pdo->beginTransaction();
        try {
            if ($action === 'programar_recojo') {
                $hora = trim((string) ($_POST['hora'] ?? ''));
                if ($hora === '') {
                    throw new RuntimeException('Indica la hora de recojo programada.');
                }
                $dt = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $hora)));
                if ($dt === false || $dt === '1970-01-01 00:00:00') {
                    throw new RuntimeException('Fecha u hora no válida.');
                }
                if (!in_array($ped['estado'], ['pagado', 'aceptado_asociado', 'por_recoger'], true)) {
                    throw new RuntimeException('No puedes programar la hora en el estado actual del pedido.');
                }
                $pdo->prepare("UPDATE pedido SET hora_recojo_programada = ? WHERE id_pedido = ?")
                    ->execute([$dt, $idPedido]);
                if (function_exists('pedido_delivery_registrar_log')) {
                    $obsLog = empty($ped['hora_recojo_programada'])
                        ? 'Despacho programado por repartidor para ' . $dt
                        : 'Despacho reprogramado por repartidor para ' . $dt;
                    pedido_delivery_registrar_log(
                        $pdo,
                        $idPedido,
                        'despacho_programado',
                        $idUsuario,
                        $obsLog
                    );
                }
                $pdo->commit();
                echo json_encode([
                    'ok' => true,
                    'msg' => empty($ped['hora_recojo_programada'])
                        ? 'Hora programada: ' . $dt
                        : 'Programación actualizada: ' . $dt,
                ]);
                exit;
            }

            if ($action === 'recoger') {
                if ($ped['estado'] !== 'por_recoger') {
                    throw new RuntimeException('El pedido debe estar en estado "por recoger".');
                }
                // Marca todos los pedido_asociados como recogido si no lo están
                $pdo->prepare("UPDATE pedido_asociados
                                  SET estado='recogido',
                                      hora_recogido = COALESCE(hora_recogido, NOW())
                                WHERE id_pedido = ? AND estado <> 'cancelado'")
                    ->execute([$idPedido]);
                pedido_delivery_cambiar_estado($pdo, $idPedido, 'recogido', $idUsuario,
                    'Repartidor recogió todos los productos');
                pedido_delivery_cambiar_estado($pdo, $idPedido, 'en_camino', $idUsuario,
                    'Repartidor en camino al cliente');
                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => 'Pedido recogido. En camino al cliente.']);
                exit;
            }

            if ($action === 'entregar') {
                if (!in_array($ped['estado'], ['recogido', 'en_camino'], true)) {
                    throw new RuntimeException('El pedido debe estar recogido o en camino.');
                }
                pedido_delivery_cambiar_estado($pdo, $idPedido, 'entregado', $idUsuario,
                    'Repartidor confirmó la entrega al cliente');
                if (!empty($ped['id_repartidor'])) {
                    pedido_delivery_liberar_repartidor($pdo, (int) $ped['id_repartidor']);
                }
                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => 'Entrega confirmada. Repartidor liberado.']);
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}

function zeroConteosRep(): array
{
    return [
        'sin_asignar' => 0,
        'esperando_preparacion' => 0,
        'listo_recoger' => 0,
        'en_curso' => 0,
        'entregado_hoy' => 0,
        'atrasados' => [
            'sin_asignar' => 0,
            'esperando_preparacion' => 0,
            'listo_recoger' => 0,
            'en_curso' => 0,
            'total' => 0,
        ],
    ];
}

function rep_tab_filtro(string $tab): string
{
    return match ($tab) {
        'sin_asignar' => "p.tipo_entrega = 'delivery'
                           AND p.requiere_confirmacion = 1
                           AND p.pago_estado = 'pagado'
                           AND p.id_repartidor IS NULL
                           AND p.estado IN ('pagado','aceptado_asociado','por_recoger')",
        'esperando_preparacion' => "p.tipo_entrega = 'delivery'
                           AND p.pago_estado = 'pagado'
                           AND p.id_repartidor IS NOT NULL
                           AND p.estado IN ('pagado','aceptado_asociado')",
        'listo_recoger' => "p.tipo_entrega = 'delivery'
                           AND p.pago_estado = 'pagado'
                           AND p.estado = 'por_recoger'",
        'en_curso' => "p.estado IN ('recogido','en_camino')",
        default => '1=0',
    };
}

/** @return array{sql:string, params:array<int,int>} */
function rep_tab_owner(string $tab, string $rol, ?int $idRep): array
{
    if ($rol !== 'repartidor' || !$idRep) {
        return ['sql' => '', 'params' => []];
    }
    if ($tab === 'sin_asignar') {
        return ['sql' => '', 'params' => []];
    }
    if ($tab === 'listo_recoger') {
        return [
            'sql' => ' AND (p.id_repartidor = ? OR (p.id_repartidor IS NULL AND p.requiere_confirmacion = 1)) ',
            'params' => [$idRep],
        ];
    }
    return [
        'sql' => ' AND p.id_repartidor = ? ',
        'params' => [$idRep],
    ];
}

function contar_atrasados_rep_tab(PDO $pdo, string $tab, string $rol, int $idUsuario): int
{
    if (!in_array($tab, ['sin_asignar', 'esperando_preparacion', 'listo_recoger', 'en_curso'], true)) {
        return 0;
    }
    $idRep = null;
    if ($rol === 'repartidor') {
        $idRep = repartidor_del_usuario($pdo, $idUsuario);
        if ($idRep === null) {
            return 0;
        }
    }
    $filtro = rep_tab_filtro($tab);
    $owner = rep_tab_owner($tab, $rol, $idRep);
    $atrasado = pedido_sql_cond_atrasado_estado('p');
    $sql = "SELECT COUNT(*) FROM pedido p WHERE $filtro {$owner['sql']} AND ($atrasado)";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($owner['params']);
        return (int) ($stmt->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function calcular_atrasados_rep(PDO $pdo, string $rol, int $idUsuario): array
{
    $tabs = ['sin_asignar', 'esperando_preparacion', 'listo_recoger', 'en_curso'];
    $atrasados = [];
    $total = 0;
    foreach ($tabs as $tab) {
        $n = contar_atrasados_rep_tab($pdo, $tab, $rol, $idUsuario);
        $atrasados[$tab] = $n;
        $total += $n;
    }
    $atrasados['total'] = $total;
    return $atrasados;
}

function calcular_conteos_rep(PDO $pdo, string $rol, int $idUsuario): array
{
    if ($rol === 'repartidor' && repartidor_del_usuario($pdo, $idUsuario) === null) {
        return zeroConteosRep();
    }
    $conteos = zeroConteosRep();
    $conteos['sin_asignar'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM pedido p
          WHERE p.tipo_entrega = 'delivery'
            AND p.requiere_confirmacion = 1
            AND p.pago_estado = 'pagado'
            AND p.id_repartidor IS NULL
            AND p.estado IN ('pagado','aceptado_asociado','por_recoger')"
    )->fetchColumn();

    $idRepConteo = null;
    if ($rol === 'repartidor') {
        $idRepConteo = repartidor_del_usuario($pdo, $idUsuario);
    }

    $conteosDefs = [
        'esperando_preparacion' => [
            'cond' => "p.tipo_entrega='delivery' AND p.pago_estado='pagado' AND p.id_repartidor IS NOT NULL AND p.estado IN ('pagado','aceptado_asociado')",
            'owner' => ' AND p.id_repartidor = ? ',
        ],
        'listo_recoger' => [
            'cond' => "p.tipo_entrega='delivery' AND p.pago_estado='pagado' AND p.estado='por_recoger'",
            'owner' => $rol === 'repartidor' && $idRepConteo
                ? ' AND (p.id_repartidor = ? OR (p.id_repartidor IS NULL AND p.requiere_confirmacion = 1)) '
                : ' AND p.id_repartidor = ? ',
        ],
        'en_curso' => [
            'cond' => "p.estado IN ('recogido','en_camino')",
            'owner' => ' AND p.id_repartidor = ? ',
        ],
        'entregado_hoy' => [
            'cond' => "p.estado='entregado' AND DATE(p.fecha_actualizacion) = CURDATE()",
            'owner' => ' AND p.id_repartidor = ? ',
        ],
    ];

    foreach ($conteosDefs as $k => $def) {
        $sql = 'SELECT COUNT(*) FROM pedido p WHERE ' . $def['cond'];
        $paramsConteo = [];
        if ($rol === 'repartidor' && $idRepConteo) {
            $sql .= $def['owner'];
            $paramsConteo[] = $idRepConteo;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($paramsConteo);
        $conteos[$k] = (int) $stmt->fetchColumn();
    }
    $conteos['atrasados'] = calcular_atrasados_rep($pdo, $rol, $idUsuario);
    return $conteos;
}
