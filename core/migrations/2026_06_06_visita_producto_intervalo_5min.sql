-- ============================================================
--  MIGRACIÓN: índices deduplicación visitas producto (5 min)
--  Fecha    : 2026-06-06
--  Objetivo : acelerar visita_producto_tiene_visita_reciente()
--  Runtime  : includes/visita_helper.php (VISITA_PRODUCTO_INTERVALO_MIN = 5)
-- ============================================================

START TRANSACTION;

SET @idx_u := (SELECT COUNT(*) FROM information_schema.statistics
               WHERE table_schema = DATABASE()
                 AND table_name   = 'producto_visita_historial'
                 AND index_name   = 'idx_pvh_usuario_producto_fecha');
SET @sql := IF(@idx_u = 0,
    'ALTER TABLE `producto_visita_historial` ADD KEY `idx_pvh_usuario_producto_fecha` (`id_usuario`, `id_producto`, `fecha_visita`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_ip := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name   = 'producto_visita_historial'
                  AND index_name   = 'idx_pvh_ip_producto_fecha');
SET @sql := IF(@idx_ip = 0,
    'ALTER TABLE `producto_visita_historial` ADD KEY `idx_pvh_ip_producto_fecha` (`ip`, `id_producto`, `fecha_visita`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
