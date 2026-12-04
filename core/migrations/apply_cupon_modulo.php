<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function cupon_mod_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    return (bool) $st->fetchColumn();
}

if (!cupon_mod_col_exists($pdo, 'directorio_cupon', 'id_cupon')) {
    echo "No existe tabla directorio_cupon\n";
    exit(1);
}

if (!cupon_mod_col_exists($pdo, 'directorio_cupon', 'modulo')) {
    $pdo->exec(
        "ALTER TABLE directorio_cupon
         ADD COLUMN modulo ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio'
           COMMENT 'Módulo donde puede usarse el cupón'
           AFTER estado,
         ADD KEY idx_directorio_cupon_modulo (modulo)"
    );
    echo "OK: columna directorio_cupon.modulo\n";
} else {
    echo "SKIP: directorio_cupon.modulo ya existe\n";
}

echo "Listo apply_cupon_modulo\n";
