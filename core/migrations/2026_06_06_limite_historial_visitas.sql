-- ============================================================
--  MIGRACIÓN: límite historial producto_visita_historial
--  Fecha    : 2026-06-06
--  Objetivo :
--    - Máx. 30 días de antigüedad por registro
--    - Máx. 100 registros por id_usuario (logueado)
--    - Máx. 100 registros por ip (visitante anónimo, id_usuario IS NULL)
--  Nota     : NO modifica producto.visitas (contador global)
--  Runtime  : includes/visita_helper.php aplica las mismas reglas en cada vista
-- ============================================================

START TRANSACTION;

-- 1) Eliminar visitas con más de 30 días (todos los actores)
DELETE FROM `producto_visita_historial`
WHERE `fecha_visita` < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- 2) Tope 100 por usuario logueado (conservar las 100 más recientes por id_usuario)
DELETE FROM `producto_visita_historial`
WHERE `id_usuario` IS NOT NULL
  AND `id_historial` NOT IN (
    SELECT `id_historial` FROM (
      SELECT h1.`id_historial`
      FROM `producto_visita_historial` h1
      WHERE h1.`id_usuario` IS NOT NULL
        AND (
          SELECT COUNT(*)
          FROM `producto_visita_historial` h2
          WHERE h2.`id_usuario` = h1.`id_usuario`
            AND (
              h2.`fecha_visita` > h1.`fecha_visita`
              OR (h2.`fecha_visita` = h1.`fecha_visita` AND h2.`id_historial` >= h1.`id_historial`)
            )
        ) <= 100
    ) AS keep_usuario
  );

-- 3) Tope 100 por IP anónima (id_usuario IS NULL)
DELETE FROM `producto_visita_historial`
WHERE `id_usuario` IS NULL
  AND `id_historial` NOT IN (
    SELECT `id_historial` FROM (
      SELECT h1.`id_historial`
      FROM `producto_visita_historial` h1
      WHERE h1.`id_usuario` IS NULL
        AND (
          SELECT COUNT(*)
          FROM `producto_visita_historial` h2
          WHERE h2.`id_usuario` IS NULL
            AND h2.`ip` = h1.`ip`
            AND (
              h2.`fecha_visita` > h1.`fecha_visita`
              OR (h2.`fecha_visita` = h1.`fecha_visita` AND h2.`id_historial` >= h1.`id_historial`)
            )
        ) <= 100
    ) AS keep_anonimo
  );

COMMIT;
