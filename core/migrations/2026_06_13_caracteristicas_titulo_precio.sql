-- Características: título dual (pedido vs ficha) e importe por opción
-- Ejecutar una vez en la base de datos del proyecto.
-- Zona horaria recomendada: America/Lima

SET NAMES utf8mb4;

ALTER TABLE `producto_caracteristica`
  ADD COLUMN `titulo_ficha` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Pregunta visible en ficha/modal' AFTER `titulo`;

ALTER TABLE `producto_caracteristica_opcion`
  ADD COLUMN `precio_extra` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Importe adicional al seleccionar la opción' AFTER `etiqueta`;
