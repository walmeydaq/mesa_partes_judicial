<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_recibido = $_POST['id_establecimiento'] ?? null;
    $nuevo_id = (int) $id_recibido;

    if ($nuevo_id > 0) {
        $_SESSION['id_establecimiento'] = $nuevo_id;
        echo json_encode(['ok' => true, 'msg' => 'Establecimiento actualizado'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'ok' => false,
            'msg' => 'ID de establecimiento inválido',
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

echo json_encode(['ok' => false, 'msg' => 'Solicitud inválida'], JSON_UNESCAPED_UNICODE);
