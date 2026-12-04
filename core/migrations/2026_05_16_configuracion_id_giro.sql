-- ============================================================
--  MIGRACIÓN: configuracion.id_giro → giros
--  Fecha    : 2026-05-16
--  Objetivo : Giro de negocio del sitio (Ecommerce, Delivery, etc.)
-- ============================================================

START TRANSACTION;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'configuracion'
                AND column_name  = 'id_giro');
SET @sql := IF(@col = 0,
    'ALTER TABLE `configuracion` ADD COLUMN `id_giro` INT(11) NULL DEFAULT NULL AFTER `modo_sistema`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'configuracion'
               AND constraint_name = 'fk_configuracion_giro');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `configuracion`
       ADD CONSTRAINT `fk_configuracion_giro`
       FOREIGN KEY (`id_giro`) REFERENCES `giros` (`id_giro`)
       ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Delivery Chincha: giro Delivery (id 3) si existe y aún no hay valor
UPDATE `configuracion` c
SET c.`id_giro` = 3
WHERE c.`id` = 1
  AND c.`id_giro` IS NULL
  AND EXISTS (SELECT 1 FROM `giros` g WHERE g.`id_giro` = 3);

COMMIT;

-- ROLLBACK manual:
-- ALTER TABLE `configuracion` DROP FOREIGN KEY `fk_configuracion_giro`;
-- ALTER TABLE `configuracion` DROP COLUMN `id_giro`;
