-- Galería adicional de productos (la principal sigue en producto.url_imagen)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `producto_imagen` (
  `id_imagen` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` bigint(20) UNSIGNED NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `url_imagen` varchar(512) NOT NULL,
  PRIMARY KEY (`id_imagen`),
  KEY `idx_pi_producto_orden` (`id_producto`, `orden`),
  CONSTRAINT `fk_pi_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
