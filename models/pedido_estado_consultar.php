<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';
require_once __DIR__ . '/../includes/pedido_valoracion_helper.php';

$idPedido = (int) ($_GET['id_pedido'] ?? 0);
$codigoGet = isset($_GET['codigo']) ? (string) $_GET['codigo'] : null;

if ($idPedido <= 0) {
    echo json_encode(['ok' => false, 'mensaje' => 'Pedido inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!pedido_seguimiento_validar_acceso_url($pdo, $idPedido, $codigoGet)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'No autorizado. Usa el número de pedido y el código de verificación.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT p.id_pedido, p.id_usuario, p.codigo_seguimiento, p.estado, p.pago_estado, p.pago_metodo,
                p.tipo_entrega, p.total, p.costo_productos, p.costo_delivery, p.costo_recargo,
                p.distancia_km, p.requiere_confirmacion,
                p.id_repartidor, p.id_vehiculo_asignado,
                p.voucher_url, p.culqi_charge_id, p.hora_recojo_programada,
                p.direccion_envio, p.latitud_entrega, p.longitud_entrega,
                p.fecha_pedido, p.fecha_actualizacion,
                v.nombre AS vehiculo_nombre,
                r.placa AS repartidor_placa, r.color_vehiculo AS repartidor_color,
                CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS repartidor_nombre,
                u.telefono AS repartidor_celular
           FROM pedido p
           LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo_asignado
           LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
           LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
          WHERE p.id_pedido = ? LIMIT 1"
    );
    $stmt->execute([$idPedido]);
    $ped = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ped) {
        echo json_encode(['ok' => false, 'mensaje' => 'Pedido no encontrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtA = $pdo->prepare(
        "SELECT pa.id_pedido_asociado, pa.id_asociado, pa.subtotal, pa.estado,
                pa.hora_aceptado, pa.hora_por_recoger, pa.hora_recogido,
                pa.latitud, pa.longitud,
                COALESCE(a.nombre_comercial, a.razon_social) AS asociado_nombre
           FROM pedido_asociados pa
           LEFT JOIN asociados a ON a.id_asociado = pa.id_asociado
          WHERE pa.id_pedido = ?
          ORDER BY pa.id_pedido_asociado ASC"
    );
    $stmtA->execute([$idPedido]);
    $asociados = $stmtA->fetchAll(PDO::FETCH_ASSOC);

    $stmtL = $pdo->prepare(
        "SELECT estado_anterior, estado_nuevo, fecha, observacion
           FROM pedido_estados_log
          WHERE id_pedido = ?
          ORDER BY fecha ASC, id_log ASC"
    );
    $stmtL->execute([$idPedido]);
    $log = $stmtL->fetchAll(PDO::FETCH_ASSOC);

    $valoraciones = pedido_valoracion_estado($pdo, $idPedido);

    echo json_encode([
        'ok' => true,
        'pedido' => $ped,
        'asociados' => $asociados,
        'log' => $log,
        'valoraciones' => $valoraciones,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
