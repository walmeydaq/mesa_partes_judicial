<?php
declare(strict_types=1);

/** Tipo de movimiento: INGRESO POR COBRANZA (caja_movimientos_tipos.id = 2). */
const CAJA_TIPO_INGRESO_COBRANZA = 2;

/**
 * Obtiene la caja aperturada del usuario o, si no hay usuario, la primera caja abierta del sistema.
 */
function caja_obtener_aperturada(PDO $pdo, int $idUsuario = 0): ?int
{
    if ($idUsuario > 0) {
        $stmt = $pdo->prepare(
            "SELECT id_caja FROM cajas WHERE id_usuario = ? AND estado = 'aperturado' LIMIT 1"
        );
        $stmt->execute([$idUsuario]);
        $id = $stmt->fetchColumn();
        if ($id !== false && $id !== null) {
            return (int) $id;
        }
    }
    $id = $pdo->query(
        "SELECT id_caja FROM cajas WHERE estado = 'aperturado' ORDER BY id_caja DESC LIMIT 1"
    )->fetchColumn();
    return ($id !== false && $id !== null) ? (int) $id : null;
}

function caja_metodo_pago_desde_pedido(string $pagoMetodo): int
{
    return match (strtolower(trim($pagoMetodo))) {
        'yape' => 2,
        'plin' => 3,
        'transferencia' => 4,
        'efectivo' => 1,
        'culqi' => 4,
        'mercadopago' => 4,
        default => 1,
    };
}

/**
 * Registra ingreso por pedido delivery en caja aperturada.
 *
 * @return array{ok:bool,msg:string,id_movimiento?:int}
 */
function caja_registrar_ingreso_pedido(
    PDO $pdo,
    int $idPedido,
    float $monto,
    string $pagoMetodo,
    string $docReferencia,
    int $idUsuarioCaja,
    ?string $motivo = null,
    bool $requiereCajaUsuario = true
): array {
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido para caja.'];
    }
    if ($monto <= 0) {
        return ['ok' => false, 'msg' => 'El monto del pedido debe ser mayor a cero.'];
    }

    $stmtDup = $pdo->prepare(
        "SELECT id_movimiento FROM caja_movimientos
          WHERE origen = 'pedido' AND id_referencia = ? AND estado_movimiento = 'activo'
          LIMIT 1"
    );
    $stmtDup->execute([$idPedido]);
    if ($stmtDup->fetchColumn()) {
        return ['ok' => true, 'msg' => 'El ingreso del pedido ya estaba registrado en caja.'];
    }

    $idCaja = $requiereCajaUsuario
        ? caja_obtener_aperturada($pdo, $idUsuarioCaja)
        : (caja_obtener_aperturada($pdo, $idUsuarioCaja) ?? caja_obtener_aperturada($pdo, 0));

    if ($idCaja === null) {
        return [
            'ok' => false,
            'msg' => $requiereCajaUsuario
                ? 'Debe tener una caja aperturada para registrar el cobro del pedido.'
                : 'No hay ninguna caja aperturada en el sistema.',
        ];
    }

    $idMetodo = caja_metodo_pago_desde_pedido($pagoMetodo);
    $doc = $docReferencia !== '' ? $docReferencia : ('PED-' . $idPedido);
    $textoMotivo = $motivo ?? ('Cobro pedido delivery #' . $idPedido);

    $sql = "INSERT INTO caja_movimientos
            (id_caja, tipo, id_movimiento_tipo, moneda, monto, id_metodo_pago, doc_referencia,
             fecha_operacion, id_referencia, origen, motivo, fecha_registro, estado_movimiento)
            VALUES (?, 'ingreso', ?, 'PEN', ?, ?, ?, CURDATE(), ?, 'pedido', ?, NOW(), 'activo')";
    $pdo->prepare($sql)->execute([
        $idCaja,
        CAJA_TIPO_INGRESO_COBRANZA,
        round($monto, 2),
        $idMetodo,
        $doc,
        $idPedido,
        $textoMotivo,
    ]);

    return [
        'ok' => true,
        'msg' => 'Ingreso registrado en caja #' . $idCaja . '.',
        'id_movimiento' => (int) $pdo->lastInsertId(),
    ];
}

/**
 * Registra ingreso por venta (módulo ventas) en caja aperturada.
 *
 * @return array{ok:bool,msg:string,id_movimiento?:int}
 */
