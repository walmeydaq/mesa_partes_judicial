-- ============================================================
--  OBSOLETA — Revertida por 2026_06_08_vehiculos_predeterminado_prog.sql
--  MIGRACIÓN: envio_tipos + id_vehiculo_programado
--  Fecha    : 2026-06-08
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Vehículo predeterminado para tipos de envío
--             programados (requiere_confirmacion = 0).
-- ============================================================

START TRANSACTION;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND column_name  = 'id_vehiculo_programado');
SET @sql := IF(@col = 0,
    'ALTER TABLE `envio_tipos`
        ADD COLUMN `id_vehiculo_programado` INT NULL DEFAULT NULL
            COMMENT ''Vehículo asignado para envío programado (requiere_confirmacion=0)''
            AFTER `requiere_confirmacion`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'envio_tipos'
               AND constraint_name = 'fk_envio_tipo_vehiculo_programado');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `envio_tipos`
        ADD CONSTRAINT `fk_envio_tipo_vehiculo_programado`
            FOREIGN KEY (`id_vehiculo_programado`) REFERENCES `vehiculos` (`id_vehiculo`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND index_name   = 'idx_envio_tipos_vehiculo_programado');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `envio_tipos` ADD INDEX `idx_envio_tipos_vehiculo_programado` (`id_vehiculo_programado`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Tipos programados existentes: primer vehículo activo por orden
UPDATE `envio_tipos` et
   SET et.`id_vehiculo_programado` = (
       SELECT v.`id_vehiculo`
         FROM `vehiculos` v
        WHERE v.`estado` = 'activo'
        ORDER BY v.`orden` ASC, v.`id_vehiculo` ASC
        LIMIT 1
   )
 WHERE et.`requiere_confirmacion` = 0
   AND et.`id_vehiculo_programado` IS NULL;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `envio_tipos` DROP FOREIGN KEY `fk_envio_tipo_vehiculo_programado`;
-- ALTER TABLE `envio_tipos` DROP COLUMN `id_vehiculo_programado`;
-- ============================================================
