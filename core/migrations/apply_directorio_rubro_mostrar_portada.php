<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_rubro'
       AND COLUMN_NAME = 'mostrar_portada'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        "ALTER TABLE `directorio_rubro`
         ADD COLUMN `mostrar_portada` tinyint(1) NOT NULL DEFAULT 1
         COMMENT '1 = mostrar chip/icono en portada'
         AFTER `estado`"
    );
    echo "Columna mostrar_portada agregada.\n";
} else {
    echo "Columna mostrar_portada ya existe.\n";
}

echo "Migración directorio_rubro mostrar_portada completada.\n";
