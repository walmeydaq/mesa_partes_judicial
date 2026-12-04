-- Sede del catálogo de legajo y asignación en el órgano jurisdiccional.

CREATE TABLE IF NOT EXISTS `sede` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sede_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `organo_judicial`
  ADD COLUMN `id_sede` int(10) UNSIGNED DEFAULT NULL AFTER `descripcion`,
  ADD KEY `idx_organo_judicial_sede` (`id_sede`);
