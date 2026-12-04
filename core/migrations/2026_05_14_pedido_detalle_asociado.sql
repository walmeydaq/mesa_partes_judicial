-- ============================================================
--  MIGRACIÓN: pedido_detalle + columna `id_asociado`
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Permitir conocer el asociado dueño de cada línea
--             del pedido para calcular subtotales por asociado
--             y aplicar recargos en pedidos multi-asociado.
-- ============================================================

START TRANSACTION;

-- ----- 1) Agregar columna -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido_detalle'
                AND column_name  = 'id_asociado');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido_detalle` ADD COLUMN `id_asociado` INT NULL AFTER `id_producto`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 2) Backfill desde producto.id_asociado para filas existentes -----
UPDATE `pedido_detalle` pd
   JOIN `producto` p ON p.`id_producto` = pd.`id_producto`
   SET pd.`id_asociado` = p.`id_asociado`
 WHERE pd.`id_asociado` IS NULL;

-- ----- 3) Índice -----
SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido_detalle'
                AND index_name   = 'idx_pd_asociado');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `pedido_detalle` ADD INDEX `idx_pd_asociado` (`id_asociado`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- ALTER TABLE `pedido_detalle` DROP COLUMN `id_asociado`;
-- ============================================================
