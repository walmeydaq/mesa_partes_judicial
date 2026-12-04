-- La materia del catálogo de legajo pertenece a una especialidad.

ALTER TABLE `materia`
  ADD COLUMN `id_especialidad` int(10) UNSIGNED DEFAULT NULL AFTER `descripcion`,
  ADD KEY `idx_materia_especialidad` (`id_especialidad`);
