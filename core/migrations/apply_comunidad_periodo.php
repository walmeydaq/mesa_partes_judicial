<?php
declare(strict_types=1);

/**
 * Comunidad: precio mensual + periodo en pago/membresía.
 */
require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function comu_periodo_col_exists(PDO $pdo, string $table, string $col): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $col]);
    return (bool) $st->fetchColumn();
}

if (!comu_periodo_col_exists($pdo, 'configuracion', 'comunidad_precio_mensual')) {
    $pdo->exec(
        'ALTER TABLE `configuracion`
         ADD COLUMN `comunidad_precio_mensual` DECIMAL(10,2) NOT NULL DEFAULT 0.00
         AFTER `comunidad_precio_anual`'
    );
    echo "OK: configuracion.comunidad_precio_mensual\n";
} else {
    echo "Skip: configuracion.comunidad_precio_mensual ya existe\n";
}

if (!comu_periodo_col_exists($pdo, 'comunidad_pago', 'periodo')) {
    $pdo->exec(
        "ALTER TABLE `comunidad_pago`
         ADD COLUMN `periodo` ENUM('mensual','anual') NOT NULL DEFAULT 'anual'
         AFTER `id_usuario`"
    );
    echo "OK: comunidad_pago.periodo\n";
} else {
    echo "Skip: comunidad_pago.periodo ya existe\n";
}

if (!comu_periodo_col_exists($pdo, 'comunidad_membresia', 'periodo')) {
    $pdo->exec(
        "ALTER TABLE `comunidad_membresia`
         ADD COLUMN `periodo` ENUM('mensual','anual') DEFAULT NULL
         AFTER `estado`"
    );
    echo "OK: comunidad_membresia.periodo\n";
} else {
    echo "Skip: comunidad_membresia.periodo ya existe\n";
}

$n = $pdo->exec(
    "UPDATE `comunidad_membresia`
     SET `periodo` = 'anual'
     WHERE `estado` = 'activo' AND `periodo` IS NULL"
);
echo 'OK: backfill membresia.periodo anual (' . (int) $n . " filas)\n";
echo "Migración comunidad_periodo aplicada.\n";
