-- ============================================================
--  MIGRACIÓN: límite favoritos por usuario (100)
--  Fecha    : 2026-06-06
--  Objetivo : Máx. 100 registros en usuario_favorito por id_usuario
--  Runtime  : includes/favoritos_helper.php (FAVORITOS_MAX = 100)
-- ============================================================

START TRANSACTION;

-- Índice para listado y limpieza por usuario + fecha
SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name   = 'usuario_favorito'
               AND index_name   = 'idx_usuario_favorito_fecha');
SET @sql := IF(@idx = 0,
    'ALTER TABLE `usuario_favorito` ADD KEY `idx_usuario_favorito_fecha` (`id_usuario`, `fecha_creado`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Conservar solo los 100 favoritos más recientes por usuario
DELETE FROM `usuario_favorito`
WHERE (`id_usuario`, `id_producto`) NOT IN (
    SELECT `id_usuario`, `id_producto` FROM (
        SELECT uf1.`id_usuario`, uf1.`id_producto`
        FROM `usuario_favorito` uf1
        WHERE (
            SELECT COUNT(*)
            FROM `usuario_favorito` uf2
            WHERE uf2.`id_usuario` = uf1.`id_usuario`
              AND (
                uf2.`fecha_creado` > uf1.`fecha_creado`
                OR (uf2.`fecha_creado` = uf1.`fecha_creado` AND uf2.`id_producto` >= uf1.`id_producto`)
              )
        ) <= 100
    ) AS keep_rows
);

COMMIT;
