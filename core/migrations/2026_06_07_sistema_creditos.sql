-- ============================================================
--  MIGRACIÓN: sistema de créditos y devoluciones
--  Fecha    : 2026-06-07
--  Runtime  : includes/credito_helper.php
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `usuario_credito_saldo` (
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `saldo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_ucs := (SELECT COUNT(*) FROM information_schema.table_constraints
                WHERE table_schema = DATABASE()
                  AND table_name   = 'usuario_credito_saldo'
                  AND constraint_name = 'fk_ucs_usuario'
                  AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_ucs = 0,
    'ALTER TABLE `usuario_credito_saldo` ADD CONSTRAINT `fk_ucs_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `credito_recarga` (
  `id_recarga` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `monto` DECIMAL(10,2) NOT NULL,
  `pago_metodo` ENUM('culqi','yape','plin') NOT NULL,
  `pago_estado` ENUM('pendiente','en_revision','pagado','rechazado') NOT NULL DEFAULT 'pendiente',
  `pago_referencia` VARCHAR(120) DEFAULT NULL,
  `voucher_url` VARCHAR(255) DEFAULT NULL,
  `culqi_charge_id` VARCHAR(120) DEFAULT NULL,
  `culqi_token` VARCHAR(120) DEFAULT NULL,
  `motivo_rechazo` VARCHAR(255) DEFAULT NULL,
  `id_admin_aprobador` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_aprobacion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_recarga`),
  KEY `idx_credito_recarga_usuario` (`id_usuario`, `fecha_solicitud`),
  KEY `idx_credito_recarga_estado` (`pago_estado`, `fecha_solicitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `credito_movimiento` (
  `id_movimiento` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `tipo` ENUM('recarga','pago_pedido','devolucion_pedido','devolucion_cliente','ajuste_admin') NOT NULL,
  `monto` DECIMAL(10,2) NOT NULL,
  `saldo_despues` DECIMAL(10,2) NOT NULL,
  `id_recarga` BIGINT(20) UNSIGNED DEFAULT NULL,
  `id_pedido` BIGINT(20) UNSIGNED DEFAULT NULL,
  `id_devolucion` BIGINT(20) UNSIGNED DEFAULT NULL,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  `id_admin` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_movimiento` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_movimiento`),
  KEY `idx_credito_mov_usuario_fecha` (`id_usuario`, `fecha_movimiento`),
  KEY `idx_credito_mov_recarga` (`id_recarga`),
  KEY `idx_credito_mov_pedido` (`id_pedido`),
  KEY `idx_credito_mov_devolucion` (`id_devolucion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pedido_devolucion` (
  `id_devolucion` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `id_pedido` BIGINT(20) UNSIGNED NOT NULL,
  `id_pedido_det` BIGINT(20) UNSIGNED DEFAULT NULL,
  `id_asociado` BIGINT(20) UNSIGNED DEFAULT NULL,
  `tipo` ENUM('sin_stock_asociado','devolucion_cliente') NOT NULL,
  `cantidad` INT(10) UNSIGNED NOT NULL DEFAULT 1,
  `monto_credito` DECIMAL(10,2) NOT NULL,
  `motivo` VARCHAR(500) DEFAULT NULL,
  `motivo_rechazo` VARCHAR(255) DEFAULT NULL,
  `evidencia_url` VARCHAR(255) DEFAULT NULL,
  `estado` ENUM('pendiente','aprobada','recogida','acreditada','rechazada') NOT NULL DEFAULT 'pendiente',
  `id_admin` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_aprobacion` DATETIME DEFAULT NULL,
  `fecha_recogida` DATETIME DEFAULT NULL,
  `fecha_acreditacion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_devolucion`),
  KEY `idx_pedido_dev_usuario` (`id_usuario`, `fecha_solicitud`),
  KEY `idx_pedido_dev_pedido` (`id_pedido`),
  KEY `idx_pedido_dev_estado` (`estado`, `fecha_solicitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @col_pm := (SELECT COUNT(*) FROM information_schema.columns
                WHERE table_schema = DATABASE()
                  AND table_name   = 'pedido'
                  AND column_name  = 'pago_metodo'
                  AND column_type LIKE '%credito%');
SET @sql := IF(@col_pm = 0,
    "ALTER TABLE `pedido` MODIFY COLUMN `pago_metodo` ENUM('culqi','yape','plin','transferencia','efectivo','credito') NULL",
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT INTO `menus_admin`
  (`nombre`, `url`, `current_page`, `icono`, `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Recargas de monedero' AS nombre,
   '../credito_recargas/credito_recargas.php' AS url,
   'credito_recargas' AS current_page,
   'fas fa-wallet' AS icono,
   39 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'credito_recargas');

INSERT INTO `menus_admin`
  (`nombre`, `url`, `current_page`, `icono`, `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Devoluciones monedero' AS nombre,
   '../credito_devoluciones/credito_devoluciones.php' AS url,
   'credito_devoluciones' AS current_page,
   'fas fa-undo-alt' AS icono,
   40 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'credito_devoluciones');

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, g.id_giro
  FROM `menus_admin` m
  JOIN (SELECT 1 AS id_giro UNION ALL SELECT 3) g
 WHERE m.current_page IN ('credito_recargas', 'credito_devoluciones');

COMMIT;
