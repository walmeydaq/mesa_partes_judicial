<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuario'
       AND COLUMN_NAME = 'vendedor'"
)->fetchColumn();

if ($colExists === 0) {
    echo "Columna usuario.vendedor ya no existe.\n";
    exit(0);
}

$sqlFile = __DIR__ . '/2026_07_10_usuario_quitar_vendedor.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "No se encontró 2026_07_10_usuario_quitar_vendedor.sql\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "SQL vacío\n");
    exit(1);
}

$pdo->exec($sql);
echo "OK: columna usuario.vendedor eliminada.\n";
