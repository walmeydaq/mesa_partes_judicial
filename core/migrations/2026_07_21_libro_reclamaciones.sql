-- Libro de reclamaciones virtual (portal Chincha.pe / proveedor del sitio).

CREATE TABLE IF NOT EXISTS `libro_reclamacion` (
  `id_reclamacion` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(32) NOT NULL,
  `tipo` enum('reclamo','queja') NOT NULL,
  `nombres` varchar(150) NOT NULL,
  `documento_tipo` enum('DNI','CE','PASAPORTE','RUC') NOT NULL DEFAULT 'DNI',
  `documento_nro` varchar(20) NOT NULL,
  `domicilio` varchar(255) NOT NULL,
  `distrito` varchar(100) NOT NULL DEFAULT '',
  `telefono` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `descripcion_bien` varchar(500) NOT NULL,
  `monto` decimal(12,2) DEFAULT NULL,
  `pedido_ref` varchar(80) DEFAULT NULL,
  `detalle` text NOT NULL,
  `pedido_consumidor` text DEFAULT NULL,
  `estado` enum('pendiente','en_proceso','respondido','cerrado') NOT NULL DEFAULT 'pendiente',
  `respuesta_admin` text DEFAULT NULL,
  `fecha_respuesta` datetime DEFAULT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_reclamacion`),
  UNIQUE KEY `uq_libro_reclamacion_codigo` (`codigo`),
  KEY `idx_libro_rec_estado` (`estado`),
  KEY `idx_libro_rec_tipo` (`tipo`),
  KEY `idx_libro_rec_fecha` (`fecha_registro`),
  KEY `idx_libro_rec_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Libro de reclamaciones', '../libro_reclamaciones/libro_reclamaciones.php', 'libro_reclamaciones', 'fas fa-book', 37, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'libro_reclamaciones' LIMIT 1
);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'libro_reclamaciones' AND m.estado = 'activo'
 WHERE u.rol = 'admin';
