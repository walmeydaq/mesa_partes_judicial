-- Tipo de comprobante y datos de boleta en usuario
ALTER TABLE `usuario`
  ADD COLUMN `tipo_comprobante` enum('boleta','factura') DEFAULT NULL AFTER `direccion_facturacion`,
  ADD COLUMN `facturacion_dni` char(8) DEFAULT NULL AFTER `tipo_comprobante`,
  ADD COLUMN `facturacion_nombres` varchar(100) DEFAULT NULL AFTER `facturacion_dni`,
  ADD COLUMN `facturacion_apellidos` varchar(100) DEFAULT NULL AFTER `facturacion_nombres`;
