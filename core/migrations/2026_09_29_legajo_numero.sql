-- Número visible del legajo: LG/00000001-2026 o LF/00000001-2026.
-- El correlativo es por tipo (LG o LF) y por año. El id interno no cambia.

CREATE TABLE IF NOT EXISTS `legajo_numero_serie` (
  `anio` smallint(5) UNSIGNED NOT NULL,
  `tipo` char(2) NOT NULL,
  `correlativo` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`, `tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
