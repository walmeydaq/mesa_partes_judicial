<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

require_once __DIR__ . '/distancia_helper.php';
require_once __DIR__ . '/pedido_delivery_helper.php';
require_once __DIR__ . '/pedido_seguimiento_helper.php';
require_once __DIR__ . '/sorteo_vinculo_helper.php';

const PEDIDO_CHECKOUT_TTL = 1800;

/**
 * @return array{ok:bool,mensaje?:string,payload?:array,cant_tipos_envio?:int}
 */
function pedido_checkout_validar_payload(PDO $pdo, array $payload): array
{
    $tipoEntrega       = trim((string) ($payload['tipo_entrega'] ?? 'delivery'));
    $idEnvio           = (int) ($payload['id_envio_tipo'] ?? 0);
    $idDireccion       = (int) ($payload['id_direccion'] ?? 0);
    $idEstablecimiento = (int) ($payload['id_establecimiento'] ?? 0);
    $comentarios       = trim((string) ($payload['comentarios'] ?? ''));
    $direccionEnvioTxt = trim((string) ($payload['direccion_envio'] ?? ''));
    $items             = $payload['items'] ?? null;

    if (!in_array($tipoEntrega, ['delivery', 'tienda'], true)) {
        return ['ok' => false, 'mensaje' => 'Tipo de entrega no válido.'];
    }

    try {
        $cantTiposEnvio = (int) ($pdo->query(
            "SELECT COUNT(*) FROM envio_tipos WHERE estado = 'activo'"
        )->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return ['ok' => false, 'mensaje' => 'No se pudo validar tipos de envío.'];
    }

    if ($tipoEntrega === 'delivery') {
        if ($cantTiposEnvio > 0) {
            if ($idEnvio <= 0 || $idDireccion <= 0) {
                return ['ok' => false, 'mensaje' => 'Tipo de envío y dirección son obligatorios.'];
            }
        } else {
            if ($direccionEnvioTxt === '') {
                return ['ok' => false, 'mensaje' => 'La dirección de envío es obligatoria.'];
            }
            $len = function_exists('mb_strlen')
                ? mb_strlen($direccionEnvioTxt, 'UTF-8')
                : strlen($direccionEnvioTxt);
            if ($len > 255) {
                return ['ok' => false, 'mensaje' => 'La dirección no puede superar 255 caracteres.'];
            }
            $idEnvio = 0;
            $idDireccion = 0;
        }
    }

    if (!is_array($items) || empty($items)) {
        return ['ok' => false, 'mensaje' => 'No hay productos en el carrito.'];
    }

    return [
        'ok' => true,
        'cant_tipos_envio' => $cantTiposEnvio,
        'payload' => [
            'tipo_entrega' => $tipoEntrega,
            'id_envio_tipo' => $idEnvio,
            'id_direccion' => $idDireccion,
            'id_establecimiento' => $idEstablecimiento,
            'comentarios' => $comentarios,
            'direccion_envio' => $direccionEnvioTxt,
            'items' => $items,
        ],
    ];
}

/**
 * Resuelve cliente, dirección, costos y totales sin insertar pedido.
 *
 * @return array{ok:bool,mensaje?:string,resumen?:array}
 */
function pedido_resumen_desde_payload(PDO $pdo, int $idUsuario, array $payload): array
{
    $val = pedido_checkout_validar_payload($pdo, $payload);
    if (!$val['ok']) {
        return $val;
    }
    $p = $val['payload'];
    $cantTiposEnvio = (int) $val['cant_tipos_envio'];

    try {
        $calc = pedido_crear_calcular_interno($pdo, $idUsuario, $p, $cantTiposEnvio, false);
        return [
            'ok' => true,
            'resumen' => [
                'costo_productos' => $calc['total_prod'],
                'costo_delivery' => $calc['costo_delivery'],
                'costo_recargo' => $calc['recargo'],
                'distancia_km' => $calc['distancia'],
                'total' => $calc['total_gen'],
                'direccion_envio' => $calc['direccion_entrega'],
                'vehiculo_nombre' => $calc['vehiculo_nombre'],
                'repartidor_nombre' => $calc['repartidor_nombre'],
                'repartidor_placa' => $calc['repartidor_placa'],
                'requiere_confirmacion' => $calc['requiere_confirmacion'],
                'descripcion_envio' => $calc['descripcion_envio'] ?? '',
            ],
        ];
    } catch (Throwable $e) {
        return ['ok' => false, 'mensaje' => $e->getMessage()];
    }
}

/**
 * @return array{ok:bool,mensaje?:string,id_pedido?:int,total?:float,estado?:string,requiere_confirmacion?:int}
 */
function pedido_crear_desde_payload(PDO $pdo, int $idUsuario, array $payload): array
{
    $val = pedido_checkout_validar_payload($pdo, $payload);
    if (!$val['ok']) {
        return $val;
    }
    $p = $val['payload'];
    $cantTiposEnvio = (int) $val['cant_tipos_envio'];

    $ownTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $ownTx = true;
    }

    try {
        $calc = pedido_crear_calcular_interno($pdo, $idUsuario, $p, $cantTiposEnvio, true);
        $agrup = $calc['agrup'];
        $idCliente = $calc['id_cliente'];
        $idEstablecimiento = $calc['id_establecimiento'];
        $tipoEntrega = $p['tipo_entrega'];
        $idEnvio = (int) $p['id_envio_tipo'];
        $idDireccion = (int) $p['id_direccion'];
        $comentarios = $p['comentarios'];

        $codigoSeguimiento = pedido_generar_codigo_seguimiento($pdo);

        $idSorteo = (int) ($p['id_sorteo'] ?? 0);
        if ($idSorteo <= 0) {
            $idSorteo = sorteo_vinculo_id_para_pedido($pdo, $tipoEntrega);
        }

        $sqlIns = "INSERT INTO pedido
            (codigo_seguimiento, id_usuario, id_cliente, id_establecimiento, id_sorteo, tipo_entrega, id_envio_tipo, id_direccion,
             id_repartidor, id_vehiculo_asignado, direccion_envio,
             costo_productos, costo_delivery, costo_recargo, distancia_km, requiere_confirmacion,
             total, estado, pago_estado, comentarios,
             latitud_entrega, longitud_entrega)
            VALUES
            (:cod, :idu, :idc, :est, :sorteo, :tipo, :env, :dir, :rep, :veh, :dirEnv,
             :cp, :cd, :cr, :dist, :rc,
             :total, :estado, 'pendiente', :coment,
             :lat, :lng)";
        $stmt = $pdo->prepare($sqlIns);
        $stmt->execute([
            ':cod' => $codigoSeguimiento,
            ':idu' => $idUsuario,
            ':idc' => $idCliente ?: null,
            ':est' => $idEstablecimiento ?: null,
            ':sorteo' => $idSorteo > 0 ? $idSorteo : null,
            ':tipo' => $tipoEntrega,
            ':env' => $idEnvio ?: null,
            ':dir' => $idDireccion ?: null,
            ':rep' => $calc['id_repartidor'],
            ':veh' => $calc['id_vehiculo'],
            ':dirEnv' => $calc['direccion_entrega'],
            ':cp' => $calc['total_prod'],
            ':cd' => $calc['costo_delivery'],
            ':cr' => $calc['recargo'],
            ':dist' => $calc['distancia'],
            ':rc' => $calc['requiere_confirmacion'],
            ':total' => $calc['total_gen'],
            ':estado' => 'pendiente_pago',
            ':coment' => $comentarios !== '' ? $comentarios : null,
            ':lat' => $calc['lat_entrega'],
            ':lng' => $calc['lng_entrega'],
        ]);
        $idPedido = (int) $pdo->lastInsertId();

        pedido_delivery_cambiar_estado($pdo, $idPedido, 'pendiente_pago', $idUsuario, 'Pedido creado');

        $stmtDet = $pdo->prepare(
            "INSERT INTO pedido_detalle (id_pedido, id_producto, id_asociado, cantidad, precio_unitario, opciones_json)
             VALUES (:idp, :idpr, :ida, :cant, :pre, :opc)"
        );
        foreach ($agrup['items_normalizados'] as $it) {
            $stmtDet->execute([
                ':idp' => $idPedido,
                ':idpr' => $it['id_producto'],
                ':ida' => $it['id_asociado'],
                ':cant' => $it['cantidad'],
                ':pre' => $it['precio_unitario'],
                ':opc' => $it['opciones_json'],
            ]);
        }

        if ($tipoEntrega === 'delivery' && $cantTiposEnvio > 0) {
            $stmtPa = $pdo->prepare(
                "INSERT INTO pedido_asociados
                 (id_pedido, id_asociado, latitud, longitud, distancia_km, subtotal, recargo_aplicado, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')"
            );
            $recargoPorAsoc = (count($agrup['asociados']) > 1)
                ? round($calc['recargo'] / count($agrup['asociados']), 2)
                : 0.0;
            foreach ($agrup['asociados'] as $a) {
                $kmA = haversine_km(
                    (float) $calc['lat_entrega'],
                    (float) $calc['lng_entrega'],
                    (float) $a['lat'],
                    (float) $a['lng']
                );
                $stmtPa->execute([
                    $idPedido,
                    $a['id_asociado'],
                    $a['lat'], $a['lng'],
                    round($kmA, 3),
                    $a['subtotal'],
                    $recargoPorAsoc,
                ]);
            }
        } elseif ($tipoEntrega === 'delivery' && $cantTiposEnvio === 0) {
            $stmtPa = $pdo->prepare(
                "INSERT INTO pedido_asociados
                 (id_pedido, id_asociado, latitud, longitud, distancia_km, subtotal, recargo_aplicado, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')"
            );
            foreach ($agrup['asociados'] as $a) {
                $stmtPa->execute([
                    $idPedido,
                    $a['id_asociado'],
                    $a['lat'], $a['lng'],
                    0,
                    $a['subtotal'],
                    0,
                ]);
            }
        }

        if ($ownTx) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'id_pedido' => $idPedido,
            'codigo_seguimiento' => $codigoSeguimiento,
            'total' => $calc['total_gen'],
            'estado' => 'pendiente_pago',
            'requiere_confirmacion' => $calc['requiere_confirmacion'],
            'mensaje' => 'Pedido registrado.',
        ];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'mensaje' => $e->getMessage()];
    }
}

