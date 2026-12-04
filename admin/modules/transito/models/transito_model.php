<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

require_once __DIR__ . '/../../../includes/pagination_helper.php';

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}


$action = $_GET['action'] ?? '';
$id_establecimiento_actual = $_SESSION['id_establecimiento'] ?? null;

try {
    if ($action === 'list_transito') {
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $q = trim((string) ($_GET['q'] ?? ''));

        $sqlFrom = "FROM despachos d
                INNER JOIN establecimientos est_orig ON d.id_agencia_origen = est_orig.id_establecimiento
                INNER JOIN encomiendas e ON d.id_despacho = e.id_despacho
                WHERE d.id_agencia_destino = :id_actual
                AND e.estado_actual = 'despachado'";
        $params = [':id_actual' => $id_establecimiento_actual];
        if ($q !== '') {
            $sqlFrom .= " AND (CONCAT(d.serie_doc, '-', d.num_doc) LIKE :q OR d.vehiculo_placa LIKE :q OR d.conductor_nombre LIKE :q OR est_orig.nombre LIKE :q)";
            $params[':q'] = '%' . $q . '%';
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(DISTINCT d.id_despacho) $sqlFrom");
        $stmtCount->execute($params);
        $totalRecords = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $sortCol = (string) ($_GET['sort'] ?? 'fecha_creacion');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'documento' => 'd.serie_doc',
            'origen' => 'est_orig.nombre',
            'vehiculo' => 'd.vehiculo_placa',
            'conductor' => 'd.conductor_nombre',
            'fecha_creacion' => 'd.fecha_creacion',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_creacion';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        $sql = "SELECT DISTINCT
                    d.id_despacho, 
                    d.serie_doc, 
                    d.num_doc, 
                    d.vehiculo_placa, 
                    d.conductor_nombre, 
                    DATE_FORMAT(d.fecha_creacion, '%d/%m/%Y %H:%i') as fecha_fmt,
                    est_orig.nombre as agencia_origen
                $sqlFrom
                ORDER BY {$orderColSql} {$sortDir}
                LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'data' => $data,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ]);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}
