-- Galería de videos YouTube por punto de guía turística
CREATE TABLE IF NOT EXISTS `guia_punto_video` (
  `id_video` int(11) NOT NULL AUTO_INCREMENT,
  `id_punto` int(11) NOT NULL,
  `url_youtube` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_video`),
  KEY `idx_guia_video_punto` (`id_punto`),
  CONSTRAINT `fk_guia_video_punto` FOREIGN KEY (`id_punto`) REFERENCES `guia_punto` (`id_punto`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
