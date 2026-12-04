-- Iconos de rubros en portada (debajo del buscador)
ALTER TABLE `directorio_rubro`
  ADD COLUMN `mostrar_portada` tinyint(1) NOT NULL DEFAULT 1
  COMMENT '1 = mostrar chip/icono en portada'
  AFTER `estado`;
