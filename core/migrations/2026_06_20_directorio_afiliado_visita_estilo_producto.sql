-- ============================================================
--  MIGRACIÓN: visitas afiliado al estilo producto (delivery)
--  Fecha    : 2026-06-20
--  Objetivo : historial por usuario/IP con intervalo anti-duplicado
--  Rollback : DROP TABLE directorio_afiliado_visita_historial;
--             (recrear tabla agregada diaria si fuera necesario)
-- ============================================================

START TRANSACTION;

DROP TABLE IF EXISTS `directorio_afiliado_visita_historial`;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_afiliado`  INT(11) NOT NULL,
  `id_usuario`   BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip`           VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_avh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_avh_afiliado` (`id_afiliado`),
  KEY `idx_avh_fecha` (`fecha_visita`),
  KEY `idx_avh_usuario_afiliado_fecha` (`id_usuario`, `id_afiliado`, `fecha_visita`),
  KEY `idx_avh_ip_afiliado_fecha` (`ip`, `id_afiliado`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_avh_a := (SELECT COUNT(*) FROM information_schema.table_constraints
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'directorio_afiliado_visita_historial'
                    AND constraint_name = 'fk_avh_afiliado'
                    AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_avh_a = 0,
    'ALTER TABLE `directorio_afiliado_visita_historial` ADD CONSTRAINT `fk_avh_afiliado` FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_avh_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'directorio_afiliado_visita_historial'
                    AND constraint_name = 'fk_avh_usuario'
                    AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_avh_u = 0,
    'ALTER TABLE `directorio_afiliado_visita_historial` ADD CONSTRAINT `fk_avh_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
