-- Estado de lanzamiento: fecha/hora de apertura pública
-- Ejecutar una vez en la base de datos del proyecto.

SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'fecha_hora_lanzamiento') = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `fecha_hora_lanzamiento` DATETIME NULL DEFAULT NULL AFTER `modo_sistema`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Incluir valor "lanzamiento" en modo_sistema (ENUM o VARCHAR)
SET @col_type := (
    SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'modo_sistema'
    LIMIT 1
);
SET @sql := IF(
    @col_type IS NOT NULL AND @col_type NOT LIKE '%lanzamiento%',
    'ALTER TABLE `configuracion` MODIFY COLUMN `modo_sistema` ENUM(''produccion'',''mantenimiento'',''lanzamiento'') NOT NULL DEFAULT ''produccion''',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
