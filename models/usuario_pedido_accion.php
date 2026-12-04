<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => false, 'msg' => 'No hay sesión.']);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_valoracion_helper.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenPost = $_POST['csrf_token'] ?? '';
    $tokenSession = $_SESSION['csrf_token'] ?? '';

    if (empty($tokenPost) || !hash_equals($tokenSession, $tokenPost)) {
        echo json_encode(['ok' => false, 'msg' => 'Error de seguridad: Sesión inválida.']);
        exit;
    }
}

$idUsuario = (int)$_SESSION['usuario']['id'];
$accion = $_POST['accion'] ?? '';
$idPedido = (int)($_POST['id_pedido'] ?? 0);

if ($idPedido <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Pedido inválido.']);
    exit;
}

try {
    // Verificar que el pedido pertenezca al usuario
    $stmtCheck = $pdo->prepare("SELECT id_pedido, estado FROM pedido WHERE id_pedido = :id AND id_usuario = :uid LIMIT 1");
    $stmtCheck->execute([':id' => $idPedido, ':uid' => $idUsuario]);
    $pedido = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        echo json_encode(['ok' => false, 'msg' => 'Pedido no encontrado.']);
        exit;
    }

    // --- ACCIÓN: CANCELAR ---
    if ($accion === 'cancelar') {
        $motivo = trim($_POST['motivo'] ?? '');
        if (empty($motivo)) {
            echo json_encode(['ok' => false, 'msg' => 'Debes indicar un motivo.']);
            exit;
        }

        // Solo se puede cancelar si está pendiente
        if ($pedido['estado'] !== 'pendiente') {
            echo json_encode(['ok' => false, 'msg' => 'Solo se pueden cancelar pedidos pendientes.']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE pedido SET estado = 'cancelado', motivo_cancelacion = :motivo WHERE id_pedido = :id");
        $upd->execute([':motivo' => $motivo, ':id' => $idPedido]);

        echo json_encode(['ok' => true, 'msg' => 'Pedido cancelado correctamente.']);
        exit;
    }

    // --- ACCIÓN: VALORAR ---
    if ($accion === 'valorar') {
        $tipo = strtolower(trim((string) ($_POST['tipo'] ?? '')));
        $puntos = (int) ($_POST['puntuacion'] ?? 0);
        $comentario = trim($_POST['comentario'] ?? '');
        $idAsociado = (int) ($_POST['id_asociado'] ?? 0);

        try {
            if ($tipo === 'repartidor') {
                pedido_valoracion_guardar_repartidor($pdo, $idPedido, $puntos, $comentario);
                echo json_encode(['ok' => true, 'msg' => 'Gracias por calificar la entrega.']);
                exit;
            }
            if ($tipo === 'asociado' && $idAsociado > 0) {
                pedido_valoracion_guardar_asociado($pdo, $idPedido, $idAsociado, $puntos, $comentario);
                echo json_encode(['ok' => true, 'msg' => 'Gracias por calificar la preparación.']);
                exit;
            }
            $stmtCod = $pdo->prepare('SELECT codigo_seguimiento FROM pedido WHERE id_pedido = ? LIMIT 1');
            $stmtCod->execute([$idPedido]);
            $codigo = (string) ($stmtCod->fetchColumn() ?: '');
            if ($codigo !== '') {
                echo json_encode([
                    'ok' => false,
                    'msg' => 'Califica tu pedido desde la página de seguimiento.',
                    'redirect' => pedido_seguimiento_url($idPedido, $codigo) . '#calificar',
                ]);
                exit;
            }
            echo json_encode(['ok' => false, 'msg' => 'Usa el seguimiento del pedido para calificar.']);
        } catch (Throwable $e) {
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
        }
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error en el servidor.', 'err' => $e->getMessage()]);
}