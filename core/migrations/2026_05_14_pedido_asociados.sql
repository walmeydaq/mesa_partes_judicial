-- ============================================================
--  MIGRACIÓN: tabla `pedido_asociados`
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Sub-cabecera por asociado dentro de un pedido,
--             con su estado propio (aceptación, por recoger,
--             recogido) y tiempos para reportes de eficacia.
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `pedido_asociados` (
  `id_pedido_asociado` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pedido`        BIGINT(20) UNSIGNED NOT NULL,
  `id_asociado`      INT NOT NULL,
  `latitud`          DECIMAL(10,8) NULL,
  `longitud`         DECIMAL(11,8) NULL,
  `distancia_km`     DECIMAL(8,3) NOT NULL DEFAULT 0.000,
  `subtotal`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `recargo_aplicado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado`           ENUM('pendiente','aceptado','por_recoger','recogido','cancelado') NOT NULL DEFAULT 'pendiente',
  `hora_aceptado`    DATETIME NULL,
  `hora_por_recoger` DATETIME NULL,
  `hora_recogido`    DATETIME NULL,
  `fecha_registro`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_pa_pedido` (`id_pedido`),
  KEY `idx_pa_asociado` (`id_asociado`),
  KEY `idx_pa_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FK pedido_asociados -> pedido
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_asociados'
               AND constraint_name = 'fk_pa_pedido'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_asociados` ADD CONSTRAINT `fk_pa_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido`(`id_pedido`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK pedido_asociados -> asociados
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_asociados'
               AND constraint_name = 'fk_pa_asociado'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_asociados` ADD CONSTRAINT `fk_pa_asociado` FOREIGN KEY (`id_asociado`) REFERENCES `asociados`(`id_asociado`) ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- DROP TABLE `pedido_asociados`;
-- ============================================================
