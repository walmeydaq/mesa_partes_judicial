<?php
declare(strict_types=1);

ob_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../core/db.php';

$idCategoria = (int)($_GET['categoria'] ?? 0);
$categoriaSlug = trim((string)($_GET['categoria_slug'] ?? ''));
$idSubcategoria = (int)($_GET['subcategoria'] ?? 0);
$subcategoriaSlug = trim((string)($_GET['subcategoria_slug'] ?? ''));

try {
    if ($idCategoria <= 0 && $categoriaSlug !== '') {
        $stmtCat = $pdo->prepare("SELECT id_categoria FROM categoria WHERE slug = :slug AND estado = 'activo' LIMIT 1");
        $stmtCat->execute([':slug' => $categoriaSlug]);
        $idCategoria = (int)($stmtCat->fetchColumn() ?: 0);
    }

    if ($idSubcategoria <= 0 && $subcategoriaSlug !== '') {
        if ($idCategoria > 0) {
            $stmtBySlug = $pdo->prepare("SELECT id_subcategoria FROM subcategoria WHERE id_categoria = :cat AND slug = :slug AND estado = 'activo' LIMIT 1");
            $stmtBySlug->execute([':cat' => $idCategoria, ':slug' => $subcategoriaSlug]);
        } else {
            $stmtBySlug = $pdo->prepare("SELECT id_subcategoria, id_categoria FROM subcategoria WHERE slug = :slug AND estado = 'activo' LIMIT 1");
            $stmtBySlug->execute([':slug' => $subcategoriaSlug]);
        }
        $rowBySlug = $stmtBySlug->fetch(PDO::FETCH_ASSOC);
        if ($rowBySlug) {
            $idSubcategoria = (int)$rowBySlug['id_subcategoria'];
            if ($idCategoria <= 0 && isset($rowBySlug['id_categoria'])) {
                $idCategoria = (int)$rowBySlug['id_categoria'];
            }
        }
    }

    if ($idCategoria <= 0 && $idSubcategoria > 0) {
        $stmtOne = $pdo->prepare(
            "SELECT id_subcategoria, id_categoria, nombre, slug, url_imagen
             FROM subcategoria
             WHERE id_subcategoria = :id AND estado = 'activo'
             LIMIT 1"
        );
        $stmtOne->execute([':id' => $idSubcategoria]);
        $one = $stmtOne->fetch(PDO::FETCH_ASSOC);
        ob_end_clean();
        echo json_encode($one ? [$one] : [], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($idCategoria <= 0) {
        ob_end_clean();
        echo json_encode([], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sql = "SELECT id_subcategoria, id_categoria, nombre, slug, url_imagen
            FROM subcategoria
            WHERE estado = 'activo' AND id_categoria = :id_categoria
            ORDER BY (orden = 0) ASC, orden ASC, nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_categoria' => $idCategoria]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_end_clean();
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([]);
}
