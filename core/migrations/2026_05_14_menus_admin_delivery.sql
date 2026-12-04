-- ============================================================
--  MIGRACIÓN: menús admin para delivery (pedidos asociados/repartidor)
--  Fecha    : 2026-05-14
--  Objetivo : Insertar entradas de menú para los nuevos módulos:
--               - pedidos_asociados
--               - pedidos_repartidor
--             Asocia ambos a giros (1=tienda, 3=delivery,
--             4=encomiendas, etc. según menus_admin_giros existente).
-- ============================================================

START TRANSACTION;

INSERT INTO `menus_admin`
  (`nombre`,             `url`,                                                       `current_page`,        `icono`,                  `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Pedidos Asociados' AS nombre,
   '../pedidos_asociados/pedidos_asociados.php' AS url,
   'pedidos_asociados' AS current_page,
   'fas fa-store' AS icono,
   3 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'pedidos_asociados');

INSERT INTO `menus_admin`
  (`nombre`,             `url`,                                                       `current_page`,         `icono`,                  `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Pedidos Repartidor' AS nombre,
   '../pedidos_repartidor/pedidos_repartidor.php' AS url,
   'pedidos_repartidor' AS current_page,
   'fas fa-motorcycle' AS icono,
   38 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'pedidos_repartidor');

-- Asociar a los giros relevantes
INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, g.id_giro
  FROM `menus_admin` m
  JOIN (SELECT 1 AS id_giro UNION ALL SELECT 3) g
 WHERE m.current_page IN ('pedidos_asociados','pedidos_repartidor');

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- DELETE FROM `menus_admin_giros`
--  WHERE id_menu IN (SELECT id_menu FROM `menus_admin`
--                     WHERE current_page IN ('pedidos_asociados','pedidos_repartidor'));
-- DELETE FROM `menus_admin`
--  WHERE current_page IN ('pedidos_asociados','pedidos_repartidor');
-- ============================================================
