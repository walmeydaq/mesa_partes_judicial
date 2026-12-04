<?php
declare(strict_types=1);

/**
 * Comunidad: plazo de pago (7 días) y fecha de último aviso por correo.
 */
require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function comu_plazo_col_exists(PDO $pdo, string $table, string $col): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $col]);
    return (bool) $st->fetchColumn();
}

if (!comu_plazo_col_exists($pdo, 'comunidad_membresia', 'fecha_limite_pago')) {
    $pdo->exec(
        'ALTER TABLE `comunidad_membresia`
         ADD COLUMN `fecha_limite_pago` DATE DEFAULT NULL AFTER `id_cupon`'
    );
    echo "OK: comunidad_membresia.fecha_limite_pago\n";
} else {
    echo "Skip: comunidad_membresia.fecha_limite_pago ya existe\n";
}

if (!comu_plazo_col_exists($pdo, 'comunidad_membresia', 'fecha_aviso_pago')) {
    $after = comu_plazo_col_exists($pdo, 'comunidad_membresia', 'fecha_limite_pago')
        ? 'AFTER `fecha_limite_pago`'
        : 'AFTER `id_cupon`';
    $pdo->exec(
        "ALTER TABLE `comunidad_membresia`
         ADD COLUMN `fecha_aviso_pago` DATETIME DEFAULT NULL {$after}"
    );
    echo "OK: comunidad_membresia.fecha_aviso_pago\n";
} else {
    echo "Skip: comunidad_membresia.fecha_aviso_pago ya existe\n";
}

$n = $pdo->exec(
    "UPDATE `comunidad_membresia`
     SET `fecha_limite_pago` = DATE_ADD(DATE(`fecha_registro`), INTERVAL 7 DAY)
     WHERE `estado` = 'pendiente' AND `fecha_limite_pago` IS NULL"
);
echo 'OK: backfill fecha_limite_pago pendientes (' . (int) $n . " filas)\n";
echo "Migración comunidad_plazo_pago aplicada.\n";
