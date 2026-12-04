-- Renombrar módulo de listas de regalos (evento_principal) a celebraciones.
-- No afecta evento_local / evento_local_solicitud (publicar evento).

RENAME TABLE `evento_principal` TO `celebracion`;
RENAME TABLE `evento_tipo` TO `celebracion_tipo`;
RENAME TABLE `evento_lista_regalos` TO `celebracion_lista_regalos`;
RENAME TABLE `evento_reserva` TO `celebracion_reserva`;
RENAME TABLE `evento_invitados` TO `celebracion_invitado`;

ALTER TABLE `celebracion` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `celebracion_lista_regalos` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL;
ALTER TABLE `celebracion_reserva` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL;
ALTER TABLE `celebracion_invitado` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL;

UPDATE `menus_admin`
SET `nombre` = 'Celebraciones',
    `current_page` = 'celebraciones',
    `url` = '../celebraciones/celebraciones.php'
WHERE `current_page` = 'eventos'
   OR `url` LIKE '%modules/eventos/eventos.php%'
   OR `url` LIKE '%/eventos/eventos.php%';
