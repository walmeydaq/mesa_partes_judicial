-- Última actualización de información en afiliados y guía turística
ALTER TABLE `directorio_afiliados`
  ADD COLUMN `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  AFTER `fecha_registro`;

ALTER TABLE `guia_punto`
  ADD COLUMN `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  AFTER `fecha_registro`;

UPDATE `directorio_afiliados` SET `fecha_actualizacion` = `fecha_registro` WHERE `fecha_actualizacion` IS NULL OR `fecha_actualizacion` = '0000-00-00 00:00:00';
UPDATE `guia_punto` SET `fecha_actualizacion` = `fecha_registro` WHERE `fecha_actualizacion` IS NULL OR `fecha_actualizacion` = '0000-00-00 00:00:00';
