<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap([
    'auth' => 'admin',
    'csrf' => true,
]);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/libro_reclamaciones_helper.php';

/** @var PDO $pdo */
$pdo = $GLOBALS['pdo'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
    if ($method === 'GET' && $action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $fechaDesde = trim((string) ($_GET['fecha_desde'] ?? ''));
        $fechaHasta = trim((string) ($_GET['fecha_hasta'] ?? ''));

        $allowedCols = ['fecha_registro', 'codigo', 'nombres', 'email', 'id_reclamacion'];
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_registro');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        if (!in_array($sortCol, $allowedCols, true)) {
            $sortCol = 'fecha_registro';
        }
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }

        $where = '1=1';
        $params = [];
        if ($busqueda !== '') {
            $where .= ' AND (codigo LIKE :q OR nombres LIKE :q OR email LIKE :q OR documento_nro LIKE :q OR telefono LIKE :q OR detalle LIKE :q)';
            $params[':q'] = '%' . $busqueda . '%';
        }
        if ($tipo !== '' && isset(libro_reclamaciones_tipos()[$tipo])) {
            $where .= ' AND tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if ($estado !== '' && isset(libro_reclamaciones_estados()[$estado])) {
            $where .= ' AND estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
            $where .= ' AND DATE(fecha_registro) >= :fdesde';
            $params[':fdesde'] = $fechaDesde;
        }
        if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
            $where .= ' AND DATE(fecha_registro) <= :fhasta';
            $params[':fhasta'] = $fechaHasta;
        }

        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM libro_reclamacion WHERE $where");
        $stmtTot->execute($params);
        $totalItems = (int) $stmtTot->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT id_reclamacion, codigo, tipo, nombres, email, telefono, documento_tipo, documento_nro,
                       estado, fecha_registro, fecha_respuesta
                FROM libro_reclamacion WHERE ' . $where
            . ' ORDER BY ' . $sortCol . ' ' . $sortDir
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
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
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'detalle') {
        $id = (int) ($_GET['id'] ?? 0);
        $row = libro_reclamaciones_por_id($pdo, $id);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Hoja no encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $row['hoja_url'] = libro_reclamaciones_url_hoja((string) $row['codigo']);
        $row['tipo_label'] = libro_reclamaciones_tipos()[(string) $row['tipo']] ?? $row['tipo'];
        $row['estado_label'] = libro_reclamaciones_estados()[(string) $row['estado']] ?? $row['estado'];
        $row['plazo_dias'] = libro_reclamaciones_plazo_dias((string) $row['tipo']);
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'guardar_proveedor') {
        $res = libro_reclamaciones_guardar_proveedor($pdo, $_POST);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'responder') {
        $id = (int) ($_POST['id_reclamacion'] ?? 0);
        $estado = trim((string) ($_POST['estado'] ?? ''));
        $respuesta = trim((string) ($_POST['respuesta_admin'] ?? ''));

        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!isset(libro_reclamaciones_estados()[$estado])) {
            echo json_encode(['ok' => false, 'msg' => 'Estado no válido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (mb_strlen($respuesta) > 8000) {
            echo json_encode(['ok' => false, 'msg' => 'La respuesta es demasiado larga'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $row = libro_reclamaciones_por_id($pdo, $id);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Hoja no encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
        $setRespuesta = $respuesta !== '';
        $fechaResp = null;
        if ($setRespuesta || in_array($estado, ['respondido', 'cerrado'], true)) {
            $fechaResp = date('Y-m-d H:i:s');
        }

        if ($setRespuesta) {
            $st = $pdo->prepare(
                'UPDATE libro_reclamacion
                 SET estado = ?, respuesta_admin = ?, fecha_respuesta = ?, id_admin = ?
                 WHERE id_reclamacion = ?'
            );
            $st->execute([$estado, $respuesta, $fechaResp ?? date('Y-m-d H:i:s'), $idAdmin > 0 ? $idAdmin : null, $id]);
        } else {
            $st = $pdo->prepare(
                'UPDATE libro_reclamacion SET estado = ?, id_admin = ? WHERE id_reclamacion = ?'
            );
            $st->execute([$estado, $idAdmin > 0 ? $idAdmin : null, $id]);
        }

        echo json_encode(['ok' => true, 'msg' => 'Hoja actualizada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
