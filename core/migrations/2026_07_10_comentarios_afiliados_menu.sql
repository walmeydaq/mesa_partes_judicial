-- Menú cuenta: comentarios en fichas de afiliados del directorio
INSERT INTO `menus_cuenta` (`slug`, `nombre`, `icono`, `grupo`, `orden`, `estado`, `es_sistema`)
VALUES ('comentarios_afiliados', 'Comentarios afiliados', 'fa-comments', 'principal', 14, 'activo', 1)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

UPDATE `menus_cuenta` SET `orden` = 15 WHERE `slug` = 'mis_devoluciones' AND `orden` < 15;
