-- Catálogo afiliado: pedidos WhatsApp y vista de categorías
-- Fecha: 2026-06-24
-- Zona horaria: America/Lima (aplicar vía script PHP)

-- Agregar columnas a directorio_afiliado_catalogo_config
ALTER TABLE `directorio_afiliado_catalogo_config`
  ADD COLUMN IF NOT EXISTS `pedido_activo` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Permite pedidos por WhatsApp' AFTER `catalogo_activo`,
  ADD COLUMN IF NOT EXISTS `vista_categorias` ENUM('combo','acordeon') NOT NULL DEFAULT 'combo' COMMENT 'Modo de navegación por categorías' AFTER `pedido_activo`;

-- Rollback (manual):
-- ALTER TABLE `directorio_afiliado_catalogo_config`
--   DROP COLUMN `vista_categorias`,
--   DROP COLUMN `pedido_activo`;
