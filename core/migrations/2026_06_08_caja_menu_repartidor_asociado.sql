-- ============================================================
--  MIGRACIÓN: habilitar menú Caja para asociado y repartidor
--  Fecha    : 2026-06-08
--  Objetivo : Asignar permiso de visibilidad del menú "caja"
--             a usuarios activos con rol asociado o repartidor.
--  Idempotente: INSERT IGNORE.
-- ============================================================

START TRANSACTION;

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.`id_usuario`, m.`id_menu`, 1, 0
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` = 'caja'
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'asociado'
   AND u.`estado` = 'activo';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.`id_usuario`, m.`id_menu`, 1, 0
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` = 'caja'
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'repartidor'
   AND u.`estado` = 'activo';

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia)
-- DELETE uma FROM `usuario_menus_admin` uma
--   JOIN `usuario` u ON u.`id_usuario` = uma.`id_usuario`
--   JOIN `menus_admin` m ON m.`id_menu` = uma.`id_menu`
--  WHERE u.`rol` IN ('asociado', 'repartidor')
--    AND m.`current_page` = 'caja';
-- ============================================================
