-- Grupos de rubros del directorio comercial
CREATE TABLE IF NOT EXISTS `directorio_rubro_grupo` (
  `id_grupo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `icono` varchar(60) NOT NULL DEFAULT 'fa-layer-group',
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `mostrar_portada` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = chip en portada',
  PRIMARY KEY (`id_grupo`),
  UNIQUE KEY `uq_grupo_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `directorio_rubro`
  ADD COLUMN `id_grupo` int(11) DEFAULT NULL AFTER `id_rubro`,
  ADD KEY `idx_rubro_grupo` (`id_grupo`);
