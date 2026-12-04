-- Buzón público de sugerencias, recomendaciones y mejoras (Chincha.pe).

CREATE TABLE IF NOT EXISTS `sugerencia` (
  `id_sugerencia` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo` enum('sugerencia','recomendacion','mejora') NOT NULL DEFAULT 'sugerencia',
  `nombre` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `celular` varchar(20) NOT NULL DEFAULT '',
  `titulo` varchar(200) NOT NULL DEFAULT '',
  `mensaje` text NOT NULL,
  `estado` enum('pendiente','leida','archivada') NOT NULL DEFAULT 'pendiente',
  `id_usuario` int(11) DEFAULT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_sugerencia`),
  KEY `idx_sugerencia_tipo` (`tipo`),
  KEY `idx_sugerencia_estado` (`estado`),
  KEY `idx_sugerencia_fecha` (`fecha_envio`),
  KEY `idx_sugerencia_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Sugerencias', '../sugerencias/sugerencias.php', 'sugerencias', 'fas fa-lightbulb', 43, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'sugerencias' LIMIT 1
);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'sugerencias' AND m.estado = 'activo'
 WHERE u.rol = 'admin';
