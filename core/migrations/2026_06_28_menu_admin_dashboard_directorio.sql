-- Menú admin: Dashboard Directorio
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
('Dashboard Directorio', '../dashboard_directorio/dashboard_directorio.php', 'dashboard_directorio', 'fas fa-chart-line', 26, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `url` = VALUES(`url`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'dashboard_directorio' AND m.estado = 'activo'
 WHERE u.rol = 'admin' AND u.estado = 'activo';

-- ROLLBACK manual:
-- DELETE uma FROM usuario_menus_admin uma
--   JOIN menus_admin m ON m.id_menu = uma.id_menu
--  WHERE m.current_page = 'dashboard_directorio';
-- DELETE FROM menus_admin WHERE current_page = 'dashboard_directorio';
