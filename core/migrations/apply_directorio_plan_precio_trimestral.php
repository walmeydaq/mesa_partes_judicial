<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_plan'
       AND COLUMN_NAME = 'precio_trimestral'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        'ALTER TABLE `directorio_plan`
         ADD COLUMN `precio_trimestral` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `precio_mensual`'
    );
    echo "Columna precio_trimestral agregada.\n";
} else {
    echo "Columna precio_trimestral ya existe.\n";
}
