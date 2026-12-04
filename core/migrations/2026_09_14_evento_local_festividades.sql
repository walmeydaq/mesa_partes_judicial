-- Festividades anuales en evento_local (día/mes fijos, todos los años).
-- Aplicar con apply_evento_local_festividades.php (idempotente).

ALTER TABLE `evento_local`
  ADD COLUMN `es_festividad` TINYINT(1) NOT NULL DEFAULT 0 AFTER `estado`,
  ADD COLUMN `mes` TINYINT UNSIGNED DEFAULT NULL AFTER `es_festividad`,
  ADD COLUMN `dia` TINYINT UNSIGNED DEFAULT NULL AFTER `mes`,
  ADD KEY `idx_evento_festividad_fecha` (`es_festividad`, `mes`, `dia`);

-- Menú portal: Festividades junto a Eventos.
INSERT INTO `menus_portal` (`nombre`, `seccion`, `url`, `orden`, `estado`)
SELECT 'Festividades', 'festividades', '/festividades', COALESCE(MAX(orden), 0) + 1, 'activo'
FROM `menus_portal`
WHERE NOT EXISTS (
  SELECT 1 FROM `menus_portal` WHERE `seccion` = 'festividades'
);
