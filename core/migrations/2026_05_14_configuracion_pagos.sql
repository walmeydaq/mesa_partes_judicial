-- ============================================================
--  MIGRACIÓN: configuracion + campos de pagos y delivery
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Soporte para QR de Yape/Plin, números de cuenta y
--             radio máximo de cobertura del delivery.
-- ============================================================

START TRANSACTION;

-- qr_yape
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'qr_yape');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `qr_yape` VARCHAR(255) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- qr_plin
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'qr_plin');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `qr_plin` VARCHAR(255) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- numero_yape
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'numero_yape');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `numero_yape` VARCHAR(20) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- numero_plin
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'numero_plin');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `numero_plin` VARCHAR(20) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- radio_max_km
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'radio_max_km');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `radio_max_km` DECIMAL(5,2) NOT NULL DEFAULT 12.00',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `configuracion`
--   DROP COLUMN `qr_yape`, DROP COLUMN `qr_plin`,
--   DROP COLUMN `numero_yape`, DROP COLUMN `numero_plin`,
--   DROP COLUMN `radio_max_km`;
-- ============================================================
