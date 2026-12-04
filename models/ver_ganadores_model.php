<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
// models/ver_ganadores_model.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../core/db.php';

$token = $_GET['token'] ?? '';

try {
    if (empty($token)) {
        throw new Exception("Token no proporcionado");
    }

    // 1. Obtener el título del sorteo para la cabecera
    $stmtSorteo = $pdo->prepare("SELECT titulo FROM sorteos WHERE token_unico = ? LIMIT 1");
    $stmtSorteo->execute([$token]);
    $sorteo = $stmtSorteo->fetch(PDO::FETCH_ASSOC);

    if (!$sorteo) {
        throw new Exception("Sorteo no encontrado");
    }

    // 2. Obtener fotos usando el nuevo campo token_unico
    $stmtFotos = $pdo->prepare("SELECT url_foto FROM sorteo_ganadores_fotos WHERE token_unico = ?");
    $stmtFotos->execute([$token]);
    $fotos = $stmtFotos->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true, 
        'titulo' => $sorteo['titulo'],
        'fotos' => $fotos
    ]);
} catch (Throwable $e) {
    security_json_error($e);
}
?>