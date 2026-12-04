<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$cols = ['pwa_activo', 'url_pwa_icon', 'url_pwa_splash', 'pwa_assets_updated_at'];
$existing = $pdo->query("SHOW COLUMNS FROM configuracion")->fetchAll(PDO::FETCH_COLUMN);
$missing = array_diff($cols, $existing);

if (in_array('pwa_activo', $missing, true)) {
    $pdo->exec(
        "ALTER TABLE `configuracion`
            ADD COLUMN `pwa_activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `url_favicon`,
            ADD COLUMN `url_pwa_icon` VARCHAR(255) NULL DEFAULT NULL AFTER `pwa_activo`,
            ADD COLUMN `url_pwa_splash` VARCHAR(255) NULL DEFAULT NULL AFTER `url_pwa_icon`,
            ADD COLUMN `pwa_assets_updated_at` INT UNSIGNED NULL DEFAULT NULL AFTER `url_pwa_splash`"
    );
}

$tableExists = (bool) $pdo->query(
    "SHOW TABLES LIKE 'pwa_instalacion'"
)->fetchColumn();

if (!$tableExists) {
    $pdo->exec(
        "CREATE TABLE `pwa_instalacion` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `device_hash` CHAR(64) NOT NULL,
          `id_usuario` INT UNSIGNED NULL DEFAULT NULL,
          `plataforma` VARCHAR(20) NOT NULL DEFAULT 'otro',
          `origen` ENUM('appinstalled','standalone') NOT NULL,
          `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uk_pwa_device` (`device_hash`),
          KEY `idx_pwa_creado` (`creado_en`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

echo json_encode(['ok' => true, 'msg' => 'PWA: columnas y tabla pwa_instalacion listas'], JSON_UNESCAPED_UNICODE);
