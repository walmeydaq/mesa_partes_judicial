-- ============================================================
--  MIGRACIÓN: vehiculos + predeterminado_prog
--             envio_tipos - revertir id_vehiculo_programado
--  Fecha    : 2026-06-08
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Vehículo con predeterminado_prog = 1 se asigna
--             a tipos de envío programados (inmediato=0).
-- ============================================================

START TRANSACTION;

-- ----- 1) Revertir campo en envio_tipos -----
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'envio_tipos'
               AND constraint_name = 'fk_envio_tipo_vehiculo_programado');
SET @sql := IF(@fk > 0,
    'ALTER TABLE `envio_tipos` DROP FOREIGN KEY `fk_envio_tipo_vehiculo_programado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND index_name   = 'idx_envio_tipos_vehiculo_programado');
SET @sql := IF(@idx > 0,
    'ALTER TABLE `envio_tipos` DROP INDEX `idx_envio_tipos_vehiculo_programado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND column_name  = 'id_vehiculo_programado');
SET @sql := IF(@col > 0,
    'ALTER TABLE `envio_tipos` DROP COLUMN `id_vehiculo_programado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 2) Columna predeterminado_prog en vehiculos -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'vehiculos'
                AND column_name  = 'predeterminado_prog');
SET @sql := IF(@col = 0,
    'ALTER TABLE `vehiculos`
        ADD COLUMN `predeterminado_prog` TINYINT(1) NOT NULL DEFAULT 0
            COMMENT ''Vehículo asignado a envíos programados (inmediato=0)''
            AFTER `predeterminado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Un solo predeterminado_prog: copiar desde predeterminado si no hay ninguno
SET @hayProg := (SELECT COUNT(*) FROM `vehiculos` WHERE `predeterminado_prog` = 1);
SET @sql := IF(@hayProg = 0,
    'UPDATE `vehiculos` SET `predeterminado_prog` = 1 WHERE `predeterminado` = 1 LIMIT 1',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @hayProg2 := (SELECT COUNT(*) FROM `vehiculos` WHERE `predeterminado_prog` = 1);
SET @sql := IF(@hayProg2 = 0,
    'UPDATE `vehiculos` SET `predeterminado_prog` = 1 WHERE `slug` = ''moto'' LIMIT 1',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'vehiculos'
                AND index_name   = 'idx_vehiculos_predeterminado_prog');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `vehiculos` ADD INDEX `idx_vehiculos_predeterminado_prog` (`predeterminado_prog`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `vehiculos` DROP COLUMN `predeterminado_prog`;
-- ============================================================
