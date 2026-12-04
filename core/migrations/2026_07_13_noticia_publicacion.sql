-- Noticias como tipo de publicación: categorías + campos en directorio_publicacion
START TRANSACTION;

CREATE TABLE IF NOT EXISTS `noticia_categoria` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uk_noticia_categoria_slug` (`slug`),
  KEY `idx_noticia_categoria_estado_orden` (`estado`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Deportes', 'deportes', 1, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'deportes' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Política', 'politica', 2, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'politica' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Cultural', 'cultural', 3, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'cultural' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Economía', 'economia', 4, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'economia' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Sociedad', 'sociedad', 5, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'sociedad' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Tecnología', 'tecnologia', 6, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'tecnologia' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Opinión', 'opinion', 7, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'opinion' LIMIT 1);

INSERT INTO `noticia_categoria` (`nombre`, `slug`, `orden`, `estado`)
SELECT 'Local', 'local', 8, 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `noticia_categoria` WHERE `slug` = 'local' LIMIT 1);

COMMIT;
