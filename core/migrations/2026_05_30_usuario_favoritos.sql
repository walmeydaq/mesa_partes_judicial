-- ============================================================
--  MIGRACIÓN: usuario_favorito — favoritos persistentes por cuenta
--  Fecha    : 2026-05-30
--  Objetivo : Guardar favoritos en BD (no solo en sesión PHP)
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `usuario_favorito` (
  `id_usuario`   BIGINT(20) UNSIGNED NOT NULL,
  `id_producto`  BIGINT(20) UNSIGNED NOT NULL,
  `fecha_creado` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`, `id_producto`),
  KEY `idx_usuario_favorito_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_u := (SELECT COUNT(*) FROM information_schema.table_constraints
              WHERE table_schema = DATABASE()
                AND table_name   = 'usuario_favorito'
                AND constraint_name = 'fk_usuario_favorito_usuario'
                AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_u = 0,
    'ALTER TABLE `usuario_favorito` ADD CONSTRAINT `fk_usuario_favorito_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_p := (SELECT COUNT(*) FROM information_schema.table_constraints
              WHERE table_schema = DATABASE()
                AND table_name   = 'usuario_favorito'
                AND constraint_name = 'fk_usuario_favorito_producto'
                AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_p = 0,
    'ALTER TABLE `usuario_favorito` ADD CONSTRAINT `fk_usuario_favorito_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto`(`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
