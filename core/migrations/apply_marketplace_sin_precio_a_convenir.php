<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_sin_ac_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

function mp_sin_ac_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mp_sin_ac_table_exists($pdo, 'marketplace_producto')) {
        echo "Tabla marketplace_producto no existe; nada que migrar.\n";
        exit(0);
    }

    $n = $pdo->exec('UPDATE `marketplace_producto` SET `precio` = 0 WHERE `precio` IS NULL');
    echo 'Precios NULL normalizados a 0: ' . (int) $n . " filas.\n";

    $pdo->exec('ALTER TABLE `marketplace_producto` MODIFY COLUMN `precio` DECIMAL(10,2) NOT NULL DEFAULT 0');
    echo "Columna precio ahora NOT NULL.\n";

    if (mp_sin_ac_column_exists($pdo, 'marketplace_producto', 'precio_a_convenir')) {
        $pdo->exec('ALTER TABLE `marketplace_producto` DROP COLUMN `precio_a_convenir`');
        echo "Columna precio_a_convenir eliminada.\n";
    } else {
        echo "Columna precio_a_convenir ya no existe.\n";
    }

    echo "OK marketplace sin precio a convenir.\n";
} catch (Throwable $e) {
    error_log('apply_marketplace_sin_precio_a_convenir: ' . $e->getMessage());
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
