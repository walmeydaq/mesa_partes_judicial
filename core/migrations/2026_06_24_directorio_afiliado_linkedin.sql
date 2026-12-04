-- LinkedIn en afiliados del directorio
-- Rollback: ALTER TABLE directorio_afiliados DROP COLUMN linkedin;

SET @col_linkedin := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'directorio_afiliados'
      AND COLUMN_NAME = 'linkedin'
);

SET @sql := IF(@col_linkedin = 0,
    'ALTER TABLE `directorio_afiliados` ADD COLUMN `linkedin` varchar(255) DEFAULT NULL AFTER `youtube`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
