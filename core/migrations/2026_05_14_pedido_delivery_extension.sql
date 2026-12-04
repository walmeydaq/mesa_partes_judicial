-- ============================================================
--  MIGRACIÓN: pedido — extensión para delivery / pago
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Soporte completo para la pasarela:
--    - Tipo de envío, dirección, repartidor, costos.
--    - Estado de pago (culqi/yape/plin) y voucher.
--    - Estado del pedido ampliado para todo el flujo.
-- ============================================================

START TRANSACTION;

-- ---------- columnas nuevas ----------
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'id_envio_tipo');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_envio_tipo` INT NULL AFTER `tipo_entrega`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'id_direccion');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_direccion` INT NULL AFTER `id_envio_tipo`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'id_repartidor');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_repartidor` INT NULL AFTER `id_direccion`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'id_vehiculo_asignado');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_vehiculo_asignado` INT NULL AFTER `id_repartidor`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'costo_productos');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `costo_productos` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `id_vehiculo_asignado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'costo_delivery');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `costo_delivery` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `costo_productos`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'costo_recargo');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `costo_recargo` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `costo_delivery`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'distancia_km');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `distancia_km` DECIMAL(8,3) NOT NULL DEFAULT 0.000 AFTER `costo_recargo`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'requiere_confirmacion');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `requiere_confirmacion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `distancia_km`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'pago_estado');
SET @sql := IF(@col = 0,
    "ALTER TABLE `pedido` ADD COLUMN `pago_estado` ENUM('pendiente','en_revision','pagado','rechazado') NOT NULL DEFAULT 'pendiente' AFTER `requiere_confirmacion`",
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'pago_metodo');
SET @sql := IF(@col = 0,
    "ALTER TABLE `pedido` ADD COLUMN `pago_metodo` ENUM('culqi','yape','plin','transferencia','efectivo') NULL AFTER `pago_estado`",
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'pago_referencia');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `pago_referencia` VARCHAR(120) NULL AFTER `pago_metodo`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'voucher_url');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `voucher_url` VARCHAR(255) NULL AFTER `pago_referencia`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'culqi_charge_id');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `culqi_charge_id` VARCHAR(120) NULL AFTER `voucher_url`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'culqi_token');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `culqi_token` VARCHAR(120) NULL AFTER `culqi_charge_id`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'hora_recojo_programada');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `hora_recojo_programada` DATETIME NULL AFTER `culqi_token`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'latitud_entrega');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `latitud_entrega` DECIMAL(10,8) NULL AFTER `hora_recojo_programada`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'longitud_entrega');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `longitud_entrega` DECIMAL(11,8) NULL AFTER `latitud_entrega`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND column_name  = 'fecha_actualizacion');
SET @sql := IF(@col = 0,
    'ALTER TABLE `pedido` ADD COLUMN `fecha_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- ampliar el ENUM `estado` ----------
SET @tipo := (SELECT COLUMN_TYPE FROM information_schema.columns
               WHERE table_schema = DATABASE()
                 AND table_name   = 'pedido'
                 AND column_name  = 'estado');
SET @sql := IF(@tipo IS NOT NULL AND @tipo NOT LIKE '%pendiente_pago%',
    "ALTER TABLE `pedido` MODIFY COLUMN `estado` ENUM('borrador','pendiente','pendiente_pago','pagado','aceptado_asociado','por_recoger','recogido','en_camino','entregado','cancelado','confirmado') NOT NULL DEFAULT 'pendiente'",
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Índices auxiliares
SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND index_name   = 'idx_pedido_repartidor');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `pedido` ADD INDEX `idx_pedido_repartidor` (`id_repartidor`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name   = 'pedido'
                AND index_name   = 'idx_pedido_estado');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `pedido` ADD INDEX `idx_pedido_estado` (`estado`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia)
-- ALTER TABLE `pedido`
--   DROP COLUMN `id_envio_tipo`, DROP COLUMN `id_direccion`,
--   DROP COLUMN `id_repartidor`, DROP COLUMN `id_vehiculo_asignado`,
--   DROP COLUMN `costo_productos`, DROP COLUMN `costo_delivery`,
--   DROP COLUMN `costo_recargo`,  DROP COLUMN `distancia_km`,
--   DROP COLUMN `requiere_confirmacion`,
--   DROP COLUMN `pago_estado`, DROP COLUMN `pago_metodo`,
--   DROP COLUMN `pago_referencia`, DROP COLUMN `voucher_url`,
--   DROP COLUMN `culqi_charge_id`, DROP COLUMN `culqi_token`,
--   DROP COLUMN `hora_recojo_programada`,
--   DROP COLUMN `latitud_entrega`, DROP COLUMN `longitud_entrega`,
--   DROP COLUMN `fecha_actualizacion`;
-- ============================================================
