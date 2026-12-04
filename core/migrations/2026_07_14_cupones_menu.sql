-- Menú admin Cupones (idempotente vía apply_cupones_menu.php)
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Cupones', '/admin/cupones', 'cupones', 'fas fa-ticket-alt', 25, 'activo'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'cupones');

UPDATE `menus_admin`
   SET `nombre` = 'Cupones',
       `url` = '/admin/cupones',
       `icono` = 'fas fa-ticket-alt',
       `estado` = 'activo'
 WHERE `current_page` = 'cupones';
