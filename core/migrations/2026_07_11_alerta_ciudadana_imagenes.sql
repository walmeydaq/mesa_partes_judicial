CREATE TABLE IF NOT EXISTS `alerta_ciudadana_imagen` (
  `id_imagen` int(11) NOT NULL AUTO_INCREMENT,
  `id_alerta` int(11) NOT NULL,
  `url_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 1,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_imagen`),
  KEY `idx_alerta_img_alerta` (`id_alerta`),
  KEY `idx_alerta_img_orden` (`id_alerta`, `orden`),
  CONSTRAINT `fk_alerta_img_alerta` FOREIGN KEY (`id_alerta`) REFERENCES `alerta_ciudadana` (`id_alerta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
