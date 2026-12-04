-- Integridad portal: índices compuestos para listados públicos (sin cambiar resultados)

ALTER TABLE `directorio_afiliados`
  ADD INDEX `idx_af_estado_rubro` (`estado`, `id_rubro`),
  ADD INDEX `idx_af_estado_distrito` (`estado`, `id_distrito`),
  ADD INDEX `idx_af_estado_rec_visitas` (`estado`, `recomendado`, `visitas`);

ALTER TABLE `guia_punto`
  ADD INDEX `idx_guia_estado_orden` (`estado`, `orden`, `nombre`),
  ADD INDEX `idx_guia_estado_tipo` (`estado`, `tipo`);

ALTER TABLE `directorio_rubro_grupo`
  ADD INDEX `idx_grupo_portada` (`estado`, `mostrar_portada`, `orden`);

ALTER TABLE `directorio_publicacion`
  ADD INDEX `idx_pub_autor_punto` (`tipo_autor`, `id_punto`, `estado`, `fecha_publicacion`);

ALTER TABLE `oferta_trabajo`
  ADD INDEX `idx_ot_estado_registro` (`estado`, `fecha_registro`);
