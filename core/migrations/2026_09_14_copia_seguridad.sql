-- Copias de seguridad del portal (BD y/o archivos).
-- Aplicar con apply_copia_seguridad.php (idempotente).

CREATE TABLE IF NOT EXISTS `copia_seguridad` (
  `id_copia` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo` enum('bd','archivos','completo') NOT NULL,
  `archivo_bd` varchar(255) NOT NULL DEFAULT '',
  `archivo_archivos` varchar(255) NOT NULL DEFAULT '',
  `tamano_bytes` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `id_usuario` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('ok','error') NOT NULL DEFAULT 'ok',
  `mensaje` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_copia`),
  KEY `idx_copia_fecha` (`fecha_creacion`),
  KEY `idx_copia_tipo` (`tipo`),
  KEY `idx_copia_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
