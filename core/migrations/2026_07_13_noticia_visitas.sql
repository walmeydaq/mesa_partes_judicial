-- Visitas de noticias (directorio_publicacion tipo noticia)
ALTER TABLE `directorio_publicacion`
  ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`;

CREATE TABLE IF NOT EXISTS `noticia_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_publicacion` INT(11) NOT NULL,
  `id_usuario` INT(11) DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_nvh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_nvh_publicacion` (`id_publicacion`),
  KEY `idx_nvh_fecha` (`fecha_visita`),
  KEY `idx_nvh_usuario_pub_fecha` (`id_usuario`, `id_publicacion`, `fecha_visita`),
  KEY `idx_nvh_ip_pub_fecha` (`ip`, `id_publicacion`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
