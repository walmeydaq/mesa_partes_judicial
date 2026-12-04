<?php
declare(strict_types=1);

ob_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../core/db.php';

try {
    $sqlCat = "SELECT id_categoria, nombre, slug, url_imagen
               FROM categoria
               WHERE estado = 'activo'
               ORDER BY (orden = 0) ASC, orden ASC, nombre ASC
               LIMIT 20";

    $categorias = $pdo->query($sqlCat)->fetchAll(PDO::FETCH_ASSOC);

    if ($categorias === []) {
        ob_end_clean();
        echo json_encode([], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ids = array_column($categorias, 'id_categoria');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sqlSub = "SELECT id_subcategoria, id_categoria, nombre, slug, url_imagen
               FROM subcategoria
               WHERE estado = 'activo' AND id_categoria IN ($placeholders)
               ORDER BY (orden = 0) ASC, orden ASC, nombre ASC";

    $stmtSub = $pdo->prepare($sqlSub);
    $stmtSub->execute(array_map('intval', $ids));
    $subRows = $stmtSub->fetchAll(PDO::FETCH_ASSOC);

    $subsByCat = [];
    foreach ($subRows as $sub) {
        $cid = (int) $sub['id_categoria'];
        if (!isset($subsByCat[$cid])) {
            $subsByCat[$cid] = [];
        }
        $subsByCat[$cid][] = [
            'id_subcategoria' => (int) $sub['id_subcategoria'],
            'nombre' => $sub['nombre'],
            'slug' => $sub['slug'] ?? '',
            'url_imagen' => $sub['url_imagen'] ?? '',
        ];
    }

    foreach ($categorias as &$cat) {
        $cid = (int) $cat['id_categoria'];
        $cat['subcategorias'] = $subsByCat[$cid] ?? [];
    }
    unset($cat);

    ob_end_clean();
    echo json_encode($categorias, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([]);
}
