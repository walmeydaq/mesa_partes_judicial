<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$cols = $pdo->query('SHOW COLUMNS FROM configuracion')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('link_youtube', $cols, true)) {
    $pdo->exec(
        "ALTER TABLE `configuracion`
            ADD COLUMN `link_youtube` VARCHAR(255) NULL DEFAULT NULL AFTER `link_tiktok`"
    );
}

echo json_encode(['ok' => true, 'msg' => 'Columna link_youtube lista'], JSON_UNESCAPED_UNICODE);
