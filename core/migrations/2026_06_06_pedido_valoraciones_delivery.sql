-- ============================================================
--  MIGRACIÓN: calificaciones post-entrega (asociado + repartidor)
--  Fecha    : 2026-06-06
--  Objetivo : Calificación separada por tienda asociada y por repartidor.
--             Migra datos legacy de pedido_valoracion al primer asociado.
--  Rollback : DROP TABLE pedido_repartidor_valoracion;
--             DROP TABLE pedido_asociado_valoracion;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `pedido_asociado_valoracion` (
  `id_valoracion`    BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pedido`        BIGINT(20) UNSIGNED NOT NULL,
  `id_asociado`      INT NOT NULL,
  `puntuacion`       TINYINT(3) UNSIGNED NOT NULL,
  `comentario`       TEXT DEFAULT NULL,
  `fecha_valoracion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_valoracion`),
  UNIQUE KEY `uk_pav_pedido_asociado` (`id_pedido`, `id_asociado`),
  KEY `idx_pav_asociado` (`id_asociado`),
  KEY `idx_pav_pedido` (`id_pedido`),
  CONSTRAINT `chk_pav_puntuacion` CHECK (`puntuacion` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pedido_repartidor_valoracion` (
  `id_valoracion`    BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pedido`        BIGINT(20) UNSIGNED NOT NULL,
  `id_repartidor`    INT NOT NULL,
  `puntuacion`       TINYINT(3) UNSIGNED NOT NULL,
  `comentario`       TEXT DEFAULT NULL,
  `fecha_valoracion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_valoracion`),
  UNIQUE KEY `uk_prv_pedido` (`id_pedido`),
  KEY `idx_prv_repartidor` (`id_repartidor`),
  CONSTRAINT `chk_prv_puntuacion` CHECK (`puntuacion` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FK pedido_asociado_valoracion -> pedido
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_asociado_valoracion'
               AND constraint_name = 'fk_pav_pedido'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_asociado_valoracion` ADD CONSTRAINT `fk_pav_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido`(`id_pedido`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_asociado_valoracion'
               AND constraint_name = 'fk_pav_asociado'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_asociado_valoracion` ADD CONSTRAINT `fk_pav_asociado` FOREIGN KEY (`id_asociado`) REFERENCES `asociados`(`id_asociado`) ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK pedido_repartidor_valoracion -> pedido
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_repartidor_valoracion'
               AND constraint_name = 'fk_prv_pedido'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_repartidor_valoracion` ADD CONSTRAINT `fk_prv_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido`(`id_pedido`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'pedido_repartidor_valoracion'
               AND constraint_name = 'fk_prv_repartidor'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `pedido_repartidor_valoracion` ADD CONSTRAINT `fk_prv_repartidor` FOREIGN KEY (`id_repartidor`) REFERENCES `repartidores`(`id_repartidor`) ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Migrar pedido_valoracion legacy -> pedido_asociado_valoracion (primer asociado del pedido)
INSERT INTO `pedido_asociado_valoracion` (`id_pedido`, `id_asociado`, `puntuacion`, `comentario`, `fecha_valoracion`)
SELECT pv.id_pedido,
       pa.id_asociado,
       pv.puntuacion,
       pv.comentario,
       COALESCE(pv.fecha_valoracion, NOW())
  FROM `pedido_valoracion` pv
  INNER JOIN (
      SELECT id_pedido, MIN(id_asociado) AS id_asociado
        FROM `pedido_asociados`
       GROUP BY id_pedido
  ) pa ON pa.id_pedido = pv.id_pedido
 WHERE NOT EXISTS (
       SELECT 1 FROM `pedido_asociado_valoracion` x
        WHERE x.id_pedido = pv.id_pedido AND x.id_asociado = pa.id_asociado
 );

COMMIT;
