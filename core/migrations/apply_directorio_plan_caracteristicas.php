<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_plan'
       AND COLUMN_NAME = 'caracteristicas_json'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        'ALTER TABLE `directorio_plan`
         ADD COLUMN `caracteristicas_json` TEXT NULL DEFAULT NULL AFTER `max_fotos`'
    );
}

$defaults = [
    'total' => [
        'nombre' => 'Impacto Total',
        'max_fotos' => 10,
        'json' => '{"logotipo":true,"portada":true,"mapa":true,"galeria":true,"horarios":true,"perfil":true,"ubicacion":true,"datos_principales":true,"datos_contacto":true,"perfil_publico":true}',
    ],
    'gratuito' => [
        'json' => '{"logotipo":true,"portada":false,"mapa":false,"galeria":false,"horarios":false,"perfil":true,"ubicacion":false,"datos_principales":true,"datos_contacto":true,"perfil_publico":true}',
    ],
    'basico' => [
        'json' => '{"logotipo":true,"portada":true,"mapa":false,"galeria":false,"horarios":true,"perfil":true,"ubicacion":false,"datos_principales":true,"datos_contacto":true,"perfil_publico":true}',
    ],
];

$st = $pdo->prepare(
    'UPDATE directorio_plan SET caracteristicas_json = COALESCE(NULLIF(caracteristicas_json, \'\'), ?)
     WHERE slug = ?'
);

foreach ($defaults as $slug => $meta) {
    $st->execute([$meta['json'], $slug]);
}

$pdo->exec("UPDATE directorio_plan SET nombre = 'Impacto Total', max_fotos = 10 WHERE slug = 'total'");

echo json_encode(['ok' => true, 'msg' => 'Características de planes aplicadas'], JSON_UNESCAPED_UNICODE);
