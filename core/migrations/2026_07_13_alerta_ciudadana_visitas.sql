ALTER TABLE `alerta_ciudadana`
  ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`;

CREATE TABLE IF NOT EXISTS `alerta_ciudadana_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_alerta` INT(11) NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_avh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_avh_alerta` (`id_alerta`),
  KEY `idx_avh_fecha` (`fecha_visita`),
  KEY `idx_avh_usuario_alerta_fecha` (`id_usuario`, `id_alerta`, `fecha_visita`),
  KEY `idx_avh_ip_alerta_fecha` (`ip`, `id_alerta`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
