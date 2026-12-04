-- Datos demo de afiliados
INSERT INTO `directorio_afiliados`
  (`nombre_comercial`, `slug`, `id_rubro`, `id_plan`, `id_distrito`, `direccion`, `latitud`, `longitud`, `detalle`, `whatsapp`, `destacado`, `verificado`, `visitas`, `estado`)
SELECT 'Ferretería Jireh', 'ferreteria-jireh', r.id_rubro, p.id_plan, 1,
  'Av. Mariscal Benavides 120', -13.41850000, -76.13680000,
  'Ferretería con amplio stock en herramientas, pinturas y materiales de construcción.',
  '965123456', 1, 1, 1371, 'activo'
FROM directorio_rubro r, directorio_plan p
WHERE r.slug = 'comprar' AND p.slug = 'total'
  AND NOT EXISTS (SELECT 1 FROM directorio_afiliados WHERE slug = 'ferreteria-jireh');

INSERT INTO `directorio_afiliados`
  (`nombre_comercial`, `slug`, `id_rubro`, `id_plan`, `id_distrito`, `direccion`, `latitud`, `longitud`, `detalle`, `whatsapp`, `destacado`, `verificado`, `visitas`, `estado`)
SELECT 'Pollería El Rico Sabor', 'polleria-el-rico-sabor', r.id_rubro, p.id_plan, 1,
  'Prolg. Tupac Amaru 729', -13.42092395, -76.13834918,
  'Deliciosa comida criolla y pollería al estilo chinchano.',
  '959840452', 1, 0, 892, 'activo'
FROM directorio_rubro r, directorio_plan p
WHERE r.slug = 'comer' AND p.slug = 'basico'
  AND NOT EXISTS (SELECT 1 FROM directorio_afiliados WHERE slug = 'polleria-el-rico-sabor');

INSERT INTO `directorio_afiliado_horarios` (`id_afiliado`, `dia_semana`, `hora_inicio`, `hora_fin`, `estado`)
SELECT a.id_afiliado, 'Lunes', '08:00:00', '20:00:00', 'activo'
FROM directorio_afiliados a WHERE a.slug = 'ferreteria-jireh'
AND NOT EXISTS (SELECT 1 FROM directorio_afiliado_horarios h WHERE h.id_afiliado = a.id_afiliado LIMIT 1);

INSERT INTO `directorio_afiliado_horarios` (`id_afiliado`, `dia_semana`, `hora_inicio`, `hora_fin`, `estado`)
SELECT a.id_afiliado, d.dia, '09:00:00', '22:00:00', 'activo'
FROM directorio_afiliados a
CROSS JOIN (
  SELECT 'Lunes' AS dia UNION SELECT 'Martes' UNION SELECT 'Miércoles'
  UNION SELECT 'Jueves' UNION SELECT 'Viernes' UNION SELECT 'Sábado'
) d
WHERE a.slug = 'polleria-el-rico-sabor'
AND NOT EXISTS (SELECT 1 FROM directorio_afiliado_horarios h WHERE h.id_afiliado = a.id_afiliado LIMIT 1);
