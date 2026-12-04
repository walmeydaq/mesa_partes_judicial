-- Menú cuenta: Mis Alertas
INSERT INTO `menus_cuenta` (`slug`, `nombre`, `icono`, `grupo`, `orden`, `estado`, `es_sistema`)
VALUES ('mis_alertas', 'Mis Alertas', 'fa-triangle-exclamation', 'principal', 9, 'activo', 1)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

UPDATE `menus_cuenta` SET `orden` = 10 WHERE `slug` = 'mi_catalogo' AND `orden` < 10;
UPDATE `menus_cuenta` SET `orden` = 11 WHERE `slug` = 'mi_guia' AND `orden` < 11;
