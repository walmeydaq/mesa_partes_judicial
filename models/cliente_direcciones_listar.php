<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

try {
    $idUsuario = (int) $usuario['id'];
    $listAll = isset($_GET['all']) && (string) $_GET['all'] === '1';
    $pageReq = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = admin_pagination_allowed_per_page(
        isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
    );

    $stmtC = $pdo->prepare('SELECT id_cliente FROM clientes WHERE id_usuario_web = ? LIMIT 1');
    $stmtC->execute([$idUsuario]);
    $idCliente = (int) ($stmtC->fetchColumn() ?: 0);

    if ($idCliente <= 0) {
        echo json_encode([
            'ok' => true,
            'direcciones' => [],
            'id_cliente' => null,
            'page' => 1,
            'per_page' => $perPage,
            'total' => 0,
            'total_items' => 0,
            'total_pages' => 1,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $whereSql = "FROM clientes_direcciones cd
          LEFT JOIN departamentos d ON d.id_departamento = cd.id_departamento
          LEFT JOIN provincias pv  ON pv.id_provincia    = cd.id_provincia
          LEFT JOIN distritos ds   ON ds.id_distrito     = cd.id_distrito
         WHERE cd.id_cliente = :id_cliente AND cd.estado = 'activo'";

    $stmtCount = $pdo->prepare("SELECT COUNT(*) {$whereSql}");
    $stmtCount->execute([':id_cliente' => $idCliente]);
    $totalRecords = (int) $stmtCount->fetchColumn();

    $selectSql = "SELECT cd.id_direccion, cd.id_cliente,
                cd.id_departamento, cd.id_provincia, cd.id_distrito,
                cd.direccion, cd.referencia,
                cd.latitud, cd.longitud, cd.es_predeterminada,
                d.nombre AS departamento_nombre,
                pv.nombre AS provincia_nombre,
                ds.nombre AS distrito_nombre,
                cd.fecha_registro
           {$whereSql}
          ORDER BY cd.es_predeterminada DESC, cd.fecha_registro DESC";

    if ($listAll) {
        $stmt = $pdo->prepare($selectSql);
        $stmt->execute([':id_cliente' => $idCliente]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'id_cliente' => $idCliente,
            'direcciones' => $rows,
            'page' => 1,
            'per_page' => $totalRecords > 0 ? $totalRecords : 1,
            'total' => $totalRecords,
            'total_items' => $totalRecords,
            'total_pages' => 1,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

    $sql = "{$selectSql}
          LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'id_cliente' => $idCliente,
        'direcciones' => $rows,
        'page' => $meta['page'],
        'per_page' => $meta['per_page'],
        'total' => $meta['total_items'],
        'total_items' => $meta['total_items'],
        'total_pages' => $meta['total_pages'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al listar direcciones.'], JSON_UNESCAPED_UNICODE);
}
