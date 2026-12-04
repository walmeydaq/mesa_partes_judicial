<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';
security_session_start();

$pageReq = max(1, (int) ($_GET['page'] ?? 1));
$perPage = admin_pagination_allowed_per_page(
    isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
    [15, 25, 50, 100]
);
$q = trim((string) ($_GET['q'] ?? ''));

// categoria puede venir como id numérico o como slug (no castear slug a int)
$catParam = trim((string) ($_GET['id_categoria'] ?? $_GET['categoria'] ?? ''));
$idCategoria = 0;
$categoriaSlug = '';
$categoriaSlugParam = trim((string) ($_GET['categoria_slug'] ?? ''));
$slugSource = $categoriaSlugParam !== '' ? $categoriaSlugParam : '';
if ($slugSource === '' && $catParam !== '' && !ctype_digit($catParam)) {
    $slugSource = $catParam;
} elseif ($catParam !== '' && ctype_digit($catParam)) {
    $idCategoria = (int) $catParam;
}
// No llamar directorio_slugify('') — su fallback es 'afiliado' y vacía el listado
if ($slugSource !== '') {
    $categoriaSlug = directorio_slugify($slugSource);
    if ($categoriaSlug === 'afiliado' && strtolower($slugSource) !== 'afiliado') {
        $categoriaSlug = '';
    }
}

$where = ["p.tipo_contenido = 'noticia'", "p.estado = 'activo'"];
$params = [];

if ($q !== '') {
    $where[] = '(p.titulo LIKE :q OR p.contenido LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($idCategoria > 0) {
    $where[] = 'p.id_categoria = :cat';
    $params[':cat'] = $idCategoria;
} elseif ($categoriaSlug !== '') {
    $where[] = 'nc.slug = :cat_slug';
    $params[':cat_slug'] = $categoriaSlug;
}

$whereSql = ' WHERE ' . implode(' AND ', $where);

try {
    $countSql = 'SELECT COUNT(*) FROM directorio_publicacion p
        INNER JOIN usuario u ON u.id_usuario = p.id_usuario
        LEFT JOIN noticia_categoria nc ON nc.id_categoria = p.id_categoria'
        . $whereSql;
    $stCount = $pdo->prepare($countSql);
    foreach ($params as $k => $v) {
        $stCount->bindValue($k, $v);
    }
    $stCount->execute();
    $total = (int) $stCount->fetchColumn();
    $meta = admin_pagination_meta($pageReq, $perPage, $total);

    $sql = directorio_publicacion_select_base() . $whereSql
        . ' ORDER BY p.fecha_publicacion DESC LIMIT ' . (int) $meta['per_page']
        . ' OFFSET ' . (int) $meta['offset'];
    $st = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->execute();
    $rawRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $idUsuario = directorio_publicacion_usuario_id();
    $idsPublicacion = [];
    foreach ($rawRows as $row) {
        $idPub = (int) ($row['id_publicacion'] ?? 0);
        if ($idPub > 0) {
            $idsPublicacion[] = $idPub;
        }
    }
    $likesBatch = $idUsuario > 0
        ? directorio_publicacion_likes_usuario_batch($pdo, $idsPublicacion, $idUsuario)
        : [];

    $rows = [];
    foreach ($rawRows as $row) {
        $idPub = (int) ($row['id_publicacion'] ?? 0);
        if ($idUsuario > 0) {
            $row['usuario_dio_like'] = !empty($likesBatch[$idPub]);
        }
        $rows[] = directorio_publicacion_formatear_feed($row, $idUsuario);
    }

    echo json_encode([
        'ok' => true,
        'data' => $rows,
        'categorias' => noticia_categorias_activas($pdo),
        'pagination' => $meta,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('noticias_listar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al listar noticias'], JSON_UNESCAPED_UNICODE);
}
