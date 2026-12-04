<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
if (!$usuarioSesion || $rol !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso solo para administradores.']);
    exit;
}

require_once __DIR__ . '/../../../../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$idAdmin = (int) ($usuarioSesion['id'] ?? $usuarioSesion['id_usuario'] ?? 0);
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');

/** Ruta pública desde la raíz del sitio (img/... → /img/...). */
function pedidos_pagos_url_publica(?string $ruta): string
{
    if ($ruta === null || trim($ruta) === '') {
        return '';
    }
    $ruta = trim($ruta);
    if (preg_match('#^https?://#i', $ruta)) {
        return $ruta;
    }
    if (str_starts_with($ruta, '/')) {
        return $ruta;
    }
    return '/' . ltrim(str_replace('\\', '/', $ruta), '/');
}

function pedidos_pagos_normalizar_pedido(array $row): array
{
    if (!empty($row['voucher_url'])) {
        $row['voucher_url'] = pedidos_pagos_url_publica((string) $row['voucher_url']);
    }
    return $row;
}

function filtro_tab(string $tab): string
{
    $baseActivo = "p.estado NOT IN ('cancelado','entregado')";
    return match ($tab) {
        'revision_conf' => "p.pago_estado = 'en_revision' AND $baseActivo
                            AND p.tipo_entrega = 'delivery' AND p.requiere_confirmacion = 1",
        'revision_sin_conf' => "($baseActivo AND p.tipo_entrega = 'delivery' AND p.requiere_confirmacion = 0
                              AND (p.pago_estado = 'en_revision'
                                   OR (p.pago_estado = 'pagado' AND p.hora_recojo_programada IS NULL)))",
        'en_revision' => "p.pago_estado = 'en_revision' AND $baseActivo",
        'pendiente' => "p.pago_estado = 'pendiente' AND p.estado = 'pendiente_pago'",
        'pagados' => "p.pago_estado = 'pagado' AND $baseActivo
                      AND DATE(COALESCE(p.fecha_actualizacion, p.fecha_pedido)) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
        default => "p.pago_estado = 'en_revision' AND $baseActivo
                    AND p.tipo_entrega = 'delivery' AND p.requiere_confirmacion = 1",
    };
}

function sql_listado_base(): string
{
    return "SELECT p.id_pedido, p.codigo_seguimiento, p.estado, p.pago_estado, p.pago_metodo, p.pago_referencia,
                   p.voucher_url, p.total, p.costo_productos, p.costo_delivery, p.costo_recargo,
                   p.direccion_envio, p.distancia_km, p.tipo_entrega, p.fecha_pedido,
                   p.fecha_actualizacion, p.id_repartidor, p.requiere_confirmacion,
                   p.hora_recojo_programada,
                   (SELECT l.fecha
                      FROM pedido_estados_log l
                     WHERE l.id_pedido = p.id_pedido
                       AND BINARY l.estado_nuevo = BINARY p.estado
                     ORDER BY l.fecha DESC, l.id_log DESC
                     LIMIT 1) AS fecha_estado_actual,
                   e.nombre AS envio_tipo_nombre,
                   v.nombre AS vehiculo_nombre,
                   r.placa AS repartidor_placa,
                   CONCAT(IFNULL(ur.nombres,''),' ',IFNULL(ur.apellidos,'')) AS repartidor_nombre,
                   COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—') AS cliente,
                   COALESCE(NULLIF(TRIM(u.whatsapp), ''), c.celular) AS cliente_celular
              FROM pedido p
              LEFT JOIN envio_tipos e ON e.id_envio_tipo = p.id_envio_tipo
              LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
              LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
              LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo_asignado
              LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
              LEFT JOIN usuario ur ON ur.id_usuario = r.id_usuario";
}

function calcular_conteos_pagos(PDO $pdo): array
{
    $tabs = [
        'revision_conf' => filtro_tab('revision_conf'),
        'revision_sin_conf' => filtro_tab('revision_sin_conf'),
        'pendiente' => filtro_tab('pendiente'),
        'pagados' => filtro_tab('pagados'),
    ];
    $conteos = [];
    foreach ($tabs as $k => $cond) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM pedido p WHERE $cond");
        $conteos[$k] = (int) ($stmt->fetchColumn() ?: 0);
    }
    $conteos['pagados_atrasados'] = contar_tab_estado_atrasados($pdo, 'pagados');
    $conteos['pendiente_atrasados'] = contar_tab_estado_atrasados($pdo, 'pendiente');
    return $conteos;
}

