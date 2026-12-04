-- ============================================================
--  MIGRACIÓN: vehiculos + columnas `orden` y `predeterminado`
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo :
--    - `orden`         : prioridad para asignación de repartidor
--                        cuando se requiere confirmación.
--    - `predeterminado`: vehículo usado cuando el envío no
--                        requiere confirmación (sólo uno con 1).
-- ============================================================

START TRANSACTION;

-- ----- 1) columna `orden` -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'vehiculos'
                AND column_name  = 'orden');
SET @sql := IF(@col = 0,
    'ALTER TABLE `vehiculos` ADD COLUMN `orden` INT NOT NULL DEFAULT 99 AFTER `descripcion`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 2) columna `predeterminado` -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'vehiculos'
                AND column_name  = 'predeterminado');
SET @sql := IF(@col = 0,
    'ALTER TABLE `vehiculos` ADD COLUMN `predeterminado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `orden`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 3) Setear orden y predeterminado inicial -----
UPDATE `vehiculos` SET `orden` = 1 WHERE `slug` = 'moto';
UPDATE `vehiculos` SET `orden` = 2 WHERE `slug` = 'mototaxi';
UPDATE `vehiculos` SET `orden` = 3 WHERE `slug` = 'auto';
UPDATE `vehiculos` SET `orden` = 4 WHERE `slug` = 'furgoneta';
UPDATE `vehiculos` SET `orden` = 5 WHERE `slug` = 'bicicleta';

-- Garantizamos un único predeterminado: si no hay ninguno, marcamos moto.
SET @hayPred := (SELECT COUNT(*) FROM `vehiculos` WHERE `predeterminado` = 1);
SET @sql := IF(@hayPred = 0,
    'UPDATE `vehiculos` SET `predeterminado` = 1 WHERE `slug` = ''moto'' LIMIT 1',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 4) Índice para consultas ordenadas -----
SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'vehiculos'
                AND index_name   = 'idx_vehiculos_orden');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `vehiculos` ADD INDEX `idx_vehiculos_orden` (`orden`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `vehiculos` DROP COLUMN `orden`, DROP COLUMN `predeterminado`;
-- ============================================================
