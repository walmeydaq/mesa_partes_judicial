-- Marketplace: distrito desde tabla distritos (id_distrito).
-- Aplicador: core/migrations/apply_marketplace_id_distrito.php

ALTER TABLE `marketplace_producto`
  ADD COLUMN `id_distrito` INT UNSIGNED NULL DEFAULT NULL AFTER `distrito`,
  ADD KEY `idx_marketplace_producto_distrito` (`id_distrito`);
