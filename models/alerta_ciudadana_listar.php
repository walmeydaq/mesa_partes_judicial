<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/alerta_ciudadana_helper.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
    [3, 5, 12, 15, 24, 25, 48, 50, 100]
);
$tipo = trim((string) ($_GET['tipo'] ?? ''));
$orden = trim((string) ($_GET['orden'] ?? 'recientes'));

if ($tipo !== '' && !alerta_ciudadana_tipo_es_valido($tipo)) {
    $tipo = '';
}

$cacheKey = 'alerta_ciudadana_list_' . md5(json_encode([
    'page' => $page,
    'per_page' => $perPage,
    'tipo' => $tipo,
    'orden' => $orden,
]));

try {
    $closed = alerta_ciudadana_cerrar_vencidas($pdo);
    if ($closed > 0) {
        alerta_ciudadana_invalidar_cache();
    }

    $payload = cache_remember($cacheKey, 120, static function () use ($pdo, $page, $perPage, $tipo, $orden) {
        $where = ["a.estado = 'publicado'"];
        $params = [];
        if ($tipo !== '') {
            $where[] = 'a.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $orderSql = match ($orden) {
            'antiguos' => 'a.fecha_publicacion ASC',
            default => 'a.fecha_publicacion DESC',
        };

        $stCount = $pdo->prepare('SELECT COUNT(*) FROM alerta_ciudadana a' . $whereSql);
        foreach ($params as $k => $v) {
            $stCount->bindValue($k, $v);
        }
        $stCount->execute();
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($page, $perPage, $total);

        $mapCap = 200;
        $fetchLimit = max($mapCap, (int) $meta['offset'] + (int) $meta['per_page']);

        $sql = 'SELECT a.* FROM alerta_ciudadana a' . $whereSql
            . ' ORDER BY ' . $orderSql . ' LIMIT :lim';
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $fetchLimit, PDO::PARAM_INT);
        $st->execute();
        $allRows = $st->fetchAll(PDO::FETCH_ASSOC);

        $pageRows = array_slice($allRows, (int) $meta['offset'], (int) $meta['per_page']);
        $mapRows = array_slice($allRows, 0, $mapCap);

        $ids = array_map(static fn(array $row): int => (int) ($row['id_alerta'] ?? 0), $pageRows);
        $idsMap = array_map(static fn(array $row): int => (int) ($row['id_alerta'] ?? 0), $mapRows);
        $imagenesLote = alerta_ciudadana_imagenes_por_alertas($pdo, array_values(array_unique(array_merge($ids, $idsMap))));

        $items = array_map(static function (array $row) use ($imagenesLote): array {
            $id = (int) ($row['id_alerta'] ?? 0);
            $imgs = $imagenesLote[$id] ?? null;
            return alerta_ciudadana_fila_publica($row, $imgs);
        }, $pageRows);
        $mapItems = array_values(array_filter(
            array_map(static function (array $row) use ($imagenesLote): ?array {
                $id = (int) ($row['id_alerta'] ?? 0);
                $item = alerta_ciudadana_fila_publica($row, $imagenesLote[$id] ?? null);
                if (!$item['latitud'] || !$item['longitud']) {
                    return null;
                }
                return $item;
            }, $mapRows)
        ));

        return [
            'ok' => true,
            'items' => $items,
            'map_items' => $mapItems,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
            'pagination' => $meta,
        ];
    });

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('alerta_ciudadana_listar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al cargar alertas'], JSON_UNESCAPED_UNICODE);
}
