<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

    try {
        if (!isset($_SESSION['usuario'])) {
            throw new Exception('Sesión expirada.');
        }
        if ((($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
            throw new Exception('Acceso denegado.');
        }

        $action = $_REQUEST['action'] ?? '';

        if ($action === 'list') {
            require_once __DIR__ . '/../../../includes/pagination_helper.php';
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
            $q = trim((string) ($_GET['q'] ?? ''));
            $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
            $where = [];
            $params = [];
            if ($q !== '') {
                $where[] = 's.nombre LIKE :q';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
                $where[] = 's.estado = :estado';
                $params[':estado'] = $estadoFiltro;
            }
            $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM servicios_medicos s{$whereSql}");
            $stmtCount->execute($params);
            $totalItems = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $sortCol = (string) ($_GET['sort'] ?? 'id_servicio');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
            $allowedSorts = [
                'id_servicio' => 's.id_servicio',
                'nombre' => 's.nombre',
                'nombre_area' => 'a.nombre_area',
                'precio' => 's.precio',
                'sesiones' => 's.sesiones',
                'duracion' => 's.duracion',
                'estado' => 's.estado',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'id_servicio';
            }
            $orderColSql = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

            $sql = "SELECT s.*, a.nombre_area 
                    FROM servicios_medicos s 
                    LEFT JOIN areas a ON s.id_area = a.id_area 
                    {$whereSql}
                    ORDER BY {$orderColSql} {$sortDir}
                    LIMIT " . (int) $meta['per_page'] . " OFFSET " . (int) $meta['offset'];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'ok' => true,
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

        if ($action === 'save') {
            $id = !empty($_POST['id_servicio']) ? (int)$_POST['id_servicio'] : null;
            $nombre = trim($_POST['nombre'] ?? '');
            $precio = (float)($_POST['precio'] ?? 0);
            $sesiones = (int)($_POST['sesiones'] ?? 1);
            $duracion = (int)($_POST['duracion'] ?? 30);
            $estado = $_POST['estado'] ?? 'activo';
            $id_area = !empty($_POST['id_area']) ? (int)$_POST['id_area'] : null;

            if (empty($nombre) || $precio <= 0) {
                throw new Exception('El nombre y un precio válido son obligatorios.');
            }

            if ($id) {
                $sql = "UPDATE servicios_medicos SET nombre=?, precio=?, sesiones=?, duracion=?, estado=?, id_area=? WHERE id_servicio=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $precio, $sesiones, $duracion, $estado, $id_area, $id]);
                $msg = "Servicio médico actualizado correctamente.";
            } else {
                $sql = "INSERT INTO servicios_medicos (nombre, precio, sesiones, duracion, estado, id_area) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $precio, $sesiones, $duracion, $estado, $id_area]);
                $msg = "Servicio médico registrado con éxito.";
            }
            echo json_encode(['ok' => true, 'msg' => $msg]);
            exit;
        }

        if ($action === 'get') {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM servicios_medicos WHERE id_servicio = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => !!$data, 'data' => $data]);
            exit;
        }

    } catch (Throwable $e) {
    security_json_error($e);
}
?>