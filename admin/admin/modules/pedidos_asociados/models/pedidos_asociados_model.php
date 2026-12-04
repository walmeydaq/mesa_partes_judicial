<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'panel',
));

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = $usuarioSesion['rol'] ?? '';
if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado', 'repartidor'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../../../../includes/pedido_valoracion_helper.php';
require_once __DIR__ . '/../../../../includes/credito_helper.php';
require_once __DIR__ . '/../../../includes/authz_menu.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../includes/asociado_descanso_helper.php';

$idUsuario = resolveSessionUserId($usuarioSesion);
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/**
 * Asociados visibles para el usuario actual.
 *
 * @return array{ids:?array<int>,nombres:array<int,string>}
 */
function asociados_visibles_para(PDO $pdo, string $rol, int $idUsuario): array
{
    if ($rol === 'admin') {
        return ['ids' => null, 'nombres' => []];
    }
    if ($rol === 'asociado') {
        $stmt = $pdo->prepare(
            "SELECT id_asociado, COALESCE(NULLIF(TRIM(nombre_comercial), ''), razon_social) AS nombre
               FROM asociados WHERE id_usuario = ? AND estado = 'activo'"
        );
        $stmt->execute([$idUsuario]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $ids = [];
        $nombres = [];
        foreach ($rows as $r) {
            $id = (int) $r['id_asociado'];
            $ids[] = $id;
            $nombres[$id] = (string) ($r['nombre'] ?? ('Asociado #' . $id));
        }
        return ['ids' => $ids, 'nombres' => $nombres];
    }
    if ($rol === 'repartidor') {
        return ['ids' => [], 'nombres' => []];
    }
    return ['ids' => [], 'nombres' => []];
}

/**
 * @param array<int>|null $asocIds
 * @return array{0:string,1:array<int>}
 */
function sql_filtro_asociados_scope(?array $asocIds): array
{
    if ($asocIds === null) {
        return ['', []];
    }
    if (empty($asocIds)) {
        return [' AND 1=0 ', []];
    }
    $ph = implode(',', array_fill(0, count($asocIds), '?'));
    return [" AND pa.id_asociado IN ($ph) ", $asocIds];
}

function sql_filtro_por_aceptar(): string
{
    return "pa.estado = 'pendiente'
            AND p.pago_estado = 'pagado'
            AND p.estado NOT IN ('cancelado','entregado')
            AND (
                p.requiere_confirmacion = 1
                OR p.tipo_entrega <> 'delivery'
                OR (p.id_repartidor IS NOT NULL AND p.hora_recojo_programada IS NOT NULL)
            )";
}

function pedido_asoc_puede_aceptar(array $ped): bool
{
    if ((int) ($ped['requiere_confirmacion'] ?? 0) === 1) {
        return true;
    }
    if ((string) ($ped['tipo_entrega'] ?? '') !== 'delivery') {
        return true;
    }
    return !empty($ped['id_repartidor']) && !empty($ped['hora_recojo_programada']);
}

function aplicar_filtro_estado_pa(string $estado): array
{
    // Devuelve [whereExtraSQL, params, requiere_pago_pagado]
    switch ($estado) {
        case 'por_aceptar':
            return [
                sql_filtro_por_aceptar(),
                [],
                true,
            ];
        case 'en_preparacion':
            return ["pa.estado = 'aceptado'", [], false];
        case 'por_recoger':
            return ["pa.estado = 'por_recoger'", [], false];
        case 'recogido':
            return ["pa.estado = 'recogido' AND (p.estado IS NULL OR p.estado <> 'entregado')", [], false];
        case 'entregado_hoy':
            return ["p.estado = 'entregado' AND DATE(p.fecha_actualizacion) = CURDATE()", [], false];
        default:
            return ["1=1", [], false];
    }
}

function pedido_asoc_validar_csrf_post(): void
{
    $tokenPost = (string) ($_POST['csrf_token'] ?? '');
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
        throw new RuntimeException('CSRF inválido.');
    }
}

function pedido_asoc_cant_dev_pendiente(PDO $pdo, int $idPedidoDet): int
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(cantidad), 0) FROM pedido_devolucion
         WHERE id_pedido_det = ? AND estado NOT IN ('rechazada','acreditada')"
    );
    $stmt->execute([$idPedidoDet]);
    return (int) $stmt->fetchColumn();
}

/**
 * @return array{cantidad_quitar:int,id_devolucion:int,creada:bool}
 */
