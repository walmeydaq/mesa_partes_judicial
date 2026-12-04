-- Número, año y correlativo del caso inicial.

ALTER TABLE `legajo`
  ADD COLUMN `caso_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_caso`,
  ADD COLUMN `caso_correlativo` varchar(10) NOT NULL DEFAULT '' AFTER `caso_anio`;

ALTER TABLE `legajo_expediente`
  ADD COLUMN `caso_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_caso`,
  ADD COLUMN `caso_correlativo` varchar(10) NOT NULL DEFAULT '' AFTER `caso_anio`;
