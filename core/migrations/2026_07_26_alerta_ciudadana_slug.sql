-- Columna slug para URL amigable de alertas ciudadanas
ALTER TABLE `alerta_ciudadana`
  ADD COLUMN `slug` VARCHAR(140) NULL DEFAULT NULL AFTER `id_alerta`,
  ADD UNIQUE KEY `uk_alerta_ciudadana_slug` (`slug`);
