-- Visitas en puntos de la guía turística (misma lógica que directorio_afiliados / evento_local).

ALTER TABLE `guia_punto`
  ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`;

CREATE TABLE IF NOT EXISTS `guia_punto_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_punto` INT(11) NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_gpv_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_gpv_punto` (`id_punto`),
  KEY `idx_gpv_fecha` (`fecha_visita`),
  KEY `idx_gpv_usuario_punto_fecha` (`id_usuario`, `id_punto`, `fecha_visita`),
  KEY `idx_gpv_ip_punto_fecha` (`ip`, `id_punto`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
