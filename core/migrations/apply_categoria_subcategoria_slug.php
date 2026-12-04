<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

/**
 * Aplica columnas slug en categoria/subcategoria y backfill.
 * Ejecutar: php core/migrations/apply_categoria_subcategoria_slug.php
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/producto_slug_helper.php';

function tabla_tiene_columna(PDO $pdo, string $tabla, string $columna): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND COLUMN_NAME = :col'
    );
    $stmt->execute([':tabla' => $tabla, ':col' => $columna]);
    return (int)$stmt->fetchColumn() > 0;
}

function tabla_tiene_indice(PDO $pdo, string $tabla, string $indice): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND INDEX_NAME = :idx'
    );
    $stmt->execute([':tabla' => $tabla, ':idx' => $indice]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    if (!tabla_tiene_columna($pdo, 'categoria', 'slug')) {
        $pdo->exec('ALTER TABLE `categoria` ADD COLUMN `slug` VARCHAR(180) NULL AFTER `nombre`');
        echo "Columna categoria.slug creada.\n";
    } else {
        echo "Columna categoria.slug ya existe.\n";
    }

    if (!tabla_tiene_columna($pdo, 'subcategoria', 'slug')) {
        $pdo->exec('ALTER TABLE `subcategoria` ADD COLUMN `slug` VARCHAR(180) NULL AFTER `nombre`');
        echo "Columna subcategoria.slug creada.\n";
    } else {
        echo "Columna subcategoria.slug ya existe.\n";
    }

    $stmtCat = $pdo->query('SELECT id_categoria, nombre, slug FROM categoria ORDER BY id_categoria ASC');
    $categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);
    $catActualizadas = 0;
    foreach ($categorias as $cat) {
        $id = (int)$cat['id_categoria'];
        $slugActual = trim((string)($cat['slug'] ?? ''));
        if ($slugActual === '') {
            $slug = categoria_slug_unico($pdo, (string)$cat['nombre'], $id);
            $upd = $pdo->prepare('UPDATE categoria SET slug = :slug WHERE id_categoria = :id');
            $upd->execute([':slug' => $slug, ':id' => $id]);
            $catActualizadas++;
        }
    }
    echo "Categorías con slug asignado: {$catActualizadas}\n";

    $stmtSub = $pdo->query('SELECT id_subcategoria, id_categoria, nombre, slug FROM subcategoria ORDER BY id_subcategoria ASC');
    $subcategorias = $stmtSub->fetchAll(PDO::FETCH_ASSOC);
    $subActualizadas = 0;
    foreach ($subcategorias as $sub) {
        $id = (int)$sub['id_subcategoria'];
        $idCat = (int)$sub['id_categoria'];
        $slugActual = trim((string)($sub['slug'] ?? ''));
        if ($slugActual === '') {
            $slug = subcategoria_slug_unico($pdo, $idCat, (string)$sub['nombre'], $id);
            $upd = $pdo->prepare('UPDATE subcategoria SET slug = :slug WHERE id_subcategoria = :id');
            $upd->execute([':slug' => $slug, ':id' => $id]);
            $subActualizadas++;
        }
    }
    echo "Subcategorías con slug asignado: {$subActualizadas}\n";

    if (!tabla_tiene_indice($pdo, 'categoria', 'uq_categoria_slug')) {
        $pdo->exec('ALTER TABLE `categoria` ADD UNIQUE KEY `uq_categoria_slug` (`slug`)');
        echo "Índice uq_categoria_slug creado.\n";
    } else {
        echo "Índice uq_categoria_slug ya existe.\n";
    }

    if (!tabla_tiene_indice($pdo, 'subcategoria', 'uq_subcategoria_categoria_slug')) {
        $pdo->exec('ALTER TABLE `subcategoria` ADD UNIQUE KEY `uq_subcategoria_categoria_slug` (`id_categoria`, `slug`)');
        echo "Índice uq_subcategoria_categoria_slug creado.\n";
    } else {
        echo "Índice uq_subcategoria_categoria_slug ya existe.\n";
    }

    echo "Migración completada correctamente.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
