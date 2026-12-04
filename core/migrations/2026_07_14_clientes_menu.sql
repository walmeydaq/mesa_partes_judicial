-- Menú admin: Clientes (catálogo relacionado con ventas)
-- Idempotente vía NOT EXISTS / INSERT IGNORE

INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Clientes', '/admin/clientes', 'clientes', 'fas fa-users', 13, 'activo'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'clientes');

UPDATE `menus_admin`
   SET `nombre` = 'Clientes',
       `url` = '/admin/clientes',
       `icono` = 'fas fa-users',
       `orden` = 13,
       `estado` = 'activo'
 WHERE `current_page` = 'clientes';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.`id_usuario`, m.`id_menu`, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.`current_page` = 'clientes' AND m.`estado` = 'activo'
 WHERE u.`rol` = 'admin' AND u.`estado` = 'activo';

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.`id_menu`, g.`id_giro`
  FROM `menus_admin` m
 CROSS JOIN `giros` g
 WHERE m.`current_page` = 'clientes';