function caja_registrar_ingreso_venta(
    PDO $pdo,
    int $idVenta,
    float $monto,
    string $pagoMetodo,
    string $docReferencia,
    int $idUsuarioCaja,
    ?string $motivo = null,
    bool $requiereCajaUsuario = true
): array {
    if ($idVenta <= 0) {
        return ['ok' => false, 'msg' => 'Venta inválida para caja.'];
    }
    if ($monto <= 0) {
        return ['ok' => false, 'msg' => 'El monto de la venta debe ser mayor a cero.'];
    }

    $stmtDup = $pdo->prepare(
        "SELECT id_movimiento FROM caja_movimientos
          WHERE origen = 'venta' AND id_referencia = ? AND estado_movimiento = 'activo'
          LIMIT 1"
    );
    $stmtDup->execute([$idVenta]);
    if ($stmtDup->fetchColumn()) {
        $stCaja = $pdo->prepare(
            "SELECT id_caja, id_movimiento FROM caja_movimientos
              WHERE origen = 'venta' AND id_referencia = ? AND estado_movimiento = 'activo'
              LIMIT 1"
        );
        $stCaja->execute([$idVenta]);
        $existente = $stCaja->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'ok' => true,
            'msg' => 'El ingreso de la venta ya estaba registrado en caja.',
            'id_caja' => isset($existente['id_caja']) ? (int) $existente['id_caja'] : null,
            'id_movimiento' => isset($existente['id_movimiento']) ? (int) $existente['id_movimiento'] : null,
        ];
    }

    $idCaja = $requiereCajaUsuario
        ? caja_obtener_aperturada($pdo, $idUsuarioCaja)
        : (caja_obtener_aperturada($pdo, $idUsuarioCaja) ?? caja_obtener_aperturada($pdo, 0));

    if ($idCaja === null) {
        return [
            'ok' => false,
            'msg' => $requiereCajaUsuario
                ? 'Debe tener una caja aperturada para registrar el cobro de la venta.'
                : 'No hay ninguna caja aperturada en el sistema.',
        ];
    }

    $idMetodo = caja_metodo_pago_desde_pedido($pagoMetodo);
    $doc = $docReferencia !== '' ? $docReferencia : ('VTA-' . $idVenta);
    $textoMotivo = $motivo ?? ('Cobro venta #' . $idVenta);

    $sql = "INSERT INTO caja_movimientos
            (id_caja, tipo, id_movimiento_tipo, moneda, monto, id_metodo_pago, doc_referencia,
             fecha_operacion, id_referencia, origen, motivo, fecha_registro, estado_movimiento)
            VALUES (?, 'ingreso', ?, 'PEN', ?, ?, ?, CURDATE(), ?, 'venta', ?, NOW(), 'activo')";
    $pdo->prepare($sql)->execute([
        $idCaja,
        CAJA_TIPO_INGRESO_COBRANZA,
        round($monto, 2),
        $idMetodo,
        $doc,
        $idVenta,
        $textoMotivo,
    ]);

    return [
        'ok' => true,
        'msg' => 'Ingreso registrado en caja #' . $idCaja . '.',
        'id_caja' => $idCaja,
        'id_movimiento' => (int) $pdo->lastInsertId(),
    ];
}

/**
 * Registra ingreso por pago de membresía Comunidad en caja aperturada.
 *
 * @return array{ok:bool,msg:string,id_caja?:?int,id_movimiento?:?int}
 */
function caja_registrar_ingreso_comunidad(
    PDO $pdo,
    int $idPago,
    float $monto,
    string $pagoMetodo,
    string $docReferencia,
    int $idUsuarioCaja,
    ?string $motivo = null,
    bool $requiereCajaUsuario = true
): array {
    if ($idPago <= 0) {
        return ['ok' => false, 'msg' => 'Pago de comunidad inválido para caja.'];
    }
    if ($monto <= 0) {
        return ['ok' => true, 'msg' => 'Sin monto a registrar en caja.', 'id_caja' => null, 'id_movimiento' => null];
    }

    $stmtDup = $pdo->prepare(
        "SELECT id_movimiento, id_caja FROM caja_movimientos
          WHERE origen = 'comunidad' AND id_referencia = ? AND estado_movimiento = 'activo'
          LIMIT 1"
    );
    $stmtDup->execute([$idPago]);
    $existente = $stmtDup->fetch(PDO::FETCH_ASSOC);
    if ($existente) {
        return [
            'ok' => true,
            'msg' => 'El ingreso de la membresía ya estaba registrado en caja.',
            'id_caja' => isset($existente['id_caja']) ? (int) $existente['id_caja'] : null,
            'id_movimiento' => isset($existente['id_movimiento']) ? (int) $existente['id_movimiento'] : null,
        ];
    }

    $idCaja = $requiereCajaUsuario
        ? caja_obtener_aperturada($pdo, $idUsuarioCaja)
        : (caja_obtener_aperturada($pdo, $idUsuarioCaja) ?? caja_obtener_aperturada($pdo, 0));

    if ($idCaja === null) {
        return [
            'ok' => false,
            'msg' => $requiereCajaUsuario
                ? 'Debe tener una caja aperturada para registrar el cobro de la membresía.'
                : 'No hay ninguna caja aperturada en el sistema.',
        ];
    }

    $idMetodo = caja_metodo_pago_desde_pedido($pagoMetodo);
    $doc = $docReferencia !== '' ? $docReferencia : ('COM-' . $idPago);
    $textoMotivo = $motivo ?? ('Cobro membresía Comunidad #' . $idPago);

    $sql = "INSERT INTO caja_movimientos
            (id_caja, tipo, id_movimiento_tipo, moneda, monto, id_metodo_pago, doc_referencia,
             fecha_operacion, id_referencia, origen, motivo, fecha_registro, estado_movimiento)
            VALUES (?, 'ingreso', ?, 'PEN', ?, ?, ?, CURDATE(), ?, 'comunidad', ?, NOW(), 'activo')";
    $pdo->prepare($sql)->execute([
        $idCaja,
        CAJA_TIPO_INGRESO_COBRANZA,
        round($monto, 2),
        $idMetodo,
        $doc,
        $idPago,
        $textoMotivo,
    ]);

    return [
        'ok' => true,
        'msg' => 'Ingreso registrado en caja #' . $idCaja . '.',
        'id_caja' => $idCaja,
        'id_movimiento' => (int) $pdo->lastInsertId(),
    ];
}
