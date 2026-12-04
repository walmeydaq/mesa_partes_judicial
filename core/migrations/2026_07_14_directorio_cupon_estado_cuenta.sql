-- ============================================================
-- Cupones directorio + snapshot cobro en suscripción + vínculo ventas
-- Fecha: 2026-07-14
-- ============================================================

CREATE TABLE IF NOT EXISTS `directorio_cupon` (
  `id_cupon` INT(11) NOT NULL AUTO_INCREMENT,
  `codigo` CHAR(6) NOT NULL,
  `tipo_descuento` ENUM('porcentaje','monto_fijo') NOT NULL DEFAULT 'porcentaje',
  `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `fecha_inicio` DATE DEFAULT NULL,
  `fecha_fin` DATE DEFAULT NULL,
  `usos_max` INT(11) DEFAULT NULL COMMENT 'NULL = ilimitado',
  `usos_actuales` INT(11) NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  `lote` VARCHAR(40) DEFAULT NULL,
  `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cupon`),
  UNIQUE KEY `uk_directorio_cupon_codigo` (`codigo`),
  KEY `idx_directorio_cupon_estado` (`estado`),
  KEY `idx_directorio_cupon_lote` (`lote`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Snapshot de cobro / cupón en suscripción (columnas opcionales vía apply)
ALTER TABLE `directorio_suscripcion`
  ADD COLUMN `precio_lista` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `periodo_facturacion`,
  ADD COLUMN `descuento` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `precio_lista`,
  ADD COLUMN `importe_cobrar` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `descuento`,
  ADD COLUMN `id_cupon` INT(11) DEFAULT NULL AFTER `importe_cobrar`;

ALTER TABLE `ventas`
  ADD COLUMN `id_afiliado` INT(11) DEFAULT NULL AFTER `id_cliente`,
  ADD COLUMN `id_suscripcion` INT(11) DEFAULT NULL AFTER `id_afiliado`;
