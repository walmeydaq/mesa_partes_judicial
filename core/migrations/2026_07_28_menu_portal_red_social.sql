-- Menú portal: Red Social (feed de publicaciones)
INSERT INTO `menus_portal` (`nombre`, `seccion`, `url`, `orden`, `estado`)
SELECT 'Red Social', 'red_social', '/red_social', COALESCE(MAX(`orden`), 0) + 1, 'activo'
FROM `menus_portal`
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_portal` mp2 WHERE mp2.`seccion` = 'red_social'
);
