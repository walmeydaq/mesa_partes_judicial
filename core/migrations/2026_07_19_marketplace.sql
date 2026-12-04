-- Marketplace de la Comunidad: anuncios de productos entre miembros.
-- Aplicador idempotente: core/migrations/apply_marketplace.php

CREATE TABLE IF NOT EXISTS `marketplace_categoria` (
  `id_categoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `icono` VARCHAR(64) NOT NULL DEFAULT 'fa-tag',
  `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uk_marketplace_categoria_slug` (`slug`),
  KEY `idx_marketplace_categoria_estado` (`estado`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketplace_producto` (
  `id_producto` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `id_categoria` INT UNSIGNED NOT NULL,
  `titulo` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `precio` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `condicion` ENUM('nuevo','usado') NOT NULL DEFAULT 'usado',
  `distrito` VARCHAR(120) DEFAULT NULL,
  `id_distrito` INT UNSIGNED DEFAULT NULL,
  `ubicacion` VARCHAR(255) DEFAULT NULL,
  `whatsapp` VARCHAR(20) DEFAULT NULL,
  `telefono` VARCHAR(20) DEFAULT NULL,
  `estado` ENUM('activo','pausado','suspendido') NOT NULL DEFAULT 'activo',
  `destacado` TINYINT(1) NOT NULL DEFAULT 0,
  `visitas` INT UNSIGNED NOT NULL DEFAULT 0,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `uk_marketplace_producto_slug` (`slug`),
  KEY `idx_marketplace_producto_usuario` (`id_usuario`),
  KEY `idx_marketplace_producto_categoria` (`id_categoria`),
  KEY `idx_marketplace_producto_estado` (`estado`, `destacado`, `fecha_registro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketplace_producto_imagen` (
  `id_imagen` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` BIGINT UNSIGNED NOT NULL,
  `url_imagen` VARCHAR(255) NOT NULL,
  `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_imagen`),
  KEY `idx_marketplace_producto_imagen_prod` (`id_producto`, `orden`),
  CONSTRAINT `fk_marketplace_imagen_producto`
    FOREIGN KEY (`id_producto`) REFERENCES `marketplace_producto` (`id_producto`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `configuracion`
  ADD COLUMN `marketplace_activo` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN `marketplace_max_publicaciones` INT UNSIGNED NOT NULL DEFAULT 20;
