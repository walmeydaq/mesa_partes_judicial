-- Visitas del catálogo público afiliado
-- Fecha: 2026-06-24 | Zona horaria: America/Lima

ALTER TABLE `directorio_afiliado_catalogo_config`
  ADD COLUMN IF NOT EXISTS `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `vista_categorias`;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_catalogo_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_afiliado` BIGINT(20) UNSIGNED NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_acvh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_acvh_afiliado` (`id_afiliado`),
  KEY `idx_acvh_fecha` (`fecha_visita`),
  KEY `idx_acvh_usuario_afiliado_fecha` (`id_usuario`, `id_afiliado`, `fecha_visita`),
  KEY `idx_acvh_ip_afiliado_fecha` (`ip`, `id_afiliado`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Rollback manual:
-- DROP TABLE directorio_afiliado_catalogo_visita_historial;
-- ALTER TABLE directorio_afiliado_catalogo_config DROP COLUMN visitas;
