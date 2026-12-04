-- Monitor Web — menú admin (sin tablas de negocio)
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
('Monitor Web', '/admin/monitor_web', 'monitor_web', 'fas fa-gauge-high', 95, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `url` = VALUES(`url`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'monitor_web' AND m.estado = 'activo'
 WHERE u.rol = 'admin' AND u.estado = 'activo';
