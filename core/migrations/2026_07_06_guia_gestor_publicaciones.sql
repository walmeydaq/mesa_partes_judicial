-- Gestor de usuario en guía turística + publicaciones tipo guia
START TRANSACTION;

ALTER TABLE `guia_punto`
  ADD COLUMN `id_usuario` bigint(20) UNSIGNED DEFAULT NULL AFTER `estado`,
  ADD KEY `idx_guia_punto_usuario` (`id_usuario`);

ALTER TABLE `directorio_publicacion`
  MODIFY COLUMN `tipo_autor` enum('usuario','afiliado','guia') NOT NULL DEFAULT 'afiliado',
  ADD COLUMN `id_punto` int(11) DEFAULT NULL AFTER `id_afiliado`,
  ADD KEY `idx_pub_guia_punto` (`tipo_autor`, `id_punto`);

COMMIT;
