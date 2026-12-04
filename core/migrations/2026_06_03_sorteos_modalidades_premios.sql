-- Módulo sorteos: modalidades, premios, confirmación de tickets, vínculo pedido
-- Ejecutar una vez en la base de datos del proyecto.

SET @db := DATABASE();

-- ---------- sorteos: modalidades y configuración ----------
SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_pedido_tienda') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_pedido_tienda` TINYINT(1) NOT NULL DEFAULT 0 AFTER `es_acumulable`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_compra_tickets') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_compra_tickets` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mod_pedido_tienda`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_pedido_delivery') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_pedido_delivery` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mod_compra_tickets`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_gratis') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_gratis` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mod_pedido_delivery`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'gratis_max_tickets_usuario') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `gratis_max_tickets_usuario` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `mod_gratis`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'gratis_aprobacion_auto') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `gratis_aprobacion_auto` TINYINT(1) NOT NULL DEFAULT 1 AFTER `gratis_max_tickets_usuario`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_productos_asociado') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_productos_asociado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `gratis_aprobacion_auto`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'tipo_calculo_ticket') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `tipo_calculo_ticket` ENUM(''por_compra_total'',''por_acumulado_monto'') NOT NULL DEFAULT ''por_acumulado_monto'' AFTER `mod_productos_asociado`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'incluye_delivery') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `incluye_delivery` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tipo_calculo_ticket`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'requiere_confirmacion_ticket') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `requiere_confirmacion_ticket` TINYINT(1) NOT NULL DEFAULT 0 AFTER `incluye_delivery`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mensaje_whatsapp_confirmacion') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mensaje_whatsapp_confirmacion` TEXT NULL AFTER `requiere_confirmacion_ticket`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill solo tipo de cálculo (no forzar mod_pedido_tienda ni mod_compra desde montos legacy)
UPDATE `sorteos` SET
    `tipo_calculo_ticket` = IF(`es_acumulable` = 1, 'por_acumulado_monto', 'por_compra_total')
WHERE `tipo_calculo_ticket` IS NULL OR `tipo_calculo_ticket` = '';

-- ---------- sorteo_tickets: confirmación usuario ----------
SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_tickets' AND COLUMN_NAME = 'confirmado_usuario') = 0,
    'ALTER TABLE `sorteo_tickets` ADD COLUMN `confirmado_usuario` TINYINT(1) NOT NULL DEFAULT 0 AFTER `estado`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_tickets' AND COLUMN_NAME = 'fecha_confirmacion_usuario') = 0,
    'ALTER TABLE `sorteo_tickets` ADD COLUMN `fecha_confirmacion_usuario` DATETIME NULL AFTER `confirmado_usuario`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_tickets' AND COLUMN_NAME = 'ip_confirmacion') = 0,
    'ALTER TABLE `sorteo_tickets` ADD COLUMN `ip_confirmacion` VARCHAR(45) NULL AFTER `fecha_confirmacion_usuario`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- sorteo_participaciones ----------
SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_participaciones' AND COLUMN_NAME = 'id_pedido') = 0,
    'ALTER TABLE `sorteo_participaciones` ADD COLUMN `id_pedido` INT UNSIGNED NULL DEFAULT NULL AFTER `id_sorteo`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_participaciones' AND COLUMN_NAME = 'origen_auto') = 0,
    'ALTER TABLE `sorteo_participaciones` ADD COLUMN `origen_auto` TINYINT(1) NOT NULL DEFAULT 0 AFTER `estado`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Ampliar modalidad a VARCHAR para nuevos valores
SET @col_type := (
    SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteo_participaciones' AND COLUMN_NAME = 'modalidad'
    LIMIT 1
);
SET @sql := IF(
    @col_type IS NOT NULL AND @col_type LIKE 'enum%',
    'ALTER TABLE `sorteo_participaciones` MODIFY COLUMN `modalidad` VARCHAR(32) NOT NULL DEFAULT ''boleta''',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- pedido: vínculo sorteo ----------
SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pedido' AND COLUMN_NAME = 'id_sorteo') = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_sorteo` INT UNSIGNED NULL DEFAULT NULL AFTER `id_usuario`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- tablas nuevas ----------
CREATE TABLE IF NOT EXISTS `sorteo_asociados` (
    `id_sorteo` INT UNSIGNED NOT NULL,
    `id_asociado` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_sorteo`, `id_asociado`),
    KEY `idx_sorteo_asociados_asoc` (`id_asociado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sorteo_premios` (
    `id_premio` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_sorteo` INT UNSIGNED NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `orden` INT UNSIGNED NOT NULL DEFAULT 0,
    `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    PRIMARY KEY (`id_premio`),
    KEY `idx_sorteo_premios_sorteo` (`id_sorteo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sorteo_sorteos_realizados` (
    `id_sorteo_realizado` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_sorteo` INT UNSIGNED NOT NULL,
    `id_premio` INT UNSIGNED NULL DEFAULT NULL,
    `id_ticket_ganador` INT UNSIGNED NOT NULL,
    `id_usuario` INT UNSIGNED NOT NULL,
    `modo` ENUM('premio','general') NOT NULL DEFAULT 'general',
    `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sorteo_realizado`),
    KEY `idx_ssr_sorteo` (`id_sorteo`),
    KEY `idx_ssr_ticket` (`id_ticket_ganador`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
