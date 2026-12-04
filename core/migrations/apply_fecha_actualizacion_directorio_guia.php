<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function col_exists_fecha(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

foreach (['directorio_afiliados', 'guia_punto'] as $table) {
    if (!col_exists_fecha($pdo, $table, 'fecha_actualizacion')) {
        $pdo->exec(
            "ALTER TABLE `{$table}`
             ADD COLUMN `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
             AFTER `fecha_registro`"
        );
        echo "Columna fecha_actualizacion agregada en {$table}.\n";
    } else {
        echo "Columna fecha_actualizacion ya existe en {$table}.\n";
    }

    $pdo->exec(
        "UPDATE `{$table}` SET `fecha_actualizacion` = `fecha_registro`
         WHERE `fecha_registro` IS NOT NULL"
    );
}

echo "Migración fecha_actualizacion completada.\n";
