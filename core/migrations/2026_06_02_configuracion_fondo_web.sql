-- Fondo configurable del sitio público (WebP en img/fondo/)
-- Ejecutar una vez en la base de datos del proyecto.

SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'url_fondo_web') = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `url_fondo_web` VARCHAR(255) NULL DEFAULT ''img/fondo/fondo.webp'' AFTER `url_logo`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'fondo_updated_at') = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `fondo_updated_at` INT UNSIGNED NULL DEFAULT NULL AFTER `url_fondo_web`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `configuracion`
SET `url_fondo_web` = COALESCE(NULLIF(TRIM(`url_fondo_web`), ''), 'img/fondo/fondo.webp')
WHERE `id` = 1;
