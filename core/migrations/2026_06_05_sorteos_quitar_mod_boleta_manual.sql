-- Eliminar modalidad duplicada mod_boleta_manual (cubierta por mod_pedido_tienda / subir comprobante)
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'mod_boleta_manual') > 0,
    'ALTER TABLE `sorteos` DROP COLUMN `mod_boleta_manual`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
