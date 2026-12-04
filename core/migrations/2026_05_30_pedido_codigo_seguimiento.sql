-- ============================================================
--  MIGRACIÓN: pedido — código único de seguimiento (6 chars)
--  Fecha    : 2026-05-30
--  Objetivo : Token de verificación para consulta de seguimiento
--             sin sesión (ej. E5D8TG).
-- ============================================================

START TRANSACTION;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'codigo_seguimiento');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `codigo_seguimiento` CHAR(6) NULL AFTER `id_pedido`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill pedidos existentes (SHA2 hex → 6 chars A-F0-9, único por id_pedido)
UPDATE `pedido`
   SET `codigo_seguimiento` = UPPER(SUBSTRING(SHA2(CONCAT('seg-', `id_pedido`, '-', DATABASE()), 256), 1, 6))
 WHERE `codigo_seguimiento` IS NULL OR TRIM(`codigo_seguimiento`) = '';

ALTER TABLE `pedido`
  MODIFY COLUMN `codigo_seguimiento` CHAR(6) NOT NULL;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND index_name   = 'uk_pedido_codigo_seguimiento');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `pedido` ADD UNIQUE KEY `uk_pedido_codigo_seguimiento` (`codigo_seguimiento`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
