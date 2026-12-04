-- Rubros principales del directorio (estilo chincha.pe)
CREATE TABLE IF NOT EXISTS `directorio_rubro` (
  `id_rubro` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `icono` varchar(60) DEFAULT 'fa-store',
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_rubro`),
  UNIQUE KEY `uq_rubro_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `directorio_rubro` (`nombre`, `slug`, `icono`, `orden`, `estado`) VALUES
('Comer', 'comer', 'fa-burger', 1, 'activo'),
('Diversión', 'diversion', 'fa-champagne-glasses', 2, 'activo'),
('Alojamiento', 'alojamiento', 'fa-house', 3, 'activo'),
('Movilidad', 'movilidad', 'fa-car', 4, 'activo'),
('Salud', 'salud', 'fa-truck-medical', 5, 'activo'),
('Comprar', 'comprar', 'fa-cart-shopping', 6, 'activo'),
('Servicios', 'servicios', 'fa-user-gear', 7, 'activo')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);
