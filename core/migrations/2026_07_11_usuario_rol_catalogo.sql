CREATE TABLE IF NOT EXISTS `usuario_rol_catalogo` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(32) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uk_usuario_rol_codigo` (`codigo`),
  KEY `idx_usuario_rol_estado_orden` (`estado`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
