<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_id_dist_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mp_id_dist_col_exists($pdo, 'marketplace_producto', 'id_distrito')) {
        $pdo->exec(
            'ALTER TABLE `marketplace_producto`
             ADD COLUMN `id_distrito` INT UNSIGNED NULL DEFAULT NULL AFTER `distrito`,
             ADD KEY `idx_marketplace_producto_distrito` (`id_distrito`)'
        );
        echo "Columna id_distrito agregada.\n";
    } else {
        echo "Columna id_distrito ya existe.\n";
    }

    // Rellenar id_distrito cuando el texto coincida con un distrito de Chincha
    if (mp_id_dist_col_exists($pdo, 'marketplace_producto', 'distrito')) {
        $n = $pdo->exec(
            "UPDATE marketplace_producto p
             INNER JOIN distritos d
               ON LOWER(TRIM(d.nombre)) COLLATE utf8mb4_unicode_ci
                = LOWER(TRIM(p.distrito)) COLLATE utf8mb4_unicode_ci
              AND d.id_provincia = (SELECT id_provincia FROM distritos WHERE id_distrito = 1 LIMIT 1)
             SET p.id_distrito = d.id_distrito
             WHERE p.id_distrito IS NULL
               AND p.distrito IS NOT NULL
               AND TRIM(p.distrito) <> ''"
        );
        echo 'Filas con id_distrito enlazado por nombre: ' . (int) $n . ".\n";
    }

    echo "OK marketplace id_distrito.\n";
} catch (Throwable $e) {
    error_log('apply_marketplace_id_distrito: ' . $e->getMessage());
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
