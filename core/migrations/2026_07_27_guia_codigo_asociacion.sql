-- Código de asociación para puntos de guía turística y correo admin de notificaciones.

ALTER TABLE `guia_punto`
  ADD COLUMN `codigo_asociacion` VARCHAR(16) NULL DEFAULT NULL AFTER `id_usuario`,
  ADD UNIQUE KEY `uk_guia_punto_codigo_asociacion` (`codigo_asociacion`);

ALTER TABLE `configuracion`
  ADD COLUMN `correo_admin_notificaciones` VARCHAR(255) NULL DEFAULT NULL AFTER `Whatsapp_Central`;
