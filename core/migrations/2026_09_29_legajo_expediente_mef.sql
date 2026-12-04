-- Clase del cuaderno (EX expediente, CA caso), MEF y partes opcionales por expediente.

CREATE TABLE IF NOT EXISTS `legajo_expediente_parte` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_expediente` bigint(20) UNSIGNED NOT NULL,
  `id_legajo_parte` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legajo_expediente_parte` (`id_expediente`, `id_legajo_parte`),
  KEY `idx_legajo_expediente_parte_parte` (`id_legajo_parte`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
