-- Año del expediente inicial.

ALTER TABLE `legajo`
  ADD COLUMN `exp_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_externo`;

ALTER TABLE `legajo_expediente`
  ADD COLUMN `exp_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_externo`;
