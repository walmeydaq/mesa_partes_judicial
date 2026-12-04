<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
    $action = $_REQUEST['action'] ?? '';

    // LISTAR MOTIVOS (Para la tabla)
    if ($action === 'get_maestros') {
        $sortCol = $_GET['sort'] ?? 'id_movimiento_tipo';
        $sortDir = strtoupper($_GET['dir'] ?? 'DESC');
        $allowedSorts = [
            'id_movimiento_tipo' => 'id_movimiento_tipo',
            'nombre' => 'nombre',
            'tipo' => 'tipo',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_movimiento_tipo';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        $q = trim((string) ($_GET['q'] ?? ''));
        $tipoFiltro = trim((string) ($_GET['tipo'] ?? ''));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = 'nombre LIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        if ($tipoFiltro === 'ingreso' || $tipoFiltro === 'egreso') {
            $where[] = 'tipo = :tipo';
            $params[':tipo'] = $tipoFiltro;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM caja_movimientos_tipos' . $whereSql);
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sqlMotivos = 'SELECT * FROM caja_movimientos_tipos' . $whereSql
            . ' ORDER BY ' . $orderColSql . ' ' . $sortDir
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmtMot = $pdo->prepare($sqlMotivos);
        foreach ($params as $k => $v) {
            $stmtMot->bindValue($k, $v);
        }
        $stmtMot->execute();
        $motivos = $stmtMot->fetchAll(PDO::FETCH_ASSOC);
        $metodos = $pdo->query("SELECT * FROM metodos_pago")->fetchAll(PDO::FETCH_ASSOC);

        ob_clean();
        echo json_encode([
            'ok' => true,
            'motivos' => $motivos,
            'metodos' => $metodos,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ]);
        exit;
    }

    // GUARDAR NUEVO MOTIVO
    if ($action === 'save_tipo_mov') {
        $nombre = $_POST['nombre'] ?? '';
        $tipo = $_POST['tipo'] ?? '';
        if(empty($nombre) || empty($tipo)) throw new Exception('Datos incompletos');

        $sql = "INSERT INTO caja_movimientos_tipos (nombre, tipo) VALUES (?, ?)";
        $pdo->prepare($sql)->execute([$nombre, $tipo]);
        ob_clean(); echo json_encode(['ok' => true]); exit;
    }

    // ACTUALIZAR MOTIVO (Faltaba esta acción)
    if ($action === 'update_tipo_mov') {
        $id = $_POST['id_movimiento_tipo'] ?? '';
        $nombre = $_POST['nombre'] ?? '';
        $tipo = $_POST['tipo'] ?? '';
        
        $sql = "UPDATE caja_movimientos_tipos SET nombre = ?, tipo = ? WHERE id_movimiento_tipo = ?";
        $pdo->prepare($sql)->execute([$nombre, $tipo, $id]);
        ob_clean(); echo json_encode(['ok' => true]); exit;
    }

    // ELIMINAR MOTIVO
    if ($action === 'delete_tipo_mov') {
        $id = $_POST['id'] ?? '';
        // Validación: No borrar si ya está en uso en movimientos de caja
        $check = $pdo->prepare("SELECT COUNT(*) FROM caja_movimientos WHERE id_movimiento_tipo = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            throw new Exception('No se puede eliminar: Este motivo ya está registrado en movimientos realizados.');
        }

        $pdo->prepare("DELETE FROM caja_movimientos_tipos WHERE id_movimiento_tipo = ?")->execute([$id]);
        ob_clean(); echo json_encode(['ok' => true]); exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}