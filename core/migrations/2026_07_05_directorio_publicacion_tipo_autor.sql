-- Publicaciones: autor usuario o afiliado
START TRANSACTION;

ALTER TABLE `directorio_publicacion`
  ADD COLUMN `tipo_autor` enum('usuario','afiliado') NOT NULL DEFAULT 'afiliado' AFTER `id_usuario`;

ALTER TABLE `directorio_publicacion`
  MODIFY COLUMN `id_afiliado` int(11) NULL DEFAULT NULL;

COMMIT;
