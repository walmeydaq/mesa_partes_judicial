-- Integridad portal: alinear tipos de columnas referenciadas
-- directorio_afiliado_catalogo_config.id_afiliado debe coincidir con directorio_afiliados.id_afiliado

ALTER TABLE `directorio_afiliado_catalogo_config`
  MODIFY COLUMN `id_afiliado` INT(11) NOT NULL;

ALTER TABLE `directorio_afiliado_catalogo_visita_historial`
  MODIFY COLUMN `id_afiliado` INT(11) NOT NULL;

ALTER TABLE `directorio_afiliados`
  MODIFY COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE `oferta_trabajo`
  MODIFY COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0;
