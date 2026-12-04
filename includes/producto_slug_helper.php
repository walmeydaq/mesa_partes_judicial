<?php
declare(strict_types=1);

function producto_slug_normalizar(string $texto): string
{
    $texto = trim($texto);
    if ($texto === '') {
        return '';
    }

    $map = [
        'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ä' => 'a', 'Ñ' => 'a', 'Å' => 'a',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Ö' => 'o', 'Õ' => 'o',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ñ' => 'n', 'ñ' => 'n',
        'Ç' => 'c', 'ç' => 'c',
    ];
    $texto = strtr($texto, $map);
    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
    $texto = trim($texto, '-');

    return $texto;
}

function producto_slug_en_uso(PDO $pdo, string $slug, ?int $excluirId = null): bool
{
    $slug = producto_slug_normalizar($slug);
    if ($slug === '') {
        return false;
    }

    if ($excluirId && $excluirId > 0) {
        $stmt = $pdo->prepare('SELECT id_producto FROM producto WHERE slug = :slug AND id_producto != :id LIMIT 1');
        $stmt->execute([':slug' => $slug, ':id' => $excluirId]);
    } else {
        $stmt = $pdo->prepare('SELECT id_producto FROM producto WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
    }

    return (bool)$stmt->fetchColumn();
}

function producto_slug_unico(PDO $pdo, string $base, ?int $excluirId = null): string
{
    $slugBase = producto_slug_normalizar($base);
    if ($slugBase === '') {
        $slugBase = $excluirId && $excluirId > 0 ? ('producto-' . $excluirId) : 'producto';
    }

    $slug = $slugBase;
    $i = 2;
    while (true) {
        if ($excluirId && $excluirId > 0) {
            $stmt = $pdo->prepare('SELECT id_producto FROM producto WHERE slug = :slug AND id_producto != :id LIMIT 1');
            $stmt->execute([':slug' => $slug, ':id' => $excluirId]);
        } else {
            $stmt = $pdo->prepare('SELECT id_producto FROM producto WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
        }
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $slugBase . '-' . $i;
        $i++;
    }
}

function producto_publico_url(array $row, string $baseUrl = ''): string
{
    $slug = trim((string)($row['slug'] ?? ''));
    $id = (int)($row['id_producto'] ?? 0);
    $prefix = rtrim($baseUrl, '/');
    if ($slug !== '') {
        return $prefix . '/producto/' . rawurlencode($slug);
    }
    return $prefix . '/producto.php?id=' . $id;
}

function categoria_slug_unico(PDO $pdo, string $base, ?int $excluirId = null): string
{
    $slugBase = producto_slug_normalizar($base);
    if ($slugBase === '') {
        $slugBase = $excluirId && $excluirId > 0 ? ('categoria-' . $excluirId) : 'categoria';
    }

    $slug = $slugBase;
    $i = 2;
    while (true) {
        if ($excluirId && $excluirId > 0) {
            $stmt = $pdo->prepare('SELECT id_categoria FROM categoria WHERE slug = :slug AND id_categoria != :id LIMIT 1');
            $stmt->execute([':slug' => $slug, ':id' => $excluirId]);
        } else {
            $stmt = $pdo->prepare('SELECT id_categoria FROM categoria WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
        }
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $slugBase . '-' . $i;
        $i++;
    }
}

function subcategoria_slug_unico(PDO $pdo, int $idCategoria, string $base, ?int $excluirId = null): string
{
    $slugBase = producto_slug_normalizar($base);
    if ($slugBase === '') {
        $slugBase = $excluirId && $excluirId > 0 ? ('subcategoria-' . $excluirId) : 'subcategoria';
    }

    $slug = $slugBase;
    $i = 2;
    while (true) {
        if ($excluirId && $excluirId > 0) {
            $stmt = $pdo->prepare('SELECT id_subcategoria FROM subcategoria WHERE id_categoria = :cat AND slug = :slug AND id_subcategoria != :id LIMIT 1');
            $stmt->execute([':cat' => $idCategoria, ':slug' => $slug, ':id' => $excluirId]);
        } else {
            $stmt = $pdo->prepare('SELECT id_subcategoria FROM subcategoria WHERE id_categoria = :cat AND slug = :slug LIMIT 1');
            $stmt->execute([':cat' => $idCategoria, ':slug' => $slug]);
        }
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $slugBase . '-' . $i;
        $i++;
    }
}

function categoria_publica_url(array $categoria, ?array $subcategoria = null, string $baseUrl = ''): string
{
    $prefix = rtrim($baseUrl, '/');
    $catSlug = trim((string)($categoria['slug'] ?? ''));
    $catId = (int)($categoria['id_categoria'] ?? 0);
    if ($catSlug === '') {
        if ($catId > 0) {
            return $prefix . '/catalogo.php?categoria=' . $catId;
        }
        return $prefix . '/catalogo.php';
    }
    if ($subcategoria) {
        $subSlug = trim((string)($subcategoria['slug'] ?? ''));
        $subId = (int)($subcategoria['id_subcategoria'] ?? 0);
        if ($subSlug !== '') {
            return $prefix . '/categoria/' . rawurlencode($catSlug) . '/' . rawurlencode($subSlug);
        }
        if ($subId > 0) {
            return $prefix . '/catalogo.php?categoria=' . $catId . '&subcategoria=' . $subId;
        }
    }
    return $prefix . '/categoria/' . rawurlencode($catSlug);
}

