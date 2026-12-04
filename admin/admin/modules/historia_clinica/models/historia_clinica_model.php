<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Acceso denegado.');

    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;
    if ($id_establecimiento <= 0) throw new Exception('No hay establecimiento seleccionado.');

    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        $busqueda = trim($_GET['busqueda'] ?? '');
        $perPageAllowed = [15, 25, 50, 100];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? (int) $_GET['page'] : 1;

        $where = " WHERE id_establecimiento = ? ";
        $params = [$id_establecimiento];

        if (!empty($busqueda)) {
            $where .= " AND (nombres LIKE ? OR apellidos LIKE ? OR dni LIKE ? OR serie_doc LIKE ? OR num_doc LIKE ?)";
            $t = "%$busqueda%";
            array_push($params, $t, $t, $t, $t, $t);
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM pacientes $where");
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];
        $page = $meta['page'];
        $totalPages = $meta['total_pages'];

        $sortCol = (string) ($_GET['sort'] ?? 'id_paciente');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'codigo_historia' => 'serie_doc',
            'dni' => 'dni',
            'paciente' => 'apellidos',
            'celular' => 'celular',
            'fecha_nacimiento' => 'fecha_nacimiento',
            'fecha_alta' => 'fecha_registro',
            'id_paciente' => 'id_paciente',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_paciente';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        // Se concatena dinámicamente el código de la historia clínica
        $sql = "SELECT id_paciente, dni, nombres, apellidos, celular, 
                CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_historia,
                DATE_FORMAT(fecha_nacimiento, '%d/%m/%Y') as fecha_nacimiento,
                DATE_FORMAT(fecha_registro, '%d/%m/%Y %H:%i') as fecha_alta 
                FROM pacientes $where ORDER BY {$orderColSql} {$sortDir} LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $totalItems,
            'per_page' => $limit,
            'page' => $page,
            'total_pages' => $totalPages,
            'pages' => $totalPages,
            'current' => $page,
        ]);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}