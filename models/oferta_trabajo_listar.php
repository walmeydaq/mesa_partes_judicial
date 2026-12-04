<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/oferta_trabajo_helper.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(24, (int) ($_GET['per_page'] ?? 4)));
$offset = ($page - 1) * $perPage;
$cacheTtl = 90;

try {
    $buildResponse = static function () use ($pdo, $page, $perPage, $offset): array {
        $whereSql = ' WHERE ' . oferta_trabajo_where_publico();
        $countSt = $pdo->query('SELECT COUNT(*) FROM oferta_trabajo o' . $whereSql);
        $total = (int) $countSt->fetchColumn();

        $sql = oferta_trabajo_select_base() . $whereSql
            . ' ORDER BY o.fecha_registro DESC LIMIT :lim OFFSET :off';
        $st = $pdo->prepare($sql);
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();

        $items = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $items[] = oferta_trabajo_formatear_lista($row);
        }

        return [
            'ok' => true,
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
        ];
    };

    if ($page === 1 && $perPage <= 8) {
        cache_send_public_headers($cacheTtl);
        $cacheKey = 'ofertas_trabajo:list:' . hash('sha256', json_encode(['per_page' => $perPage], JSON_UNESCAPED_UNICODE));
        $response = cache_remember($cacheKey, $cacheTtl, $buildResponse);
    } else {
        $response = $buildResponse();
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar vacantes'], JSON_UNESCAPED_UNICODE);
}
