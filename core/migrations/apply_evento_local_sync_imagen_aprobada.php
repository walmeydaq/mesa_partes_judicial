<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$st = $pdo->exec(
    "UPDATE evento_local e
     INNER JOIN evento_local_solicitud s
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
     WHERE e.url_imagen IS NULL OR e.url_imagen = ''"
);

echo json_encode([
    'ok' => true,
    'msg' => 'Imágenes de eventos sincronizadas desde solicitudes aprobadas',
    'filas' => (int) $st,
], JSON_UNESCAPED_UNICODE);
