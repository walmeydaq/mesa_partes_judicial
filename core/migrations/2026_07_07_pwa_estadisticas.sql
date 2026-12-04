-- PWA: navegador en instalaciones + tabla de aperturas (app instalada)
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pwa_instalacion' AND COLUMN_NAME = 'navegador') = 0,
    'ALTER TABLE `pwa_instalacion`
        ADD COLUMN `navegador` VARCHAR(40) NULL DEFAULT NULL AFTER `plataforma`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pwa_apertura` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_hash` CHAR(64) NOT NULL,
  `id_usuario` INT UNSIGNED NULL DEFAULT NULL,
  `plataforma` VARCHAR(20) NOT NULL DEFAULT 'otro',
  `navegador` VARCHAR(40) NULL DEFAULT NULL,
  `abierto_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pwa_apertura_fecha` (`abierto_en`),
  KEY `idx_pwa_apertura_device` (`device_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
