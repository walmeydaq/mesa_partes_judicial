<?php
declare(strict_types=1);

const CREDITO_DEVOLUCION_DIAS = 7;
const CREDITO_RECARGA_MIN = 5.0;
const CREDITO_RECARGA_MAX = 2000.0;

function credito_usuario_id_sesion(): int
{
    if (session_status() === PHP_SESSION_NONE) {
        return 0;
    }
    $u = $_SESSION['usuario'] ?? null;
    if (!is_array($u)) {
        return 0;
    }
    return (int) ($u['id_usuario'] ?? $u['id'] ?? 0);
}

function credito_redondear(float $monto): float
{
    return round($monto, 2);
}

function credito_ensure_saldo_row(PDO $pdo, int $idUsuario): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO usuario_credito_saldo (id_usuario, saldo) VALUES (?, 0.00)'
    );
    $stmt->execute([$idUsuario]);
}

function credito_obtener_saldo(PDO $pdo, int $idUsuario): float
{
    if ($idUsuario <= 0) {
        return 0.0;
    }
    credito_ensure_saldo_row($pdo, $idUsuario);
    $stmt = $pdo->prepare('SELECT saldo FROM usuario_credito_saldo WHERE id_usuario = ? LIMIT 1');
    $stmt->execute([$idUsuario]);
    return credito_redondear((float) ($stmt->fetchColumn() ?: 0));
}

/**
 * @param array{id_recarga?:int,id_pedido?:int,id_devolucion?:int,id_admin?:int} $refs
 * @return array{ok:bool,mensaje:string,saldo?:float,id_movimiento?:int}
 */
