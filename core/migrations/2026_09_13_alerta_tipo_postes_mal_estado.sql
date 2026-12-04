-- Tipo de alerta: Postes en mal estado (idempotente por slug)
INSERT INTO `alerta_ciudadana_tipo` (`slug`, `label`, `icon`, `color`, `orden`, `estado`)
SELECT 'postes_mal_estado', 'Postes en mal estado', 'fa-bolt', '#64748b', x.sig_orden, 'activo'
FROM (
  SELECT COALESCE(MAX(`orden`), 0) + 1 AS sig_orden
  FROM `alerta_ciudadana_tipo`
) x
WHERE NOT EXISTS (
  SELECT 1 FROM `alerta_ciudadana_tipo` t WHERE t.`slug` = 'postes_mal_estado'
);
