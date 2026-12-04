-- Menú admin: Rubros del Directorio
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
('Rubros Directorio', '../directorio_rubros/directorio_rubros.php', 'directorio_rubros', 'fas fa-layer-group', 27, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `url` = VALUES(`url`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);
