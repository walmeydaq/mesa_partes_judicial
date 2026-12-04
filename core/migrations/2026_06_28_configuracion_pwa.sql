-- PWA: configuración en admin + tabla de instalaciones
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'pwa_activo') = 0,
    'ALTER TABLE `configuracion`
        ADD COLUMN `pwa_activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `url_favicon`,
        ADD COLUMN `url_pwa_icon` VARCHAR(255) NULL DEFAULT NULL AFTER `pwa_activo`,
        ADD COLUMN `url_pwa_splash` VARCHAR(255) NULL DEFAULT NULL AFTER `url_pwa_icon`,
        ADD COLUMN `pwa_assets_updated_at` INT UNSIGNED NULL DEFAULT NULL AFTER `url_pwa_splash`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pwa_instalacion` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_hash` CHAR(64) NOT NULL,
  `id_usuario` INT UNSIGNED NULL DEFAULT NULL,
  `plataforma` VARCHAR(20) NOT NULL DEFAULT 'otro',
  `origen` ENUM('appinstalled','standalone') NOT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pwa_device` (`device_hash`),
  KEY `idx_pwa_creado` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
