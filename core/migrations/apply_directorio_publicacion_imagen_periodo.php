<?php
declare(strict_types=1);

date_default_timezone_set('America/Lima');

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/directorio_publicacion_helper.php';

$pdo->exec("SET NAMES utf8mb4");

$st = $pdo->query(
    "SELECT id_publicacion, imagen, fecha_publicacion
     FROM directorio_publicacion
     WHERE imagen IS NOT NULL AND TRIM(imagen) <> ''"
);

$moved = 0;
$skipped = 0;
$errors = [];

while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
    $id = (int) ($row['id_publicacion'] ?? 0);
    $path = trim((string) ($row['imagen'] ?? ''));
    if ($id <= 0 || $path === '') {
        continue;
    }

    if (preg_match('#^img/publicaciones/[0-9]{6}/#', $path)) {
        $skipped++;
        continue;
    }

    if (!preg_match('#^img/publicaciones/[a-zA-Z0-9._-]+$#', $path)) {
        $errors[] = "Ruta inválida en id {$id}: {$path}";
        continue;
    }

    $periodo = directorio_publicacion_periodo_carpeta((string) ($row['fecha_publicacion'] ?? ''));
    $dirAbs = directorio_publicacion_imagen_dir_abs() . DIRECTORY_SEPARATOR . $periodo;
    if (!is_dir($dirAbs) && !mkdir($dirAbs, 0775, true) && !is_dir($dirAbs)) {
        $errors[] = "No se pudo crear carpeta {$periodo} para id {$id}";
        continue;
    }

    $fileName = basename($path);
    $src = __DIR__ . '/../../' . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $dst = $dirAbs . DIRECTORY_SEPARATOR . $fileName;
    $newRel = 'img/publicaciones/' . $periodo . '/' . $fileName;

    if (!is_file($src)) {
        $errors[] = "Archivo no encontrado id {$id}: {$path}";
        continue;
    }

    if (is_file($dst)) {
        $errors[] = "Destino ya existe id {$id}: {$newRel}";
        continue;
    }

    if (!rename($src, $dst)) {
        $errors[] = "No se pudo mover id {$id}: {$path}";
        continue;
    }

    $upd = $pdo->prepare('UPDATE directorio_publicacion SET imagen = ? WHERE id_publicacion = ?');
    $upd->execute([$newRel, $id]);
    $moved++;
}

echo json_encode([
    'ok' => empty($errors),
    'moved' => $moved,
    'skipped' => $skipped,
    'errors' => $errors,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
