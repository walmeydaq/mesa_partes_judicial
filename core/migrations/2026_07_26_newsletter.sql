-- Newsletter: suscriptores y campañas (Chincha.pe).

CREATE TABLE IF NOT EXISTS `newsletter_suscriptor` (
  `id_suscriptor` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `nombre` varchar(150) NOT NULL DEFAULT '',
  `estado` enum('pendiente','activo','baja') NOT NULL DEFAULT 'pendiente',
  `token_confirm_hash` varchar(64) DEFAULT NULL,
  `token_confirm_expira` datetime DEFAULT NULL,
  `token_baja_hash` varchar(64) DEFAULT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_alta` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_confirmacion` datetime DEFAULT NULL,
  `fecha_baja` datetime DEFAULT NULL,
  PRIMARY KEY (`id_suscriptor`),
  UNIQUE KEY `uq_newsletter_email` (`email`),
  KEY `idx_newsletter_estado` (`estado`),
  KEY `idx_newsletter_confirm` (`token_confirm_hash`),
  KEY `idx_newsletter_baja` (`token_baja_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `newsletter_campana` (
  `id_campana` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `asunto` varchar(200) NOT NULL,
  `cuerpo_html` mediumtext NOT NULL,
  `estado` enum('borrador','enviando','enviada','cancelada') NOT NULL DEFAULT 'borrador',
  `total_destinatarios` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `enviados` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `fallidos` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `ultimo_id_suscriptor` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `id_admin` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_envio` datetime DEFAULT NULL,
  PRIMARY KEY (`id_campana`),
  KEY `idx_newsletter_campana_estado` (`estado`),
  KEY `idx_newsletter_campana_fecha` (`fecha_creacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Newsletter', '../newsletter/newsletter.php', 'newsletter', 'fas fa-newspaper', 44, 'activo'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_admin` WHERE `current_page` = 'newsletter' LIMIT 1
);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'newsletter' AND m.estado = 'activo'
 WHERE u.rol = 'admin';
