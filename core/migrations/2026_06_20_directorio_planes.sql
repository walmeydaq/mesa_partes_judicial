-- Planes de suscripción del directorio
CREATE TABLE IF NOT EXISTS `directorio_plan` (
  `id_plan` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `precio_mensual` decimal(10,2) NOT NULL DEFAULT 0.00,
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `banner` tinyint(1) NOT NULL DEFAULT 0,
  `verificado` tinyint(1) NOT NULL DEFAULT 0,
  `max_fotos` int(11) NOT NULL DEFAULT 3,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_plan`),
  UNIQUE KEY `uq_plan_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `directorio_plan` (`nombre`, `slug`, `precio_mensual`, `destacado`, `banner`, `verificado`, `max_fotos`, `orden`, `estado`) VALUES
('Gratuito', 'gratuito', 0.00, 0, 0, 0, 3, 1, 'activo'),
('Básico', 'basico', 49.90, 1, 0, 0, 8, 2, 'activo'),
('Total', 'total', 99.90, 1, 1, 1, 20, 3, 'activo')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

CREATE TABLE IF NOT EXISTS `directorio_suscripcion` (
  `id_suscripcion` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_plan` int(11) NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` enum('pendiente','activo','vencido','cancelado') NOT NULL DEFAULT 'pendiente',
  `activado_por` int(11) DEFAULT NULL,
  `notas_admin` text DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_suscripcion`),
  KEY `idx_suscripcion_afiliado` (`id_afiliado`),
  KEY `idx_suscripcion_plan` (`id_plan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
