-- ============================================================
--  MIGRACIÓN: analytics de visitas web y por producto
--  Fecha    : 2026-05-30
--  Objetivo : web_visita_diaria, producto_visita_historial, producto.visitas
--  Rollback : DROP TABLE producto_visita_historial, web_visita_diaria;
--             ALTER TABLE producto DROP COLUMN visitas;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `web_visita_diaria` (
  `id_visita`   BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip`          VARCHAR(45) NOT NULL,
  `fecha`       DATE NOT NULL,
  `id_usuario`  BIGINT(20) UNSIGNED DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_visita`),
  UNIQUE KEY `uk_web_visita_ip_fecha` (`ip`, `fecha`),
  KEY `idx_web_visita_fecha` (`fecha`),
  KEY `idx_web_visita_fecha_usuario` (`fecha`, `id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_wv_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE()
                   AND table_name   = 'web_visita_diaria'
                   AND constraint_name = 'fk_web_visita_usuario'
                   AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_wv_u = 0,
    'ALTER TABLE `web_visita_diaria` ADD CONSTRAINT `fk_web_visita_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_visitas := (SELECT COUNT(*) FROM information_schema.columns
                     WHERE table_schema = DATABASE()
                       AND table_name   = 'producto'
                       AND column_name  = 'visitas');
SET @sql := IF(@col_visitas = 0,
    'ALTER TABLE `producto` ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `destacado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `producto_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto`  BIGINT(20) UNSIGNED NOT NULL,
  `id_usuario`   BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip`           VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_pvh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_pvh_producto` (`id_producto`),
  KEY `idx_pvh_fecha` (`fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_pvh_p := (SELECT COUNT(*) FROM information_schema.table_constraints
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'producto_visita_historial'
                    AND constraint_name = 'fk_pvh_producto'
                    AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pvh_p = 0,
    'ALTER TABLE `producto_visita_historial` ADD CONSTRAINT `fk_pvh_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto`(`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_pvh_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'producto_visita_historial'
                    AND constraint_name = 'fk_pvh_usuario'
                    AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_pvh_u = 0,
    'ALTER TABLE `producto_visita_historial` ADD CONSTRAINT `fk_pvh_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
