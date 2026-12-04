-- Publicador del evento (usuario que envió la solicitud o admin)
ALTER TABLE `evento_local`
  ADD COLUMN IF NOT EXISTS `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `organizador`,
  ADD KEY IF NOT EXISTS `idx_evento_local_usuario` (`id_usuario`);

ALTER TABLE `evento_local_solicitud`
  ADD COLUMN IF NOT EXISTS `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `organizador`,
  ADD KEY IF NOT EXISTS `idx_evento_solicitud_usuario` (`id_usuario`);

-- Vincular solicitudes y eventos existentes por email de contacto
UPDATE `evento_local_solicitud` s
INNER JOIN `usuario` u
  ON LOWER(TRIM(u.email)) COLLATE utf8mb4_general_ci = LOWER(TRIM(s.contacto_email)) COLLATE utf8mb4_general_ci
SET s.id_usuario = u.id_usuario
WHERE s.id_usuario IS NULL AND TRIM(s.contacto_email) <> '';

UPDATE `evento_local` e
INNER JOIN `evento_local_solicitud` s
  ON s.titulo = e.titulo AND s.fecha_inicio = e.fecha_inicio AND s.estado = 'aprobada'
SET e.id_usuario = s.id_usuario
WHERE e.id_usuario IS NULL AND s.id_usuario IS NOT NULL;
