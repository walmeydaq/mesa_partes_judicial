-- ============================================================
--  MIGRACIÓN: catálogo de productos/servicios por afiliado
--  Fecha    : 2026-06-29
--  Rollback : DROP TABLE directorio_afiliado_catalogo_imagen,
--             directorio_afiliado_catalogo_atributo,
--             directorio_afiliado_catalogo_item,
--             directorio_afiliado_catalogo_categoria,
--             directorio_afiliado_catalogo_config;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_config` (
  `id_afiliado` BIGINT(20) UNSIGNED NOT NULL,
  `catalogo_activo` TINYINT(1) NOT NULL DEFAULT 0,
  `fondo_tipo` ENUM('predeterminado','personalizado') NOT NULL DEFAULT 'predeterminado',
  `fondo_preset` VARCHAR(50) DEFAULT NULL,
  `fondo_personalizado` VARCHAR(255) DEFAULT NULL,
  `titulo_catalogo` VARCHAR(150) DEFAULT NULL,
  `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_afiliado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_categoria` (
  `id_categoria` INT(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` INT(11) NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `orden` INT(11) NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uk_cat_af_slug` (`id_afiliado`,`slug`),
  KEY `idx_cat_afiliado` (`id_afiliado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_item` (
  `id_item` INT(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` INT(11) NOT NULL,
  `id_categoria` INT(11) DEFAULT NULL,
  `tipo` ENUM('producto','servicio') NOT NULL DEFAULT 'producto',
  `nombre` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `precio` DECIMAL(10,2) DEFAULT NULL,
  `url_imagen` VARCHAR(255) DEFAULT NULL,
  `orden` INT(11) NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_item`),
  UNIQUE KEY `uk_item_af_slug` (`id_afiliado`,`slug`),
  KEY `idx_item_afiliado` (`id_afiliado`),
  KEY `idx_item_categoria` (`id_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_atributo` (
  `id_atributo` INT(11) NOT NULL AUTO_INCREMENT,
  `id_item` INT(11) NOT NULL,
  `titulo` VARCHAR(120) NOT NULL,
  `valor` VARCHAR(255) NOT NULL,
  `orden` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_atributo`),
  KEY `idx_attr_item` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_imagen` (
  `id_imagen` INT(11) NOT NULL AUTO_INCREMENT,
  `id_item` INT(11) NOT NULL,
  `url_imagen` VARCHAR(255) NOT NULL,
  `orden` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_imagen`),
  KEY `idx_img_item` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_cfg := (SELECT COUNT(*) FROM information_schema.table_constraints
                WHERE table_schema = DATABASE() AND table_name = 'directorio_afiliado_catalogo_config'
                  AND constraint_name = 'fk_catalogo_cfg_afiliado' AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_cfg = 0,
    'ALTER TABLE `directorio_afiliado_catalogo_config` ADD CONSTRAINT `fk_catalogo_cfg_afiliado` FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
