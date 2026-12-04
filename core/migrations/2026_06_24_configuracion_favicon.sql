-- Icono / favicon del sitio web (ruta relativa en img/)
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'url_favicon') = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `url_favicon` VARCHAR(255) NULL DEFAULT NULL AFTER `url_logo`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
