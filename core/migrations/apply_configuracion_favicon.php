<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$cols = $pdo->query("SHOW COLUMNS FROM configuracion LIKE 'url_favicon'")->fetch();
if (!$cols) {
    $pdo->exec(
        "ALTER TABLE `configuracion` ADD COLUMN `url_favicon` VARCHAR(255) NULL DEFAULT NULL AFTER `url_logo`"
    );
}

echo json_encode(['ok' => true, 'msg' => 'Columna url_favicon lista'], JSON_UNESCAPED_UNICODE);
