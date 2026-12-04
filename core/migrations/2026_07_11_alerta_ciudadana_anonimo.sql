ALTER TABLE `alerta_ciudadana`
  ADD COLUMN `es_anonimo` tinyint(1) NOT NULL DEFAULT 0 AFTER `url_imagen`;
