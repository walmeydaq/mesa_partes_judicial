<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_visto_admin_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

try {
    $stTable = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stTable->execute(['marketplace_producto']);
    if ((int) $stTable->fetchColumn() === 0) {
        throw new RuntimeException('No existe la tabla marketplace_producto');
    }

    if (!mp_visto_admin_column_exists($pdo, 'marketplace_producto', 'visto_admin')) {
        $pdo->exec(
            'ALTER TABLE `marketplace_producto`
             ADD COLUMN `visto_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `visitas`,
             ADD KEY `idx_marketplace_producto_visto_admin` (`visto_admin`)'
        );
        $n = $pdo->exec(
            'UPDATE `marketplace_producto` SET `visto_admin` = 1 WHERE `visto_admin` = 0'
        );
        echo "Columna visto_admin agregada. Anuncios existentes marcados como vistos: " . (int) $n . ".\n";
    } else {
        echo "Columna visto_admin ya existe.\n";
    }

    echo "OK marketplace visto_admin.\n";
} catch (Throwable $e) {
    error_log('apply_marketplace_visto_admin: ' . $e->getMessage());
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
