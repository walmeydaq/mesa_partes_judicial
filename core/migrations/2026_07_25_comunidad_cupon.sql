-- Cupón de descuento en membresía/pago de comunidad (reutiliza directorio_cupon).
-- Aplicador: core/migrations/apply_comunidad_cupon.php

ALTER TABLE `comunidad_membresia`
  ADD COLUMN `id_cupon` INT(11) DEFAULT NULL AFTER `fecha_fin`;

ALTER TABLE `comunidad_pago`
  ADD COLUMN `precio_lista` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monto`,
  ADD COLUMN `descuento` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `precio_lista`,
  ADD COLUMN `id_cupon` INT(11) DEFAULT NULL AFTER `descuento`;

ALTER TABLE `comunidad_pago`
  MODIFY COLUMN `pago_metodo` ENUM('yape','plin','cupon') NOT NULL;
