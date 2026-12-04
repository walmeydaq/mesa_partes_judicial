<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$st = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'contactos'
       AND COLUMN_NAME = 'asunto'"
);
$st->execute();
$exists = (int) $st->fetchColumn() > 0;

if (!$exists) {
    $pdo->exec(
        'ALTER TABLE `contactos`
         ADD COLUMN `asunto` varchar(200) DEFAULT NULL AFTER `email`'
    );
    echo "Columna contactos.asunto agregada.\n";
} else {
    echo "Columna contactos.asunto ya existe.\n";
}
