<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/url_helper.php';
require_once __DIR__ . '/../includes/evento_local_helper.php';
require_once __DIR__ . '/../includes/evento_local_card_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
    [3, 4, 5, 8, 12, 15, 24, 25, 48, 50, 100]
);
$q = trim((string) ($_GET['q'] ?? ''));
$idCategoria = max(0, (int) ($_GET['categoria'] ?? 0));
$orden = trim((string) ($_GET['orden'] ?? 'proximos'));
if (!in_array($orden, ['proximos', 'fecha_desc', 'recientes'], true)) {
    $orden = 'proximos';
}
$cacheTtl = 90;
$useCache = $page === 1 && $perPage <= 8 && $orden === 'proximos' && $q === '' && $idCategoria === 0;

try {
    $buildResponse = static function () use ($pdo, $page, $perPage, $q, $idCategoria, $orden): array {
        $where = ["e.estado = 'publicado'"];
        $params = [];

        if ($q !== '') {
            $where[] = '(e.titulo LIKE :q OR e.descripcion LIKE :q OR e.lugar LIKE :q OR e.organizador LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($idCategoria > 0) {
            $where[] = 'e.id_categoria = :cat';
            $params[':cat'] = $idCategoria;
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $sqlItems = "SELECT e.id_evento, e.titulo, e.slug, e.descripcion, e.url_imagen, e.fecha_inicio,
                            e.fecha_fin, e.fecha_evento, e.lugar, e.visitas, e.latitud, e.longitud, e.mostrar_mapa,
                            e.es_festividad, e.mes, e.dia, e.fecha_registro,
                            c.nombre AS categoria_nombre, c.slug AS categoria_slug
                     FROM evento_local e
                     LEFT JOIN evento_local_categoria c ON c.id_categoria = e.id_categoria
                     $whereSql";
        $stItems = $pdo->prepare($sqlItems);
        $stItems->execute($params);
        $allRows = $stItems->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $ahora = new DateTimeImmutable('now');
        $filtered = [];
        foreach ($allRows as $row) {
            $applied = evento_local_listado_preparar($row, $ahora);
            if ($applied !== null) {
                $filtered[] = $applied;
            }
        }

        usort($filtered, static function (array $a, array $b) use ($orden): int {
            if ($orden === 'recientes') {
                return strcmp((string) ($b['fecha_registro'] ?? ''), (string) ($a['fecha_registro'] ?? ''));
            }
            $fechaA = evento_local_fecha_evento_valor($a);
            $fechaB = evento_local_fecha_evento_valor($b);
            $cmp = strcmp($fechaA, $fechaB);
            if ($orden === 'fecha_desc') {
                $cmp = -$cmp;
            }
            if ($cmp !== 0) {
                return $cmp;
            }
            return ((int) ($b['id_evento'] ?? 0)) <=> ((int) ($a['id_evento'] ?? 0));
        });

        $total = count($filtered);
        $meta = admin_pagination_meta($page, $perPage, $total);
        $pageRows = array_slice($filtered, (int) $meta['offset'], (int) $meta['per_page']);

        $mapCap = 150;
        $mapSource = array_slice($filtered, 0, $mapCap);

        $items = [];
        foreach ($pageRows as $row) {
            $item = evento_local_formatear_listado($row);
            $item['card_html'] = evento_local_card_html($item);
            $items[] = $item;
        }

        $mapItems = [];
        foreach ($mapSource as $row) {
            if (!evento_local_puede_mostrar_mapa($row)) {
                continue;
            }
            $mapItems[] = evento_local_formatear_mapa($row);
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

    if ($useCache) {
        cache_send_public_headers($cacheTtl);
        $cacheKey = 'evento_local:list:v5:' . hash('sha256', json_encode(['per_page' => $perPage], JSON_UNESCAPED_UNICODE));
        $response = cache_remember($cacheKey, $cacheTtl, $buildResponse);
    } else {
        $response = $buildResponse();
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('evento_local_listar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar eventos'], JSON_UNESCAPED_UNICODE);
}
