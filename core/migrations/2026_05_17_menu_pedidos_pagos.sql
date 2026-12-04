-- ============================================================
--  MIGRACIÓN: menú admin "Revisión de pagos"
--  Fecha    : 2026-05-17
--  Objetivo : Módulo pedidos_pagos para aprobar vouchers y asignar repartidor
-- ============================================================

START TRANSACTION;

INSERT INTO `menus_admin`
  (`nombre`, `url`, `current_page`, `icono`, `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Revisión de pagos' AS nombre,
   '../pedidos_pagos/pedidos_pagos.php' AS url,
   'pedidos_pagos' AS current_page,
   'fas fa-money-check-alt' AS icono,
   2 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'pedidos_pagos');

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, g.id_giro
  FROM `menus_admin` m
  JOIN (SELECT 3 AS id_giro) g
 WHERE m.current_page = 'pedidos_pagos';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.id_usuario, m.id_menu, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'pedidos_pagos' AND m.estado = 'activo'
 WHERE u.rol = 'admin' AND u.estado = 'activo';

COMMIT;

-- ROLLBACK manual:
-- DELETE uma FROM usuario_menus_admin uma
--   JOIN menus_admin m ON m.id_menu = uma.id_menu WHERE m.current_page = 'pedidos_pagos';
-- DELETE FROM menus_admin_giros WHERE id_menu IN (SELECT id_menu FROM menus_admin WHERE current_page = 'pedidos_pagos');
-- DELETE FROM menus_admin WHERE current_page = 'pedidos_pagos';