/** Pedidos en una bandeja que superan el umbral de minutos del estado actual. */
function contar_tab_estado_atrasados(PDO $pdo, string $tab): int
{
    $cond = filtro_tab($tab);
    $umbralSeg = pedido_alerta_segundos_sql_case();
    $sql = "SELECT COUNT(*) FROM pedido p
             WHERE $cond
               AND TIMESTAMPDIFF(SECOND,
                     COALESCE(
                       (SELECT l.fecha
                          FROM pedido_estados_log l
                         WHERE l.id_pedido = p.id_pedido
                           AND BINARY l.estado_nuevo = BINARY p.estado
                         ORDER BY l.fecha DESC, l.id_log DESC
                         LIMIT 1),
                       p.fecha_actualizacion,
                       p.fecha_pedido
                     ),
                     NOW()) > ($umbralSeg)";
    try {
        return (int) ($pdo->query($sql)->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/** @deprecated Use contar_tab_estado_atrasados($pdo, 'pagados') */
function contar_pagados_estado_atrasados(PDO $pdo): int
{
    return contar_tab_estado_atrasados($pdo, 'pagados');
}

function pedidos_pagos_parse_ids(mixed $raw): array
{
    $ids = [];
    if (is_array($raw)) {
        $ids = array_map('intval', $raw);
    } else {
        foreach (explode(',', (string) $raw) as $p) {
            $n = (int) trim($p);
            if ($n > 0) {
                $ids[] = $n;
            }
        }
    }
    return array_values(array_unique(array_filter($ids, static fn ($x) => $x > 0)));
}

function pedidos_pagos_tiene_lote(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name = 'pedido'
                AND column_name = 'id_envio_lote'"
        );
        $col = (int) ($stmt->fetchColumn() ?: 0) > 0;
        if (!$col) {
            $cache = false;
            return false;
        }
        $stmtT = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = DATABASE()
                AND table_name = 'pedido_envio_lote'"
        );
        $cache = (int) ($stmtT->fetchColumn() ?: 0) > 0;
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function pedidos_pagos_validar_pedido_despacho(array $ped, bool $requierePagado = true): void
{
    if ((string) ($ped['tipo_entrega'] ?? '') !== 'delivery') {
        throw new RuntimeException('Solo aplica a pedidos delivery.');
    }
    if ((int) ($ped['requiere_confirmacion'] ?? 0) !== 0) {
        throw new RuntimeException('Este pedido no es de programación de despacho.');
    }
    if ($requierePagado && (string) ($ped['pago_estado'] ?? '') !== 'pagado') {
        throw new RuntimeException('Aprueba el pago antes de programar el despacho.');
    }
    if (in_array((string) ($ped['estado'] ?? ''), ['cancelado', 'entregado'], true)) {
        throw new RuntimeException('El pedido no puede modificarse en su estado actual.');
    }
}

function pedidos_pagos_programar_hora(
    PDO $pdo,
    int $idPedido,
    int $idAdmin,
    string $dt,
    ?string $obsExtra = null,
    ?int $idLote = null
): void {
    if ($idLote !== null && pedidos_pagos_tiene_lote($pdo)) {
        $pdo->prepare('UPDATE pedido SET hora_recojo_programada = ?, id_envio_lote = ? WHERE id_pedido = ?')
            ->execute([$dt, $idLote, $idPedido]);
    } else {
        $pdo->prepare('UPDATE pedido SET hora_recojo_programada = ? WHERE id_pedido = ?')
            ->execute([$dt, $idPedido]);
    }
    pedido_delivery_registrar_log(
        $pdo,
        $idPedido,
        'despacho_programado',
        $idAdmin,
        'Despacho programado para ' . $dt . ($obsExtra ? ' — ' . $obsExtra : '')
    );
}

/**
 * Asigna repartidor y/o fecha-hora de despacho (requiere_confirmacion = 0).
 *
 * @return array{ok:bool,msg:string}
 */
function pedidos_pagos_aplicar_despacho(
    PDO $pdo,
    int $idPedido,
    int $idAdmin,
    ?int $idRepartidor,
    ?string $horaRaw,
    ?string $observacion = null,
    ?int $idLote = null
): array {
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido.'];
    }
    $horaRaw = $horaRaw !== null ? trim($horaRaw) : '';
    if (($idRepartidor === null || $idRepartidor <= 0) && $horaRaw === '') {
        return ['ok' => false, 'msg' => 'Indica repartidor y/o fecha y hora de despacho.'];
    }

    $stmt = $pdo->prepare(
        "SELECT id_pedido, tipo_entrega, requiere_confirmacion, pago_estado, estado, id_repartidor
           FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([$idPedido]);
    $ped = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ped) {
        return ['ok' => false, 'msg' => 'Pedido no encontrado.'];
    }

    try {
        pedidos_pagos_validar_pedido_despacho($ped, true);
    } catch (RuntimeException $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    if ($idRepartidor !== null && $idRepartidor > 0) {
        $resAsig = pedido_delivery_asignar_repartidor(
            $pdo,
            $idPedido,
            $idRepartidor,
            $idAdmin,
            $observacion ?? 'Repartidor asignado desde revisión de pagos'
        );
        if (!$resAsig['ok']) {
            return $resAsig;
        }
    }

    if ($horaRaw !== '') {
        $dt = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $horaRaw)));
        if ($dt === false || $dt === '1970-01-01 00:00:00') {
            return ['ok' => false, 'msg' => 'Fecha u hora de despacho no válida.'];
        }
        $stmtRep = $pdo->prepare('SELECT id_repartidor FROM pedido WHERE id_pedido = ? LIMIT 1');
        $stmtRep->execute([$idPedido]);
        if (empty($stmtRep->fetchColumn())) {
            return ['ok' => false, 'msg' => 'Asigna un repartidor antes de programar la fecha y hora.'];
        }
        pedidos_pagos_programar_hora($pdo, $idPedido, $idAdmin, $dt, $observacion, $idLote);
    }

    $msg = 'Despacho actualizado.';
    if ($idRepartidor !== null && $idRepartidor > 0 && $horaRaw !== '') {
        $msg = 'Repartidor asignado y despacho programado.';
    } elseif ($idRepartidor !== null && $idRepartidor > 0) {
        $msg = 'Repartidor asignado. El repartidor puede completar la fecha y hora si falta.';
    } elseif ($horaRaw !== '') {
        $msg = 'Fecha y hora de despacho programadas.';
    }

    return ['ok' => true, 'msg' => $msg];
}

