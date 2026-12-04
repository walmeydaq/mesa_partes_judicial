-- ============================================================
--  MIGRACIÓN: envio_tipos + columna `requiere_confirmacion` (renombrada a `inmediato` en 2026_06_08)
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Indica si el tipo de envío necesita verificación
--             de repartidor disponible (1) o usa vehículo
--             predeterminado (0).
-- ============================================================

START TRANSACTION;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND column_name  = 'requiere_confirmacion');
SET @sql := IF(@col = 0,
    'ALTER TABLE `envio_tipos` ADD COLUMN `requiere_confirmacion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `descripcion_envio`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Por defecto: Flash (entrega rápida) sí requiere confirmación,
-- los demás pueden manejarse con vehículo predeterminado.
UPDATE `envio_tipos` SET `requiere_confirmacion` = 1 WHERE `nombre` = 'Flash';

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `envio_tipos` DROP COLUMN `requiere_confirmacion`;
-- ============================================================
