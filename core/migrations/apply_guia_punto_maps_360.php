<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$cols = $pdo->query("SHOW COLUMNS FROM guia_punto LIKE 'url_maps_360'")->fetch();
if (!$cols) {
    $pdo->exec(
        "ALTER TABLE `guia_punto` ADD COLUMN `url_maps_360` varchar(1024) DEFAULT NULL AFTER `url_youtube`"
    );
}

echo json_encode(['ok' => true, 'msg' => 'Columna url_maps_360 lista'], JSON_UNESCAPED_UNICODE);
