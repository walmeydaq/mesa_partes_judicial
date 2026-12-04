-- El órgano jurisdiccional pertenece a un distrito judicial.

ALTER TABLE `organo_judicial`
  ADD COLUMN `id_distrito_judicial` int(10) UNSIGNED DEFAULT NULL AFTER `id_sede`,
  ADD KEY `idx_organo_judicial_distrito` (`id_distrito_judicial`);
