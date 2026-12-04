-- Asunto opcional en mensajes de contacto (p. ej. solicitud de gestión de perfil en guía turística).
ALTER TABLE `contactos`
  ADD COLUMN `asunto` varchar(200) DEFAULT NULL AFTER `email`;
