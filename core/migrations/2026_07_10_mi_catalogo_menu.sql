-- Menú cuenta: Mi Catálogo
INSERT INTO `menus_cuenta` (`slug`, `nombre`, `icono`, `grupo`, `orden`, `estado`, `es_sistema`)
VALUES ('mi_catalogo', 'Mi Catálogo', 'fa-book-open', 'principal', 12, 'activo', 1)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

UPDATE `menus_cuenta` SET `orden` = 13 WHERE `slug` = 'mi_guia' AND `orden` < 13;
UPDATE `menus_cuenta` SET `orden` = 14 WHERE `slug` = 'mis_comentarios' AND `orden` < 14;
UPDATE `menus_cuenta` SET `orden` = 15 WHERE `slug` = 'comentarios_afiliados' AND `orden` < 15;
UPDATE `menus_cuenta` SET `orden` = 16 WHERE `slug` = 'mis_devoluciones' AND `orden` < 16;
