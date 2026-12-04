-- ============================================================
--  MIGRACIÓN: tarifas_kilometraje + columna `recargo`
--  Fecha    : 2026-05-13
--  Requiere : MariaDB 10.0.2+ (soporta ADD COLUMN IF NOT EXISTS)
--  Notas    :
--   - Idempotente: se puede ejecutar varias veces sin error.
--   - El recargo es un importe fijo (S/) por rango, paralelo a
--     `precio_rango`, asociado a la combinación vehículo + tipo
--     de envío. Por defecto 0.00 para no impactar tarifas previas.
-- ============================================================

START TRANSACTION;

ALTER TABLE `tarifas_kilometraje`
  ADD COLUMN IF NOT EXISTS `recargo` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `precio_rango`;

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia, NO se ejecuta automáticamente)
-- ------------------------------------------------------------
-- ALTER TABLE `tarifas_kilometraje` DROP COLUMN `recargo`;
-- ============================================================
