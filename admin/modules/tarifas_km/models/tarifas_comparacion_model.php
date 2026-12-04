<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';


$action = $_REQUEST['action'] ?? 'tarifas_activas';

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

    if ($action === 'tarifas_activas') {
        $sortCol = $_GET['sort'] ?? 'vehiculo_nombre';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_tarifa_km'    => 't.id_tarifa_km',
            'vehiculo_nombre' => 'v.nombre',
            'envio_nombre'    => 'e.nombre',
            'km_desde'        => 't.km_desde',
            'km_hasta'        => 't.km_hasta',
            'precio_rango'    => 't.precio_rango',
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
        $all = isset($_GET['all']) && $_GET['all'] === '1';

        $where = ["t.estado = 'activo'"];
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
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(v.nombre LIKE ? OR e.nombre LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $baseFrom = "FROM tarifas_kilometraje t
                  LEFT JOIN vehiculos    v ON v.id_vehiculo   = t.id_vehiculo
                  LEFT JOIN envio_tipos  e ON e.id_envio_tipo = t.id_envio_tipo";

        if ($all) {
            $sql = "SELECT t.id_tarifa_km, t.id_vehiculo, t.id_envio_tipo,
                           t.km_desde, t.km_hasta, t.precio_rango,
                           v.nombre AS vehiculo_nombre,
                           e.nombre AS envio_nombre
                      $baseFrom
                      $whereSql
                     ORDER BY $orderColSql $sortDir, t.id_tarifa_km ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $tarifas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => true, 'tarifas' => $tarifas]);
            exit;
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $baseFrom $whereSql");
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT t.id_tarifa_km, t.id_vehiculo, t.id_envio_tipo,
                       t.km_desde, t.km_hasta, t.precio_rango,
                       v.nombre AS vehiculo_nombre,
                       e.nombre AS envio_nombre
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

    if ($action === 'actualizar_precio') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id     = (int)($_POST['id_tarifa_km'] ?? 0);
        $precio = (float)($_POST['precio_rango'] ?? -1);

        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID de tarifa inválido']);
            exit;
        }
        if ($precio < 0) {
            echo json_encode(['ok' => false, 'msg' => 'El precio no puede ser negativo']);
            exit;
        }

        $stmtExiste = $pdo->prepare("SELECT 1 FROM tarifas_kilometraje WHERE id_tarifa_km = ? LIMIT 1");
        $stmtExiste->execute([$id]);
        if (!$stmtExiste->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'La tarifa no existe']);
            exit;
        }

        $stmtUpd = $pdo->prepare("UPDATE tarifas_kilometraje SET precio_rango = ? WHERE id_tarifa_km = ?");
        $stmtUpd->execute([$precio, $id]);

        $stmtSel = $pdo->prepare("SELECT t.id_tarifa_km, t.id_vehiculo, t.id_envio_tipo,
                                         t.km_desde, t.km_hasta, t.precio_rango,
                                         v.nombre AS vehiculo_nombre,
                                         e.nombre AS envio_nombre
                                    FROM tarifas_kilometraje t
                                    LEFT JOIN vehiculos    v ON v.id_vehiculo   = t.id_vehiculo
                                    LEFT JOIN envio_tipos  e ON e.id_envio_tipo = t.id_envio_tipo
                                   WHERE t.id_tarifa_km = ?
                                   LIMIT 1");
        $stmtSel->execute([$id]);
        $tarifa = $stmtSel->fetch(PDO::FETCH_ASSOC);

        echo json_encode(['ok' => true, 'msg' => 'Precio actualizado', 'tarifa' => $tarifa]);
        exit;
    }

    if ($action === 'precio') {
        $km         = (float) trim((string)($_GET['km'] ?? '0'));
        $idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
        $idEnvio    = (int)($_GET['id_envio_tipo'] ?? 0);

        if ($idVehiculo <= 0 || $idEnvio <= 0 || $km < 0) {
            echo json_encode(['ok' => false, 'msg' => 'Parámetros inválidos', 'match' => false]);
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
        echo json_encode([
            'ok' => true,
            'match' => (bool) $row,
            'total' => $row ? number_format((float) $row['precio_rango'], 2, '.', '') : '0.00',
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
