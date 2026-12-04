-- ============================================================
--  MIGRACIÓN: producto_comentario — comentarios de producto
--  Fecha    : 2026-05-30
--  Objetivo : Comentarios de usuarios sobre productos (independientes del pedido)
--  Rollback : DROP TABLE producto_comentario;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `producto_comentario` (
  `id_comentario`     BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto`       BIGINT(20) UNSIGNED NOT NULL,
  `id_usuario`        BIGINT(20) UNSIGNED NOT NULL,
  `comentario`        TEXT NOT NULL,
  `respuesta_admin`   TEXT DEFAULT NULL,
  `id_admin_responde` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_comentario`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_respuesta`   DATETIME DEFAULT NULL,
  `estado`            ENUM('pendiente','respondido') NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`id_comentario`),
  KEY `idx_producto_comentario_estado` (`estado`),
  KEY `idx_producto_comentario_usuario` (`id_usuario`),
  KEY `idx_producto_comentario_producto` (`id_producto`),
  KEY `idx_producto_comentario_prod_usu` (`id_producto`, `id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_pc_p := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'producto_comentario'
                   AND constraint_name = 'fk_producto_comentario_producto'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pc_p = 0,
    'ALTER TABLE `producto_comentario` ADD CONSTRAINT `fk_producto_comentario_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto`(`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_pc_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'producto_comentario'
                   AND constraint_name = 'fk_producto_comentario_usuario'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pc_u = 0,
    'ALTER TABLE `producto_comentario` ADD CONSTRAINT `fk_producto_comentario_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_pc_a := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'producto_comentario'
                   AND constraint_name = 'fk_producto_comentario_admin'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pc_a = 0,
    'ALTER TABLE `producto_comentario` ADD CONSTRAINT `fk_producto_comentario_admin` FOREIGN KEY (`id_admin_responde`) REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
