<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => false, 'msg' => 'Sesión requerida']);
    exit;
}

$tokenPost = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Sesión inválida']);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/sorteo_ticket_helper.php';

$idUsuario = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
$idTicket = (int) ($_POST['id_ticket'] ?? 0);
$idParticipacion = (int) ($_POST['id_participacion'] ?? 0);
$confirmarTodos = (int) ($_POST['confirmar_todos'] ?? 0) === 1;
$ip = $_SERVER['REMOTE_ADDR'] ?? null;

try {
    if ($confirmarTodos && $idParticipacion > 0) {
        $res = sorteo_confirmar_todos_pendientes_participacion($pdo, $idParticipacion, $idUsuario, $ip);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($idTicket <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'Ticket inválido']);
        exit;
    }
    $res = sorteo_ticket_usuario_confirmar($pdo, $idTicket, $idUsuario, $ip);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}
