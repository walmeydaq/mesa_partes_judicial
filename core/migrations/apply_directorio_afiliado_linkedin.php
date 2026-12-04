<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_afiliados'
       AND COLUMN_NAME = 'linkedin'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        'ALTER TABLE `directorio_afiliados`
         ADD COLUMN `linkedin` varchar(255) DEFAULT NULL AFTER `youtube`'
    );
    echo "Columna linkedin agregada.\n";
} else {
    echo "Columna linkedin ya existe.\n";
}
