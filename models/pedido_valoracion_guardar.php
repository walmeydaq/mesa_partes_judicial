<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_valoracion_helper.php';

$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$codigo = isset($_POST['codigo']) ? (string) $_POST['codigo'] : null;
$tipo = strtolower(trim((string) ($_POST['tipo'] ?? '')));
$puntuacion = (int) ($_POST['puntuacion'] ?? 0);
$comentario = isset($_POST['comentario']) ? (string) $_POST['comentario'] : null;
$idAsociado = (int) ($_POST['id_asociado'] ?? 0);
$usuario = $_SESSION['usuario'] ?? null;

if ($idPedido <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Pedido inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!pedido_valoracion_usuario_puede_acceder($pdo, $idPedido, $codigo, is_array($usuario) ? $usuario : null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rateKey = 'ped_val_' . $idPedido . '_' . ($_SERVER['REMOTE_ADDR'] ?? 'cli');
if (!security_rate_limit($rateKey, 15, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'msg' => 'Demasiados intentos. Espera unos minutos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($tipo === 'asociado') {
        if ($idAsociado <= 0) {
            throw new InvalidArgumentException('Asociado inválido.');
        }
        pedido_valoracion_guardar_asociado($pdo, $idPedido, $idAsociado, $puntuacion, $comentario);
        echo json_encode(['ok' => true, 'msg' => 'Gracias por calificar la preparación.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($tipo === 'repartidor') {
        pedido_valoracion_guardar_repartidor($pdo, $idPedido, $puntuacion, $comentario);
        echo json_encode(['ok' => true, 'msg' => 'Gracias por calificar la entrega.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new InvalidArgumentException('Tipo de calificación no válido.');
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e, 500, 'No se pudo guardar la calificación.');
}
