-- ============================================================
--  MIGRACIÓN: campo recomendado en directorio_afiliados
--  Fecha    : 2026-06-20
--  Objetivo : Marcar afiliados recomendados (badge en tarjetas)
--  Rollback : ALTER TABLE directorio_afiliados DROP COLUMN recomendado;
-- ============================================================

START TRANSACTION;

SET @col_recomendado := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'directorio_afiliados'
      AND column_name = 'recomendado'
);

SET @sql := IF(@col_recomendado = 0,
    'ALTER TABLE `directorio_afiliados` ADD COLUMN `recomendado` tinyint(1) NOT NULL DEFAULT 0 AFTER `destacado`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `directorio_afiliados`
SET `recomendado` = COALESCE(`destacado`, 0)
WHERE `recomendado` = 0 AND COALESCE(`destacado`, 0) = 1;

SET @idx_recomendado := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'directorio_afiliados'
      AND index_name = 'idx_afiliado_recomendado'
);

SET @sql := IF(@idx_recomendado = 0,
    'ALTER TABLE `directorio_afiliados` ADD KEY `idx_afiliado_recomendado` (`recomendado`)',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
