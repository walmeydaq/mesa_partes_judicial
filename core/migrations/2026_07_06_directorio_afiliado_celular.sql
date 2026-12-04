-- Celular del afiliado (independiente de WhatsApp)
ALTER TABLE `directorio_afiliados`
  ADD COLUMN `celular` varchar(20) DEFAULT NULL AFTER `whatsapp`;
