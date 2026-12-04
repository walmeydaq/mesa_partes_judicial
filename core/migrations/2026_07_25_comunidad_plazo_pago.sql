-- Plazo de 7 días para pagar membresía pendiente de Comunidad + control de recordatorios.
-- Aplicador idempotente: core/migrations/apply_comunidad_plazo_pago.php

ALTER TABLE `comunidad_membresia`
  ADD COLUMN `fecha_limite_pago` DATE DEFAULT NULL AFTER `id_cupon`,
  ADD COLUMN `fecha_aviso_pago` DATETIME DEFAULT NULL AFTER `fecha_limite_pago`;

UPDATE `comunidad_membresia`
SET `fecha_limite_pago` = DATE_ADD(DATE(`fecha_registro`), INTERVAL 7 DAY)
WHERE `estado` = 'pendiente' AND `fecha_limite_pago` IS NULL;
