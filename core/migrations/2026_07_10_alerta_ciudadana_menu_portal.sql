-- Menú portal: Alerta Ciudadana
INSERT INTO `menus_portal` (`nombre`, `seccion`, `url`, `orden`, `estado`)
VALUES ('Alerta Ciudadana', 'alertas_ciudadanas', '/alertas', 10, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `url` = VALUES(`url`),
  `orden` = VALUES(`orden`),
  `estado` = VALUES(`estado`);

-- Menú admin
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Alertas Ciudadanas', '../alertas_ciudadanas/alertas_ciudadanas.php', 'alertas_ciudadanas', 'fas fa-exclamation-triangle', 35, 'activo'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'alertas_ciudadanas');

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
FROM `usuario` u
JOIN `menus_admin` m ON m.current_page = 'alertas_ciudadanas' AND m.estado = 'activo'
WHERE u.rol = 'admin' AND u.estado = 'activo';
