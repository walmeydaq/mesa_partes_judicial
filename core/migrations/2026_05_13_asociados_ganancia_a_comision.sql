-- ============================================================
--  MIGRACIÓN: renombrar `asociados.porcentaje_ganancia` a
--             `asociados.porcentaje_comision`
--  Fecha    : 2026-05-13
--  Requiere : MariaDB 10.0.2+ (idempotente vía information_schema)
--  Notas    : Conserva valores, tipo y default. Si la columna ya
--             fue renombrada, no hace nada.
-- ============================================================

START TRANSACTION;

SET @colNueva := (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE()
                     AND table_name   = 'asociados'
                     AND column_name  = 'porcentaje_comision');

SET @colAnt := (SELECT COUNT(*) FROM information_schema.columns
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'asociados'
                    AND column_name  = 'porcentaje_ganancia');

SET @sql := IF(@colNueva = 0 AND @colAnt > 0,
    'ALTER TABLE `asociados` CHANGE `porcentaje_ganancia` `porcentaje_comision` DECIMAL(5,2) DEFAULT 0.00',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
