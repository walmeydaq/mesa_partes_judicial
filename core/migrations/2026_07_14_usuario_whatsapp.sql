-- WhatsApp separado de teléfono en usuario (mensajería WA).
-- Backfill: copia teléfono existente a whatsapp para no romper contactos actuales.

ALTER TABLE `usuario`
  ADD COLUMN `whatsapp` varchar(20) DEFAULT NULL AFTER `telefono`;

UPDATE `usuario`
   SET `whatsapp` = `telefono`
 WHERE (`whatsapp` IS NULL OR TRIM(`whatsapp`) = '')
   AND `telefono` IS NOT NULL
   AND TRIM(`telefono`) <> '';
