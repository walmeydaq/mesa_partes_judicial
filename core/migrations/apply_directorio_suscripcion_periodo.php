<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_suscripcion'
       AND COLUMN_NAME = 'periodo_facturacion'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        "ALTER TABLE `directorio_suscripcion`
         ADD COLUMN `periodo_facturacion` enum('mensual','anual') NOT NULL DEFAULT 'mensual' AFTER `id_plan`"
    );
    echo "Columna periodo_facturacion agregada.\n";
} else {
    echo "Columna periodo_facturacion ya existe.\n";
}
