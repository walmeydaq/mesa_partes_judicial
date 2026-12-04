-- ============================================================
--  MIGRACIÓN: lotes de envío programado + menú admin
--  Fecha    : 2026-05-17
--  Objetivo : Agrupar pedidos delivery sin confirmación para repartidor
-- ============================================================

START TRANSACTION;

-- ----- Tabla pedido_envio_lote -----
CREATE TABLE IF NOT EXISTS `pedido_envio_lote` (
  `id_lote` int(11) NOT NULL AUTO_INCREMENT,
  `id_repartidor` int(11) NOT NULL,
  `hora_salida_programada` datetime DEFAULT NULL,
  `observacion` varchar(500) DEFAULT NULL,
  `id_usuario` bigint(20) UNSIGNED DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('programado','en_curso','cerrado','cancelado') NOT NULL DEFAULT 'programado',
  PRIMARY KEY (`id_lote`),
  KEY `idx_lote_repartidor` (`id_repartidor`),
  KEY `idx_lote_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Columna id_envio_lote en pedido -----
SET @colExists := (
    SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE()
       AND table_name = 'pedido'
       AND column_name = 'id_envio_lote'
);
SET @sqlCol := IF(@colExists = 0,
    'ALTER TABLE `pedido` ADD COLUMN `id_envio_lote` int(11) DEFAULT NULL AFTER `hora_recojo_programada`',
    'SELECT 1');
PREPARE stmtCol FROM @sqlCol;
EXECUTE stmtCol;
DEALLOCATE PREPARE stmtCol;

SET @idxExists := (
    SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE()
       AND table_name = 'pedido'
       AND index_name = 'idx_pedido_envio_lote'
);
SET @sqlIdx := IF(@idxExists = 0,
    'ALTER TABLE `pedido` ADD KEY `idx_pedido_envio_lote` (`id_envio_lote`)',
    'SELECT 1');
PREPARE stmtIdx FROM @sqlIdx;
EXECUTE stmtIdx;
DEALLOCATE PREPARE stmtIdx;

-- ----- Menú admin -----
INSERT INTO `menus_admin`
  (`nombre`, `url`, `current_page`, `icono`, `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Programación de envíos' AS nombre,
   '../pedidos_envio_programado/pedidos_envio_programado.php' AS url,
   'pedidos_envio_programado' AS current_page,
   'fas fa-truck-loading' AS icono,
   3 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'pedidos_envio_programado');

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, g.id_giro
  FROM `menus_admin` m
  JOIN (SELECT 3 AS id_giro) g
 WHERE m.current_page = 'pedidos_envio_programado';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`)
SELECT u.id_usuario, m.id_menu, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'pedidos_envio_programado' AND m.estado = 'activo'
 WHERE u.rol = 'admin' AND u.estado = 'activo';

COMMIT;
