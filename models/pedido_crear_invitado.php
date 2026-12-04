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

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/producto_precio_helper.php';
require_once __DIR__ . '/../includes/producto_caracteristicas_helper.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';
require_once __DIR__ . '/../includes/pedido_delivery_helper.php';

// Solo permitido cuando la tienda está en modo "guardar pedido en BD", no WhatsApp
try {
    $stmtCfg = $pdo->query('SELECT pedido_por_whatsapp FROM configuracion LIMIT 1');
    $rowCfg = $stmtCfg ? $stmtCfg->fetch(PDO::FETCH_ASSOC) : false;
    $modoWhatsapp = $rowCfg ? (int) ($rowCfg['pedido_por_whatsapp'] ?? 1) : 1;
    if ($modoWhatsapp === 1) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'mensaje' => 'El registro de pedidos sin sesión no está habilitado en este momento.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo leer la configuración.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$dni              = preg_replace('/\D/', '', trim($_POST['dni'] ?? ''));
$nombreCompleto   = trim($_POST['nombre_completo'] ?? '');
$telefono         = trim($_POST['telefono'] ?? '');
$idEstablecimiento = isset($_POST['id_establecimiento']) ? (int) $_POST['id_establecimiento'] : 0;
$tipoEntrega      = trim($_POST['tipo_entrega'] ?? '');
$direccionEnvio   = trim($_POST['direccion_envio'] ?? '');
$comentarios      = trim($_POST['comentarios'] ?? '');
$itemsJson        = $_POST['items'] ?? '';

$telDigits = preg_replace('/\D/', '', $telefono);
if (strlen($dni) !== 8 || $nombreCompleto === '' || strlen($telDigits) < 9) {
    echo json_encode(['ok' => false, 'mensaje' => 'DNI, nombre completo y celular válido son obligatorios.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($idEstablecimiento <= 0 || $tipoEntrega === '' || $itemsJson === '') {
    echo json_encode(['ok' => false, 'mensaje' => 'Faltan datos obligatorios del pedido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($tipoEntrega, ['tienda', 'delivery'], true)) {
    echo json_encode(['ok' => false, 'mensaje' => 'Tipo de entrega no válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($tipoEntrega === 'delivery' && $direccionEnvio === '') {
    echo json_encode(['ok' => false, 'mensaje' => 'La dirección de envío es obligatoria para envío a domicilio.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT envio_domicilio FROM establecimientos WHERE id_establecimiento = :id');
    $stmt->execute([':id' => $idEstablecimiento]);
    $est = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$est) {
        echo json_encode(['ok' => false, 'mensaje' => 'Establecimiento no encontrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($tipoEntrega === 'delivery' && (int) $est['envio_domicilio'] !== 1) {
        echo json_encode(['ok' => false, 'mensaje' => 'Este establecimiento no tiene envío a domicilio.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al validar el establecimiento.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$itemsInput = json_decode($itemsJson, true);
if (!is_array($itemsInput) || empty($itemsInput)) {
    echo json_encode(['ok' => false, 'mensaje' => 'La lista de productos es inválida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idsNeeded = [];
foreach ($itemsInput as $item) {
    $id = isset($item['id_producto']) ? (int) $item['id_producto'] : 0;
    $cant = isset($item['cantidad']) ? (int) $item['cantidad'] : 0;
    if ($id > 0 && $cant > 0) {
        $idsNeeded[] = $id;
    }
}

if (empty($idsNeeded)) {
    echo json_encode(['ok' => false, 'mensaje' => 'No hay productos válidos en el carrito.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idsUnicos = array_unique($idsNeeded);
$placeholders = implode(',', array_fill(0, count($idsUnicos), '?'));

try {
    $sqlProd = "SELECT id_producto, precio, descuento_valor, descuento_tipo FROM producto WHERE id_producto IN ($placeholders)";
    $stmtProd = $pdo->prepare($sqlProd);
    $stmtProd->execute(array_values($idsUnicos));
    $productosDb = $stmtProd->fetchAll(PDO::FETCH_ASSOC);

    $preciosReales = [];
    foreach ($productosDb as $prod) {
        $preciosReales[$prod['id_producto']] = producto_precio_unitario_efectivo(
            (float) $prod['precio'],
            (string) ($prod['descuento_tipo'] ?? 'ninguno'),
            (float) ($prod['descuento_valor'] ?? 0)
        );
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error al verificar precios de productos.', 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

$totalCalculado = 0.0;
$detalleFinal = [];

foreach ($itemsInput as $item) {
    $idProd = isset($item['id_producto']) ? (int) $item['id_producto'] : 0;
    $cant = isset($item['cantidad']) ? (int) $item['cantidad'] : 0;
    if ($idProd <= 0 || $cant <= 0) {
        continue;
    }
    if (!isset($preciosReales[$idProd])) {
        continue;
    }

    $precioUnitarioReal = $preciosReales[$idProd];

    $opcionesRaw = $item['opciones_json'] ?? null;
    $opcionesJson = ($opcionesRaw !== null && $opcionesRaw !== '')
        ? (string) $opcionesRaw
        : null;
    if ($opcionesJson !== null) {
        $precioUnitarioReal += producto_caracteristicas_extras_total($pdo, $idProd, $opcionesJson);
        $precioUnitarioReal = round($precioUnitarioReal, 2);
    }

    $subtotal = $precioUnitarioReal * $cant;
    $totalCalculado += $subtotal;

    $detalleFinal[] = [
        'id_producto' => $idProd,
        'cantidad' => $cant,
        'precio_unitario' => $precioUnitarioReal,
        'opciones_json' => $opcionesJson,
    ];
}

if (empty($detalleFinal)) {
    echo json_encode(['ok' => false, 'mensaje' => 'Ninguno de los productos seleccionados está disponible.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$valAsoc = pedido_items_requieren_asociado($pdo, $itemsInput);
if (!$valAsoc['ok']) {
    echo json_encode([
        'ok' => false,
        'mensaje' => $valAsoc['msg'],
        'productos_sin_asociado' => $valAsoc['productos_sin_asociado'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $nomRazon = function_exists('mb_substr')
        ? mb_substr($nombreCompleto, 0, 150, 'UTF-8')
        : substr($nombreCompleto, 0, 150);

    $stmtCliente = $pdo->prepare(
        'INSERT INTO clientes (dni_ruc, nombres_razon, celular, id_usuario_web)
         VALUES (:dni, :nom, :cel, NULL)
         ON DUPLICATE KEY UPDATE nombres_razon = VALUES(nombres_razon), celular = VALUES(celular)'
    );
    $stmtCliente->execute([
        ':dni' => $dni,
        ':nom' => $nomRazon,
        ':cel' => $telefono !== '' ? $telefono : null,
    ]);
    $idCliente = (int) $pdo->lastInsertId();
    if ($idCliente === 0) {
        $stmtId = $pdo->prepare('SELECT id_cliente FROM clientes WHERE dni_ruc = ? LIMIT 1');
        $stmtId->execute([$dni]);
        $idCliente = (int) $stmtId->fetchColumn();
    }
    if ($idCliente <= 0) {
        throw new RuntimeException('No se pudo obtener el cliente.');
    }

    $codigoSeguimiento = pedido_generar_codigo_seguimiento($pdo);

    $sqlPedido = 'INSERT INTO pedido
                  (codigo_seguimiento, id_usuario, id_cliente, id_establecimiento, tipo_entrega, direccion_envio, total, estado, comentarios)
                  VALUES
                  (:codigo, NULL, :id_cliente, :id_establecimiento, :tipo_entrega, :direccion_envio, :total, :estado, :comentarios)';
    $stmtPed = $pdo->prepare($sqlPedido);
    $stmtPed->execute([
        ':codigo' => $codigoSeguimiento,
        ':id_cliente' => $idCliente,
        ':id_establecimiento' => $idEstablecimiento,
        ':tipo_entrega' => $tipoEntrega,
        ':direccion_envio' => $tipoEntrega === 'delivery' ? $direccionEnvio : '',
        ':total' => $totalCalculado,
        ':estado' => 'pendiente',
        ':comentarios' => $comentarios !== '' ? $comentarios : null,
    ]);

    $idPedido = (int) $pdo->lastInsertId();

    $sqlDet = 'INSERT INTO pedido_detalle
               (id_pedido, id_producto, cantidad, precio_unitario, opciones_json)
               VALUES
               (:id_pedido, :id_producto, :cantidad, :precio_unitario, :opciones_json)';
    $stmtDet = $pdo->prepare($sqlDet);

    foreach ($detalleFinal as $item) {
        $stmtDet->execute([
            ':id_pedido' => $idPedido,
            ':id_producto' => $item['id_producto'],
            ':cantidad' => $item['cantidad'],
            ':precio_unitario' => $item['precio_unitario'],
            ':opciones_json' => $item['opciones_json'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'ok' => true,
        'id_pedido' => $idPedido,
        'codigo_seguimiento' => $codigoSeguimiento,
        'total' => $totalCalculado,
        'estado' => 'pendiente',
        'mensaje' => 'Pedido registrado con éxito',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Error al registrar el pedido en base de datos.',
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
