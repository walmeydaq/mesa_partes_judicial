<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$cols = $pdo->query("SHOW COLUMNS FROM guia_punto LIKE 'url_youtube'")->fetch();
if (!$cols) {
    $pdo->exec(
        "ALTER TABLE `guia_punto` ADD COLUMN `url_youtube` varchar(255) DEFAULT NULL AFTER `url_imagen`"
    );
}

echo json_encode(['ok' => true, 'msg' => 'Columna url_youtube lista'], JSON_UNESCAPED_UNICODE);
