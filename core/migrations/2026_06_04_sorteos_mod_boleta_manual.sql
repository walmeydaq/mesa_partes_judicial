-- Separar modalidad "comprobante manual" de "pedido recojo en tienda"
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_boleta_manual') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `mod_boleta_manual` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mod_pedido_tienda`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Legacy: quien tenía monto mínimo pero no pedido tienda online → comprobante manual
UPDATE `sorteos` SET `mod_boleta_manual` = 1
WHERE `monto_min_boleta` > 0 AND `mod_pedido_tienda` = 0 AND `mod_boleta_manual` = 0;
