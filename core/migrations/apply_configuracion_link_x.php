<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$cols = $pdo->query('SHOW COLUMNS FROM configuracion')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('link_x', $cols, true)) {
    $pdo->exec(
        "ALTER TABLE `configuracion`
            ADD COLUMN `link_x` VARCHAR(255) NULL DEFAULT NULL AFTER `link_youtube`"
    );
    echo "Columna link_x agregada.\n";
} else {
    echo "Columna link_x ya existe.\n";
}

echo "OK configuracion link_x.\n";
