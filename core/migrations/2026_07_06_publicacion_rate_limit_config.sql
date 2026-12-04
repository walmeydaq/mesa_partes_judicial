-- Rate limit publicaciones: cooldown y tope horario en configuracion
START TRANSACTION;

ALTER TABLE `configuracion`
  ADD COLUMN `pub_cooldown_seg` int(11) NOT NULL DEFAULT 60,
  ADD COLUMN `pub_max_por_hora` int(11) NOT NULL DEFAULT 10;

COMMIT;
