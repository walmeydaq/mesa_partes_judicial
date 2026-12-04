CREATE TABLE IF NOT EXISTS `se_busca_aviso` (
  `id_aviso` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `tipo` enum('persona','animal') NOT NULL,
  `titulo` varchar(160) NOT NULL,
  `nombre_buscado` varchar(120) NOT NULL,
  `descripcion` varchar(2000) NOT NULL,
  `edad_aprox` varchar(40) DEFAULT NULL,
  `sexo` varchar(30) DEFAULT NULL,
  `rasgos` varchar(500) DEFAULT NULL,
  `especie` varchar(80) DEFAULT NULL,
  `raza` varchar(80) DEFAULT NULL,
  `color` varchar(80) DEFAULT NULL,
  `tamanio` varchar(40) DEFAULT NULL,
  `fecha_extravio` date DEFAULT NULL,
  `direccion_referencia` varchar(255) DEFAULT NULL,
  `latitud` decimal(10,7) NOT NULL,
  `longitud` decimal(10,7) NOT NULL,
  `url_documento_policial` varchar(255) DEFAULT NULL,
  `tiene_recompensa` tinyint(1) NOT NULL DEFAULT 0,
  `recompensa_monto` decimal(10,2) DEFAULT NULL,
  `recompensa_detalle` varchar(255) DEFAULT NULL,
  `whatsapp_contacto` varchar(20) NOT NULL,
  `estado` enum('pendiente','publicado','rechazado','encontrado','cerrado') NOT NULL DEFAULT 'pendiente',
  `motivo_rechazo` varchar(255) DEFAULT NULL,
  `slug` varchar(180) DEFAULT NULL,
  `visitas` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_publicacion` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  PRIMARY KEY (`id_aviso`),
  UNIQUE KEY `uk_se_busca_slug` (`slug`),
  KEY `idx_se_busca_estado` (`estado`),
  KEY `idx_se_busca_tipo` (`tipo`),
  KEY `idx_se_busca_usuario` (`id_usuario`),
  KEY `idx_se_busca_publicacion` (`fecha_publicacion`),
  CONSTRAINT `fk_se_busca_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `se_busca_aviso_imagen` (
  `id_imagen` int(11) NOT NULL AUTO_INCREMENT,
  `id_aviso` int(11) NOT NULL,
  `url_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 1,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_imagen`),
  KEY `idx_se_busca_img_aviso` (`id_aviso`),
  KEY `idx_se_busca_img_orden` (`id_aviso`, `orden`),
  CONSTRAINT `fk_se_busca_img_aviso` FOREIGN KEY (`id_aviso`) REFERENCES `se_busca_aviso` (`id_aviso`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Menú portal
INSERT INTO `menus_portal` (`nombre`, `seccion`, `url`, `orden`, `estado`)
VALUES ('Se busca', 'se_busca', '/se-busca', 12, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `url` = VALUES(`url`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

-- Menú admin
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Se busca', '../se_busca/se_busca.php', 'se_busca', 'fas fa-magnifying-glass', 36, 'activo'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'se_busca');

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
FROM `usuario` u
JOIN `menus_admin` m ON m.current_page = 'se_busca' AND m.estado = 'activo'
WHERE u.rol = 'admin' AND u.estado = 'activo';

-- Menú cuenta
INSERT INTO `menus_cuenta` (`slug`, `nombre`, `icono`, `grupo`, `orden`, `estado`, `es_sistema`)
VALUES ('mis_se_busca', 'Se busca', 'fa-magnifying-glass', 'principal', 10, 'activo', 1)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);
