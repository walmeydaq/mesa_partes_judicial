<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
    error_reporting(0);

    try {
        // Ruta hacia db.php
                require_once __DIR__ . '/../../../includes/pagination_helper.php';
        require_once __DIR__ . '/../../../../includes/cache_helper.php';

        if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
            throw new Exception('Acceso denegado.');
        }

        $action = $_REQUEST['action'] ?? '';

        $invalidarMenusPortal = static function (): void {
            cache_delete('menus_portal_activos:v1');
        };

        // LISTAR
        if ($action === 'list') {
            $sortCol = $_GET['sort'] ?? 'orden';
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));

            $allowedSorts = [
                'orden' => 'orden',
                'nombre' => 'nombre',
                'url' => 'url',
                'seccion' => 'seccion',
                'estado' => 'estado',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'orden';
            }
            $orderColSql = $allowedSorts[$sortCol];
            if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
                $sortDir = 'ASC';
            }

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

            $where = [];
            $params = [];
            $estado = trim((string) ($_GET['estado'] ?? ''));
            if ($estado === 'activo' || $estado === 'inactivo') {
                $where[] = 'estado = :estado';
                $params[':estado'] = $estado;
            }
            $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

            $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM menus_portal' . $whereSql);
            $stmtCount->execute($params);
            $totalItems = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $sql = 'SELECT * FROM menus_portal' . $whereSql
                . ' ORDER BY ' . $orderColSql . ' ' . $sortDir
                . ', id_menu ASC LIMIT '
                . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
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

        // MOVER ORDEN (reindexa 1..N y permuta posiciones; evita fallos con orden duplicado)
        if ($action === 'move_orden') {
            $idMenu = (int) ($_POST['id_menu'] ?? 0);
            $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));

            if ($idMenu <= 0 || !in_array($direction, ['up', 'down'], true)) {
                throw new Exception('Solicitud de orden inválida.');
            }

            $stmtList = $pdo->query('SELECT id_menu FROM menus_portal ORDER BY orden ASC, id_menu ASC');
            $ids = array_map(static fn(array $row): int => (int) $row['id_menu'], $stmtList->fetchAll(PDO::FETCH_ASSOC));

            $index = array_search($idMenu, $ids, true);
            if ($index === false) {
                throw new Exception('Menú no encontrado.');
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex < 0 || $swapIndex >= count($ids)) {
                echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.']);
                exit;
            }

            $tmp = $ids[$index];
            $ids[$index] = $ids[$swapIndex];
            $ids[$swapIndex] = $tmp;

            $pdo->beginTransaction();
            $stmtSwap = $pdo->prepare('UPDATE menus_portal SET orden = ? WHERE id_menu = ?');
            foreach ($ids as $i => $menuId) {
                $stmtSwap->execute([$i + 1, $menuId]);
            }
            $pdo->commit();
            $invalidarMenusPortal();

            echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.']);
            exit;
        }

        // GUARDAR
        if ($action === 'save') {
            $id = !empty($_POST['id_menu']) ? (int)$_POST['id_menu'] : null;
            $nombre = trim($_POST['nombre'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $seccion = trim($_POST['seccion'] ?? '');
            $orden = (int)($_POST['orden'] ?? 0);
            $estado = $_POST['estado'] ?? 'activo';

            if (!$nombre || !$url) throw new Exception('Nombre y URL obligatorios.');

            if ($id) {
                $stmt = $pdo->prepare("UPDATE menus_portal SET nombre=?, url=?, seccion=?, orden=?, estado=? WHERE id_menu=?");
                $stmt->execute([$nombre, $url, $seccion, $orden, $estado, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO menus_portal (nombre, url, seccion, orden, estado) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nombre, $url, $seccion, $orden, $estado]);
            }
            $invalidarMenusPortal();
            echo json_encode(['ok' => true, 'msg' => 'Guardado correctamente']);
            exit;
        }

        // ELIMINAR
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) throw new Exception('ID inválido');
            $stmt = $pdo->prepare("DELETE FROM menus_portal WHERE id_menu = ?");
            $stmt->execute([$id]);
            $invalidarMenusPortal();
            echo json_encode(['ok' => true, 'msg' => 'Eliminado correctamente']);
            exit;
        }

    } catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    security_json_error($e);
}
?>
