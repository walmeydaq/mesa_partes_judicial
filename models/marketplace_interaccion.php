<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/marketplace_helper.php';
security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['usuario']['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!security_csrf_validate($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Token CSRF inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idUsuario = (int) $_SESSION['usuario']['id'];
$action = trim((string) ($_POST['action'] ?? 'valorar'));

try {
    if ($action === 'valorar') {
        $idVendedor = (int) ($_POST['id_vendedor'] ?? 0);
        $idProducto = (int) ($_POST['id_producto'] ?? 0);
        $puntuacion = (int) ($_POST['puntuacion'] ?? 0);
        $comentario = (string) ($_POST['comentario'] ?? '');
        $res = marketplace_vendedor_valorar($pdo, $idVendedor, $idUsuario, $puntuacion, $comentario, $idProducto);
        if (!$res['ok']) {
            http_response_code(400);
        }
        $rating = marketplace_vendedor_rating($pdo, $idVendedor);
        echo json_encode([
            'ok' => $res['ok'],
            'msg' => $res['msg'],
            'rating' => $rating,
            'mi_valoracion' => marketplace_vendedor_mi_valoracion($pdo, $idVendedor, $idUsuario),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reportar') {
        $idVendedor = (int) ($_POST['id_vendedor'] ?? 0);
        $idProducto = (int) ($_POST['id_producto'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? 'otro'));
        $comentario = (string) ($_POST['comentario'] ?? '');
        $res = marketplace_vendedor_reportar($pdo, $idVendedor, $idUsuario, $motivo, $comentario, $idProducto);
        if (!$res['ok']) {
            http_response_code(400);
        }
        echo json_encode(['ok' => $res['ok'], 'msg' => $res['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('marketplace_interaccion: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error interno.'], JSON_UNESCAPED_UNICODE);
}
