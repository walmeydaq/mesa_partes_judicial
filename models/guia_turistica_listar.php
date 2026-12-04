<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/url_helper.php';
require_once __DIR__ . '/../includes/guia_turistica_helper.php';
require_once __DIR__ . '/../includes/guia_card_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
    [3, 5, 12, 15, 24, 25, 48, 50, 100, 150]
);
$q = trim((string) ($_GET['q'] ?? ''));
$tipo = trim((string) ($_GET['tipo'] ?? ''));
$orden = (string) ($_GET['orden'] ?? 'orden');

if ($tipo !== '' && !guia_tipo_es_valido($tipo)) {
    $tipo = '';
}

$where = ["estado = 'activo'"];
$params = [];

if ($q !== '') {
    $where[] = '(nombre LIKE :q1 OR descripcion LIKE :q2 OR slug LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

if ($tipo !== '') {
    $where[] = 'tipo = :tipo';
    $params[':tipo'] = $tipo;
}

$orderSql = match ($orden) {
    'nombre_az' => 'nombre ASC',
    'nombre_za' => 'nombre DESC',
    'recientes' => 'fecha_registro DESC',
    default => 'orden ASC, nombre ASC',
};

$whereSql = ' WHERE ' . implode(' AND ', $where);
$cacheTtl = 90;
$cacheKey = null;
if ($q === '') {
    $cacheKey = 'guia_turistica_listar:' . hash('sha256', json_encode([
        'page' => $page,
        'per_page' => $perPage,
        'tipo' => $tipo,
        'orden' => $orden,
    ], JSON_UNESCAPED_UNICODE));
}

try {
    $buildResponse = static function () use ($pdo, $whereSql, $params, $orderSql, $page, $perPage): array {
        $countSql = 'SELECT COUNT(*) FROM guia_punto' . $whereSql;
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($page, $perPage, $total);
        $mapCap = 150;

        $sqlItems = 'SELECT ' . guia_punto_select_listado() . ' FROM guia_punto'
            . $whereSql . ' ORDER BY ' . $orderSql . ' LIMIT :lim OFFSET :off';
        $stmtItems = $pdo->prepare($sqlItems);
        foreach ($params as $k => $v) {
            $stmtItems->bindValue($k, $v);
        }
        $stmtItems->bindValue(':lim', (int) $meta['per_page'], PDO::PARAM_INT);
        $stmtItems->bindValue(':off', (int) $meta['offset'], PDO::PARAM_INT);
        $stmtItems->execute();
        $pageRows = $stmtItems->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sqlMap = 'SELECT ' . guia_punto_select_mapa() . ' FROM guia_punto'
            . $whereSql . ' ORDER BY ' . $orderSql . ' LIMIT :lim';
        $stmtMap = $pdo->prepare($sqlMap);
        foreach ($params as $k => $v) {
            $stmtMap->bindValue($k, $v);
        }
        $stmtMap->bindValue(':lim', $mapCap, PDO::PARAM_INT);
        $stmtMap->execute();
        $mapRows = $stmtMap->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $items = [];
        foreach ($pageRows as $row) {
            $card = guia_punto_formatear($row, []);
            $card['tipo_icono'] = guia_tipo_icono((string) ($card['tipo'] ?? 'turismo'));
            $card['card_html'] = guia_card_html($card);
            $items[] = $card;
        }

        $mapItems = [];
        foreach ($mapRows as $row) {
            $lat = isset($row['latitud']) ? (float) $row['latitud'] : 0.0;
            $lng = isset($row['longitud']) ? (float) $row['longitud'] : 0.0;
            if (!is_finite($lat) || !is_finite($lng) || ($lat === 0.0 && $lng === 0.0)) {
                continue;
            }
            $mapItems[] = guia_punto_formatear_mapa($row);
        }

        return [
            'ok' => true,
            'items' => $items,
            'map_items' => $mapItems,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
            'has_more' => ($meta['page'] * $meta['per_page']) < $meta['total_items'],
            'pagination' => $meta,
        ];
    };

    if ($cacheKey !== null) {
        cache_send_public_headers($cacheTtl);
        $response = cache_remember($cacheKey, $cacheTtl, $buildResponse);
    } else {
        $response = $buildResponse();
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar puntos turísticos'], JSON_UNESCAPED_UNICODE);
}