function pedido_asoc_registrar_devolucion_sin_stock(
    PDO $pdo,
    array $pa,
    int $idPedidoDet,
    int $cantidadAtender,
    ?array $det = null,
    ?string $motivoOverride = null
): array {
    if ($det === null) {
        $stmtDet = $pdo->prepare(
            "SELECT id_pedido_det, id_pedido, id_asociado, cantidad, precio_unitario, total
             FROM pedido_detalle WHERE id_pedido_det = ? AND id_pedido = ? LIMIT 1"
        );
        $stmtDet->execute([$idPedidoDet, (int) $pa['id_pedido']]);
        $det = $stmtDet->fetch(PDO::FETCH_ASSOC);
    }
    if (!$det) {
        throw new RuntimeException('Línea no encontrada.');
    }
    $idAsocDet = $det['id_asociado'] !== null && $det['id_asociado'] !== ''
        ? (int) $det['id_asociado']
        : null;
    if ($idAsocDet !== null && $idAsocDet !== (int) $pa['id_asociado']) {
        throw new RuntimeException('La línea no pertenece a tu tienda.');
    }

    $cantPendiente = pedido_asoc_cant_dev_pendiente($pdo, $idPedidoDet);
    $cantLinea = (int) $det['cantidad'];
    $cantDisponible = $cantLinea - $cantPendiente;
    if ($cantDisponible <= 0) {
        if ($cantidadAtender > 0) {
            throw new RuntimeException('Ya hay una solicitud de devolución activa para esta línea.');
        }
        return ['cantidad_quitar' => 0, 'id_devolucion' => 0, 'creada' => false];
    }
    if ($cantidadAtender > $cantDisponible) {
        throw new RuntimeException('Cantidad a atender inválida. Máximo disponible: ' . $cantDisponible . '.');
    }

    $cantidadQuitar = $cantDisponible - $cantidadAtender;
    if ($cantidadQuitar <= 0) {
        return ['cantidad_quitar' => 0, 'id_devolucion' => 0, 'creada' => false];
    }

    $montoCredito = credito_monto_devolucion_producto((float) $det['precio_unitario'], $cantidadQuitar);
    $motivoDev = $motivoOverride ?? ($cantidadQuitar >= $cantDisponible
        ? 'Producto no disponible reportado por asociado'
        : 'Sin stock: quitar ' . $cantidadQuitar . ' u., atender ' . max(0, $cantDisponible - $cantidadQuitar) . ' de ' . $cantLinea);

    $stmtIns = $pdo->prepare(
        "INSERT INTO pedido_devolucion
            (id_usuario, id_pedido, id_pedido_det, id_asociado, tipo, cantidad, monto_credito, motivo, estado)
         VALUES (?, ?, ?, ?, 'sin_stock_asociado', ?, ?, ?, 'pendiente')"
    );
    $stmtIns->execute([
        (int) $pa['id_usuario'],
        (int) $pa['id_pedido'],
        $idPedidoDet,
        (int) $pa['id_asociado'],
        $cantidadQuitar,
        $montoCredito,
        $motivoDev,
    ]);

    return [
        'cantidad_quitar' => $cantidadQuitar,
        'id_devolucion' => (int) $pdo->lastInsertId(),
        'creada' => true,
    ];
}

function pedido_asoc_total_unidades_atender_desde_detalles(array $detalles): int
{
    $total = 0;
    foreach ($detalles as $det) {
        $cantPendiente = (int) ($det['cantidad_dev_pendiente'] ?? 0);
        $total += max(0, (int) ($det['cantidad'] ?? 0) - $cantPendiente);
    }
    return $total;
}

function pedido_asoc_total_unidades_atender(PDO $pdo, array $pa): int
{
    $idPedido = (int) ($pa['id_pedido'] ?? 0);
    $idAsoc = (int) ($pa['id_asociado'] ?? 0);
    if ($idPedido <= 0 || $idAsoc <= 0) {
        return 0;
    }

    $stmtDet = $pdo->prepare(
        "SELECT id_pedido_det, cantidad
         FROM pedido_detalle
         WHERE id_pedido = ? AND (id_asociado IS NULL OR id_asociado = ?)"
    );
    $stmtDet->execute([$idPedido, $idAsoc]);
    $lineasDb = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    if (empty($lineasDb)) {
        return 0;
    }

    $total = 0;
    foreach ($lineasDb as $det) {
        $idDet = (int) ($det['id_pedido_det'] ?? 0);
        $cantPendiente = pedido_asoc_cant_dev_pendiente($pdo, $idDet);
        $total += max(0, (int) ($det['cantidad'] ?? 0) - $cantPendiente);
    }

    return $total;
}

/**
 * @param array<int,array{id_pedido_det:int,cantidad_atender:int}> $lineasAtender
 */
function pedido_asoc_procesar_devoluciones_listo_recoger(PDO $pdo, array $pa, array $lineasAtender): int
{
    $idPedido = (int) $pa['id_pedido'];
    $idAsoc = (int) $pa['id_asociado'];

    $stmtDet = $pdo->prepare(
        "SELECT id_pedido_det, id_pedido, id_asociado, cantidad, precio_unitario, total
         FROM pedido_detalle
         WHERE id_pedido = ? AND (id_asociado IS NULL OR id_asociado = ?)"
    );
    $stmtDet->execute([$idPedido, $idAsoc]);
    $lineasDb = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    if (empty($lineasDb)) {
        throw new RuntimeException('El pedido no tiene líneas para tu tienda.');
    }

    $mapAtender = [];
    foreach ($lineasAtender as $row) {
        if (!is_array($row)) {
            continue;
        }
        $idDet = (int) ($row['id_pedido_det'] ?? 0);
        if ($idDet <= 0) {
            continue;
        }
        $mapAtender[$idDet] = max(0, (int) ($row['cantidad_atender'] ?? 0));
    }

    $totalAtender = 0;
    $devCreadas = 0;
    foreach ($lineasDb as $det) {
        $idDet = (int) $det['id_pedido_det'];
        if (!array_key_exists($idDet, $mapAtender)) {
            throw new RuntimeException('Faltan cantidades a atender. Recarga la página e intenta de nuevo.');
        }
        $cantAtender = $mapAtender[$idDet];
        $cantPendiente = pedido_asoc_cant_dev_pendiente($pdo, $idDet);
        $cantDisponible = (int) $det['cantidad'] - $cantPendiente;
        if ($cantAtender > $cantDisponible) {
            throw new RuntimeException('Cantidad a atender inválida en una línea del pedido.');
        }
        $totalAtender += $cantAtender;
        $result = pedido_asoc_registrar_devolucion_sin_stock($pdo, $pa, $idDet, $cantAtender, $det);
        if ($result['creada']) {
            $devCreadas++;
        }
    }

    if ($totalAtender <= 0) {
        throw new RuntimeException('No hay unidades para recoger. Ajusta las cantidades o cancela el pedido.');
    }

    return $devCreadas;
}

