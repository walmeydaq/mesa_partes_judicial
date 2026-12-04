-- Marketplace: marca de revisión admin (no bloquea la publicación).
-- Aplicador: core/migrations/apply_marketplace_visto_admin.php

ALTER TABLE `marketplace_producto`
  ADD COLUMN `visto_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `visitas`,
  ADD KEY `idx_marketplace_producto_visto_admin` (`visto_admin`);

-- Los anuncios ya existentes no deben inflar el globo; solo los nuevos.
UPDATE `marketplace_producto` SET `visto_admin` = 1 WHERE `visto_admin` = 0;
