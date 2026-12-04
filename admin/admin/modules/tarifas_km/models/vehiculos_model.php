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

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
    if ($action === 'list') {
        $sortCol = $_GET['sort'] ?? 'orden';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_vehiculo'         => 'id_vehiculo',
            'nombre'              => 'nombre',
            'orden'               => 'orden',
            'predeterminado_prog' => 'predeterminado_prog',
            'estado'              => 'estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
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
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(nombre LIKE ? OR slug LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estadoFiltro;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM vehiculos' . $whereSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT id_vehiculo, nombre, slug, descripcion, orden,
                       predeterminado_prog, estado
                  FROM vehiculos
                  $whereSql
                 ORDER BY $orderColSql $sortDir, id_vehiculo ASC
                 LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'vehiculos' => $rows,
            'data' => $rows,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    if ($action === 'set_predeterminado_prog') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id = (int) ($_POST['id_vehiculo'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }

        $stmt = $pdo->prepare(
            "SELECT id_vehiculo, nombre, estado
               FROM vehiculos
              WHERE id_vehiculo = ?
              LIMIT 1"
        );
        $stmt->execute([$id]);
        $veh = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$veh) {
            echo json_encode(['ok' => false, 'msg' => 'Vehículo no encontrado']);
            exit;
        }
        if (($veh['estado'] ?? '') !== 'activo') {
            echo json_encode(['ok' => false, 'msg' => 'Solo un vehículo activo puede ser predeterminado programado']);
            exit;
        }

        $pdo->beginTransaction();
        $pdo->exec('UPDATE vehiculos SET predeterminado_prog = 0');
        $pdo->prepare('UPDATE vehiculos SET predeterminado_prog = 1 WHERE id_vehiculo = ?')
            ->execute([$id]);
        $pdo->commit();

        echo json_encode([
            'ok' => true,
            'msg' => sprintf('"%s" es ahora el vehículo predeterminado para envíos programados', $veh['nombre']),
        ]);
        exit;
    }

    if ($action === 'move_orden') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id = (int) ($_POST['id_vehiculo'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));

        if ($id <= 0 || !in_array($direction, ['up', 'down'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida']);
            exit;
        }

        $where = [];
        $params = [];
        $q = trim((string) ($_POST['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(nombre LIKE ? OR slug LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $estadoFiltro = trim((string) ($_POST['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estadoFiltro;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtList = $pdo->prepare(
            'SELECT id_vehiculo, orden FROM vehiculos' . $whereSql . ' ORDER BY orden ASC, id_vehiculo ASC'
        );
        $stmtList->execute($params);
        $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_vehiculo'] === $id) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            echo json_encode(['ok' => false, 'msg' => 'Vehículo no encontrado en el listado']);
            exit;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección']);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];

        $pdo->beginTransaction();
        $stmtSwap = $pdo->prepare('UPDATE vehiculos SET orden = ? WHERE id_vehiculo = ?');
        $stmtSwap->execute([(int) $neighbor['orden'], (int) $current['id_vehiculo']]);
        $stmtSwap->execute([(int) $current['orden'], (int) $neighbor['id_vehiculo']]);
        $pdo->commit();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado']);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    security_json_error($e);
}
