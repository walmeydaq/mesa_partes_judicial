-- Visitas de eventos locales (mismo esquema que directorio_afiliado / producto)
ALTER TABLE `evento_local`
  ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`;

CREATE TABLE IF NOT EXISTS `evento_local_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_evento` INT(11) NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_evh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_evh_evento` (`id_evento`),
  KEY `idx_evh_fecha` (`fecha_visita`),
  KEY `idx_evh_usuario_evento_fecha` (`id_usuario`, `id_evento`, `fecha_visita`),
  KEY `idx_evh_ip_evento_fecha` (`ip`, `id_evento`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
