-- Precio anual opcional en planes del directorio
ALTER TABLE `directorio_plan`
  ADD COLUMN `precio_anual` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `precio_mensual`;
