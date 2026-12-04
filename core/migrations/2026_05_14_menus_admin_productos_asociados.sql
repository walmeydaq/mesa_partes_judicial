-- ============================================================
--  MIGRACIÓN: menú admin "Productos Asociados" + permisos por rol
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Registrar el módulo `productos_asociados`, asociarlo
--             a los giros relevantes y conceder visibilidad a los
--             usuarios con rol `asociado` y `admin` activos.
--  Idempotente: usa INSERT IGNORE / WHERE NOT EXISTS.
-- ============================================================

START TRANSACTION;

-- 1) Entrada del menú
INSERT INTO `menus_admin`
  (`nombre`,             `url`,                                                         `current_page`,        `icono`,            `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Productos Asociados' AS nombre,
   '../productos_asociados/productos_asociados.php' AS url,
   'productos_asociados' AS current_page,
   'fas fa-box-open' AS icono,
   14 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'productos_asociados');

-- 2) Giros: 1 = tienda física, 3 = delivery (mismo patrón que pedidos_asociados)
INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, g.id_giro
  FROM `menus_admin` m
  JOIN (SELECT 1 AS id_giro UNION ALL SELECT 3) g
 WHERE m.current_page = 'productos_asociados';

-- 3) Permisos para asociados activos
INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.`id_usuario`, m.`id_menu`, 1
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` = 'productos_asociados'
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'asociado'
   AND u.`estado` = 'activo';

-- 4) Permisos también para admins activos (por consistencia con el patrón)
INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.`id_usuario`, m.`id_menu`, 1
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` = 'productos_asociados'
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'admin'
   AND u.`estado` = 'activo';

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia)
-- DELETE uma FROM `usuario_menus_admin` uma
--   JOIN `menus_admin` m ON m.`id_menu` = uma.`id_menu`
--  WHERE m.`current_page` = 'productos_asociados';
-- DELETE FROM `menus_admin_giros`
--  WHERE id_menu IN (SELECT id_menu FROM `menus_admin` WHERE current_page = 'productos_asociados');
-- DELETE FROM `menus_admin` WHERE current_page = 'productos_asociados';
-- ============================================================
