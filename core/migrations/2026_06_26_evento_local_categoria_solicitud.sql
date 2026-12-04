-- Tipo de evento en solicitudes de publicación
ALTER TABLE `evento_local_solicitud`
  ADD COLUMN IF NOT EXISTS `id_categoria` INT(11) DEFAULT NULL AFTER `descripcion`,
  ADD KEY `idx_evt_sol_categoria` (`id_categoria`);
