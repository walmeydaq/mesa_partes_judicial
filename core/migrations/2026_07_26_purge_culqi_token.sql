-- Purga de tokens Culqi históricos (no almacenar tokens de tarjeta/pago).
-- Idempotente vía apply_purge_culqi_token.php

UPDATE `pedido` SET `culqi_token` = NULL WHERE `culqi_token` IS NOT NULL;
UPDATE `credito_recarga` SET `culqi_token` = NULL WHERE `culqi_token` IS NOT NULL;
