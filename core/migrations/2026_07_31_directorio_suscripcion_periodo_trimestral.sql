-- Periodo trimestral en suscripciones del directorio
ALTER TABLE `directorio_suscripcion`
  MODIFY COLUMN `periodo_facturacion` enum('mensual','trimestral','anual') NOT NULL DEFAULT 'mensual';
