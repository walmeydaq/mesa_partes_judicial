<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colType = (string) $pdo->query(
    "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_suscripcion'
       AND COLUMN_NAME = 'periodo_facturacion'
     LIMIT 1"
)->fetchColumn();

if ($colType === '') {
    $pdo->exec(
        "ALTER TABLE `directorio_suscripcion`
         ADD COLUMN `periodo_facturacion` enum('mensual','trimestral','anual') NOT NULL DEFAULT 'mensual' AFTER `id_plan`"
    );
    echo "Columna periodo_facturacion agregada con trimestral.\n";
    exit(0);
}

if (stripos($colType, 'trimestral') === false) {
    $pdo->exec(
        "ALTER TABLE `directorio_suscripcion`
         MODIFY COLUMN `periodo_facturacion` enum('mensual','trimestral','anual') NOT NULL DEFAULT 'mensual'"
    );
    echo "ENUM periodo_facturacion ampliado con trimestral.\n";
} else {
    echo "ENUM periodo_facturacion ya incluye trimestral.\n";
}
