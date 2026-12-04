<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function directorio_bi_col_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'directorio_afiliados'
           AND COLUMN_NAME = ?"
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
}

function directorio_bi_index_exists(PDO $pdo, string $index): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'directorio_afiliados'
           AND INDEX_NAME = ?"
    );
    $st->execute([$index]);
    return (int) $st->fetchColumn() > 0;
}

if (!directorio_bi_col_exists($pdo, 'origen_listado')) {
    $pdo->exec(
        "ALTER TABLE `directorio_afiliados`
         ADD COLUMN `origen_listado` ENUM('directorio','busqueda_internet') NOT NULL DEFAULT 'directorio' AFTER `id_plan`"
    );
    echo "Columna origen_listado agregada.\n";
} else {
    echo "Columna origen_listado ya existe.\n";
}

if (!directorio_bi_col_exists($pdo, 'url_fuente')) {
    $after = directorio_bi_col_exists($pdo, 'enlace_externo') ? ' AFTER `enlace_externo`' : '';
    $pdo->exec(
        'ALTER TABLE `directorio_afiliados`
         ADD COLUMN `url_fuente` VARCHAR(500) NULL DEFAULT NULL' . $after
    );
    echo "Columna url_fuente agregada.\n";
} else {
    echo "Columna url_fuente ya existe.\n";
}

if (!directorio_bi_index_exists($pdo, 'idx_origen_listado')) {
    $pdo->exec('ALTER TABLE `directorio_afiliados` ADD INDEX `idx_origen_listado` (`origen_listado`)');
    echo "Índice idx_origen_listado agregado.\n";
} else {
    echo "Índice idx_origen_listado ya existe.\n";
}

echo "OK directorio_busqueda_internet.\n";
