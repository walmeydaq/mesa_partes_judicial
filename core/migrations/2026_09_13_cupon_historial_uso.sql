-- Historial de usos de cupones
-- Fecha: 2026-09-13

CREATE TABLE IF NOT EXISTS `directorio_cupon_uso` (
  `id_uso` INT(11) NOT NULL AUTO_INCREMENT,
  `id_cupon` INT(11) NOT NULL,
  `modulo` ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio',
  `id_usuario` INT(11) DEFAULT NULL,
  `ref_tipo` VARCHAR(40) DEFAULT NULL COMMENT 'directorio_suscripcion | comunidad_pago',
  `ref_id` INT(11) DEFAULT NULL,
  `detalle` VARCHAR(255) DEFAULT NULL,
  `precio_lista` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `descuento` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `importe_cobrar` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `fecha_uso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_uso`),
  KEY `idx_cupon_uso_cupon` (`id_cupon`),
  KEY `idx_cupon_uso_fecha` (`fecha_uso`),
  KEY `idx_cupon_uso_usuario` (`id_usuario`),
  KEY `idx_cupon_uso_ref` (`ref_tipo`, `ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
