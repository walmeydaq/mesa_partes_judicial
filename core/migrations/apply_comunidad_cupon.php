<?php
declare(strict_types=1);

/**
 * Comunidad: columnas de cupón en membresía/pago + método 'cupon'.
 */
require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function comu_cupon_col_exists(PDO $pdo, string $table, string $col): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $col]);
    return (bool) $st->fetchColumn();
}

if (!comu_cupon_col_exists($pdo, 'comunidad_membresia', 'id_cupon')) {
    $pdo->exec('ALTER TABLE `comunidad_membresia` ADD COLUMN `id_cupon` INT(11) DEFAULT NULL AFTER `fecha_fin`');
    echo "OK: comunidad_membresia.id_cupon\n";
} else {
    echo "Skip: comunidad_membresia.id_cupon ya existe\n";
}

foreach (
    [
        'precio_lista' => "`precio_lista` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monto`",
        'descuento' => "`descuento` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `precio_lista`",
        'id_cupon' => "`id_cupon` INT(11) DEFAULT NULL AFTER `descuento`",
    ] as $col => $def
) {
    if (!comu_cupon_col_exists($pdo, 'comunidad_pago', $col)) {
        $pdo->exec("ALTER TABLE `comunidad_pago` ADD COLUMN {$def}");
        echo "OK: comunidad_pago.{$col}\n";
    } else {
        echo "Skip: comunidad_pago.{$col} ya existe\n";
    }
}

$colMetodo = $pdo->query("SHOW COLUMNS FROM comunidad_pago LIKE 'pago_metodo'")->fetch(PDO::FETCH_ASSOC);
$type = (string) ($colMetodo['Type'] ?? '');
if ($type !== '' && stripos($type, "'cupon'") === false) {
    $pdo->exec("ALTER TABLE `comunidad_pago` MODIFY COLUMN `pago_metodo` ENUM('yape','plin','cupon') NOT NULL");
    echo "OK: comunidad_pago.pago_metodo incluye 'cupon'\n";
} else {
    echo "Skip: comunidad_pago.pago_metodo ya incluye cupon (o no existe)\n";
}

echo "Migración comunidad_cupon aplicada.\n";
