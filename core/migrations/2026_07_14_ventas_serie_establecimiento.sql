-- ============================================================
--  MIGRACIÓN: ventas.id_establecimiento (series vía serie_docs)
--  Fecha    : 2026-07-14
--  Aplicar  : apply_ventas_serie_establecimiento.php
-- ============================================================

-- Ejecutar preferentemente el apply PHP (idempotente).
-- Referencia SQL:

-- ALTER TABLE `ventas`
--   ADD COLUMN `id_establecimiento` INT(11) NULL AFTER `id_venta`,
--   ADD KEY `idx_ventas_establecimiento` (`id_establecimiento`);

-- Tipos YA existentes habitualmente: NV, FA, BO en tipo_docs.
-- Series: registrar en admin → Establecimientos → Series (por local).
