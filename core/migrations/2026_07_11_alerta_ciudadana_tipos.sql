CREATE TABLE IF NOT EXISTS `alerta_ciudadana_tipo` (
  `id_tipo` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `icon` varchar(64) NOT NULL DEFAULT 'fa-triangle-exclamation',
  `color` varchar(7) NOT NULL DEFAULT '#6b7280',
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_tipo`),
  UNIQUE KEY `uk_alerta_tipo_slug` (`slug`),
  KEY `idx_alerta_tipo_estado_orden` (`estado`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
