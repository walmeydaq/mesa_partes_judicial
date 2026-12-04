<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}


/**
 * Valida que un id exista y esté activo en la tabla dada. Devuelve true/false.
 */
function tarifas_km_existe_activo(PDO $pdo, string $table, string $col, int $id): bool {
    $tablesPermitidas = ['vehiculos' => 'id_vehiculo', 'envio_tipos' => 'id_envio_tipo'];
    if (!isset($tablesPermitidas[$table]) || $tablesPermitidas[$table] !== $col) {
        return false;
    }
    $sql = "SELECT 1 FROM `{$table}` WHERE `{$col}` = ? AND `estado` = 'activo' LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

$action = $_REQUEST['action'] ?? 'list';

try {
    if ($action === 'catalogos') {
        $vehiculos = $pdo->query("SELECT id_vehiculo, nombre, slug, descripcion, estado
                                  FROM vehiculos
                                  WHERE estado = 'activo'
                                  ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
        $envios = $pdo->query("SELECT id_envio_tipo, nombre, minutos_envio, descripcion_envio, estado
                               FROM envio_tipos
                               WHERE estado = 'activo'
                               ORDER BY minutos_envio ASC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'vehiculos' => $vehiculos, 'envios' => $envios]);
        exit;
    }

    if ($action === 'list') {
        $sortCol = $_GET['sort'] ?? 'vehiculo_nombre';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'vehiculo_nombre' => 'v.nombre',
            'envio_nombre'    => 'e.nombre',
            'km_desde'        => 't.km_desde',
            'km_hasta'        => 't.km_hasta',
            'precio_rango'    => 't.precio_rango',
            'recargo'         => 't.recargo',
            'estado'          => 't.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'vehiculo_nombre';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $where = [];
        $params = [];

        $idVehiculo = (int) ($_GET['id_vehiculo'] ?? 0);
        if ($idVehiculo > 0) {
            $where[] = 't.id_vehiculo = ?';
            $params[] = $idVehiculo;
        }
        $idEnvio = (int) ($_GET['id_envio_tipo'] ?? 0);
        if ($idEnvio > 0) {
            $where[] = 't.id_envio_tipo = ?';
            $params[] = $idEnvio;
        }
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 't.estado = ?';
            $params[] = $estadoFiltro;
        }
        $kmFiltro = trim((string) ($_GET['km'] ?? ''));
        if ($kmFiltro !== '' && is_numeric($kmFiltro)) {
            $kmVal = (float) $kmFiltro;
            $where[] = '? >= t.km_desde AND ? <= t.km_hasta';
            $params[] = $kmVal;
            $params[] = $kmVal;
        }
        $precioMin = trim((string) ($_GET['precio_min'] ?? ''));
        if ($precioMin !== '' && is_numeric($precioMin)) {
            $where[] = 't.precio_rango >= ?';
            $params[] = (float) $precioMin;
        }
        $precioMax = trim((string) ($_GET['precio_max'] ?? ''));
        if ($precioMax !== '' && is_numeric($precioMax)) {
            $where[] = 't.precio_rango <= ?';
            $params[] = (float) $precioMax;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $baseFrom = "FROM tarifas_kilometraje t
                  LEFT JOIN vehiculos    v ON v.id_vehiculo = t.id_vehiculo
                  LEFT JOIN envio_tipos  e ON e.id_envio_tipo = t.id_envio_tipo";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $baseFrom $whereSql");
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT t.id_tarifa_km, t.id_vehiculo, t.id_envio_tipo,
                       t.km_desde, t.km_hasta, t.precio_rango, t.recargo, t.estado, t.fecha_registro,
                       v.nombre AS vehiculo_nombre, v.slug AS vehiculo_slug,
                       e.nombre AS envio_nombre, e.estado AS envio_estado
                  $baseFrom
                  $whereSql
                 ORDER BY $orderColSql $sortDir, t.id_tarifa_km ASC
                 LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $tarifas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'tarifas' => $tarifas,
            'data' => $tarifas,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    if ($action === 'save') {
        $id          = (int)($_POST['id_tarifa_km'] ?? 0);
        $idVehiculo  = (int)($_POST['id_vehiculo'] ?? 0);
        $idEnvio     = (int)($_POST['id_envio_tipo'] ?? 0);
        $desde       = (float)($_POST['km_desde'] ?? 0);
        $hasta       = (float)($_POST['km_hasta'] ?? 0);
        $precio      = (float)($_POST['precio_rango'] ?? 0);
        $recargo     = (float)($_POST['recargo'] ?? 0);
        $estado      = in_array(($_POST['estado'] ?? 'activo'), ['activo', 'inactivo'], true)
                        ? $_POST['estado'] : 'activo';

        if (!tarifas_km_existe_activo($pdo, 'vehiculos', 'id_vehiculo', $idVehiculo)) {
            echo json_encode(['ok' => false, 'msg' => 'Vehículo no válido o inactivo']);
            exit;
        }
        if (!tarifas_km_existe_activo($pdo, 'envio_tipos', 'id_envio_tipo', $idEnvio)) {
            echo json_encode(['ok' => false, 'msg' => 'Tipo de envío no válido o inactivo']);
            exit;
        }
        if ($hasta < $desde) {
            echo json_encode(['ok' => false, 'msg' => 'El KM hasta no puede ser menor que KM desde']);
            exit;
        }
        if ($precio < 0) {
            echo json_encode(['ok' => false, 'msg' => 'El precio no puede ser negativo']);
            exit;
        }
        if ($recargo < 0) {
            echo json_encode(['ok' => false, 'msg' => 'El recargo no puede ser negativo']);
            exit;
        }

        $sqlSolape = "SELECT id_tarifa_km FROM tarifas_kilometraje
                       WHERE id_vehiculo = ?
                         AND id_envio_tipo = ?
                         AND (? <= km_hasta AND ? >= km_desde)
                         AND id_tarifa_km <> ?
                       LIMIT 1";
        $stmtSolape = $pdo->prepare($sqlSolape);
        $stmtSolape->execute([$idVehiculo, $idEnvio, $desde, $hasta, $id]);
        if ($stmtSolape->fetchColumn()) {
            echo json_encode([
                'ok' => false,
                'msg' => 'El rango KM se traslapa con otra tarifa existente para la misma combinación vehículo/tipo de envío',
            ]);
            exit;
        }

        if ($id > 0) {
            $sql = "UPDATE tarifas_kilometraje
                       SET id_vehiculo = ?, id_envio_tipo = ?,
                           km_desde = ?, km_hasta = ?, precio_rango = ?, recargo = ?, estado = ?
                     WHERE id_tarifa_km = ?";
            $pdo->prepare($sql)->execute([$idVehiculo, $idEnvio, $desde, $hasta, $precio, $recargo, $estado, $id]);
        } else {
            $sql = "INSERT INTO tarifas_kilometraje
                        (id_vehiculo, id_envio_tipo, km_desde, km_hasta, precio_rango, recargo, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$idVehiculo, $idEnvio, $desde, $hasta, $precio, $recargo, $estado]);
        }
        echo json_encode(['ok' => true, 'msg' => 'Configuración guardada correctamente']);
        exit;
    }

    if ($action === 'cambiar_estado') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }
        $id     = (int)($_POST['id_tarifa_km'] ?? 0);
        $estado = (string)($_POST['estado'] ?? '');

        if ($id <= 0 || !in_array($estado, ['activo', 'inactivo'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Parámetros inválidos']);
            exit;
        }

        $stmtExiste = $pdo->prepare("SELECT 1 FROM tarifas_kilometraje WHERE id_tarifa_km = ? LIMIT 1");
        $stmtExiste->execute([$id]);
        if (!$stmtExiste->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'La tarifa no existe']);
            exit;
        }

        $stmtUpd = $pdo->prepare("UPDATE tarifas_kilometraje SET estado = ? WHERE id_tarifa_km = ?");
        $stmtUpd->execute([$estado, $id]);

        echo json_encode(['ok' => true, 'msg' => "Estado actualizado a $estado", 'estado' => $estado]);
        exit;
    }

    if ($action === 'copiar') {
        $idVehOri = (int)($_POST['id_vehiculo_origen']    ?? 0);
        $idEnvOri = (int)($_POST['id_envio_tipo_origen']  ?? 0);
        $idVehDes = (int)($_POST['id_vehiculo_destino']   ?? 0);
        $idEnvDes = (int)($_POST['id_envio_tipo_destino'] ?? 0);
        $ajuste   = (float)($_POST['ajuste_monto'] ?? 0);
        $conflic  = in_array(($_POST['conflicto'] ?? 'skip'), ['skip', 'replace'], true)
                    ? $_POST['conflicto'] : 'skip';

        if (!tarifas_km_existe_activo($pdo, 'vehiculos', 'id_vehiculo', $idVehOri)
            || !tarifas_km_existe_activo($pdo, 'vehiculos', 'id_vehiculo', $idVehDes)) {
            echo json_encode(['ok' => false, 'msg' => 'Vehículo no válido o inactivo']);
            exit;
        }
        if (!tarifas_km_existe_activo($pdo, 'envio_tipos', 'id_envio_tipo', $idEnvOri)
            || !tarifas_km_existe_activo($pdo, 'envio_tipos', 'id_envio_tipo', $idEnvDes)) {
            echo json_encode(['ok' => false, 'msg' => 'Tipo de envío no válido o inactivo']);
            exit;
        }
        if ($idVehOri === $idVehDes && $idEnvOri === $idEnvDes) {
            echo json_encode(['ok' => false, 'msg' => 'El origen y destino deben ser diferentes']);
            exit;
        }

        $stmtOri = $pdo->prepare("SELECT km_desde, km_hasta, precio_rango, recargo, estado
                                    FROM tarifas_kilometraje
                                   WHERE id_vehiculo = ? AND id_envio_tipo = ? AND estado = 'activo'
                                   ORDER BY km_desde ASC");
        $stmtOri->execute([$idVehOri, $idEnvOri]);
        $rangosOri = $stmtOri->fetchAll(PDO::FETCH_ASSOC);
        if (!$rangosOri) {
            echo json_encode(['ok' => false, 'msg' => 'No hay rangos activos en el origen para copiar']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $reemplazadas = 0;
            if ($conflic === 'replace') {
                $stmtDel = $pdo->prepare("DELETE FROM tarifas_kilometraje
                                           WHERE id_vehiculo = ? AND id_envio_tipo = ?");
                $stmtDel->execute([$idVehDes, $idEnvDes]);
                $reemplazadas = $stmtDel->rowCount();
            }

            $stmtSol = $pdo->prepare("SELECT 1 FROM tarifas_kilometraje
                                       WHERE id_vehiculo = ? AND id_envio_tipo = ?
                                         AND (? <= km_hasta AND ? >= km_desde)
                                       LIMIT 1");
            $stmtIns = $pdo->prepare("INSERT INTO tarifas_kilometraje
                                            (id_vehiculo, id_envio_tipo, km_desde, km_hasta, precio_rango, recargo, estado)
                                      VALUES (?, ?, ?, ?, ?, ?, 'activo')");

            $copiadas = 0;
            $omitidas = 0;
            foreach ($rangosOri as $r) {
                $desde   = (float) $r['km_desde'];
                $hasta   = (float) $r['km_hasta'];
                $precio  = round(((float) $r['precio_rango']) + $ajuste, 2);
                if ($precio < 0) $precio = 0.00;
                $recargo = round(((float) $r['recargo']) + $ajuste, 2);
                if ($recargo < 0) $recargo = 0.00;

                $stmtSol->execute([$idVehDes, $idEnvDes, $desde, $hasta]);
                if ($stmtSol->fetchColumn()) {
                    $omitidas++;
                    continue;
                }
                $stmtIns->execute([$idVehDes, $idEnvDes, $desde, $hasta, $precio, $recargo]);
                $copiadas++;
            }

            $pdo->commit();
            echo json_encode([
                'ok' => true,
                'msg' => 'Copia completada',
                'copiadas' => $copiadas,
                'omitidas' => $omitidas,
                'reemplazadas' => $reemplazadas,
            ]);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            security_json_error($e);
        }
        exit;
    }

    if ($action === 'calcular_precio') {
        $km         = (float) trim((string)($_GET['km'] ?? '0'));
        $idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
        $idEnvio    = (int)($_GET['id_envio_tipo'] ?? 0);

        if (!tarifas_km_existe_activo($pdo, 'vehiculos', 'id_vehiculo', $idVehiculo)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Vehículo no válido',
                'total' => '0.00',
                'match' => false,
                'id_vehiculo' => $idVehiculo,
                'id_envio_tipo' => $idEnvio,
                'km' => $km,
            ]);
            exit;
        }
        if (!tarifas_km_existe_activo($pdo, 'envio_tipos', 'id_envio_tipo', $idEnvio)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Tipo de envío no válido',
                'total' => '0.00',
                'match' => false,
                'id_vehiculo' => $idVehiculo,
                'id_envio_tipo' => $idEnvio,
                'km' => $km,
            ]);
            exit;
        }

        $stmt = $pdo->prepare("SELECT precio_rango
                                 FROM tarifas_kilometraje
                                WHERE id_vehiculo = ?
                                  AND id_envio_tipo = ?
                                  AND ? >= km_desde AND ? <= km_hasta
                                  AND estado = 'activo'
                                LIMIT 1");
        $stmt->execute([$idVehiculo, $idEnvio, $km, $km]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $total = $row ? (float) $row['precio_rango'] : 0.00;
        echo json_encode([
            'ok' => true,
            'total' => number_format($total, 2, '.', ''),
            'match' => (bool) $row,
            'id_vehiculo' => $idVehiculo,
            'id_envio_tipo' => $idEnvio,
            'km' => $km,
        ]);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    security_json_error($e);
}
