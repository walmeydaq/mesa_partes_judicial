-- Etiquetas de búsqueda para afiliados del directorio
ALTER TABLE `directorio_afiliados`
  ADD COLUMN `etiquetas` VARCHAR(500) DEFAULT NULL
  COMMENT 'Etiquetas separadas por coma';
