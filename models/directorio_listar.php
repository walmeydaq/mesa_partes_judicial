<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../includes/directorio_rubro_grupo_helper.php';
require_once __DIR__ . '/../includes/directorio_card_helper.php';
require_once __DIR__ . '/../includes/directorio_analytics_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
    [3, 5, 12, 15, 24, 25, 48, 50, 100, 150]
);
$q = trim((string) ($_GET['q'] ?? ''));
$rubroSlug = trim((string) ($_GET['rubro_slug'] ?? ''));
$rubroId = (int) ($_GET['rubro'] ?? 0);
$distritoId = (int) ($_GET['distrito'] ?? 0);
$soloAbierto = isset($_GET['abierto']) && $_GET['abierto'] === '1';
$soloDestacado = isset($_GET['destacado']) && $_GET['destacado'] === '1';
$soloRecomendado = isset($_GET['recomendado']) && $_GET['recomendado'] === '1';
$orden = (string) ($_GET['orden'] ?? 'plan');

$idUsuario = null;
if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_session_start();
}
if (!empty($_SESSION['usuario']['id'])) {
    $idUsuario = (int) $_SESSION['usuario']['id'];
}

$where = ["a.estado = 'activo'"];
$params = [];

if ($q !== '') {
    $where[] = '(a.nombre_comercial LIKE :q OR a.detalle LIKE :q OR a.direccion LIKE :q OR a.etiquetas LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

$grupoSlug = '';
$grupoNombre = '';

if ($rubroSlug !== '') {
    $resuelto = directorio_resolver_filtro_rubro_slug($pdo, $rubroSlug);
    if ($resuelto['tipo'] === 'grupo') {
        $grupoSlug = $resuelto['grupo_slug'];
        $grupoNombre = $resuelto['grupo_nombre'];
        $idGrupo = (int) ($resuelto['grupo']['id_grupo'] ?? 0);
        $rubroIdsGrupo = directorio_grupo_rubro_ids_activos($pdo, $idGrupo);
        if ($rubroIdsGrupo === []) {
            $where[] = '1 = 0';
        } else {
            $ph = [];
            foreach ($rubroIdsGrupo as $i => $rid) {
                $key = ':rubro_g_' . $i;
                $ph[] = $key;
                $params[$key] = $rid;
            }
            $where[] = 'a.id_rubro IN (' . implode(', ', $ph) . ')';
        }
    } elseif ($resuelto['tipo'] === 'rubro') {
        $rubroId = $resuelto['rubro_id'];
    }
}

if ($rubroId > 0) {
    $where[] = 'a.id_rubro = :rubro';
    $params[':rubro'] = $rubroId;
}

if ($distritoId > 0) {
    $where[] = 'a.id_distrito = :distrito';
    $params[':distrito'] = $distritoId;
}

if ($soloRecomendado) {
    $where[] = 'a.recomendado = 1';
    $where[] = directorio_afiliado_sql_solo_oficiales('a');
} elseif ($soloDestacado) {
    $where[] = '(a.destacado = 1 OR a.verificado = 1)';
    $where[] = directorio_afiliado_sql_solo_oficiales('a');
}

$orderInner = match ($orden) {
    'nombre_az' => 'a.nombre_comercial ASC',
    'nombre_za' => 'a.nombre_comercial DESC',
    'visitas' => 'a.visitas DESC, a.nombre_comercial ASC',
    'recientes' => 'a.fecha_registro DESC',
    'plan', 'destacados' => directorio_afiliado_order_sql_default(),
    default => directorio_afiliado_order_sql_default(),
};
$orderSql = in_array($orden, ['plan', 'destacados', ''], true) || !in_array($orden, ['nombre_az', 'nombre_za', 'visitas', 'recientes'], true)
    ? $orderInner
    : directorio_bi_order_sql_con_origen($orderInner);

$whereSql = ' WHERE ' . implode(' AND ', $where);
$cacheTtl = 90;
$cacheKey = null;

if ($q === '') {
    $cacheKey = 'directorio_listar:' . hash('sha256', json_encode([
        'page' => $page,
        'per_page' => $perPage,
        'rubro_slug' => $rubroSlug,
        'grupo_slug' => $grupoSlug,
        'rubro' => $rubroId,
        'distrito' => $distritoId,
        'abierto' => $soloAbierto,
        'destacado' => $soloDestacado,
        'recomendado' => $soloRecomendado,
        'orden' => $orden,
        'usuario' => $idUsuario ?? 0,
        'hora' => date('Y-m-d-H-i'),
    ], JSON_UNESCAPED_UNICODE));
}

try {
    $buildResponse = static function () use (
        $pdo,
        $whereSql,
        $params,
        $orderSql,
        $page,
        $perPage,
        $soloAbierto,
        $idUsuario
    ): array {
        $countSql = 'SELECT COUNT(*) FROM directorio_afiliados a' . $whereSql;
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($page, $perPage, $total);
        $mapCap = 150;

        $sqlItems = directorio_afiliado_select_base() . $whereSql
            . ' ORDER BY ' . $orderSql . ' LIMIT :lim OFFSET :off';
        $stmtItems = $pdo->prepare($sqlItems);
        foreach ($params as $k => $v) {
            $stmtItems->bindValue($k, $v);
        }
        $stmtItems->bindValue(':lim', (int) $meta['per_page'], PDO::PARAM_INT);
        $stmtItems->bindValue(':off', (int) $meta['offset'], PDO::PARAM_INT);
        $stmtItems->execute();
        $rowsItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sqlMap = directorio_afiliado_select_mapa() . $whereSql
            . ' ORDER BY ' . $orderSql . ' LIMIT :lim';
        $stmtMap = $pdo->prepare($sqlMap);
        foreach ($params as $k => $v) {
            $stmtMap->bindValue($k, $v);
        }
        $stmtMap->bindValue(':lim', $mapCap, PDO::PARAM_INT);
        $stmtMap->execute();
        $rowsMap = $stmtMap->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $idsAfiliado = [];
        foreach (array_merge($rowsItems, $rowsMap) as $rowIdSource) {
            $idAf = (int) ($rowIdSource['id_afiliado'] ?? 0);
            if ($idAf > 0) {
                $idsAfiliado[$idAf] = $idAf;
            }
        }
        $batchContext = directorio_afiliado_card_batch_context($pdo, array_values($idsAfiliado), $idUsuario);

        $items = [];
        foreach ($rowsItems as $row) {
            $card = directorio_formatear_afiliado_card($pdo, $row, $idUsuario, $batchContext);
            if ($soloAbierto && !$card['abierto']) {
                continue;
            }
            $items[] = array_merge($card, [
                'card_html' => directorio_card_html($card),
            ]);
        }

        if ($soloAbierto && count($items) < (int) $meta['per_page'] && (int) $meta['page'] === 1) {
            $total = count($items);
            $meta = admin_pagination_meta(1, (int) $meta['per_page'], $total);
        }

        $mapItems = [];
        foreach ($rowsMap as $row) {
            $lat = isset($row['latitud']) ? (float) $row['latitud'] : 0.0;
            $lng = isset($row['longitud']) ? (float) $row['longitud'] : 0.0;
            if (!is_finite($lat) || !is_finite($lng) || ($lat === 0.0 && $lng === 0.0)) {
                continue;
            }
            $idAfiliadoMap = (int) ($row['id_afiliado'] ?? 0);
            if ($soloAbierto && !directorio_afiliado_abierto_desde_context($idAfiliadoMap, $batchContext)) {
                continue;
            }
            $mapItems[] = directorio_formatear_afiliado_mapa($row, $batchContext);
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
        $response = cache_remember($cacheKey, $cacheTtl, static function () use ($buildResponse): array {
            return $buildResponse();
        });
        if ($idUsuario === null || $idUsuario === 0) {
            cache_send_public_headers($cacheTtl);
        }
    } else {
        $response = $buildResponse();
    }

    if ($q !== '') {
        directorio_busqueda_registrar(
            $pdo,
            $q,
            (int) ($response['total'] ?? 0),
            'listado',
            $rubroId > 0 ? $rubroId : null,
            $distritoId > 0 ? $distritoId : null,
            $idUsuario
        );
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar afiliados']);
}
