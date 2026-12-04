-- Características de producto (tipo Google Forms) + opciones por línea en pedido_detalle
-- Ejecutar una vez en la base de datos del proyecto.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `producto_caracteristica` (
  `id_caracteristica` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` bigint(20) UNSIGNED NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `tipo` enum('parrafo','opcion_unica','casillas','desplegable') NOT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_caracteristica`),
  KEY `idx_pc_producto` (`id_producto`),
  CONSTRAINT `fk_pc_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `producto_caracteristica_opcion` (
  `id_opcion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_caracteristica` bigint(20) UNSIGNED NOT NULL,
  `etiqueta` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_opcion`),
  KEY `idx_pco_caracteristica` (`id_caracteristica`),
  CONSTRAINT `fk_pco_caracteristica` FOREIGN KEY (`id_caracteristica`) REFERENCES `producto_caracteristica` (`id_caracteristica`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permite distinguir líneas del mismo producto con distintas opciones elegidas
ALTER TABLE `pedido_detalle` ADD COLUMN `opciones_json` TEXT NULL DEFAULT NULL AFTER `precio_unitario`;
