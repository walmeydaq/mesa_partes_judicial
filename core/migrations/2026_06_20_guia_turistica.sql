CREATE TABLE IF NOT EXISTS `guia_punto` (
  `id_punto` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `tipo` enum('arqueologico','turismo','comercial','otro') NOT NULL DEFAULT 'turismo',
  `descripcion` text DEFAULT NULL,
  `latitud` decimal(10,8) NOT NULL,
  `longitud` decimal(11,8) NOT NULL,
  `url_imagen` varchar(255) DEFAULT NULL,
  `id_distrito` int(11) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_punto`),
  UNIQUE KEY `uq_guia_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `guia_punto` (`nombre`, `slug`, `tipo`, `descripcion`, `latitud`, `longitud`, `orden`, `estado`) VALUES
('Huaca La Centinela', 'huaca-la-centinela', 'arqueologico', 'Importante sitio arqueológico de la cultura Chincha.', -13.40980000, -76.13250000, 1, 'activo')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

CREATE TABLE IF NOT EXISTS `contenido_pagina` (
  `id_contenido` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `contenido_html` mediumtext DEFAULT NULL,
  `meta_titulo` varchar(200) DEFAULT NULL,
  `meta_descripcion` varchar(300) DEFAULT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_contenido`),
  UNIQUE KEY `uq_contenido_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `contenido_pagina` (`slug`, `titulo`, `contenido_html`, `meta_titulo`, `meta_descripcion`, `estado`) VALUES
('historia_chincha', 'Historia de Chincha', '<p>Chincha es cuna de una de las culturas prehispánicas más importantes del Perú. Descubre la riqueza histórica de nuestra provincia.</p>', 'Historia de Chincha | Directorio Chincha', 'Conoce la historia y cultura de la provincia de Chincha.', 'activo'),
('comunidad', 'Comunidad', '<p>Espacio para la comunidad chinchana.</p>', 'Comunidad Chincha', 'Comunidad local de Chincha.', 'activo'),
('noticias', 'Noticias', '<p>Próximamente: noticias locales.</p>', 'Noticias Chincha', 'Noticias de la provincia de Chincha.', 'activo')
ON DUPLICATE KEY UPDATE `titulo` = VALUES(`titulo`);
