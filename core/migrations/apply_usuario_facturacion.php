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
    'ruc' => "ADD COLUMN `ruc` varchar(11) DEFAULT NULL AFTER `dni`",
    'razon_social' => "ADD COLUMN `razon_social` varchar(200) DEFAULT NULL AFTER `ruc`",
    'direccion_facturacion' => "ADD COLUMN `direccion_facturacion` varchar(255) DEFAULT NULL AFTER `razon_social`",
];

foreach ($cols as $name => $ddl) {
    if (mig_usuario_col_exists($pdo, $name)) {
        echo "Columna {$name} ya existe.\n";
        continue;
    }
    $pdo->exec('ALTER TABLE `usuario` ' . $ddl);
    echo "Columna {$name} agregada.\n";
}
