-- Datos de facturación en usuario (panel Mi Cuenta)
ALTER TABLE `usuario`
  ADD COLUMN `ruc` varchar(11) DEFAULT NULL AFTER `dni`,
  ADD COLUMN `razon_social` varchar(200) DEFAULT NULL AFTER `ruc`,
  ADD COLUMN `direccion_facturacion` varchar(255) DEFAULT NULL AFTER `razon_social`;
