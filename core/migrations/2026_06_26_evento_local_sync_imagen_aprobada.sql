-- Sincronizar banner y coordenadas desde solicitudes aprobadas hacia eventos sin imagen
UPDATE `evento_local` e
INNER JOIN `evento_local_solicitud` s
  ON s.titulo = e.titulo
 AND s.fecha_inicio = e.fecha_inicio
 AND s.estado = 'aprobada'
 AND s.url_imagen IS NOT NULL
 AND s.url_imagen <> ''
SET
  e.url_imagen = COALESCE(NULLIF(e.url_imagen, ''), s.url_imagen),
  e.latitud = COALESCE(e.latitud, s.latitud),
  e.longitud = COALESCE(e.longitud, s.longitud),
  e.id_categoria = COALESCE(e.id_categoria, s.id_categoria)
WHERE e.url_imagen IS NULL OR e.url_imagen = '';
