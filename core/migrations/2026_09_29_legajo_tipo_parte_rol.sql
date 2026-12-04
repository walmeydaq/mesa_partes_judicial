-- Tipos de parte del proceso: demandante y demandado.

INSERT INTO `tipo_parte` (`codigo`, `descripcion`, `estado`)
SELECT 'DEM', 'Demandante', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_parte` WHERE `codigo` = 'DEM');

INSERT INTO `tipo_parte` (`codigo`, `descripcion`, `estado`)
SELECT 'DDO', 'Demandado', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_parte` WHERE `codigo` = 'DDO');
