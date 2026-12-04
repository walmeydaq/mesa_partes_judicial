<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo 'Acceso denegado';
    exit;
}

require __DIR__ . '/../../../../core/db.php';
require_once __DIR__ . '/../../../../includes/trabaja_cv_helper.php';

$id = (int) ($_GET['id_postulacion'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'ID inválido';
    exit;
}

$st = $pdo->prepare(
    'SELECT cv_ruta, cv_nombre_original FROM trabaja_postulacion WHERE id_postulacion = ? LIMIT 1'
);
$st->execute([$id]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    echo 'No encontrado';
    exit;
}

$abs = trabaja_cv_abs_desde_ruta((string) $row['cv_ruta']);
if ($abs === null) {
    http_response_code(404);
    echo 'Archivo no disponible';
    exit;
}

$downloadName = trim((string) ($row['cv_nombre_original'] ?? ''));
if ($downloadName === '' || !str_ends_with(strtolower($downloadName), '.pdf')) {
    $downloadName = 'cv_' . $id . '.pdf';
}
$downloadName = preg_replace('/[^\p{L}\p{N}._\-\s]/u', '', $downloadName) ?: ('cv_' . $id . '.pdf');

header('Content-Type: application/pdf');
header('Content-Length: ' . (string) filesize($abs));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($abs);
exit;
