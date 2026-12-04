-- ============================================================
--  MIGRACIÓN: log de búsquedas del directorio
--  Fecha    : 2026-06-28
--  Objetivo : registrar términos buscados en listado y autocomplete
--  Rollback : DROP TABLE directorio_busqueda_log;
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `directorio_busqueda_log` (
  `id_busqueda` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `termino` VARCHAR(255) NOT NULL,
  `resultados` INT(11) NOT NULL DEFAULT 0,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `id_rubro` INT(11) DEFAULT NULL,
  `id_distrito` INT(11) DEFAULT NULL,
  `origen` ENUM('listado','autocomplete') NOT NULL DEFAULT 'listado',
  `fecha_busqueda` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_busqueda`),
  KEY `idx_dbl_fecha` (`fecha_busqueda`),
  KEY `idx_dbl_termino` (`termino`),
  KEY `idx_dbl_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @fk_dbl_u := (SELECT COUNT(*) FROM information_schema.table_constraints
                  WHERE table_schema = DATABASE()
                    AND table_name   = 'directorio_busqueda_log'
                    AND constraint_name = 'fk_dbl_usuario'
                    AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk_dbl_u = 0,
    'ALTER TABLE `directorio_busqueda_log` ADD CONSTRAINT `fk_dbl_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
