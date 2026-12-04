<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap([
    'auth' => 'admin',
]);

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$tiposPermitidos = ['sugerencia', 'recomendacion', 'mejora'];
$estadosPermitidos = ['pendiente', 'leida', 'archivada'];

try {
    if ($method === 'GET' && $action === 'list') {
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

        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $fechaDesde = trim((string) ($_GET['fecha_desde'] ?? ''));
        $fechaHasta = trim((string) ($_GET['fecha_hasta'] ?? ''));

        $allowedCols = ['fecha_envio', 'nombre', 'email', 'tipo', 'estado', 'id_sugerencia'];
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_envio');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        if (!in_array($sortCol, $allowedCols, true)) {
            $sortCol = 'fecha_envio';
        }
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }

        $where = '1=1';
        $params = [];
        if ($busqueda !== '') {
            $where .= ' AND (nombre LIKE :q OR email LIKE :q OR celular LIKE :q OR titulo LIKE :q OR mensaje LIKE :q)';
            $params[':q'] = '%' . $busqueda . '%';
        }
        if ($tipo !== '' && in_array($tipo, $tiposPermitidos, true)) {
            $where .= ' AND tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if ($estado !== '' && in_array($estado, $estadosPermitidos, true)) {
            $where .= ' AND estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
            $where .= ' AND DATE(fecha_envio) >= :fdesde';
            $params[':fdesde'] = $fechaDesde;
        }
        if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
            $where .= ' AND DATE(fecha_envio) <= :fhasta';
            $params[':fhasta'] = $fechaHasta;
        }

        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM sugerencia WHERE $where");
        $stmtTot->execute($params);
        $totalItems = (int) $stmtTot->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $orderBy = $sortCol . ' ' . $sortDir;
        $sql = 'SELECT * FROM sugerencia WHERE ' . $where . ' ORDER BY ' . $orderBy
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'items' => $items,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'estado') {
        $id = (int) ($_POST['id_sugerencia'] ?? 0);
        $estado = trim((string) ($_POST['estado'] ?? ''));
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }
        if (!in_array($estado, $estadosPermitidos, true)) {
            echo json_encode(['ok' => false, 'msg' => 'Estado no válido']);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE sugerencia SET estado = :estado WHERE id_sugerencia = :id');
        $stmt->execute([':estado' => $estado, ':id' => $id]);
        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado.']);
        exit;
    }

    if ($method === 'POST' && $action === 'delete') {
        $id = (int) ($_POST['id_sugerencia'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }

        $urlImagen = '';
        $stImg = $pdo->prepare('SELECT url_imagen FROM sugerencia WHERE id_sugerencia = :id LIMIT 1');
        $stImg->execute([':id' => $id]);
        $urlImagen = trim((string) ($stImg->fetchColumn() ?: ''));

        $stmt = $pdo->prepare('DELETE FROM sugerencia WHERE id_sugerencia = :id');
        $stmt->execute([':id' => $id]);

        if ($urlImagen !== '' && preg_match('#^img/sugerencias/[A-Za-z0-9._-]+\.webp$#', $urlImagen)) {
            $full = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $urlImagen);
            // admin/modules/sugerencias/models → 4 levels up is htdocs
            if (is_file($full)) {
                @unlink($full);
            }
        }

        echo json_encode(['ok' => true, 'msg' => 'Sugerencia eliminada correctamente.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error en el servidor: ' . $e->getMessage()]);
}
