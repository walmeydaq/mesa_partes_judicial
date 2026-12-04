-- Mercado Pago: método de pago + referencias en pedido y credito_recarga

ALTER TABLE `pedido`
  MODIFY COLUMN `pago_metodo` ENUM('culqi','yape','plin','transferencia','efectivo','credito','mercadopago') NULL;

ALTER TABLE `pedido`
  ADD COLUMN `mp_preference_id` VARCHAR(120) NULL AFTER `culqi_token`,
  ADD COLUMN `mp_payment_id` VARCHAR(120) NULL AFTER `mp_preference_id`;

ALTER TABLE `credito_recarga`
  MODIFY COLUMN `pago_metodo` ENUM('culqi','yape','plin','mercadopago') NOT NULL;

ALTER TABLE `credito_recarga`
  ADD COLUMN `mp_preference_id` VARCHAR(120) NULL AFTER `culqi_charge_id`,
  ADD COLUMN `mp_payment_id` VARCHAR(120) NULL AFTER `mp_preference_id`;
