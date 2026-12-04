-- Periodo de facturación en suscripciones del directorio
ALTER TABLE `directorio_suscripcion`
  ADD COLUMN `periodo_facturacion` enum('mensual','anual') NOT NULL DEFAULT 'mensual' AFTER `id_plan`;
