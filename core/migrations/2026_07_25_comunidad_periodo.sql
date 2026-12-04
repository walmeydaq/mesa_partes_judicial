-- Comunidad: precio mensual + periodo (mensual|anual) en pago y membresía.
-- Aplicador idempotente: core/migrations/apply_comunidad_periodo.php

ALTER TABLE `configuracion`
  ADD COLUMN `comunidad_precio_mensual` DECIMAL(10,2) NOT NULL DEFAULT 0.00
  AFTER `comunidad_precio_anual`;

ALTER TABLE `comunidad_pago`
  ADD COLUMN `periodo` ENUM('mensual','anual') NOT NULL DEFAULT 'anual'
  AFTER `id_usuario`;

ALTER TABLE `comunidad_membresia`
  ADD COLUMN `periodo` ENUM('mensual','anual') DEFAULT NULL
  AFTER `estado`;

UPDATE `comunidad_membresia`
SET `periodo` = 'anual'
WHERE `estado` = 'activo' AND `periodo` IS NULL;
