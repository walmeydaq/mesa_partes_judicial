-- ============================================================
--  MIGRACION: agregar `color_vehiculo` a `repartidores`
--  Fecha    : 2026-05-13
--  Requiere : MariaDB 10.0.2+ (idempotente vía information_schema)
-- ============================================================

START TRANSACTION;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'repartidores'
                AND column_name  = 'color_vehiculo');
SET @sql := IF(@col = 0,
    'ALTER TABLE `repartidores` ADD COLUMN `color_vehiculo` VARCHAR(50) NULL AFTER `placa`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
