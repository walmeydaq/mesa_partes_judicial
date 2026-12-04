<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';
security_session_start();

$pageReq = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
);
$idAfiliado = (int) ($_GET['id_afiliado'] ?? 0);
$idPunto = (int) ($_GET['id_punto'] ?? 0);
$soloActivos = !isset($_GET['incluir_ocultos']) || $_GET['incluir_ocultos'] !== '1';
$idUsuario = directorio_publicacion_usuario_id();

$where = ["(
    p.tipo_autor = 'usuario'
    OR (p.tipo_autor = 'afiliado' AND a.estado = 'activo')
    OR (p.tipo_autor = 'guia' AND g.estado = 'activo')
)"];
$params = [];

if ($soloActivos) {
    $where[] = "p.estado = 'activo'";
}

if ($idPunto > 0) {
    $where[] = 'p.id_punto = :id_punto';
    $where[] = "p.tipo_autor = 'guia'";
    $params[':id_punto'] = $idPunto;
} elseif ($idAfiliado > 0) {
    $where[] = 'p.id_afiliado = :id_afiliado';
    $where[] = "p.tipo_autor = 'afiliado'";
    $params[':id_afiliado'] = $idAfiliado;
}

$whereSql = ' WHERE ' . implode(' AND ', $where);
$cacheKey = null;
$cacheTtl = 90;

if ($idAfiliado === 0 && $idPunto === 0 && $idUsuario === 0 && $pageReq === 1 && $soloActivos) {
    cache_send_public_headers($cacheTtl);
    $cacheKey = 'directorio_publicacion_feed_v3:' . hash('sha256', json_encode([
        'per_page' => $perPage,
    ], JSON_UNESCAPED_UNICODE));
}

try {
    $buildResponse = static function () use (
        $pdo,
        $whereSql,
        $params,
        $pageReq,
        $perPage,
        $idUsuario
    ): array {
        $countSql = 'SELECT COUNT(*) FROM directorio_publicacion p
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
            LEFT JOIN guia_punto g ON g.id_punto = p.id_punto' . $whereSql;
        $stCount = $pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $stCount->bindValue($k, $v);
        }
        $stCount->execute();
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);

        $offset = $meta['offset'];
        $sql = directorio_publicacion_select_base() . $whereSql
            . ' ORDER BY p.fecha_publicacion DESC LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $offset;
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->execute();

        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $idsPublicacion = [];
        foreach ($rows as $row) {
            $idPub = (int) ($row['id_publicacion'] ?? 0);
            if ($idPub > 0) {
                $idsPublicacion[$idPub] = $idPub;
            }
        }
        $likesBatch = $idUsuario > 0
            ? directorio_publicacion_likes_usuario_batch($pdo, array_values($idsPublicacion), $idUsuario)
            : [];

        $items = [];
        foreach ($rows as $row) {
            if ($idUsuario > 0) {
                $idPub = (int) ($row['id_publicacion'] ?? 0);
                $row['usuario_dio_like'] = !empty($likesBatch[$idPub]);
            }
            $items[] = directorio_publicacion_formatear_feed($row, $idUsuario);
        }

        return [
            'ok' => true,
            'items' => $items,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total' => $meta['total_items'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
            'pagination' => $meta,
        ];
    };

    if ($cacheKey !== null) {
        $response = cache_remember($cacheKey, $cacheTtl, static function () use ($buildResponse): array {
            return $buildResponse();
        });
    } else {
        $response = $buildResponse();
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar publicaciones']);
}
