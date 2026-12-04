<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/asociado_logistico_helper.php';

$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = max(1, min(48, (int)($_GET['per_page'] ?? 12)));
$q         = trim((string)($_GET['q'] ?? ''));
$categoria    = (int)($_GET['categoria'] ?? 0);
$subcategoria = (int)($_GET['subcategoria'] ?? 0);
$categoriaSlug = trim((string)($_GET['categoria_slug'] ?? ''));
$subcategoriaSlug = trim((string)($_GET['subcategoria_slug'] ?? ''));
$orden        = (string)($_GET['orden'] ?? 'nuevos');

$offset = ($page - 1) * $perPage;

// 1. Filtros base (WHERE)
$where = [
    "p.estado = 'activo'",
    "c.estado = 'activo'",
    "p.stock > 1",
    "p.precio > 0"
];
$params = [];

if ($q !== '') {
    $where[] = '(p.nombre LIKE :q OR c.nombre LIKE :q OR p.descripcion LIKE :q OR p.id_interno LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

if ($categoriaSlug !== '') {
    $stmtCatSlug = $pdo->prepare("SELECT id_categoria FROM categoria WHERE slug = :slug AND estado = 'activo' LIMIT 1");
    $stmtCatSlug->execute([':slug' => $categoriaSlug]);
    $categoria = (int)($stmtCatSlug->fetchColumn() ?: 0);
    if ($categoria <= 0) {
        $where[] = '1 = 0';
    }
}

if ($subcategoriaSlug !== '') {
    if ($categoria > 0) {
        $stmtSubSlug = $pdo->prepare("SELECT id_subcategoria FROM subcategoria WHERE id_categoria = :cat AND slug = :slug AND estado = 'activo' LIMIT 1");
        $stmtSubSlug->execute([':cat' => $categoria, ':slug' => $subcategoriaSlug]);
    } else {
        $stmtSubSlug = $pdo->prepare("SELECT id_subcategoria, id_categoria FROM subcategoria WHERE slug = :slug AND estado = 'activo' ORDER BY id_subcategoria ASC LIMIT 1");
        $stmtSubSlug->execute([':slug' => $subcategoriaSlug]);
    }
    $subSlugRow = $stmtSubSlug->fetch(PDO::FETCH_ASSOC);
    if ($subSlugRow) {
        $subcategoria = (int)$subSlugRow['id_subcategoria'];
        if ($categoria <= 0 && isset($subSlugRow['id_categoria'])) {
            $categoria = (int)$subSlugRow['id_categoria'];
        }
    } else {
        $where[] = '1 = 0';
    }
}

if ($subcategoria > 0) {
    $stmtSub = $pdo->prepare(
        "SELECT id_categoria FROM subcategoria WHERE id_subcategoria = :id AND estado = 'activo' LIMIT 1"
    );
    $stmtSub->execute([':id' => $subcategoria]);
    $subCatRow = $stmtSub->fetch(PDO::FETCH_ASSOC);

    if ($subCatRow) {
        $catSub = (int) $subCatRow['id_categoria'];
        if ($categoria > 0 && $categoria !== $catSub) {
            $where[] = '1 = 0';
        } else {
            $categoria = $catSub;
            $where[] = 'p.id_categoria = :id_categoria';
            $params[':id_categoria'] = $categoria;
            $where[] = 'p.id_subcategoria = :id_subcategoria';
            $params[':id_subcategoria'] = $subcategoria;
        }
    } else {
        $where[] = '1 = 0';
    }
} elseif ($categoria > 0) {
    $where[] = 'p.id_categoria = :id_categoria';
    $params[':id_categoria'] = $categoria;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$imagePrioritySql = "
    CASE 
        WHEN p.url_imagen IS NOT NULL 
             AND p.url_imagen != '' 
             AND p.url_imagen NOT LIKE '%imagen-no-disponible%' 
        THEN 0 
        ELSE 1 
    END ASC
";

// 3. Configuración del Ordenamiento
// Concatenamos la prioridad de imagen ANTES del orden seleccionado por el usuario
switch ($orden) {
    case 'nombre_az':
        $orderSql = "ORDER BY $imagePrioritySql, p.nombre ASC";
        break;
    case 'nombre_za':
        $orderSql = "ORDER BY $imagePrioritySql, p.nombre DESC";
        break;
    case 'precio_menor':
        $orderSql = "ORDER BY $imagePrioritySql, p.precio ASC";
        break;
    case 'precio_mayor':
        $orderSql = "ORDER BY $imagePrioritySql, p.precio DESC";
        break;
    case 'mas_vendidos':
        $orderSql = "ORDER BY $imagePrioritySql, vendidos DESC, p.nombre ASC";
        break;
    case 'aleatorio':
        $seed = trim((string)($_GET['seed'] ?? ''));
        if ($seed === '' || strlen($seed) > 64 || !preg_match('/^[a-zA-Z0-9_-]+$/', $seed)) {
            http_response_code(400);
            echo json_encode([
                'ok'  => false,
                'msg' => 'Parámetro seed requerido para orden aleatorio (alfanumérico, máx. 64 caracteres)',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $params[':seed'] = $seed;
        $orderSql = "ORDER BY $imagePrioritySql, MD5(CONCAT(p.id_producto, :seed)) ASC";
        break;
    case 'nuevos':
    default:
        $orderSql = "ORDER BY $imagePrioritySql, p.fecha_creacion DESC";
        break;
}

// 4. Query principal
$sqlBase = "
    SELECT 
        p.id_producto,
        p.slug,
        p.nombre,
        p.descripcion,
        p.precio,
        p.descuento_valor,
        p.descuento_tipo,
        p.url_imagen,
        p.stock,
        p.id_asociado,
        a.estado_logistico,
        c.nombre AS categoria,
        p.fecha_creacion,
        COALESCE(SUM(
          CASE 
            WHEN pe.estado IN ('confirmado', 'entregado') THEN pd.cantidad
            ELSE 0
          END
        ), 0) AS vendidos
    FROM producto p
    JOIN categoria c ON c.id_categoria = p.id_categoria
    LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
    LEFT JOIN pedido_detalle pd ON pd.id_producto = p.id_producto
    LEFT JOIN pedido pe ON pe.id_pedido = pd.id_pedido
    {$whereSql}
    GROUP BY 
        p.id_producto,
        p.slug,
        p.nombre,
        p.descripcion,
        p.precio,
        p.descuento_valor,
        p.descuento_tipo,
        p.url_imagen,
        p.stock,
        p.id_asociado,
        a.estado_logistico,
        c.nombre,
        p.fecha_creacion
    {$orderSql}
    LIMIT :limit OFFSET :offset
";

try {
    $stmt = $pdo->prepare($sqlBase);

    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }

    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT); // pedimos 1 extra para saber si hay más
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hasMore = false;
    if (count($rows) > $perPage) {
        $hasMore = true;
        $rows = array_slice($rows, 0, $perPage);
    }

    foreach ($rows as &$row) {
        $idAsoc = (int) ($row['id_asociado'] ?? 0);
        $motivo = ($idAsoc > 0) ? asociado_motivo_solo_programado($pdo, $idAsoc) : null;
        $row['solo_envio_programado'] = ($motivo !== null);
        $row['motivo_solo_programado'] = $motivo;
    }
    unset($row);

    echo json_encode([
        'ok'        => true,
        'page'      => $page,
        'per_page'  => $perPage,
        'has_more'  => $hasMore,
        'next_page' => $hasMore ? $page + 1 : null,
        'productos' => $rows,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'  => false,
        'msg' => 'Error al cargar productos'
    ], JSON_UNESCAPED_UNICODE);
}