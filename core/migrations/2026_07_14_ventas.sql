-- ============================================================
--  MIGRACIÓN: módulo ventas (cabecera, detalle, series, menú)
--  Fecha    : 2026-07-14
--  Objetivo : Notas de venta, facturas y boletas + Facturador PRO
-- ============================================================

CREATE TABLE IF NOT EXISTS `ventas_series` (
  `id_serie` INT(11) NOT NULL AUTO_INCREMENT,
  `tipo_documento` ENUM('nota_venta','factura','boleta') NOT NULL,
  `codigo_tipo_documento` VARCHAR(4) NOT NULL COMMENT 'NV | 01 | 03',
  `serie` VARCHAR(10) NOT NULL,
  `correlativo` INT(11) NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_serie`),
  UNIQUE KEY `uk_ventas_series_tipo_serie` (`tipo_documento`, `serie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `ventas_series` (`tipo_documento`, `codigo_tipo_documento`, `serie`, `correlativo`, `estado`)
SELECT 'nota_venta', 'NV', 'NV01', 0, 'activo'
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `ventas_series` WHERE `tipo_documento` = 'nota_venta' AND `serie` = 'NV01'
  );

INSERT INTO `ventas_series` (`tipo_documento`, `codigo_tipo_documento`, `serie`, `correlativo`, `estado`)
SELECT 'factura', '01', 'F001', 0, 'activo'
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `ventas_series` WHERE `tipo_documento` = 'factura' AND `serie` = 'F001'
  );

INSERT INTO `ventas_series` (`tipo_documento`, `codigo_tipo_documento`, `serie`, `correlativo`, `estado`)
SELECT 'boleta', '03', 'B001', 0, 'activo'
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `ventas_series` WHERE `tipo_documento` = 'boleta' AND `serie` = 'B001'
  );

CREATE TABLE IF NOT EXISTS `ventas` (
  `id_venta` INT(11) NOT NULL AUTO_INCREMENT,
  `tipo_documento` ENUM('nota_venta','factura','boleta') NOT NULL,
  `codigo_tipo_documento` VARCHAR(4) NOT NULL,
  `serie` VARCHAR(10) NOT NULL,
  `numero` INT(11) NOT NULL,
  `id_cliente` INT(11) DEFAULT NULL,
  `cliente_tipo_doc` VARCHAR(2) NOT NULL DEFAULT '1',
  `cliente_numero_doc` VARCHAR(20) NOT NULL,
  `cliente_razon_social` VARCHAR(255) NOT NULL,
  `cliente_direccion` VARCHAR(255) DEFAULT NULL,
  `cliente_email` VARCHAR(120) DEFAULT NULL,
  `fecha_emision` DATE NOT NULL,
  `fecha_vencimiento` DATE NOT NULL,
  `moneda` CHAR(3) NOT NULL DEFAULT 'PEN',
  `tipo_operacion` VARCHAR(10) NOT NULL DEFAULT '0101',
  `condicion_pago` ENUM('contado','credito') NOT NULL DEFAULT 'contado',
  `metodo_pago` VARCHAR(30) DEFAULT NULL COMMENT 'efectivo|yape|plin|transferencia',
  `total_gravadas` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_exoneradas` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_inafectas` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_igv` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `saldo_pendiente` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('borrador','registrado','anulado') NOT NULL DEFAULT 'registrado',
  `sunat_estado` VARCHAR(30) DEFAULT NULL COMMENT 'pendiente|enviado|aceptado|rechazado|no_aplica',
  `external_id` VARCHAR(64) DEFAULT NULL,
  `fp_number` VARCHAR(40) DEFAULT NULL,
  `fp_filename` VARCHAR(120) DEFAULT NULL,
  `link_xml` VARCHAR(500) DEFAULT NULL,
  `link_pdf` VARCHAR(500) DEFAULT NULL,
  `link_cdr` VARCHAR(500) DEFAULT NULL,
  `fp_response_json` MEDIUMTEXT DEFAULT NULL,
  `enviado_sunat_at` DATETIME DEFAULT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `observaciones` VARCHAR(500) DEFAULT NULL,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_venta`),
  UNIQUE KEY `uk_ventas_serie_numero` (`tipo_documento`, `serie`, `numero`),
  KEY `idx_ventas_fecha` (`fecha_emision`),
  KEY `idx_ventas_cliente` (`id_cliente`),
  KEY `idx_ventas_estado` (`estado`),
  KEY `idx_ventas_sunat` (`sunat_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ventas_detalle` (
  `id_detalle` INT(11) NOT NULL AUTO_INCREMENT,
  `id_venta` INT(11) NOT NULL,
  `id_producto` INT(11) DEFAULT NULL,
  `codigo_interno` VARCHAR(50) DEFAULT NULL,
  `descripcion` VARCHAR(500) NOT NULL,
  `unidad_medida` VARCHAR(10) NOT NULL DEFAULT 'NIU',
  `cantidad` DECIMAL(12,4) NOT NULL DEFAULT 1.0000,
  `valor_unitario` DECIMAL(14,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario` DECIMAL(14,6) NOT NULL DEFAULT 0.000000,
  `codigo_tipo_afectacion_igv` VARCHAR(4) NOT NULL DEFAULT '10',
  `porcentaje_igv` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `total_base_igv` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_igv` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_impuestos` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_valor_item` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_item` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_vd_venta` (`id_venta`),
  KEY `idx_vd_producto` (`id_producto`),
  CONSTRAINT `fk_ventas_detalle_venta`
    FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Menú: si ya existe current_page=ventas (p. ej. legado inactivo), reactivar;
-- si no, insertar. Ver también apply_ventas_menu_activar.php
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Ventas', '/admin/ventas', 'ventas', 'fas fa-file-invoice-dollar', 14, 'activo'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'ventas');

UPDATE `menus_admin`
   SET `nombre` = 'Ventas',
       `url` = '/admin/ventas',
       `icono` = 'fas fa-file-invoice-dollar',
       `estado` = 'activo'
 WHERE `current_page` = 'ventas';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.`id_usuario`, m.`id_menu`, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.`current_page` = 'ventas' AND m.`estado` = 'activo'
 WHERE u.`rol` = 'admin' AND u.`estado` = 'activo';

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.`id_menu`, g.`id_giro`
  FROM `menus_admin` m
 CROSS JOIN `giros` g
 WHERE m.`current_page` = 'ventas';
