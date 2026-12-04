-- ============================================================
--  MIGRACIÓN: envio_tipos — renombrar requiere_confirmacion → inmediato
--  Fecha    : 2026-06-08
--  Requiere : MariaDB 10.0.2+
--  Objetivo : inmediato = 1 → envío inmediato (Flash, repartidor).
--             inmediato = 0 → envío programado.
-- ============================================================

START TRANSACTION;

SET @old := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND column_name  = 'requiere_confirmacion');
SET @new := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'envio_tipos'
                AND column_name  = 'inmediato');
SET @sql := IF(@old > 0 AND @new = 0,
    'ALTER TABLE `envio_tipos`
        CHANGE COLUMN `requiere_confirmacion` `inmediato` TINYINT(1) NOT NULL DEFAULT 0
            COMMENT ''1=envío inmediato, 0=envío programado''',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `envio_tipos`
--     CHANGE COLUMN `inmediato` `requiere_confirmacion` TINYINT(1) NOT NULL DEFAULT 0;
-- ============================================================
