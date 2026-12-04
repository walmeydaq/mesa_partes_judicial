<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function mig_usuario_col_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'usuario'
           AND COLUMN_NAME = ?"
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
}

$cols = [
    'tipo_comprobante' => "ADD COLUMN `tipo_comprobante` enum('boleta','factura') DEFAULT NULL AFTER `direccion_facturacion`",
    'facturacion_dni' => "ADD COLUMN `facturacion_dni` char(8) DEFAULT NULL AFTER `tipo_comprobante`",
    'facturacion_nombres' => "ADD COLUMN `facturacion_nombres` varchar(100) DEFAULT NULL AFTER `facturacion_dni`",
    'facturacion_apellidos' => "ADD COLUMN `facturacion_apellidos` varchar(100) DEFAULT NULL AFTER `facturacion_nombres`",
];

foreach ($cols as $name => $ddl) {
    if (mig_usuario_col_exists($pdo, $name)) {
        echo "Columna {$name} ya existe.\n";
        continue;
    }
    $pdo->exec('ALTER TABLE `usuario` ' . $ddl);
    echo "Columna {$name} agregada.\n";
}

// Inferir tipo si ya había RUC guardado
try {
    $pdo->exec(
        "UPDATE usuario
         SET tipo_comprobante = 'factura'
         WHERE tipo_comprobante IS NULL
           AND ruc IS NOT NULL
           AND TRIM(ruc) <> ''"
    );
} catch (Throwable $e) {
    /* ignore */
}