try {
    if ($action === 'list') {
        $tab = (string) ($_GET['tab'] ?? 'revision_conf');
        $cond = filtro_tab($tab);
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $q = trim((string) ($_GET['q'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_pedido');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_pedido' => 'p.id_pedido',
            'fecha_pedido' => 'p.fecha_pedido',
            'cliente' => "COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—')",
            'total' => 'p.total',
            'pago_estado' => 'p.pago_estado',
            'estado' => 'p.estado',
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
            $searchExtra = " AND (p.id_pedido = :qid OR p.codigo_seguimiento LIKE :q
                OR COALESCE(u.nombres, c.nombres_razon, '') LIKE :q
                OR COALESCE(u.apellidos, '') LIKE :q) ";
            $searchParams[':q'] = '%' . $q . '%';
            $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
        }

        $countFrom = "FROM pedido p
              LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
              LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
              WHERE $cond $searchExtra";
        $stmtCount = $pdo->prepare("SELECT COUNT(*) $countFrom");
        foreach ($searchParams as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalRecords = (int) ($stmtCount->fetchColumn() ?: 0);

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $orderCol = $allowedSorts[$sortCol];
        $sql = sql_listado_base() . " WHERE $cond $searchExtra ORDER BY $orderCol $sortDir LIMIT $limit OFFSET $offset";
        if ($searchParams) {
            $stmt = $pdo->prepare($sql);
            foreach ($searchParams as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        }
        $rows = array_map('pedidos_pagos_normalizar_pedido', $rows);
        echo json_encode([
            'ok' => true,
            'pedidos' => $rows,
            'conteos' => calcular_conteos_pagos($pdo),
            'alertas_estado' => pedido_alertas_minutos(),
            'alerta_estado_default' => pedido_alerta_minutos_default(),
            'tab' => $tab,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'detail') {
        $idPedido = (int) ($_GET['id_pedido'] ?? 0);
        if ($idPedido <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }
        $stmt = $pdo->prepare(sql_listado_base() . ' WHERE p.id_pedido = ? LIMIT 1');
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        $ped = pedidos_pagos_normalizar_pedido($ped);

        $stmtD = $pdo->prepare(
            "SELECT pd.id_producto, pd.cantidad, pd.precio_unitario, pd.opciones_json,
                    pr.nombre AS producto_nombre,
                    COALESCE(a.nombre_comercial, a.razon_social) AS asociado_nombre
               FROM pedido_detalle pd
               JOIN producto pr ON pr.id_producto = pd.id_producto
               LEFT JOIN asociados a ON a.id_asociado = pd.id_asociado
              WHERE pd.id_pedido = ?
              ORDER BY pd.id_pedido_det ASC"
        );
        $stmtD->execute([$idPedido]);
        $detalles = $stmtD->fetchAll(PDO::FETCH_ASSOC);

        $stmtA = $pdo->prepare(
            "SELECT pa.id_pedido_asociado, pa.id_asociado, pa.subtotal, pa.estado,
                    COALESCE(a.nombre_comercial, a.razon_social) AS asociado_nombre
               FROM pedido_asociados pa
               LEFT JOIN asociados a ON a.id_asociado = pa.id_asociado
              WHERE pa.id_pedido = ?"
        );
        $stmtA->execute([$idPedido]);
        $asociados = $stmtA->fetchAll(PDO::FETCH_ASSOC);

        $stmtL = $pdo->prepare(
            "SELECT estado_anterior, estado_nuevo, fecha, observacion
               FROM pedido_estados_log
              WHERE id_pedido = ?
              ORDER BY fecha DESC, id_log DESC
              LIMIT 15"
        );
        $stmtL->execute([$idPedido]);
        $log = $stmtL->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'pedido' => $ped,
            'detalles' => $detalles,
            'asociados' => $asociados,
            'log' => $log,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'repartidores_opciones') {
        $idPedido = (int) ($_GET['id_pedido'] ?? 0);
        $idRepPedido = 0;
        if ($idPedido > 0) {
            $stmt = $pdo->prepare('SELECT id_repartidor FROM pedido WHERE id_pedido = ? LIMIT 1');
            $stmt->execute([$idPedido]);
            $idRepPedido = (int) ($stmt->fetchColumn() ?: 0);
        }
        $sql = "SELECT r.id_repartidor, r.placa, r.estado_logistico,
                       CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS nombre,
                       v.nombre AS vehiculo_nombre
                  FROM repartidores r
                  LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
                  LEFT JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
                 WHERE r.estado = 'activo'
                   AND (r.estado_logistico IN ('stand-by', 'en-ruta') OR r.id_repartidor = ?)
                 ORDER BY r.estado_logistico ASC, nombre ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idRepPedido]);
        echo json_encode(['ok' => true, 'repartidores' => $stmt->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'aprobar_pago') {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        $obs = trim((string) ($_POST['observacion'] ?? ''));
        $idRepRaw = (int) ($_POST['id_repartidor'] ?? 0);
        $idRepartidor = $idRepRaw > 0 ? $idRepRaw : null;
        $res = pedido_pago_aprobar($pdo, $idPedido, $idAdmin, $obs !== '' ? $obs : null, $idRepartidor);
        if (!$res['ok']) {
            http_response_code(400);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'anular') {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        $res = pedido_anular_falta_pago($pdo, $idPedido, $idAdmin, $motivo);
        if (!$res['ok']) {
            http_response_code(400);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'asignar_repartidor') {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        $idRep = (int) ($_POST['id_repartidor'] ?? 0);
        $stmtConf = $pdo->prepare(
            'SELECT requiere_confirmacion, tipo_entrega, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1'
        );
        $stmtConf->execute([$idPedido]);
        $rowConf = $stmtConf->fetch(PDO::FETCH_ASSOC);
        if (!$rowConf || (string) ($rowConf['tipo_entrega'] ?? '') !== 'delivery') {
            echo json_encode(['ok' => false, 'msg' => 'Solo aplica a pedidos delivery.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $res = pedido_delivery_asignar_repartidor($pdo, $idPedido, $idRep, $idAdmin);
        if (!$res['ok']) {
            http_response_code(400);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'programar_recojo') {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        $hora = trim((string) ($_POST['hora'] ?? ''));
        if ($idPedido <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }
        if ($hora === '') {
            throw new InvalidArgumentException('Indica la fecha y hora de despacho.');
        }

        $pdo->beginTransaction();
        try {
            $res = pedidos_pagos_aplicar_despacho($pdo, $idPedido, $idAdmin, null, $hora);
            if (!$res['ok']) {
                throw new RuntimeException($res['msg']);
            }
            $pdo->commit();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    if ($action === 'asignar_despacho') {
        $idPedido = (int) ($_POST['id_pedido'] ?? 0);
        $idRep = (int) ($_POST['id_repartidor'] ?? 0);
        $hora = trim((string) ($_POST['hora'] ?? ''));
        $obs = trim((string) ($_POST['observacion'] ?? ''));

        $pdo->beginTransaction();
        try {
            $res = pedidos_pagos_aplicar_despacho(
                $pdo,
                $idPedido,
                $idAdmin,
                $idRep > 0 ? $idRep : null,
                $hora !== '' ? $hora : null,
                $obs !== '' ? $obs : null
            );
            if (!$res['ok']) {
                throw new RuntimeException($res['msg']);
            }
            $pdo->commit();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    if ($action === 'programar_despacho_grupo') {
        $ids = pedidos_pagos_parse_ids($_POST['ids_pedidos'] ?? '');
        if (empty($ids)) {
            throw new InvalidArgumentException('Selecciona al menos un pedido.');
        }

        $idRep = (int) ($_POST['id_repartidor'] ?? 0);
        if ($idRep <= 0) {
            $idRep = (int) (pedido_delivery_resolver_repartidor_predeterminado($pdo) ?? 0);
        }
        if ($idRep <= 0) {
            throw new RuntimeException('Selecciona un repartidor para el despacho.');
        }

        $hora = trim((string) ($_POST['hora'] ?? ''));
        $dt = null;
        if ($hora !== '') {
            $dt = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $hora)));
            if ($dt === false || $dt === '1970-01-01 00:00:00') {
                throw new InvalidArgumentException('Fecha u hora de despacho no válida.');
            }
        }

        $obs = trim((string) ($_POST['observacion'] ?? ''));
        if (strlen($obs) > 500) {
            throw new InvalidArgumentException('La observación no puede superar 500 caracteres.');
        }

        $usaLote = pedidos_pagos_tiene_lote($pdo) && $dt !== null;
        $idLote = null;

        $pdo->beginTransaction();
        try {
            if ($usaLote) {
                $pdo->prepare(
                    "INSERT INTO pedido_envio_lote (id_repartidor, hora_salida_programada, observacion, id_usuario, estado)
                     VALUES (?, ?, ?, ?, 'programado')"
                )->execute([$idRep, $dt, $obs !== '' ? $obs : null, $idAdmin > 0 ? $idAdmin : null]);
                $idLote = (int) $pdo->lastInsertId();
            }

            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT id_pedido, tipo_entrega, requiere_confirmacion, pago_estado, estado, id_repartidor
                   FROM pedido
                  WHERE id_pedido IN ($ph)
                  FOR UPDATE"
            );
            $stmt->execute($ids);
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($pedidos) !== count($ids)) {
                throw new RuntimeException('Algunos pedidos no existen.');
            }

            foreach ($pedidos as $ped) {
                $idP = (int) $ped['id_pedido'];
                if ((string) $ped['tipo_entrega'] !== 'delivery') {
                    throw new RuntimeException('Pedido #' . $idP . ' no es delivery.');
                }
                if ((int) ($ped['requiere_confirmacion'] ?? 0) !== 0) {
                    throw new RuntimeException('Pedido #' . $idP . ' no es de programación de despacho.');
                }
                if ((string) $ped['pago_estado'] !== 'pagado') {
                    throw new RuntimeException('Pedido #' . $idP . ' debe tener el pago aprobado.');
                }
                if (in_array((string) $ped['estado'], ['cancelado', 'entregado'], true)) {
                    throw new RuntimeException('Pedido #' . $idP . ' no puede programarse.');
                }
            }

            $obsAsig = $dt !== null
                ? ($idLote
                    ? 'Despacho programado en grupo (lote #' . $idLote . ')'
                    : 'Despacho programado en grupo')
                : 'Repartidor asignado en grupo (fecha/hora pendiente)';

            foreach ($ids as $idPedido) {
                $res = pedidos_pagos_aplicar_despacho(
                    $pdo,
                    $idPedido,
                    $idAdmin,
                    $idRep,
                    $dt,
                    $obs !== '' ? $obs : $obsAsig,
                    $idLote
                );
                if (!$res['ok']) {
                    throw new RuntimeException($res['msg']);
                }
            }

            $pdo->commit();
            $msg = $dt !== null
                ? 'Despacho programado para ' . count($ids) . ' pedido(s).'
                : 'Repartidor asignado a ' . count($ids) . ' pedido(s). El repartidor puede completar la fecha y hora.';
            if ($idLote) {
                $msg .= ' Lote #' . $idLote . '.';
            }
            echo json_encode([
                'ok' => true,
                'msg' => $msg,
                'id_lote' => $idLote,
                'procesados' => count($ids),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
