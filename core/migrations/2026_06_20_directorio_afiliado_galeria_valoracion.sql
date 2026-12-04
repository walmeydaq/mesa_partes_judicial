CREATE TABLE IF NOT EXISTS `directorio_afiliado_galeria` (
  `id_galeria` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `url_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_galeria`),
  KEY `idx_galeria_afiliado` (`id_afiliado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_valoracion` (
  `id_valoracion` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `puntuacion` tinyint(4) NOT NULL CHECK (`puntuacion` between 1 and 5),
  `comentario` text DEFAULT NULL,
  `estado` enum('activo','oculto') NOT NULL DEFAULT 'activo',
  `fecha_valoracion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_valoracion`),
  KEY `idx_val_afiliado` (`id_afiliado`),
  KEY `idx_val_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_favorito` (
  `id_favorito` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_favorito`),
  UNIQUE KEY `uq_fav_afiliado_usuario` (`id_afiliado`,`id_usuario`),
  KEY `idx_fav_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_visita_historial` (
  `id_historial` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `fecha_visita` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historial`),
  KEY `idx_avh_usuario_fecha` (`id_usuario`,`fecha_visita`),
  KEY `idx_avh_afiliado` (`id_afiliado`),
  KEY `idx_avh_fecha` (`fecha_visita`),
  KEY `idx_avh_usuario_afiliado_fecha` (`id_usuario`,`id_afiliado`,`fecha_visita`),
  KEY `idx_avh_ip_afiliado_fecha` (`ip`,`id_afiliado`,`fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
