-- Listados recopilados de internet (no son planes Gratuito/Pro/Plus).
-- origen_listado: directorio (oficial) | busqueda_internet
-- url_fuente: enlace de donde se tomó el dato.

ALTER TABLE `directorio_afiliados`
  ADD COLUMN `origen_listado` ENUM('directorio','busqueda_internet') NOT NULL DEFAULT 'directorio' AFTER `id_plan`,
  ADD COLUMN `url_fuente` VARCHAR(500) NULL DEFAULT NULL AFTER `enlace_externo`;

ALTER TABLE `directorio_afiliados`
  ADD INDEX `idx_origen_listado` (`origen_listado`);