function pedido_asoc_cancelacion_sera_total(PDO $pdo, int $idPedido, int $idPaCancelando): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM pedido_asociados
         WHERE id_pedido = ? AND id_pedido_asociado <> ? AND estado <> 'cancelado'"
    );
    $stmt->execute([$idPedido, $idPaCancelando]);
    return (int) $stmt->fetchColumn() === 0;
}

function pedido_asoc_registrar_devoluciones_cancelacion(PDO $pdo, array $pa): int
{
    $idPedido = (int) ($pa['id_pedido'] ?? 0);
    $idAsoc = (int) ($pa['id_asociado'] ?? 0);
    $idPa = (int) ($pa['id_pedido_asociado'] ?? 0);
    $idUsuario = (int) ($pa['id_usuario'] ?? 0);
    if ($idPedido <= 0 || $idAsoc <= 0 || $idPa <= 0 || $idUsuario <= 0) {
        return 0;
    }

    if (pedido_asoc_cancelacion_sera_total($pdo, $idPedido, $idPa)) {
        return 0;
    }

    return credito_registrar_devolucion_cancelacion_pedido(
        $pdo,
        $idPedido,
        $idUsuario,
        $idAsoc,
        false,
        CREDITO_DEVOLUCION_CANCEL_MOTIVO
    ) ? 1 : 0;
}

