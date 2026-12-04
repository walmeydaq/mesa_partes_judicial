<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$cols = $pdo->query("SHOW COLUMNS FROM pwa_instalacion")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('navegador', $cols, true)) {
    $pdo->exec(
        'ALTER TABLE `pwa_instalacion`
            ADD COLUMN `navegador` VARCHAR(40) NULL DEFAULT NULL AFTER `plataforma`'
    );
}

$tableExists = (bool) $pdo->query("SHOW TABLES LIKE 'pwa_apertura'")->fetchColumn();
if (!$tableExists) {
    $pdo->exec(
        "CREATE TABLE `pwa_apertura` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `device_hash` CHAR(64) NOT NULL,
          `id_usuario` INT UNSIGNED NULL DEFAULT NULL,
          `plataforma` VARCHAR(20) NOT NULL DEFAULT 'otro',
          `navegador` VARCHAR(40) NULL DEFAULT NULL,
          `abierto_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_pwa_apertura_fecha` (`abierto_en`),
          KEY `idx_pwa_apertura_device` (`device_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

echo json_encode(['ok' => true, 'msg' => 'PWA: navegador y tabla pwa_apertura listas'], JSON_UNESCAPED_UNICODE);
