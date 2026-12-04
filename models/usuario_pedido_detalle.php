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
$idUsuario = (int)$_SESSION['usuario']['id'];
$idPedido = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    // 1. Verificar que el pedido pertenezca al usuario y obtener cabecera
    $stmtCheck = $pdo->prepare("
        SELECT id_pedido, total, tipo_entrega, direccion_envio, estado 
        FROM pedido 
        WHERE id_pedido = :id_p AND id_usuario = :id_u
    ");
    $stmtCheck->execute([':id_p' => $idPedido, ':id_u' => $idUsuario]);
    $cabecera = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (!$cabecera) {
        echo json_encode(['ok' => false, 'msg' => 'Pedido no encontrado.']);
        exit;
    }

    // 2. Obtener detalles (productos)
    $sql = "
        SELECT 
            pd.cantidad,
            pd.precio_unitario,
            pd.total as subtotal,
            p.nombre as producto_nombre,
            p.url_imagen
        FROM pedido_detalle pd
        INNER JOIN producto p ON pd.id_producto = p.id_producto
        WHERE pd.id_pedido = :id
    ";
    $stmtDet = $pdo->prepare($sql);
    $stmtDet->execute([':id' => $idPedido]);
    $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'cabecera' => $cabecera,
        'detalles' => $detalles
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error servidor.']);
}