function credito_movimiento_registrar(
    PDO $pdo,
    int $idUsuario,
    string $tipo,
    float $monto,
    string $descripcion = '',
    array $refs = []
): array {
    if ($idUsuario <= 0) {
        return ['ok' => false, 'mensaje' => 'Usuario inválido.'];
    }
    $tiposValidos = ['recarga', 'pago_pedido', 'devolucion_pedido', 'devolucion_cliente', 'ajuste_admin'];
    if (!in_array($tipo, $tiposValidos, true)) {
        return ['ok' => false, 'mensaje' => 'Tipo de movimiento inválido.'];
    }
    $monto = credito_redondear($monto);
    if ($monto == 0.0) {
        return ['ok' => false, 'mensaje' => 'Monto inválido.'];
    }

    credito_ensure_saldo_row($pdo, $idUsuario);
    $stmtLock = $pdo->prepare('SELECT saldo FROM usuario_credito_saldo WHERE id_usuario = ? FOR UPDATE');
    $stmtLock->execute([$idUsuario]);
    $saldoActual = credito_redondear((float) ($stmtLock->fetchColumn() ?: 0));
    $saldoNuevo = credito_redondear($saldoActual + $monto);
    if ($saldoNuevo < 0) {
        return ['ok' => false, 'mensaje' => 'Saldo insuficiente.'];
    }

    $stmtUp = $pdo->prepare('UPDATE usuario_credito_saldo SET saldo = ? WHERE id_usuario = ?');
    $stmtUp->execute([$saldoNuevo, $idUsuario]);

    $stmtIns = $pdo->prepare(
        'INSERT INTO credito_movimiento
            (id_usuario, tipo, monto, saldo_despues, id_recarga, id_pedido, id_devolucion, descripcion, id_admin)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtIns->execute([
        $idUsuario,
        $tipo,
        $monto,
        $saldoNuevo,
        $refs['id_recarga'] ?? null,
        $refs['id_pedido'] ?? null,
        $refs['id_devolucion'] ?? null,
        $descripcion !== '' ? mb_substr($descripcion, 0, 255) : null,
        $refs['id_admin'] ?? null,
    ]);

    return [
        'ok' => true,
        'mensaje' => 'Movimiento registrado.',
        'saldo' => $saldoNuevo,
        'id_movimiento' => (int) $pdo->lastInsertId(),
    ];
}

function credito_debitar_pedido(PDO $pdo, int $idUsuario, float $monto, int $idPedido): array
{
    $monto = credito_redondear($monto);
    if ($monto <= 0) {
        return ['ok' => false, 'mensaje' => 'Monto inválido.'];
    }
    return credito_movimiento_registrar(
        $pdo,
        $idUsuario,
        'pago_pedido',
        -$monto,
        'Pago pedido #' . $idPedido,
        ['id_pedido' => $idPedido]
    );
}

/**
 * @return array{saldo:float,total:float,aplicado:float,restante:float}
 */
function credito_calcular_aplicacion(PDO $pdo, int $idUsuario, float $totalPedido): array
{
    $total = credito_redondear($totalPedido);
    $saldo = credito_obtener_saldo($pdo, $idUsuario);
    $aplicado = credito_redondear(min($saldo, $total));
    return [
        'saldo' => $saldo,
        'total' => $total,
        'aplicado' => $aplicado,
        'restante' => credito_redondear($total - $aplicado),
    ];
}

/**
 * Debita crédito parcial o total contra un pedido.
 *
 * @return array{ok:bool,mensaje:string,aplicado?:float,restante?:float,saldo?:float}
 */
function credito_aplicar_al_pedido(PDO $pdo, int $idUsuario, int $idPedido, float $totalPedido): array
{
    $calc = credito_calcular_aplicacion($pdo, $idUsuario, $totalPedido);
    if ($calc['aplicado'] <= 0) {
        return [
            'ok' => true,
            'mensaje' => 'Sin saldo de monedero aplicable.',
            'aplicado' => 0.0,
            'restante' => $calc['restante'],
            'saldo' => $calc['saldo'],
        ];
    }
    $deb = credito_debitar_pedido($pdo, $idUsuario, $calc['aplicado'], $idPedido);
    if (!$deb['ok']) {
        return $deb;
    }
    return [
        'ok' => true,
        'mensaje' => 'Monedero aplicado.',
        'aplicado' => $calc['aplicado'],
        'restante' => $calc['restante'],
        'saldo' => $deb['saldo'] ?? null,
    ];
}

function credito_acreditar_devolucion(PDO $pdo, int $idUsuario, float $monto, int $idDevolucion, string $tipo): array
{
    $tipoMov = $tipo === 'devolucion_cliente' ? 'devolucion_cliente' : 'devolucion_pedido';
    return credito_movimiento_registrar(
        $pdo,
        $idUsuario,
        $tipoMov,
        credito_redondear($monto),
        'Devolución #' . $idDevolucion,
        ['id_devolucion' => $idDevolucion]
    );
}

function credito_aprobar_recarga(PDO $pdo, int $idRecarga, int $idAdmin): array
{
    $stmt = $pdo->prepare(
        'SELECT id_recarga, id_usuario, monto, pago_estado FROM credito_recarga WHERE id_recarga = ? LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([$idRecarga]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'mensaje' => 'Recarga no encontrada.'];
    }
    if (($row['pago_estado'] ?? '') === 'pagado') {
        return ['ok' => true, 'mensaje' => 'La recarga ya estaba abonada al monedero.'];
    }
    if (!in_array($row['pago_estado'], ['en_revision', 'pendiente'], true)) {
        return ['ok' => false, 'mensaje' => 'Estado de recarga no válido para aprobar.'];
    }

    $mov = credito_movimiento_registrar(
        $pdo,
        (int) $row['id_usuario'],
        'recarga',
        credito_redondear((float) $row['monto']),
        'Recarga #' . $idRecarga,
        ['id_recarga' => $idRecarga, 'id_admin' => $idAdmin]
    );
    if (!$mov['ok']) {
        return $mov;
    }

    $upd = $pdo->prepare(
        "UPDATE credito_recarga SET pago_estado = 'pagado', id_admin_aprobador = ?, fecha_aprobacion = NOW() WHERE id_recarga = ?"
    );
    $upd->execute([$idAdmin, $idRecarga]);

    return ['ok' => true, 'mensaje' => 'Recarga abonada al monedero.', 'saldo' => $mov['saldo'] ?? null];
}

function credito_rechazar_recarga(PDO $pdo, int $idRecarga, int $idAdmin, string $motivo): array
{
    $stmt = $pdo->prepare('SELECT pago_estado FROM credito_recarga WHERE id_recarga = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$idRecarga]);
    $est = (string) ($stmt->fetchColumn() ?: '');
    if ($est === 'pagado') {
        return ['ok' => false, 'mensaje' => 'No se puede rechazar una recarga ya abonada al monedero.'];
    }
    if ($est === 'rechazado') {
        return ['ok' => true, 'mensaje' => 'La recarga ya estaba rechazada.'];
    }
    $upd = $pdo->prepare(
        "UPDATE credito_recarga SET pago_estado = 'rechazado', motivo_rechazo = ?, id_admin_aprobador = ?, fecha_aprobacion = NOW() WHERE id_recarga = ?"
    );
    $upd->execute([mb_substr(trim($motivo), 0, 255), $idAdmin, $idRecarga]);
    return ['ok' => true, 'mensaje' => 'Recarga rechazada.'];
}

function credito_obtener_devolucion(PDO $pdo, int $idDevolucion): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM pedido_devolucion WHERE id_devolucion = ? LIMIT 1');
    $stmt->execute([$idDevolucion]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Monto de devolución solo por productos (sin delivery ni recargo). */
function credito_monto_devolucion_producto(float $precioUnitario, int $cantidad): float
{
    return credito_redondear(max(0, $precioUnitario) * max(0, $cantidad));
}

const CREDITO_DEVOLUCION_CANCEL_MOTIVO = 'Pedido cancelado por asociado';
const CREDITO_DEVOLUCION_DELIVERY_MOTIVO = 'Devolución delivery por cancelación de pedido';

/**
 * Monto de devolución por cancelación: productos del asociado (+ delivery si corresponde).
 */
function credito_monto_cancelacion_asociado(
    PDO $pdo,
    int $idPedido,
    int $idAsociado,
    bool $incluirDelivery
): float {
    if ($idPedido <= 0 || $idAsociado <= 0) {
        return 0.0;
    }

    $stmtProd = $pdo->prepare(
        'SELECT COALESCE(SUM(total), 0) FROM pedido_detalle
         WHERE id_pedido = ? AND (id_asociado IS NULL OR id_asociado = ?)'
    );
    $stmtProd->execute([$idPedido, $idAsociado]);
    $monto = (float) $stmtProd->fetchColumn();

    if ($incluirDelivery) {
        $stmtPed = $pdo->prepare('SELECT costo_delivery FROM pedido WHERE id_pedido = ? LIMIT 1');
        $stmtPed->execute([$idPedido]);
        $ped = $stmtPed->fetch(PDO::FETCH_ASSOC) ?: [];
        $monto += (float) ($ped['costo_delivery'] ?? 0);
    }

    return credito_redondear($monto);
}

/**
 * Una sola devolución por cancelación (productos del asociado + delivery si es cancelación total).
 */
function credito_registrar_devolucion_cancelacion_pedido(
    PDO $pdo,
    int $idPedido,
    int $idUsuario,
    int $idAsociado,
    bool $incluirDelivery,
    string $motivo = CREDITO_DEVOLUCION_CANCEL_MOTIVO
): bool {
    if ($idPedido <= 0 || $idUsuario <= 0 || $idAsociado <= 0) {
        return false;
    }

    $monto = credito_monto_cancelacion_asociado($pdo, $idPedido, $idAsociado, $incluirDelivery);
    if ($monto <= 0) {
        return false;
    }

    $motivo = mb_substr(trim($motivo), 0, 500);
    $stmtDup = $pdo->prepare(
        "SELECT COUNT(*) FROM pedido_devolucion
         WHERE id_pedido = ? AND id_pedido_det IS NULL
           AND tipo = 'sin_stock_asociado'
           AND estado NOT IN ('rechazada')
           AND COALESCE(id_asociado, 0) = ?
           AND motivo = ?"
    );
    $stmtDup->execute([$idPedido, $idAsociado, $motivo]);
    if ((int) $stmtDup->fetchColumn() > 0) {
        return false;
    }

    $stmtIns = $pdo->prepare(
        "INSERT INTO pedido_devolucion
            (id_usuario, id_pedido, id_pedido_det, id_asociado, tipo, cantidad, monto_credito, motivo, estado)
         VALUES (?, ?, NULL, ?, 'sin_stock_asociado', 1, ?, ?, 'pendiente')"
    );
    $stmtIns->execute([
        $idUsuario,
        $idPedido,
        $idAsociado,
        $monto,
        $motivo,
    ]);

    return true;
}

/**
 * Devolución solo del delivery (p. ej. cuando se agotan líneas por devoluciones parciales).
 */
function credito_registrar_devolucion_delivery_pedido(
    PDO $pdo,
    int $idPedido,
    int $idUsuario,
    ?int $idAsociado = null,
    string $motivo = CREDITO_DEVOLUCION_DELIVERY_MOTIVO
): bool {
    if ($idPedido <= 0 || $idUsuario <= 0) {
        return false;
    }

    $stmtPed = $pdo->prepare(
        'SELECT costo_delivery, estado FROM pedido WHERE id_pedido = ? LIMIT 1'
    );
    $stmtPed->execute([$idPedido]);
    $ped = $stmtPed->fetch(PDO::FETCH_ASSOC);
    if (!$ped) {
        return false;
    }

    $montoDelivery = credito_redondear((float) ($ped['costo_delivery'] ?? 0));
    if ($montoDelivery <= 0) {
        return false;
    }

    $stmtDup = $pdo->prepare(
        "SELECT COUNT(*) FROM pedido_devolucion
         WHERE id_pedido = ? AND id_pedido_det IS NULL
           AND tipo = 'sin_stock_asociado'
           AND estado NOT IN ('rechazada')
           AND motivo = ?"
    );
    $stmtDup->execute([$idPedido, $motivo]);
    if ((int) $stmtDup->fetchColumn() > 0) {
        return false;
    }

    $stmtIns = $pdo->prepare(
        "INSERT INTO pedido_devolucion
            (id_usuario, id_pedido, id_pedido_det, id_asociado, tipo, cantidad, monto_credito, motivo, estado)
         VALUES (?, ?, NULL, ?, 'sin_stock_asociado', 1, ?, ?, 'pendiente')"
    );
    $stmtIns->execute([
        $idUsuario,
        $idPedido,
        $idAsociado,
        $montoDelivery,
        mb_substr(trim($motivo), 0, 500),
    ]);

    return true;
}

/** Aplica devolución consolidada de cancelación (id_pedido_det NULL). */
function credito_aplicar_devolucion_cancelacion(PDO $pdo, array $dev): void
{
    $idPedido = (int) ($dev['id_pedido'] ?? 0);
    if ($idPedido <= 0) {
        return;
    }

    $stmtPed = $pdo->prepare('SELECT estado FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtPed->execute([$idPedido]);
    $estPed = (string) ($stmtPed->fetchColumn() ?: '');

    if ($estPed === 'cancelado') {
        $pdo->prepare('DELETE FROM pedido_detalle WHERE id_pedido = ?')->execute([$idPedido]);
        return;
    }

    $idAsoc = isset($dev['id_asociado']) && $dev['id_asociado'] !== '' && $dev['id_asociado'] !== null
        ? (int) $dev['id_asociado']
        : 0;
    if ($idAsoc <= 0) {
        return;
    }

    $pdo->prepare(
        'DELETE FROM pedido_detalle WHERE id_pedido = ? AND (id_asociado IS NULL OR id_asociado = ?)'
    )->execute([$idPedido, $idAsoc]);
    credito_recalcular_pedido_tras_linea($pdo, $idPedido);
}

function credito_recalcular_pedido_tras_linea(PDO $pdo, int $idPedido): void
{
    $stmtSum = $pdo->prepare('SELECT COALESCE(SUM(total), 0) FROM pedido_detalle WHERE id_pedido = ?');
    $stmtSum->execute([$idPedido]);
    $costoProductos = credito_redondear((float) $stmtSum->fetchColumn());

    $stmtPed = $pdo->prepare(
        'SELECT costo_delivery, costo_recargo FROM pedido WHERE id_pedido = ? LIMIT 1'
    );
    $stmtPed->execute([$idPedido]);
    $ped = $stmtPed->fetch(PDO::FETCH_ASSOC) ?: [];
    // Delivery y recargo no se descuentan por devoluciones parciales de producto.
    $total = credito_redondear(
        $costoProductos + (float) ($ped['costo_delivery'] ?? 0) + (float) ($ped['costo_recargo'] ?? 0)
    );

    $pdo->prepare('UPDATE pedido SET costo_productos = ?, total = ? WHERE id_pedido = ?')
        ->execute([$costoProductos, $total, $idPedido]);

    $stmtAsoc = $pdo->prepare(
        'SELECT id_asociado, COALESCE(SUM(total), 0) AS sub
         FROM pedido_detalle WHERE id_pedido = ? GROUP BY id_asociado'
    );
    $stmtAsoc->execute([$idPedido]);
    foreach ($stmtAsoc->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $pdo->prepare('UPDATE pedido_asociados SET subtotal = ? WHERE id_pedido = ? AND id_asociado = ?')
            ->execute([(float) $a['sub'], $idPedido, (int) $a['id_asociado']]);
    }
}

function credito_aplicar_linea_devolucion(PDO $pdo, array $dev): void
{
    $idDet = (int) ($dev['id_pedido_det'] ?? 0);
    $idPedido = (int) ($dev['id_pedido'] ?? 0);
    $cantDev = max(1, (int) ($dev['cantidad'] ?? 1));
    if ($idDet <= 0 || $idPedido <= 0) {
        return;
    }

    $stmtDet = $pdo->prepare(
        'SELECT cantidad, precio_unitario, total FROM pedido_detalle WHERE id_pedido_det = ? AND id_pedido = ? LIMIT 1'
    );
    $stmtDet->execute([$idDet, $idPedido]);
    $det = $stmtDet->fetch(PDO::FETCH_ASSOC);
    if (!$det) {
        return;
    }

    $cantLinea = (int) ($det['cantidad'] ?? 0);
    $precio = (float) ($det['precio_unitario'] ?? 0);

    if ($cantDev >= $cantLinea) {
        $pdo->prepare('DELETE FROM pedido_detalle WHERE id_pedido_det = ? AND id_pedido = ?')
            ->execute([$idDet, $idPedido]);
    } else {
        $nuevaCant = $cantLinea - $cantDev;
        $nuevoTotal = credito_redondear($nuevaCant * $precio);
        $pdo->prepare(
            'UPDATE pedido_detalle SET cantidad = ?, total = ? WHERE id_pedido_det = ? AND id_pedido = ?'
        )->execute([$nuevaCant, $nuevoTotal, $idDet, $idPedido]);
    }

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM pedido_detalle WHERE id_pedido = ?');
    $stmtCount->execute([$idPedido]);
    if ((int) $stmtCount->fetchColumn() === 0) {
        require_once __DIR__ . '/pedido_delivery_helper.php';
        credito_registrar_devolucion_delivery_pedido(
            $pdo,
            $idPedido,
            (int) ($dev['id_usuario'] ?? 0),
            isset($dev['id_asociado']) && $dev['id_asociado'] !== '' ? (int) $dev['id_asociado'] : null
        );
        pedido_delivery_cambiar_estado($pdo, $idPedido, 'cancelado', (int) ($dev['id_admin'] ?? 0), 'Pedido cancelado por devolución total de líneas.');
        return;
    }
    credito_recalcular_pedido_tras_linea($pdo, $idPedido);
}

function credito_acreditar_devolucion_aprobada(PDO $pdo, int $idDevolucion, int $idAdmin): array
{
    $stmt = $pdo->prepare('SELECT * FROM pedido_devolucion WHERE id_devolucion = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$idDevolucion]);
    $dev = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$dev) {
        return ['ok' => false, 'mensaje' => 'Devolución no encontrada.'];
    }
    $estado = (string) ($dev['estado'] ?? '');
    $tipo = (string) ($dev['tipo'] ?? '');
    if ($estado === 'acreditada') {
        return ['ok' => true, 'mensaje' => 'La devolución ya fue abonada al monedero.'];
    }
    if ($estado === 'rechazada') {
        return ['ok' => false, 'mensaje' => 'La devolución fue rechazada.'];
    }
    $permitidos = $tipo === 'sin_stock_asociado' ? ['aprobada'] : ['recogida'];
    if (!in_array($estado, $permitidos, true)) {
        return ['ok' => false, 'mensaje' => 'Estado no válido para abonar al monedero.'];
    }

    $mov = credito_acreditar_devolucion(
        $pdo,
        (int) $dev['id_usuario'],
        (float) $dev['monto_credito'],
        $idDevolucion,
        $tipo
    );
    if (!$mov['ok']) {
        return $mov;
    }

    if ($tipo === 'sin_stock_asociado') {
        $dev['id_admin'] = $idAdmin;
        if (!empty($dev['id_pedido_det'])) {
            credito_aplicar_linea_devolucion($pdo, $dev);
        } else {
            credito_aplicar_devolucion_cancelacion($pdo, $dev);
        }
    }

    $pdo->prepare(
        "UPDATE pedido_devolucion SET estado = 'acreditada', id_admin = ?, fecha_acreditacion = NOW() WHERE id_devolucion = ?"
    )->execute([$idAdmin, $idDevolucion]);

    return ['ok' => true, 'mensaje' => 'Monedero abonado al usuario.', 'saldo' => $mov['saldo'] ?? null];
}

function credito_listar_movimientos(PDO $pdo, int $idUsuario, int $limit = 20, int $offset = 0): array
{
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM credito_movimiento WHERE id_usuario = ?');
    $stmtCount->execute([$idUsuario]);
    $total = (int) $stmtCount->fetchColumn();

    $sql = 'SELECT id_movimiento, tipo, monto, saldo_despues, descripcion, id_pedido, id_devolucion, id_recarga, fecha_movimiento
            FROM credito_movimiento WHERE id_usuario = ? ORDER BY fecha_movimiento DESC, id_movimiento DESC
            LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idUsuario]);
    return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'total' => $total];
}

function credito_tipo_movimiento_label(string $tipo): string
{
    $map = [
        'recarga' => 'Recarga',
        'pago_pedido' => 'Pago de pedido',
        'devolucion_pedido' => 'Devolución (sin stock)',
        'devolucion_cliente' => 'Devolución de producto',
        'ajuste_admin' => 'Ajuste',
    ];
    return $map[$tipo] ?? $tipo;
}

function credito_devolucion_estado_label(string $estado): string
{
    $map = [
        'pendiente' => 'Pendiente',
        'aprobada' => 'Aprobada',
        'recogida' => 'Producto recogido',
        'acreditada' => 'Abonada al monedero',
        'rechazada' => 'Rechazada',
    ];
    return $map[$estado] ?? $estado;
}
