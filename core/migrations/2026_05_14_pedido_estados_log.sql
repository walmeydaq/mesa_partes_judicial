-- ============================================================
--  MIGRACIÓN: tabla `pedido_estados_log`
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Bitácora de transiciones de estado de cada pedido,
--             usada para reportes de tiempos / eficacia.
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `pedido_estados_log` (
  `id_log`           INT AUTO_INCREMENT PRIMARY KEY,
  `id_pedido`        BIGINT(20) UNSIGNED NOT NULL,
  `estado_anterior`  VARCHAR(40) NULL,
  `estado_nuevo`     VARCHAR(40) NOT NULL,
  `id_usuario`       BIGINT(20) UNSIGNED NULL,
  `observacion`      VARCHAR(255) NULL,
  `fecha`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_log_pedido` (`id_pedido`),
  KEY `idx_log_fecha`  (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FK pedido_estados_log -> pedido
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_estados_log'
               AND constraint_name = 'fk_log_pedido'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_estados_log` ADD CONSTRAINT `fk_log_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido`(`id_pedido`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- DROP TABLE `pedido_estados_log`;
-- ============================================================
