-- Vincula productos con subcategorías para filtrado en catálogo
ALTER TABLE `producto`
  ADD COLUMN `id_subcategoria` BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER `id_categoria`,
  ADD KEY `idx_producto_subcategoria` (`id_subcategoria`);

ALTER TABLE `producto`
  ADD CONSTRAINT `fk_producto_subcategoria`
    FOREIGN KEY (`id_subcategoria`) REFERENCES `subcategoria` (`id_subcategoria`)
    ON DELETE SET NULL ON UPDATE CASCADE;
