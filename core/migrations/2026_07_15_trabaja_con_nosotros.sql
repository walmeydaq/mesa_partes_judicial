-- Trabaja con nosotros: puestos internos del portal + postulaciones con CV.

CREATE TABLE IF NOT EXISTS `trabaja_puesto` (
  `id_puesto` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('vigente','inactivo') NOT NULL DEFAULT 'vigente',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_puesto`),
  UNIQUE KEY `uq_trabaja_puesto_slug` (`slug`),
  KEY `idx_trabaja_puesto_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `trabaja_puesto` (`nombre`, `slug`, `estado`) VALUES
('Influence', 'influence', 'vigente'),
('Diseñador Gráfico', 'disenador-grafico', 'vigente'),
('Programador', 'programador', 'vigente'),
('Apoyo Administrativo', 'apoyo-administrativo', 'vigente'),
('Practicante', 'practicante', 'vigente'),
('Reportero', 'reportero', 'vigente'),
('Vendedor', 'vendedor', 'vigente'),
('Operador de Sistemas', 'operador-de-sistemas', 'vigente'),
('Cajero', 'cajero', 'vigente')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

CREATE TABLE IF NOT EXISTS `trabaja_postulacion` (
  `id_postulacion` int(11) NOT NULL AUTO_INCREMENT,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `dni` varchar(8) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `cv_ruta` varchar(255) NOT NULL,
  `cv_nombre_original` varchar(255) NOT NULL DEFAULT '',
  `nota` varchar(255) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `estado_revision` enum('nuevo','revisado','descartado','interesante') NOT NULL DEFAULT 'nuevo',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_postulacion`),
  KEY `idx_trabaja_post_estado` (`estado_revision`),
  KEY `idx_trabaja_post_fecha` (`fecha_registro`),
  KEY `idx_trabaja_post_dni` (`dni`),
  KEY `idx_trabaja_post_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `trabaja_postulacion_puesto` (
  `id_postulacion` int(11) NOT NULL,
  `id_puesto` int(11) NOT NULL,
  PRIMARY KEY (`id_postulacion`, `id_puesto`),
  KEY `idx_tpp_puesto` (`id_puesto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Trabaja con nosotros', '../trabaja_con_nosotros/trabaja_con_nosotros.php', 'trabaja_con_nosotros', 'fas fa-user-tie', 36, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'trabaja_con_nosotros' LIMIT 1
);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'trabaja_con_nosotros' AND m.estado = 'activo'
 WHERE u.rol = 'admin';
