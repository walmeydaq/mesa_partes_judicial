<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_afiliados'
       AND COLUMN_NAME = 'celular'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        'ALTER TABLE `directorio_afiliados`
         ADD COLUMN `celular` varchar(20) DEFAULT NULL AFTER `whatsapp`'
    );
    echo "Columna celular agregada.\n";
} else {
    echo "Columna celular ya existe.\n";
}
