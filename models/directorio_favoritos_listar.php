<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

security_session_start();

if (empty($_SESSION['usuario']['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debe iniciar sesión', 'items' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$idUsuario = (int) $_SESSION['usuario']['id'];

try {
    $pageReq = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = admin_pagination_allowed_per_page(
        isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
    );

    $countSql = "SELECT COUNT(*)
            FROM directorio_afiliado_favorito f
            INNER JOIN directorio_afiliados a ON a.id_afiliado = f.id_afiliado
            WHERE f.id_usuario = :uid
              AND a.estado = 'activo'";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute([':uid' => $idUsuario]);
    $totalRecords = (int) $stmtCount->fetchColumn();
    $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

    $sql = directorio_afiliado_select_base() . "
            INNER JOIN directorio_afiliado_favorito f ON f.id_afiliado = a.id_afiliado
            WHERE f.id_usuario = :uid
              AND a.estado = 'activo'
            ORDER BY f.fecha_registro DESC, a.nombre_comercial ASC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid', $idUsuario, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $idsAfiliado = [];
    foreach ($rows as $row) {
        $idAf = (int) ($row['id_afiliado'] ?? 0);
        if ($idAf > 0) {
            $idsAfiliado[$idAf] = $idAf;
        }
    }
    $batchContext = directorio_afiliado_card_batch_context($pdo, array_values($idsAfiliado), $idUsuario);

    $items = [];
    foreach ($rows as $row) {
        $items[] = directorio_formatear_afiliado_card($pdo, $row, $idUsuario, $batchContext);
    }

    echo json_encode([
        'ok' => true,
        'items' => $items,
        'page' => $meta['page'],
        'per_page' => $meta['per_page'],
        'total' => $meta['total_items'],
        'total_items' => $meta['total_items'],
        'total_pages' => $meta['total_pages'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar afiliados favoritos', 'items' => []], JSON_UNESCAPED_UNICODE);
}
