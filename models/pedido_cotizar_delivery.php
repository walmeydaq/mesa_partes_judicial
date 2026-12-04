<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_session_start();
} else {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_csrf_token();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require __DIR__ . '/../includes/distancia_helper.php';
require __DIR__ . '/../includes/pedido_delivery_helper.php';

$idUsuario  = (int) $usuario['id'];
$idEnvio    = (int) ($_POST['id_envio_tipo'] ?? 0);
$idDir      = (int) ($_POST['id_direccion'] ?? 0);
$itemsJson  = (string) ($_POST['items'] ?? '');

if ($idEnvio <= 0) {
    echo json_encode(['ok' => false, 'mensaje' => 'Debes seleccionar tipo de envío.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($idDir <= 0) {
    echo json_encode(['ok' => false, 'mensaje' => 'Debes seleccionar la dirección de envío.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$items = json_decode($itemsJson, true);
if (!is_array($items) || empty($items)) {
    echo json_encode(['ok' => false, 'mensaje' => 'Carrito vacío.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtC = $pdo->prepare("SELECT id_cliente FROM clientes WHERE id_usuario_web = ? LIMIT 1");
    $stmtC->execute([$idUsuario]);
    $idCliente = (int) ($stmtC->fetchColumn() ?: 0);
    if ($idCliente <= 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Cliente no registrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtD = $pdo->prepare(
        "SELECT id_direccion, latitud, longitud, direccion, referencia,
                id_departamento, id_provincia, id_distrito
           FROM clientes_direcciones
          WHERE id_direccion = ? AND id_cliente = ? AND estado = 'activo' LIMIT 1"
    );
    $stmtD->execute([$idDir, $idCliente]);
    $direccion = $stmtD->fetch(PDO::FETCH_ASSOC);
    if (!$direccion) {
        echo json_encode(['ok' => false, 'mensaje' => 'Dirección no encontrada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $latC = (float) $direccion['latitud'];
    $lngC = (float) $direccion['longitud'];

    $agrup = pedido_delivery_agrupar_items($pdo, $items);
    if (!$agrup['ok']) {
        echo json_encode(['ok' => false, 'mensaje' => $agrup['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kmMax = 0.0;
    foreach ($agrup['asociados'] as $a) {
        $km = haversine_km($latC, $lngC, (float) $a['lat'], (float) $a['lng']);
        if ($km > $kmMax) $kmMax = $km;
    }
    $kmEntre = calcular_distancia_entre_asociados($agrup['asociados']);
    $cantAsoc = count($agrup['asociados']);

    $bloqueoInmediato = pedido_validar_asociados_envio_inmediato($pdo, $agrup['asociados'], $idEnvio);
    if ($bloqueoInmediato !== null) {
        echo json_encode([
            'ok' => false,
            'mensaje' => $bloqueoInmediato,
            'solo_programado' => true,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cfg = $pdo->query("SELECT radio_max_km FROM configuracion LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    $radioMax = (float) ($cfg['radio_max_km'] ?? 12);
    if ($kmMax > $radioMax) {
        echo json_encode([
            'ok' => false,
            'mensaje' => 'La dirección está fuera del radio de cobertura (' . $radioMax . ' km).',
            'distancia_km' => $kmMax,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resolve = pedido_delivery_resolver_vehiculo($pdo, $idEnvio, [
        'km_max' => $kmMax,
        'km_entre' => $kmEntre,
        'cant_asoc' => $cantAsoc,
    ]);
    if (!$resolve['ok']) {
        $inmediato = (int) ($resolve['inmediato'] ?? 0);
        $idRep = (int) ($resolve['id_repartidor'] ?? 0);
        $hayRep = $inmediato === 1
            && !empty($resolve['hay_repartidor'])
            && $idRep > 0
            && pedido_delivery_repartidor_es_disponible($pdo, $idRep);
        echo json_encode([
            'ok' => false,
            'mensaje' => $resolve['msg'],
            'inmediato' => $inmediato,
            'hay_repartidor_disponible' => $hayRep,
            'vehiculo_nombre' => $resolve['vehiculo_nombre'] ?? '',
            'id_vehiculo' => $resolve['id_vehiculo'] ?? null,
            'id_repartidor_propuesto' => $hayRep ? $idRep : null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $costo = $resolve['costo'] ?? null;
    if (!is_array($costo) || empty($costo['ok'])) {
        $costo = pedido_delivery_calcular_costo(
            $pdo,
            (int) $resolve['id_vehiculo'],
            $idEnvio,
            $kmMax,
            $kmEntre,
            $cantAsoc
        );
    }
    if (!$costo['ok']) {
        echo json_encode(['ok' => false, 'mensaje' => $costo['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $totalProd = (float) $agrup['total_productos'];
    $totalGen  = round($totalProd + $costo['total'], 2);

    $inmediato = (int) ($resolve['inmediato'] ?? 0);
    $idRep = (int) ($resolve['id_repartidor'] ?? 0);
    $hayRepDisp = $inmediato === 1
        && $idRep > 0
        && pedido_delivery_repartidor_es_disponible($pdo, $idRep);

    echo json_encode([
        'ok' => true,
        'inmediato' => $inmediato,
        'descripcion_envio'  => $resolve['descripcion_envio'] ?? '',
        'id_vehiculo'        => $resolve['id_vehiculo'],
        'vehiculo_nombre'    => $resolve['vehiculo_nombre'],
        'id_repartidor_propuesto' => $hayRepDisp ? $idRep : null,
        'hay_repartidor_disponible' => $hayRepDisp,
        'distancia_km'       => round($kmMax, 3),
        'km_entre_asociados' => $costo['km_entre_asociados'],
        'cant_asociados'     => $cantAsoc,
        'costo_productos'    => $totalProd,
        'costo_delivery_base'=> $costo['precio_base'],
        'costo_recargo'      => $costo['recargo'],
        'costo_delivery'     => $costo['precio_base'],
        'costo_delivery_total' => $costo['total'],
        'total'              => $totalGen,
        'asociados'          => array_map(static function ($a) {
            return [
                'id_asociado' => $a['id_asociado'],
                'nombre'      => $a['nombre'],
                'lat'         => $a['lat'],
                'lng'         => $a['lng'],
                'subtotal'    => $a['subtotal'],
            ];
        }, $agrup['asociados']),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al cotizar: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
