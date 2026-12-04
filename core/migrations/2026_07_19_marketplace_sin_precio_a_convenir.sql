-- Marketplace: eliminar «precio a convenir»; todo anuncio lleva precio publicado.
-- Aplicador: core/migrations/apply_marketplace_sin_precio_a_convenir.php

UPDATE `marketplace_producto`
SET `precio` = 0
WHERE `precio` IS NULL;

ALTER TABLE `marketplace_producto`
  MODIFY COLUMN `precio` DECIMAL(10,2) NOT NULL DEFAULT 0;

ALTER TABLE `marketplace_producto`
  DROP COLUMN `precio_a_convenir`;
