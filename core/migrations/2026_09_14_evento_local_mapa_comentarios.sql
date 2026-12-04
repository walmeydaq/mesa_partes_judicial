-- Mapa visible y comentarios opcionales por evento / Festividades.
-- Aplicar con apply_evento_local_mapa_comentarios.php (idempotente).

ALTER TABLE `evento_local`
  ADD COLUMN `mostrar_mapa` TINYINT(1) NOT NULL DEFAULT 1 AFTER `longitud`,
  ADD COLUMN `permitir_comentarios` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mostrar_mapa`;

CREATE TABLE IF NOT EXISTS `evento_local_comentario` (
  `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
  `id_evento` int(11) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `comentario` varchar(500) NOT NULL,
  `estado` enum('activo','oculto') NOT NULL DEFAULT 'activo',
  `fecha_comentario` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comentario`),
  KEY `idx_elc_evento_estado_fecha` (`id_evento`, `estado`, `fecha_comentario`),
  KEY `idx_elc_usuario_fecha` (`id_usuario`, `fecha_comentario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
