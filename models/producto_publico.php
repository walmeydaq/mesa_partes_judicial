<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/producto_slug_helper.php';

/**
 * Fila de producto visible públicamente (mismas reglas que models/producto_ficha.php).
 *
 * @return array<string,mixed>|null
 */
function producto_publico_fila_por_id(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $sql = "SELECT 
                p.id_producto,
                p.id_categoria,
                p.id_subcategoria,
                p.slug,
                p.nombre,
                p.id_interno,
                p.precio,
                p.descuento_valor,
                p.descuento_tipo,
                p.url_imagen,
                p.descripcion,
                p.stock,
                p.visitas,
                c.nombre AS categoria,
                c.slug AS categoria_slug,
                sc.nombre AS subcategoria,
                sc.slug AS subcategoria_slug
            FROM producto p
            JOIN categoria c ON c.id_categoria = p.id_categoria
            LEFT JOIN subcategoria sc ON sc.id_subcategoria = p.id_subcategoria AND sc.estado = 'activo'
            WHERE p.id_producto = ?
                AND p.estado = 'activo'
                AND c.estado = 'activo'
                AND p.url_imagen IS NOT NULL
                AND p.url_imagen != ''
                AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
                AND p.stock > 1
                AND p.precio > 0";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * Fila de producto visible públicamente por slug.
 *
 * @return array<string,mixed>|null
 */
function producto_publico_fila_por_slug(PDO $pdo, string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $sql = "SELECT
                p.id_producto,
                p.id_categoria,
                p.id_subcategoria,
                p.slug,
                p.nombre,
                p.id_interno,
                p.precio,
                p.descuento_valor,
                p.descuento_tipo,
                p.url_imagen,
                p.descripcion,
                p.stock,
                p.visitas,
                c.nombre AS categoria,
                c.slug AS categoria_slug,
                sc.nombre AS subcategoria,
                sc.slug AS subcategoria_slug
            FROM producto p
            JOIN categoria c ON c.id_categoria = p.id_categoria
            LEFT JOIN subcategoria sc ON sc.id_subcategoria = p.id_subcategoria AND sc.estado = 'activo'
            WHERE p.slug = ?
                AND p.estado = 'activo'
                AND c.estado = 'activo'
                AND p.url_imagen IS NOT NULL
                AND p.url_imagen != ''
                AND p.url_imagen NOT LIKE '%imagen-no-disponible%'
                AND p.stock > 1
                AND p.precio > 0";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * Precio final con descuento (misma lógica que normalizarProducto en producto.js).
 */
function producto_publico_precio_final(array $row): float
{
    $precioOriginal = (float) ($row['precio'] ?? 0);
    $descVal = (float) ($row['descuento_valor'] ?? 0);
    $descTipo = $row['descuento_tipo'] ?? 'ninguno';

    if ($descTipo === 'soles') {
        return max(0.0, $precioOriginal - $descVal);
    }
    if ($descTipo === 'porcentaje') {
        return max(0.0, $precioOriginal - ($precioOriginal * ($descVal / 100)));
    }

    return $precioOriginal;
}

/**
 * Graph JSON-LD (Product + BreadcrumbList) para la ficha.
 *
 * @return array<string,mixed>
 */
function producto_publico_schema_org_graph(array $row, string $baseUrl, string $siteTitle): array
{
    $baseUrl = rtrim($baseUrl, '/');
    $price = round(producto_publico_precio_final($row), 2);
    $productUrl = producto_publico_url($row, $baseUrl);

    $imgPath = ltrim((string) ($row['url_imagen'] ?? ''), '/');
    $imgAbs = $imgPath !== '' ? ($baseUrl . '/' . $imgPath) : '';

    $desc = strip_tags((string) ($row['descripcion'] ?? ''));
    if (function_exists('mb_substr')) {
        $desc = mb_substr($desc, 0, 5000, 'UTF-8');
    } else {
        $desc = substr($desc, 0, 5000);
    }

    $stock = (int) ($row['stock'] ?? 0);
    $availability = $stock > 0
        ? 'https://schema.org/InStock'
        : 'https://schema.org/OutOfStock';

    $product = [
        '@type' => 'Product',
        '@id' => $productUrl . '#product',
        'name' => (string) ($row['nombre'] ?? ''),
        'description' => $desc,
        'url' => $productUrl,
    ];

    if ($imgAbs !== '') {
        $product['image'] = [$imgAbs];
    }
    if (!empty($row['id_interno'])) {
        $product['sku'] = (string) $row['id_interno'];
    }

    $product['offers'] = [
        '@type' => 'Offer',
        'url' => $productUrl,
        'priceCurrency' => 'PEN',
        'price' => (string) $price,
        'availability' => $availability,
        'itemCondition' => 'https://schema.org/NewCondition',
    ];

    $product['brand'] = [
        '@type' => 'Brand',
        'name' => $siteTitle !== '' ? $siteTitle : 'Tienda',
    ];

    $crumbs = [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Inicio',
            'item' => $baseUrl . '/index.php',
        ],
    ];
    $pos = 2;
    if (!empty($row['id_categoria']) && !empty($row['categoria'])) {
        $categoriaUrl = categoria_publica_url([
            'id_categoria' => (int) $row['id_categoria'],
            'slug' => (string) ($row['categoria_slug'] ?? ''),
        ], null, $baseUrl);
        $crumbs[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => (string) $row['categoria'],
            'item' => $categoriaUrl,
        ];
    }
    if (!empty($row['id_subcategoria']) && !empty($row['subcategoria'])) {
        $subcategoriaUrl = categoria_publica_url(
            [
                'id_categoria' => (int) $row['id_categoria'],
                'slug' => (string) ($row['categoria_slug'] ?? ''),
            ],
            [
                'id_subcategoria' => (int) $row['id_subcategoria'],
                'slug' => (string) ($row['subcategoria_slug'] ?? ''),
            ],
            $baseUrl
        );
        $crumbs[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => (string) $row['subcategoria'],
            'item' => $subcategoriaUrl,
        ];
    }
    $crumbs[] = [
        '@type' => 'ListItem',
        'position' => $pos,
        'name' => (string) ($row['nombre'] ?? ''),
        'item' => $productUrl,
    ];

    $breadcrumb = [
        '@type' => 'BreadcrumbList',
        '@id' => $productUrl . '#breadcrumb',
        'itemListElement' => $crumbs,
    ];

    return [
        '@context' => 'https://schema.org',
        '@graph' => [$product, $breadcrumb],
    ];
}
