-- ============================================================
--  MIGRACIÓN: producto_valoracion — calificaciones por usuario
--  Fecha    : 2026-05-31
--  Objetivo : Un usuario puede calificar un producto (1–5 estrellas)
--  Rollback : DROP TABLE producto_valoracion;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `producto_valoracion` (
  `id_valoracion`   BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto`     BIGINT(20) UNSIGNED NOT NULL,
  `id_usuario`      BIGINT(20) UNSIGNED NOT NULL,
  `puntuacion`      TINYINT(3) UNSIGNED NOT NULL,
  `comentario`      TEXT DEFAULT NULL,
  `fecha_valoracion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizado` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_valoracion`),
  UNIQUE KEY `uk_producto_valoracion_usuario` (`id_producto`, `id_usuario`),
  KEY `idx_producto_valoracion_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_pv_p := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'producto_valoracion'
                   AND constraint_name = 'fk_producto_valoracion_producto'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pv_p = 0,
    'ALTER TABLE `producto_valoracion` ADD CONSTRAINT `fk_producto_valoracion_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto`(`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_pv_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'producto_valoracion'
                   AND constraint_name = 'fk_producto_valoracion_usuario'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pv_u = 0,
    'ALTER TABLE `producto_valoracion` ADD CONSTRAINT `fk_producto_valoracion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