try {

    // ============== LIST ==============
    if ($action === 'list') {
        $estado = (string) ($_GET['estado'] ?? 'por_aceptar');
        $asocCtx = asociados_visibles_para($pdo, $rol, $idUsuario);
        $asocVisibles = $asocCtx['ids'];

        list($filtro, $params, $requierePago) = aplicar_filtro_estado_pa($estado);

        [$sqlAsoc, $paramsAsoc] = sql_filtro_asociados_scope($asocVisibles);
        $params = array_merge($params, $paramsAsoc);
        if ($asocVisibles !== null && empty($asocVisibles)) {
            echo json_encode([
                'ok' => true,
                'pedidos' => [],
                'conteos' => zeroConteos(),
                'last_change' => time(),
                'asociados_vinculados' => [],
                'aviso' => 'Tu usuario no tiene un asociado activo vinculado.',
                'page' => 1,
                'per_page' => 15,
                'total_items' => 0,
                'total_pages' => 1,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $fechaEstadoAsoc = pedido_asoc_sql_expr_fecha_estado_ref('pa', 'p');
        $fechaEntregaSql = "(SELECT l.fecha FROM pedido_estados_log l
                              WHERE l.id_pedido = p.id_pedido AND l.estado_nuevo = 'entregado'
                              ORDER BY l.fecha DESC, l.id_log DESC LIMIT 1)";
        $sqlFrom = "FROM pedido_asociados pa
                  JOIN pedido p ON p.id_pedido = pa.id_pedido
                  LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
                  LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
                  LEFT JOIN asociados a ON a.id_asociado = pa.id_asociado
                  LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo_asignado
                  LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
                  LEFT JOIN usuario ur ON ur.id_usuario = r.id_usuario
                 WHERE $filtro $sqlAsoc";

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
            'asociado_nombre' => 'COALESCE(a.nombre_comercial, a.razon_social)',
            'total' => 'p.total',
            'estado_asoc' => 'pa.estado',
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
                OR COALESCE(a.nombre_comercial, a.razon_social, '') LIKE ?) ";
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

        $sql = "SELECT pa.id_pedido_asociado, pa.id_pedido, pa.id_asociado, pa.subtotal,
                       pa.recargo_aplicado, pa.estado AS estado_asoc,
                       pa.hora_aceptado, pa.hora_por_recoger, pa.hora_recogido,
                       pa.fecha_registro,
                       $fechaEstadoAsoc AS fecha_estado_asoc,
                       p.estado AS estado_pedido, p.pago_estado, p.tipo_entrega,
                       p.codigo_seguimiento,
                       p.total, p.distancia_km, p.requiere_confirmacion,
                       p.hora_recojo_programada, p.direccion_envio, p.fecha_pedido, p.fecha_actualizacion,
                       $fechaEntregaSql AS fecha_entrega,
                       p.id_repartidor, p.id_vehiculo_asignado,
                       v.nombre AS vehiculo_nombre,
                       r.placa AS repartidor_placa,
                       CONCAT(IFNULL(ur.nombres,''),' ',IFNULL(ur.apellidos,'')) AS repartidor_nombre,
                       COALESCE(
                           NULLIF(TRIM(u.nombres), ''),
                           NULLIF(TRIM(SUBSTRING_INDEX(TRIM(c.nombres_razon), ' ', 1)), ''),
                           '—'
                       ) AS cliente,
                       COALESCE(a.nombre_comercial, a.razon_social) AS asociado_nombre
                  $sqlFrom $searchExtra
                 ORDER BY $orderBy
                 LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, $searchParams));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // detalles por pedido_asociado
        $idsPa = array_map(static fn ($r) => (int) $r['id_pedido_asociado'], $rows);
        $detallesByPa = [];
        if (!empty($idsPa)) {
            $detSql = "SELECT pd.id_pedido_det, pd.id_pedido, pd.id_asociado, pd.cantidad, pd.precio_unitario, pd.total,
                              pd.opciones_json, pr.nombre AS producto_nombre
                         FROM pedido_detalle pd
                         JOIN producto pr ON pr.id_producto = pd.id_producto
                        WHERE pd.id_pedido IN (" . implode(',', array_unique(array_map(static fn ($r) => (int) $r['id_pedido'], $rows))) . ")";
            $stmtD = $pdo->query($detSql);
            $detalles = $stmtD ? $stmtD->fetchAll(PDO::FETCH_ASSOC) : [];
            foreach ($rows as $r) {
                $key = (int) $r['id_pedido_asociado'];
                $detallesByPa[$key] = [];
            }
            foreach ($detalles as $d) {
                $idPedDet = (int) $d['id_pedido'];
                $idAsocDet = $d['id_asociado'] !== null && $d['id_asociado'] !== ''
                    ? (int) $d['id_asociado']
                    : null;
                foreach ($rows as $r) {
                    if ((int) $r['id_pedido'] !== $idPedDet) {
                        continue;
                    }
                    $idAsocPa = (int) $r['id_asociado'];
                    if ($idAsocDet === null || $idAsocDet === $idAsocPa) {
                        $detallesByPa[(int) $r['id_pedido_asociado']][] = $d;
                    }
                }
            }

            $idsDet = [];
            foreach ($detallesByPa as $items) {
                foreach ($items as $it) {
                    $idsDet[] = (int) ($it['id_pedido_det'] ?? 0);
                }
            }
            $idsDet = array_values(array_unique(array_filter($idsDet)));
            $pendByDet = [];
            if (!empty($idsDet)) {
                $ph = implode(',', array_fill(0, count($idsDet), '?'));
                $stmtPend = $pdo->prepare(
                    "SELECT id_pedido_det, COALESCE(SUM(cantidad), 0) AS cant_pend
                     FROM pedido_devolucion
                     WHERE id_pedido_det IN ($ph)
                       AND estado NOT IN ('rechazada', 'acreditada')
                     GROUP BY id_pedido_det"
                );
                $stmtPend->execute($idsDet);
                foreach ($stmtPend->fetchAll(PDO::FETCH_ASSOC) as $p) {
                    $pendByDet[(int) $p['id_pedido_det']] = (int) $p['cant_pend'];
                }
            }
            foreach ($detallesByPa as $paKey => &$itemsRef) {
                foreach ($itemsRef as &$detRow) {
                    $idDet = (int) ($detRow['id_pedido_det'] ?? 0);
                    $cantLinea = (int) ($detRow['cantidad'] ?? 0);
                    $cantPend = $pendByDet[$idDet] ?? 0;
                    $detRow['cantidad_dev_pendiente'] = $cantPend;
                    $detRow['cantidad_atender'] = max(0, $cantLinea - $cantPend);
                }
                unset($detRow);
            }
            unset($itemsRef);
        }

        foreach ($rows as &$row) {
            $row['detalles'] = $detallesByPa[(int) $row['id_pedido_asociado']] ?? [];
            $row['unidades_atender'] = pedido_asoc_total_unidades_atender_desde_detalles($row['detalles']);
            $subAtender = 0.0;
            foreach ($row['detalles'] as $det) {
                $subAtender += (float) ($det['precio_unitario'] ?? 0) * (int) ($det['cantidad_atender'] ?? 0);
            }
            $row['subtotal_atender'] = round($subAtender, 2);
        }
        unset($row);

        $idsPedVal = array_values(array_unique(array_map(static fn ($row) => (int) $row['id_pedido'], $rows)));
        $valsBatch = pedido_valoracion_por_pedidos($pdo, $idsPedVal);
        foreach ($rows as &$row) {
            $idP = (int) $row['id_pedido'];
            $idAsoc = (int) $row['id_asociado'];
            $va = $valsBatch['asociados'][$idP][$idAsoc] ?? null;
            $vr = $valsBatch['repartidor'][$idP] ?? null;
            $row['valoracion_asociado'] = $va ? (int) $va['puntuacion'] : null;
            $row['valoracion_asociado_comentario'] = $va && $va['comentario'] ? (string) $va['comentario'] : null;
            $row['valoracion_repartidor'] = $vr ? (int) $vr['puntuacion'] : null;
            $row['valoracion_repartidor_comentario'] = $vr && $vr['comentario'] ? (string) $vr['comentario'] : null;
        }
        unset($row);

        // conteos por tab
        $conteos = calcular_conteos_pa($pdo, $asocVisibles);

        $lastChange = (int) ($pdo->query("SELECT UNIX_TIMESTAMP(MAX(fecha)) FROM pedido_estados_log")->fetchColumn() ?: time());

        $vinculados = [];
        foreach ($asocCtx['nombres'] as $id => $nom) {
            $vinculados[] = ['id_asociado' => $id, 'nombre' => $nom];
        }

        echo json_encode([
            'ok' => true,
            'pedidos' => $rows,
            'conteos' => $conteos,
            'alertas_estado' => pedido_asoc_alertas_minutos(),
            'alerta_estado_default' => pedido_asoc_alerta_minutos_default(),
            'last_change' => $lastChange,
            'asociados_vinculados' => $vinculados,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ============== ACCIONES ==============
    if (in_array($action, ['aceptar', 'listo_recoger', 'cancelar'], true)) {
        if ($rol === 'repartidor') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo lectura para repartidor']);
            exit;
        }
        $idPa = (int) ($_POST['id_pedido_asociado'] ?? 0);
        if ($idPa <= 0) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); exit; }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
            exit;
        }

        $asocCtx = asociados_visibles_para($pdo, $rol, $idUsuario);
        $asocVisibles = $asocCtx['ids'];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT pa.id_pedido_asociado, pa.id_pedido, pa.id_asociado, pa.estado, p.id_usuario
                 FROM pedido_asociados pa
                 JOIN pedido p ON p.id_pedido = pa.id_pedido
                 WHERE pa.id_pedido_asociado = ? LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$idPa]);
            $pa = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pa) {
                throw new RuntimeException('No existe');
            }
            if (is_array($asocVisibles) && !in_array((int) $pa['id_asociado'], $asocVisibles, true)) {
                http_response_code(403);
                throw new RuntimeException('No autorizado para este asociado');
            }

            $idPedido = (int) $pa['id_pedido'];
            $idAsoc   = (int) $pa['id_asociado'];
            $devolucionesCreadas = 0;

            if ($action === 'aceptar') {
                if ($pa['estado'] !== 'pendiente') {
                    throw new RuntimeException('El asociado ya no está en estado pendiente.');
                }
                $stmtPed = $pdo->prepare(
                    "SELECT requiere_confirmacion, tipo_entrega, id_repartidor, hora_recojo_programada
                       FROM pedido WHERE id_pedido = ? LIMIT 1"
                );
                $stmtPed->execute([$idPedido]);
                $pedCab = $stmtPed->fetch(PDO::FETCH_ASSOC);
                if (!$pedCab || !pedido_asoc_puede_aceptar($pedCab)) {
                    throw new RuntimeException(
                        'Este pedido programado requiere repartidor y fecha/hora de despacho antes de aceptarlo.'
                    );
                }
                $pdo->prepare("UPDATE pedido_asociados
                                  SET estado='aceptado', hora_aceptado=NOW()
                                WHERE id_pedido_asociado = ?")->execute([$idPa]);
                propagar_cabecera_si_corresponde($pdo, $idPedido, $idUsuario, $idAsoc, 'aceptar');
            } elseif ($action === 'listo_recoger') {
                pedido_asoc_validar_csrf_post();
                if (!in_array($pa['estado'], ['aceptado'], true)) {
                    throw new RuntimeException('El asociado debe estar en estado aceptado.');
                }
                $rawLineas = (string) ($_POST['lineas_atender'] ?? '[]');
                $lineasAtender = json_decode($rawLineas, true);
                if (!is_array($lineasAtender)) {
                    throw new RuntimeException('Datos de líneas inválidos.');
                }
                $devolucionesCreadas = pedido_asoc_procesar_devoluciones_listo_recoger($pdo, $pa, $lineasAtender);
                $pdo->prepare("UPDATE pedido_asociados
                                  SET estado='por_recoger', hora_por_recoger=NOW()
                                WHERE id_pedido_asociado = ?")->execute([$idPa]);
                propagar_cabecera_si_corresponde($pdo, $idPedido, $idUsuario, $idAsoc, 'listo_recoger');
            } elseif ($action === 'cancelar') {
                pedido_asoc_validar_csrf_post();
                $estadoPa = (string) ($pa['estado'] ?? '');
                if ($estadoPa === 'pendiente') {
                    $devolucionesCreadas = pedido_asoc_registrar_devoluciones_cancelacion($pdo, $pa);
                    $pdo->prepare("UPDATE pedido_asociados SET estado='cancelado' WHERE id_pedido_asociado = ?")
                        ->execute([$idPa]);
                    $devolucionesCreadas += propagar_cancelacion_si_corresponde($pdo, $idPedido, $idUsuario, $idAsoc);
                } elseif ($estadoPa === 'aceptado') {
                    if (pedido_asoc_total_unidades_atender($pdo, $pa) > 0) {
                        throw new RuntimeException(
                            'Aún hay productos por atender. Marca «Listo para recoger» o registra las unidades no disponibles.'
                        );
                    }
                    $devolucionesCreadas = pedido_asoc_registrar_devoluciones_cancelacion($pdo, $pa);
                    $pdo->prepare("UPDATE pedido_asociados SET estado='cancelado' WHERE id_pedido_asociado = ?")
                        ->execute([$idPa]);
                    $devolucionesCreadas += propagar_cancelacion_si_corresponde($pdo, $idPedido, $idUsuario, $idAsoc);
                } else {
                    throw new RuntimeException('No se puede cancelar el pedido en este estado.');
                }
            }
            $pdo->commit();
            $msgOk = 'Pedido actualizado.';
            if ($action === 'listo_recoger') {
                $msgOk = 'Pedido marcado como listo para recoger.';
                if ($devolucionesCreadas > 0) {
                    $msgOk .= ' Se registraron ' . $devolucionesCreadas
                        . ' solicitud(es) de devolución pendientes de aprobación del administrador.';
                }
            } elseif ($action === 'cancelar') {
                $msgOk = $estadoPa === 'pendiente'
                    ? 'Pedido cancelado. No será atendido por tu tienda.'
                    : 'Pedido cancelado. No había productos disponibles para atender.';
                if ($devolucionesCreadas > 0) {
                    $msgOk .= ' Se registró una solicitud de devolución pendiente de aprobación del administrador.';
                }
            }
            echo json_encode([
                'ok' => true,
                'msg' => $msgOk,
                'devoluciones_creadas' => $devolucionesCreadas,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $code = 400;
            if ($e->getMessage() === 'No autorizado para este asociado') {
                $code = 403;
            }
            http_response_code($code);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($action === 'quitar_linea_sin_stock') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        pedido_asoc_validar_csrf_post();
        $idPedidoDet = (int) ($_POST['id_pedido_det'] ?? 0);
        $idPa = (int) ($_POST['id_pedido_asociado'] ?? 0);
        $cantidadQuitar = max(0, (int) ($_POST['cantidad'] ?? 0));
        $cantidadAtender = max(0, (int) ($_POST['cantidad_atender'] ?? 0));
        if ($idPedidoDet <= 0 || $idPa <= 0) {
            throw new RuntimeException('Datos inválidos.');
        }

        $pdo->beginTransaction();
        try {
            $stmtPa = $pdo->prepare(
                "SELECT pa.id_pedido_asociado, pa.id_pedido, pa.id_asociado, pa.estado, p.id_usuario
                 FROM pedido_asociados pa
                 JOIN pedido p ON p.id_pedido = pa.id_pedido
                 WHERE pa.id_pedido_asociado = ? LIMIT 1 FOR UPDATE"
            );
            $stmtPa->execute([$idPa]);
            $pa = $stmtPa->fetch(PDO::FETCH_ASSOC);
            if (!$pa) {
                throw new RuntimeException('Pedido asociado no encontrado.');
            }
            if ($rol === 'asociado') {
                $asocCtx = asociados_visibles_para($pdo, $rol, $idUsuario);
                $vis = $asocCtx['ids'] ?? [];
                if (!is_array($vis) || !in_array((int) $pa['id_asociado'], $vis, true)) {
                    throw new RuntimeException('No autorizado.');
                }
            }
            if ((string) ($pa['estado'] ?? '') !== 'aceptado') {
                throw new RuntimeException('Solo en preparación puedes marcar productos no disponibles.');
            }

            if ($cantidadQuitar > 0 && $cantidadAtender <= 0) {
                $cantPendiente = pedido_asoc_cant_dev_pendiente($pdo, $idPedidoDet);
                $stmtCant = $pdo->prepare(
                    'SELECT cantidad FROM pedido_detalle WHERE id_pedido_det = ? AND id_pedido = ? LIMIT 1'
                );
                $stmtCant->execute([$idPedidoDet, (int) $pa['id_pedido']]);
                $cantLineaTmp = (int) ($stmtCant->fetchColumn() ?: 0);
                $cantDisponibleTmp = $cantLineaTmp - $cantPendiente;
                if ($cantDisponibleTmp > 0) {
                    $cantidadAtender = max(0, $cantDisponibleTmp - $cantidadQuitar);
                }
            }

            $result = pedido_asoc_registrar_devolucion_sin_stock($pdo, $pa, $idPedidoDet, $cantidadAtender);
            if (!$result['creada']) {
                throw new RuntimeException('Atenderás todas las unidades. No hay unidades no disponibles que quitar.');
            }
            $cantidadQuitar = $result['cantidad_quitar'];

            $pdo->commit();
            $stmtCantLinea = $pdo->prepare(
                'SELECT cantidad FROM pedido_detalle WHERE id_pedido_det = ? LIMIT 1'
            );
            $stmtCantLinea->execute([$idPedidoDet]);
            $cantLinea = (int) ($stmtCantLinea->fetchColumn() ?: 0);
            $msgCant = $cantidadQuitar >= $cantLinea
                ? 'Línea completa'
                : ($cantidadQuitar . ' unidad(es)');
            echo json_encode([
                'ok' => true,
                'msg' => 'Solicitud de devolución creada (' . $msgCant . '). El cliente recibirá abono al monedero tras aprobación del administrador.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($action === 'list_descansos') {
        if (!asoc_descanso_tabla_existe($pdo)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Ejecute la migración 2026_06_08_asociado_estado_logistico_descansos.sql para habilitar descansos.',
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
        $idAsoc = null;

        if ($rol === 'asociado') {
            $idAsoc = asoc_del_usuario($pdo, $idUsuario);
            if ($idAsoc === null) {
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
            $where = ' WHERE d.id_asociado = ? ';
            $params[] = $idAsoc;
        }

        $sqlFrom = "FROM asociado_descansos d
                    INNER JOIN asociados a ON a.id_asociado = d.id_asociado
                    INNER JOIN usuario u ON u.id_usuario = a.id_usuario
                    $where";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlFrom");
        $stmtCount->execute($params);
        $totalRecords = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

        $sql = "SELECT d.id_descanso, d.id_asociado, d.id_usuario, d.fecha_inicio, d.fecha_fin,
                       d.duracion_minutos, d.estado,
                       COALESCE(NULLIF(TRIM(a.nombre_comercial), ''), a.razon_social) AS asociado_nombre,
                       CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre,
                       a.estado_logistico
                $sqlFrom
                ORDER BY d.fecha_inicio DESC, d.id_descanso DESC
                LIMIT {$meta['per_page']} OFFSET {$meta['offset']}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $control = ($idAsoc !== null)
            ? asoc_descanso_payload_control($pdo, $idAsoc, $rol)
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
        if ($rol !== 'asociado') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo el asociado puede iniciar descanso.']);
            exit;
        }
        if (!asoc_descanso_tabla_existe($pdo)) {
            echo json_encode(['ok' => false, 'msg' => 'Módulo de descansos no disponible.']);
            exit;
        }

        $idAsoc = asoc_del_usuario($pdo, $idUsuario);
        if ($idAsoc === null) {
            echo json_encode(['ok' => false, 'msg' => 'No tienes perfil de asociado activo.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmtAsoc = $pdo->prepare(
                "SELECT estado_logistico FROM asociados WHERE id_asociado = ? AND estado = 'activo' FOR UPDATE"
            );
            $stmtAsoc->execute([$idAsoc]);
            $estadoActual = (string) ($stmtAsoc->fetchColumn() ?: '');
            if ($estadoActual !== 'stand-by') {
                throw new RuntimeException('Solo puede descansar si su estado logístico está en stand-by.');
            }
            if (asociado_descanso_activo($pdo, $idAsoc) !== null) {
                throw new RuntimeException('Ya tiene un descanso activo.');
            }

            $pdo->prepare("UPDATE asociados SET estado_logistico = 'descanso' WHERE id_asociado = ?")
                ->execute([$idAsoc]);
            $pdo->prepare(
                "INSERT INTO asociado_descansos (id_asociado, id_usuario, fecha_inicio, estado)
                 VALUES (?, ?, NOW(), 'activo')"
            )->execute([$idAsoc, $idUsuario]);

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
        if ($rol !== 'asociado') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Solo el asociado puede volver a stand-by.']);
            exit;
        }
        if (!asoc_descanso_tabla_existe($pdo)) {
            echo json_encode(['ok' => false, 'msg' => 'Módulo de descansos no disponible.']);
            exit;
        }

        $idAsoc = asoc_del_usuario($pdo, $idUsuario);
        if ($idAsoc === null) {
            echo json_encode(['ok' => false, 'msg' => 'No tienes perfil de asociado activo.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmtAsoc = $pdo->prepare(
                "SELECT estado_logistico FROM asociados WHERE id_asociado = ? AND estado = 'activo' FOR UPDATE"
            );
            $stmtAsoc->execute([$idAsoc]);
            $estadoActual = (string) ($stmtAsoc->fetchColumn() ?: '');
            if ($estadoActual !== 'descanso') {
                throw new RuntimeException('Solo puede volver a stand-by si está en descanso.');
            }

            $activo = asociado_descanso_activo($pdo, $idAsoc);
            if ($activo !== null) {
                $pdo->prepare(
                    "UPDATE asociado_descansos
                     SET fecha_fin = NOW(),
                         duracion_minutos = GREATEST(0, TIMESTAMPDIFF(MINUTE, fecha_inicio, NOW())),
                         estado = 'finalizado'
                     WHERE id_descanso = ?"
                )->execute([(int) $activo['id_descanso']]);
            }

            $pdo->prepare("UPDATE asociados SET estado_logistico = 'stand-by' WHERE id_asociado = ?")
                ->execute([$idAsoc]);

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

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}

/**
 * Si todos los pedido_asociados de un pedido pasaron al mismo estado,
 * actualiza la cabecera al estado correspondiente y registra en log.
 */
function propagar_cabecera_si_corresponde(PDO $pdo, int $idPedido, int $idUsuario, int $idAsocActor, string $accion): void
{
    $stmt = $pdo->prepare("SELECT estado FROM pedido_asociados
                            WHERE id_pedido = ? AND estado <> 'cancelado'");
    $stmt->execute([$idPedido]);
    $estados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($estados)) return;

    $todos = static fn (string $s): bool => count(array_filter($estados, fn ($e) => $e !== $s)) === 0;

    if ($accion === 'aceptar' && $todos('aceptado')) {
        pedido_delivery_cambiar_estado($pdo, $idPedido, 'aceptado_asociado', $idUsuario,
            'Todos los asociados aceptaron el pedido');
        return;
    }
    if ($accion === 'listo_recoger' && $todos('por_recoger')) {
        pedido_delivery_cambiar_estado($pdo, $idPedido, 'por_recoger', $idUsuario,
            'Todos los asociados tienen el pedido listo');
        return;
    }
    // Si parcialmente aceptaron, marcamos al menos aceptado_asociado
    if ($accion === 'aceptar') {
        $hayPend = in_array('pendiente', $estados, true);
        if (!$hayPend) {
            pedido_delivery_cambiar_estado($pdo, $idPedido, 'aceptado_asociado', $idUsuario,
                'Asociado #' . $idAsocActor . ' aceptó el pedido');
        }
    }
}

function propagar_cancelacion_si_corresponde(PDO $pdo, int $idPedido, int $idUsuario, int $idAsocActor): int
{
    $stmt = $pdo->prepare('SELECT estado FROM pedido_asociados WHERE id_pedido = ?');
    $stmt->execute([$idPedido]);
    $estados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($estados)) {
        return 0;
    }

    $activos = array_filter($estados, static fn ($e) => (string) $e !== 'cancelado');
    if (!empty($activos)) {
        return 0;
    }

    $stmtPed = $pdo->prepare('SELECT estado, id_usuario FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtPed->execute([$idPedido]);
    $pedRow = $stmtPed->fetch(PDO::FETCH_ASSOC) ?: [];
    $estPed = (string) ($pedRow['estado'] ?? '');
    if ($estPed === 'cancelado' || $estPed === 'entregado') {
        return 0;
    }

    $deliveryDev = credito_registrar_devolucion_cancelacion_pedido(
        $pdo,
        $idPedido,
        (int) ($pedRow['id_usuario'] ?? $idUsuario),
        $idAsocActor,
        true,
        CREDITO_DEVOLUCION_CANCEL_MOTIVO
    ) ? 1 : 0;

    pedido_delivery_cambiar_estado(
        $pdo,
        $idPedido,
        'cancelado',
        $idUsuario,
        'Cancelado: sin productos disponibles (asociado #' . $idAsocActor . ')'
    );

    return $deliveryDev;
}

function zeroConteos(): array
{
    return [
        'por_aceptar' => 0, 'en_preparacion' => 0, 'por_recoger' => 0,
        'recogido' => 0, 'entregado_hoy' => 0,
        'atrasados' => [
            'por_aceptar' => 0,
            'en_preparacion' => 0,
            'por_recoger' => 0,
            'total' => 0,
        ],
    ];
}

function contar_atrasados_pa_tab(PDO $pdo, string $tab, ?array $asocVisibles): int
{
    if (!in_array($tab, ['por_aceptar', 'en_preparacion', 'por_recoger'], true)) {
        return 0;
    }
    if ($asocVisibles !== null && empty($asocVisibles)) {
        return 0;
    }
    $conds = [
        'por_aceptar' => sql_filtro_por_aceptar(),
        'en_preparacion' => "pa.estado='aceptado'",
        'por_recoger' => "pa.estado='por_recoger'",
    ];
    [$extraSql, $params] = sql_filtro_asociados_scope($asocVisibles);
    $cond = $conds[$tab];
    $atrasado = pedido_asoc_sql_cond_atrasado('pa', 'p');
    $sql = "SELECT COUNT(*) FROM pedido_asociados pa
            JOIN pedido p ON p.id_pedido = pa.id_pedido
            WHERE $cond $extraSql AND ($atrasado)";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) ($stmt->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function calcular_atrasados_pa(PDO $pdo, ?array $asocVisibles): array
{
    $tabs = ['por_aceptar', 'en_preparacion', 'por_recoger'];
    $atrasados = [];
    $total = 0;
    foreach ($tabs as $tab) {
        $n = contar_atrasados_pa_tab($pdo, $tab, $asocVisibles);
        $atrasados[$tab] = $n;
        $total += $n;
    }
    $atrasados['total'] = $total;
    return $atrasados;
}

function calcular_conteos_pa(PDO $pdo, ?array $asocVisibles): array
{
    $base = "FROM pedido_asociados pa JOIN pedido p ON p.id_pedido = pa.id_pedido ";
    [$extraSql, $params] = sql_filtro_asociados_scope($asocVisibles);
    if ($asocVisibles !== null && empty($asocVisibles)) {
        return zeroConteos();
    }

    $conteos = zeroConteos();
    foreach (
        [
            'por_aceptar'    => sql_filtro_por_aceptar(),
            'en_preparacion' => "pa.estado='aceptado'",
            'por_recoger'    => "pa.estado='por_recoger'",
            'recogido'       => "pa.estado='recogido' AND (p.estado IS NULL OR p.estado <> 'entregado')",
            'entregado_hoy'  => "p.estado='entregado' AND DATE(p.fecha_actualizacion) = CURDATE()",
        ] as $k => $cond
    ) {
        $sql = "SELECT COUNT(*) " . $base . " WHERE $cond $extraSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $conteos[$k] = (int) $stmt->fetchColumn();
    }
    $conteos['atrasados'] = calcular_atrasados_pa($pdo, $asocVisibles);
    return $conteos;
}
