-- Publicaciones de afiliados (feed estilo Facebook)
START TRANSACTION;

CREATE TABLE IF NOT EXISTS `directorio_publicacion` (
  `id_publicacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `contenido` text NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `estado` enum('activo','oculto','pendiente') NOT NULL DEFAULT 'activo',
  `likes` int(11) NOT NULL DEFAULT 0,
  `comentarios` int(11) NOT NULL DEFAULT 0,
  `compartidos` int(11) NOT NULL DEFAULT 0,
  `fecha_publicacion` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizado` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_publicacion`),
  KEY `idx_pub_afiliado` (`id_afiliado`),
  KEY `idx_pub_usuario` (`id_usuario`),
  KEY `idx_pub_estado_fecha` (`estado`, `fecha_publicacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_publicacion_like` (
  `id_like` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacion` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `fecha_like` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_like`),
  UNIQUE KEY `uq_pub_like_usuario` (`id_publicacion`, `id_usuario`),
  KEY `idx_pub_like_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_publicacion_comentario` (
  `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacion` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `comentario` varchar(500) NOT NULL,
  `estado` enum('activo','oculto') NOT NULL DEFAULT 'activo',
  `fecha_comentario` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comentario`),
  KEY `idx_pub_com_publicacion` (`id_publicacion`),
  KEY `idx_pub_com_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_publicacion_compartido` (
  `id_compartido` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacion` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `fecha_compartido` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_compartido`),
  KEY `idx_pub_share_publicacion` (`id_publicacion`),
  KEY `idx_pub_share_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Publicaciones', '../publicaciones/publicaciones.php', 'publicaciones_dir', 'fas fa-newspaper', 34, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'publicaciones_dir' LIMIT 1
);

COMMIT;

-- ROLLBACK (manual):
-- DELETE FROM menus_admin WHERE current_page = 'publicaciones_dir';
-- DROP TABLE IF EXISTS directorio_publicacion_compartido;
-- DROP TABLE IF EXISTS directorio_publicacion_comentario;
-- DROP TABLE IF EXISTS directorio_publicacion_like;
-- DROP TABLE IF EXISTS directorio_publicacion;
