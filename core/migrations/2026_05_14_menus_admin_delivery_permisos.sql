-- ============================================================
--  MIGRACIÓN: permisos por rol para los nuevos módulos delivery
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Asignar visibilidad de los menús "Pedidos Asociados"
--             y "Pedidos Repartidor" a los usuarios cuyo rol sea
--             'asociado' o 'repartidor'. Esto permite que el guardia
--             admin/includes/authz_menu.php los deje pasar.
--  Idempotente: usa INSERT IGNORE para no duplicar.
-- ============================================================

START TRANSACTION;

-- Asociados: ven SOLO el módulo "pedidos_asociados".
INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.`id_usuario`, m.`id_menu`, 1
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` = 'pedidos_asociados'
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'asociado'
   AND u.`estado` = 'activo';

-- Repartidores: ven AMBOS módulos (necesitan visibilidad del de
-- asociados también para conocer el estado del pedido que recogen).
INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.`id_usuario`, m.`id_menu`, 1
  FROM `usuario` u
  JOIN `menus_admin` m
    ON m.`current_page` IN ('pedidos_repartidor', 'pedidos_asociados')
   AND m.`estado` = 'activo'
 WHERE u.`rol` = 'repartidor'
   AND u.`estado` = 'activo';

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia)
-- DELETE uma FROM `usuario_menus_admin` uma
--   JOIN `usuario` u       ON u.`id_usuario` = uma.`id_usuario`
--   JOIN `menus_admin` m  ON m.`id_menu`    = uma.`id_menu`
--  WHERE u.`rol` IN ('asociado','repartidor')
--    AND m.`current_page` IN ('pedidos_asociados','pedidos_repartidor');
-- ============================================================