/**
 * @return array<string,mixed>
 */
function pedido_crear_calcular_interno(
    PDO $pdo,
    int $idUsuario,
    array $p,
    int $cantTiposEnvio,
    bool $reservarRepartidor = false
): array {
    $tipoEntrega       = $p['tipo_entrega'];
    $idEnvio           = (int) $p['id_envio_tipo'];
    $idDireccion       = (int) $p['id_direccion'];
    $idEstablecimiento = (int) $p['id_establecimiento'];
    $direccionEnvioTxt = $p['direccion_envio'];
    $items             = $p['items'];

    $stmtC = $pdo->prepare("SELECT id_cliente FROM clientes WHERE id_usuario_web = ? LIMIT 1");
    $stmtC->execute([$idUsuario]);
    $idCliente = (int) ($stmtC->fetchColumn() ?: 0);

    if ($idCliente <= 0) {
        $stmtIns = $pdo->prepare(
            "INSERT INTO clientes (dni_ruc, nombres_razon, celular, email, id_usuario_web)
             SELECT u.dni, CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS nom,
                    u.telefono, u.email, u.id_usuario
               FROM usuario u WHERE u.id_usuario = ?
             ON DUPLICATE KEY UPDATE id_usuario_web = VALUES(id_usuario_web)"
        );
        $stmtIns->execute([$idUsuario]);
        $stmtC->execute([$idUsuario]);
        $idCliente = (int) ($stmtC->fetchColumn() ?: 0);
    }

    $direccionEntrega = '';
    $latEntrega = null;
    $lngEntrega = null;
    $vehiculoNombre = null;
    $repartidorNombre = null;
    $repartidorPlaca = null;
    $descripcionEnvio = '';

    if ($tipoEntrega === 'delivery') {
        if ($cantTiposEnvio > 0) {
            $stmtD = $pdo->prepare(
                "SELECT direccion, referencia, latitud, longitud
                   FROM clientes_direcciones
                  WHERE id_direccion = ? AND id_cliente = ? AND estado = 'activo' LIMIT 1"
            );
            $stmtD->execute([$idDireccion, $idCliente]);
            $dir = $stmtD->fetch(PDO::FETCH_ASSOC);
            if (!$dir) {
                throw new RuntimeException('Dirección no válida.');
            }
            $direccionEntrega = (string) $dir['direccion']
                . (($dir['referencia'] ?? '') !== '' ? ' (' . $dir['referencia'] . ')' : '');
            $latEntrega = $dir['latitud'];
            $lngEntrega = $dir['longitud'];
        } else {
            $direccionEntrega = $direccionEnvioTxt;
        }
    }

    $agrup = pedido_delivery_agrupar_items($pdo, $items);
    if (!$agrup['ok']) {
        throw new RuntimeException($agrup['msg']);
    }
    $totalProd = (float) $agrup['total_productos'];

    if ($idEstablecimiento <= 0) {
        $stmtE = $pdo->prepare(
            "SELECT id_establecimiento FROM establecimientos WHERE es_principal = 1 AND estado = 1 LIMIT 1"
        );
        $stmtE->execute();
        $idEstablecimiento = (int) ($stmtE->fetchColumn() ?: 0);
    }
    if ($idEstablecimiento <= 0) {
        $stmtE = $pdo->prepare(
            "SELECT id_establecimiento FROM establecimientos WHERE estado = 1 ORDER BY id_establecimiento LIMIT 1"
        );
        $stmtE->execute();
        $idEstablecimiento = (int) ($stmtE->fetchColumn() ?: 0);
    }

    $costoDelivery = 0.0;
    $recargo = 0.0;
    $distancia = 0.0;
    $idVehiculo = null;
    $idRepartidor = null;
    $requiereConfirmacion = 0;

    if ($tipoEntrega === 'delivery' && $cantTiposEnvio > 0) {
        $kmMax = 0.0;
        foreach ($agrup['asociados'] as $a) {
            $km = haversine_km((float) $latEntrega, (float) $lngEntrega, (float) $a['lat'], (float) $a['lng']);
            if ($km > $kmMax) {
                $kmMax = $km;
            }
        }
        $kmEntre = calcular_distancia_entre_asociados($agrup['asociados']);
        $cantAsoc = count($agrup['asociados']);

        $bloqueoInmediato = pedido_validar_asociados_envio_inmediato($pdo, $agrup['asociados'], $idEnvio);
        if ($bloqueoInmediato !== null) {
            throw new RuntimeException($bloqueoInmediato);
        }

        $resolve = pedido_delivery_resolver_vehiculo($pdo, $idEnvio, [
            'km_max' => $kmMax,
            'km_entre' => $kmEntre,
            'cant_asoc' => $cantAsoc,
        ]);
        if (!$resolve['ok']) {
            throw new RuntimeException($resolve['msg']);
        }

        $requiereConfirmacion = (int) $resolve['inmediato'];
        $idVehiculo = (int) $resolve['id_vehiculo'];
        $vehiculoNombre = $resolve['vehiculo_nombre'] ?? null;
        $descripcionEnvio = trim((string) ($resolve['descripcion_envio'] ?? ''));

        $costo = $resolve['costo'] ?? null;
        if (!is_array($costo) || empty($costo['ok'])) {
            $costo = pedido_delivery_calcular_costo($pdo, $idVehiculo, $idEnvio, $kmMax, $kmEntre, $cantAsoc);
        }
        if (!$costo['ok']) {
            throw new RuntimeException($costo['msg']);
        }

        $costoDelivery = (float) $costo['precio_base'];
        $recargo       = (float) $costo['recargo'];
        $distancia     = (float) $costo['km_total'];

        if ($requiereConfirmacion === 1) {
            if (empty($resolve['hay_repartidor'])) {
                throw new RuntimeException('No hay repartidores disponibles en este momento.');
            }
            // El repartidor se asigna al tomar el pedido o por administración (no al crear el pedido).
            $idRepartidor = null;
        }
    }

    $totalGen = round($totalProd + $costoDelivery + $recargo, 2);

    return [
        'agrup' => $agrup,
        'id_cliente' => $idCliente,
        'id_establecimiento' => $idEstablecimiento,
        'total_prod' => $totalProd,
        'costo_delivery' => $costoDelivery,
        'recargo' => $recargo,
        'distancia' => $distancia,
        'total_gen' => $totalGen,
        'direccion_entrega' => $direccionEntrega,
        'lat_entrega' => $latEntrega,
        'lng_entrega' => $lngEntrega,
        'id_vehiculo' => $idVehiculo,
        'id_repartidor' => $idRepartidor,
        'requiere_confirmacion' => $requiereConfirmacion,
        'vehiculo_nombre' => $vehiculoNombre,
        'repartidor_nombre' => $repartidorNombre,
        'repartidor_placa' => $repartidorPlaca,
        'descripcion_envio' => $descripcionEnvio,
    ];
}

