<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {
        require_once __DIR__ . '/../../../includes/pagination_helper.php';
        require_once __DIR__ . '/../../../includes/menus_admin_helper.php';

    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        throw new Exception('Acceso denegado.');
    }

    $action = $_REQUEST['action'] ?? '';
    $usaOrdenGiro = menus_admin_giros_tiene_orden($pdo);

    /**
     * @return array{fromSql: string, whereSql: string, params: array<string, mixed>, idGiro: int, ordenExpr: string}
     */
    $buildMenusAdminFilter = static function (PDO $pdo, int $idGiro, string $estado) use ($usaOrdenGiro): array {
        $join = '';
        $where = [];
        $params = [];

        if ($idGiro > 0) {
            $join = ' INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro';
            $params[':id_giro'] = $idGiro;
        }
        if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
            $where[] = 'm.estado = :estado';
            $params[':estado'] = $estado;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $ordenExpr = ($idGiro > 0 && $usaOrdenGiro)
            ? 'COALESCE(NULLIF(mag.orden, 0), m.orden)'
            : 'm.orden';

        return [
            'fromSql' => 'menus_admin m' . $join,
            'whereSql' => $whereSql,
            'params' => $params,
            'idGiro' => $idGiro,
            'ordenExpr' => $ordenExpr,
        ];
    };

    // LISTAR
    if ($action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? null;
        if ($requestedPer === null || $requestedPer === '') {
            $requestedPer = $_GET['limit'] ?? null;
        }
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $idGiro = (int) ($_GET['id_giro'] ?? 0);
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $filter = $buildMenusAdminFilter($pdo, $idGiro, $estado);
        $fromSql = $filter['fromSql'];
        $whereSql = $filter['whereSql'];
        $params = $filter['params'];
        $ordenExpr = $filter['ordenExpr'];

        $stmtCount = $pdo->prepare("SELECT COUNT(DISTINCT m.id_menu) FROM {$fromSql}{$whereSql}");
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sortCol = (string) ($_GET['sort'] ?? 'orden');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'orden' => $ordenExpr,
            'nombre' => 'm.nombre',
            'current_page' => 'm.current_page',
            'estado' => 'm.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $sql = "SELECT DISTINCT m.*, {$ordenExpr} AS orden
                FROM {$fromSql}{$whereSql}
                ORDER BY {$orderColSql} {$sortDir}, m.id_menu ASC
                LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    // GUARDAR (Crear o Editar)
    if ($action === 'save') {
        $id = !empty($_POST['id_menu']) ? (int)$_POST['id_menu'] : null;
        $nombre = trim($_POST['nombre'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $current_page = trim($_POST['current_page'] ?? '');
        $icono = trim($_POST['icono'] ?? 'fas fa-link');
        $orden = (int)($_POST['orden'] ?? 0);
        $estado = $_POST['estado'] ?? 'activo';

        if (!$nombre || !$url || !$current_page) throw new Exception('Faltan campos obligatorios.');

        if ($id) {
            $stmt = $pdo->prepare("UPDATE menus_admin SET nombre=?, url=?, current_page=?, icono=?, orden=?, estado=? WHERE id_menu=?");
            $stmt->execute([$nombre, $url, $current_page, $icono, $orden, $estado, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO menus_admin (nombre, url, current_page, icono, orden, estado) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $url, $current_page, $icono, $orden, $estado]);
        }
        echo json_encode(['ok' => true, 'msg' => 'Menú administrativo guardado.']);
        exit;
    }

    // SUBIR / BAJAR ORDEN (dentro del contexto de filtros activos)
    if ($action === 'move_orden') {
        $idMenu = (int) ($_POST['id_menu'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $idGiro = (int) ($_POST['id_giro'] ?? 0);
        $estado = trim((string) ($_POST['estado'] ?? ''));

        if ($idMenu <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new Exception('Solicitud de orden inválida.');
        }

        $filter = $buildMenusAdminFilter($pdo, $idGiro, $estado);
        $ordenExpr = $filter['ordenExpr'];
        $usaOrdenPorGiro = $idGiro > 0 && $usaOrdenGiro;

        $sqlList = "SELECT DISTINCT m.id_menu, {$ordenExpr} AS orden
                    FROM {$filter['fromSql']}{$filter['whereSql']}
                    ORDER BY {$ordenExpr} ASC, m.id_menu ASC";
        $stmtList = $pdo->prepare($sqlList);
        $stmtList->execute($filter['params']);
        $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_menu'] === $idMenu) {
                $index = $i;
                break;
            }
        }

        if ($index === null) {
            throw new Exception('Menú no encontrado en el listado actual.');
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.']);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];

        $pdo->beginTransaction();
        if ($usaOrdenPorGiro) {
            $stmtSwap = $pdo->prepare('UPDATE menus_admin_giros SET orden = ? WHERE id_menu = ? AND id_giro = ?');
            $stmtSwap->execute([(int) $neighbor['orden'], (int) $current['id_menu'], $idGiro]);
            $stmtSwap->execute([(int) $current['orden'], (int) $neighbor['id_menu'], $idGiro]);
        } else {
            $stmtSwap = $pdo->prepare('UPDATE menus_admin SET orden = ? WHERE id_menu = ?');
            $stmtSwap->execute([(int) $neighbor['orden'], (int) $current['id_menu']]);
            $stmtSwap->execute([(int) $current['orden'], (int) $neighbor['id_menu']]);
        }
        $pdo->commit();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.']);
        exit;
    }

    // REINDEXAR ORDEN 1..N POR GIRO
    if ($action === 'reindex_orden') {
        $idGiro = (int) ($_POST['id_giro'] ?? 0);
        $estado = trim((string) ($_POST['estado'] ?? ''));

        if (!$usaOrdenGiro) {
            throw new Exception('La columna orden por giro no está disponible. Ejecute la migración apply_menus_admin_giros_orden.php.');
        }

        $n = menus_admin_reindex_orden_giro($pdo, $idGiro, $estado);
        $msg = $idGiro > 0
            ? "Orden reindexado (1…{$n}) para el giro seleccionado."
            : "Orden reindexado en todos los giros ({$n} asignaciones).";
        echo json_encode(['ok' => true, 'msg' => $msg, 'total' => $n]);
        exit;
    }

    // CAMBIAR PÁGINA DE INICIO (es_inicio)
    if ($action === 'set_start') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $pdo->query("UPDATE menus_admin SET es_inicio = 0");
        $stmt = $pdo->prepare("UPDATE menus_admin SET es_inicio = 1 WHERE id_menu = ?");
        $stmt->execute([$id]);
        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Página de inicio actualizada.']);
        exit;
    }

    // ELIMINAR
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM menus_admin WHERE id_menu = ?");
        $stmt->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Menú eliminado.']);
        exit;
    }

    // OBTENER GIROS Y SELECCIÓN ACTUAL
    if ($action === 'get_giros') {
        $id_menu = (int)$_GET['id_menu'];
        $giros = $pdo->query("SELECT * FROM giros")->fetchAll(PDO::FETCH_ASSOC);
        $asignados = $pdo->prepare("SELECT id_giro FROM menus_admin_giros WHERE id_menu = ?");
        $asignados->execute([$id_menu]);
        $seleccionados = $asignados->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode(['ok' => true, 'giros' => $giros, 'seleccionados' => $seleccionados]);
        exit;
    }

    // GUARDAR ASIGNACIÓN
    if ($action === 'save_giros') {
        $id_menu = (int)$_POST['id_menu'];
        $giros = $_POST['giros'] ?? []; // Array de IDs

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM menus_admin_giros WHERE id_menu = ?')->execute([$id_menu]);

        if ($usaOrdenGiro) {
            $stmtMax = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM menus_admin_giros WHERE id_giro = ?');
            $stmt = $pdo->prepare('INSERT INTO menus_admin_giros (id_menu, id_giro, orden) VALUES (?, ?, ?)');
            foreach ($giros as $id_giro) {
                $idGiroInt = (int) $id_giro;
                if ($idGiroInt <= 0) {
                    continue;
                }
                $stmtMax->execute([$idGiroInt]);
                $nextOrden = (int) $stmtMax->fetchColumn() + 1;
                $stmt->execute([$id_menu, $idGiroInt, $nextOrden]);
            }
        } else {
            $stmt = $pdo->prepare('INSERT INTO menus_admin_giros (id_menu, id_giro) VALUES (?, ?)');
            foreach ($giros as $id_giro) {
                $stmt->execute([$id_menu, $id_giro]);
            }
        }
        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Giros actualizados correctamente.']);
        exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}