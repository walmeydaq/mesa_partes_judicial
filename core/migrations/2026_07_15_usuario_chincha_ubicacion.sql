-- Ubicación Chincha en perfil de usuario (nacimiento / residencia / distrito).

ALTER TABLE `usuario`
  ADD COLUMN `naciste_chincha` tinyint(1) DEFAULT NULL AFTER `fecha_nacimiento`,
  ADD COLUMN `vives_chincha` tinyint(1) DEFAULT NULL AFTER `naciste_chincha`,
  ADD COLUMN `id_distrito` int(11) DEFAULT NULL AFTER `vives_chincha`;