function pedido_checkout_guardar_sesion(int $idUsuario, array $payload): void
{
    $_SESSION['checkout_pendiente'] = [
        'id_usuario' => $idUsuario,
        'payload' => $payload,
        'created_at' => time(),
    ];
}

/**
 * @return array{ok:bool,mensaje?:string,payload?:array}
 */
function pedido_checkout_obtener_sesion(int $idUsuario): array
{
    $borrador = $_SESSION['checkout_pendiente'] ?? null;
    if (!is_array($borrador) || empty($borrador['payload'])) {
        return ['ok' => false, 'mensaje' => 'No hay un pedido pendiente de pago.'];
    }
    if ((int) ($borrador['id_usuario'] ?? 0) !== $idUsuario) {
        return ['ok' => false, 'mensaje' => 'Sesión de checkout no válida.'];
    }
    $created = (int) ($borrador['created_at'] ?? 0);
    if ($created > 0 && (time() - $created) > PEDIDO_CHECKOUT_TTL) {
        unset($_SESSION['checkout_pendiente']);
        return ['ok' => false, 'mensaje' => 'Tu sesión de pago expiró. Vuelve a confirmar tu pedido.'];
    }
    return ['ok' => true, 'payload' => $borrador['payload']];
}

function pedido_checkout_limpiar_sesion(): void
{
    unset($_SESSION['checkout_pendiente']);
}

/**
 * Crea pedido desde borrador en sesión (para pago).
 *
 * @return array{ok:bool,mensaje?:string,id_pedido?:int,total?:float}
 */
function pedido_crear_desde_sesion_checkout(PDO $pdo, int $idUsuario): array
{
    $ses = pedido_checkout_obtener_sesion($idUsuario);
    if (!$ses['ok']) {
        return $ses;
    }
    return pedido_crear_desde_payload($pdo, $idUsuario, $ses['payload']);
}
