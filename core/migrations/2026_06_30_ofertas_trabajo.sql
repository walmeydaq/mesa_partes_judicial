-- Bolsa de trabajo: categorías, ofertas y visitas
START TRANSACTION;

CREATE TABLE IF NOT EXISTS `oferta_trabajo_categoria` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uq_ot_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `oferta_trabajo_categoria` (`nombre`, `slug`, `estado`) VALUES
('Administración', 'administracion', 'activo'),
('Ventas', 'ventas', 'activo'),
('Gastronomía', 'gastronomia', 'activo'),
('Logística', 'logistica', 'activo'),
('Tecnología', 'tecnologia', 'activo'),
('Salud', 'salud', 'activo'),
('Construcción', 'construccion', 'activo'),
('Otros', 'otros', 'activo')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

CREATE TABLE IF NOT EXISTS `oferta_trabajo` (
  `id_oferta` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `descripcion` text NOT NULL,
  `requisitos` text DEFAULT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `id_afiliado` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `empresa_nombre` varchar(150) NOT NULL,
  `modalidad` enum('presencial','remoto','hibrido') NOT NULL DEFAULT 'presencial',
  `tipo_contrato` enum('tiempo_completo','medio_tiempo','temporal','practicas') NOT NULL DEFAULT 'tiempo_completo',
  `salario_tipo` enum('rango','fijo','a_convenir','no_mostrar') NOT NULL DEFAULT 'a_convenir',
  `salario_min` decimal(10,2) DEFAULT NULL,
  `salario_max` decimal(10,2) DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `id_distrito` int(11) DEFAULT NULL,
  `contacto_email` varchar(100) DEFAULT NULL,
  `contacto_telefono` varchar(30) DEFAULT NULL,
  `contacto_whatsapp` varchar(30) DEFAULT NULL,
  `url_imagen` varchar(255) DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `estado` enum('publicado','cerrado','oculto') NOT NULL DEFAULT 'publicado',
  `visitas` int(11) NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_oferta`),
  UNIQUE KEY `uq_oferta_trabajo_slug` (`slug`),
  KEY `idx_ot_afiliado` (`id_afiliado`),
  KEY `idx_ot_usuario` (`id_usuario`),
  KEY `idx_ot_estado_fecha` (`estado`, `fecha_registro`),
  KEY `idx_ot_categoria` (`id_categoria`),
  KEY `idx_ot_fecha_cierre` (`fecha_cierre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `oferta_trabajo_visita_historial` (
  `id_visita` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_oferta` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED DEFAULT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_visita` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_visita`),
  KEY `idx_ot_visita_oferta` (`id_oferta`),
  KEY `idx_ot_visita_usuario` (`id_usuario`),
  KEY `idx_ot_visita_ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Ofertas de trabajo', '../ofertas_trabajo/ofertas_trabajo.php', 'ofertas_trabajo', 'fas fa-briefcase', 35, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'ofertas_trabajo' LIMIT 1
);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'ofertas_trabajo' AND m.estado = 'activo'
 WHERE u.rol = 'admin';

COMMIT;
