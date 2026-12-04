<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$st = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuario'
       AND COLUMN_NAME = 'whatsapp'"
);
$st->execute();
$exists = (int) $st->fetchColumn() > 0;

if (!$exists) {
    $pdo->exec('ALTER TABLE `usuario` ADD COLUMN `whatsapp` varchar(20) DEFAULT NULL AFTER `telefono`');
    echo "Columna whatsapp agregada.\n";
} else {
    echo "Columna whatsapp ya existe.\n";
}

$updated = $pdo->exec(
    "UPDATE `usuario`
        SET `whatsapp` = `telefono`
      WHERE (`whatsapp` IS NULL OR TRIM(`whatsapp`) = '')
        AND `telefono` IS NOT NULL
        AND TRIM(`telefono`) <> ''"
);
echo 'Backfill whatsapp desde telefono: ' . (int) $updated . " filas.\n";
