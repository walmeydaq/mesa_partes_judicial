-- Moderación y reportes de publicaciones
START TRANSACTION;

ALTER TABLE `directorio_publicacion`
  ADD COLUMN `motivo_moderacion` varchar(255) DEFAULT NULL AFTER `estado`,
  ADD COLUMN `moderacion_detalle` text DEFAULT NULL AFTER `motivo_moderacion`,
  ADD COLUMN `reportes_count` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `moderacion_detalle`;

CREATE TABLE IF NOT EXISTS `directorio_publicacion_reporte` (
  `id_reporte` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacion` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `motivo` enum('spam','contenido_inapropiado','odio','desinformacion','otro') NOT NULL DEFAULT 'contenido_inapropiado',
  `comentario` varchar(500) DEFAULT NULL,
  `estado` enum('pendiente','revisado') NOT NULL DEFAULT 'pendiente',
  `fecha_reporte` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_reporte`),
  UNIQUE KEY `uq_pub_reporte_usuario` (`id_publicacion`,`id_usuario`),
  KEY `idx_pub_reporte_publicacion` (`id_publicacion`),
  KEY `idx_pub_reporte_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_publicacion_palabra` (
  `id_palabra` int(11) NOT NULL AUTO_INCREMENT,
  `termino` varchar(100) NOT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_palabra`),
  UNIQUE KEY `uq_pub_palabra_termino` (`termino`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `configuracion`
  ADD COLUMN `pub_premoderacion` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `pub_filtro_texto` enum('off','local','api','local_y_api') NOT NULL DEFAULT 'local',
  ADD COLUMN `pub_filtro_imagen` enum('off','api') NOT NULL DEFAULT 'off',
  ADD COLUMN `pub_reportes_activo` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN `pub_reportes_umbral_ocultar` int(11) NOT NULL DEFAULT 3,
  ADD COLUMN `pub_api_perspective_key` varchar(255) DEFAULT NULL,
  ADD COLUMN `pub_api_sightengine_user` varchar(255) DEFAULT NULL,
  ADD COLUMN `pub_api_sightengine_secret` varchar(255) DEFAULT NULL,
  ADD COLUMN `pub_texto_umbral` decimal(3,2) NOT NULL DEFAULT 0.75,
  ADD COLUMN `pub_api_fallo_pendiente` tinyint(1) NOT NULL DEFAULT 1;

COMMIT;
