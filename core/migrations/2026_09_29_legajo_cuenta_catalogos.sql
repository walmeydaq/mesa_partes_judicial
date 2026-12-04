INSERT INTO `tipo_documento` (`codigo`, `descripcion`, `estado`)
SELECT 'CA', 'Caso', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_documento` WHERE `codigo` = 'CA');
