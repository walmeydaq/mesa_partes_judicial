<?php
declare(strict_types=1);

function cajaUsuarioEsAdmin(string $rol): bool
{
    return $rol === 'admin';
}

function cajaUsuarioPuedeAccederCaja(PDO $pdo, int $idCaja, int $idUsuario, string $rol): bool
{
    if ($idCaja <= 0 || $idUsuario <= 0) {
        return false;
    }
    if (cajaUsuarioEsAdmin($rol)) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT id_usuario FROM cajas WHERE id_caja = ? LIMIT 1');
    $stmt->execute([$idCaja]);
    $owner = $stmt->fetchColumn();
    return $owner !== false && (int) $owner === $idUsuario;
}

/**
 * Actualiza estado_logistico del repartidor vinculado al usuario de la caja.
 */
function cajaSyncRepartidorEstadoLogistico(PDO $pdo, int $idUsuario, string $estadoLogistico): void
{
    if ($idUsuario <= 0 || !in_array($estadoLogistico, ['stand-by', 'offline'], true)) {
        return;
    }

    $stmt = $pdo->prepare(
        "UPDATE repartidores r
         INNER JOIN usuario u ON u.id_usuario = r.id_usuario AND u.rol = 'repartidor'
         SET r.estado_logistico = ?
         WHERE r.id_usuario = ?
           AND r.estado = 'activo'
           AND u.estado = 'activo'"
    );
    $stmt->execute([$estadoLogistico, $idUsuario]);
}

/**
 * Actualiza estado_logistico del asociado vinculado al usuario de la caja.
 */
function cajaSyncAsociadoEstadoLogistico(PDO $pdo, int $idUsuario, string $estadoLogistico): void
{
    if ($idUsuario <= 0 || !in_array($estadoLogistico, ['stand-by', 'offline'], true)) {
        return;
    }

    $stmt = $pdo->prepare(
        "UPDATE asociados a
         INNER JOIN usuario u ON u.id_usuario = a.id_usuario AND u.rol = 'asociado'
         SET a.estado_logistico = ?
         WHERE a.id_usuario = ?
           AND a.estado = 'activo'
           AND u.estado = 'activo'"
    );
    $stmt->execute([$estadoLogistico, $idUsuario]);
}

function cajaSyncEstadoLogisticoUsuario(PDO $pdo, int $idUsuario, string $estadoLogistico): void
{
    cajaSyncRepartidorEstadoLogistico($pdo, $idUsuario, $estadoLogistico);
    cajaSyncAsociadoEstadoLogistico($pdo, $idUsuario, $estadoLogistico);
}

function cajaCalcularSaldoVivo(PDO $pdo, int $idCaja): float
{
    if ($idCaja <= 0) {
        return 0.0;
    }

    $stmt = $pdo->prepare(
        "SELECT c.saldo_inicial,
                COALESCE((SELECT SUM(monto) FROM caja_movimientos
                          WHERE id_caja = c.id_caja AND tipo = 'ingreso' AND estado_movimiento = 'activo'), 0) AS ingresos,
                COALESCE((SELECT SUM(monto) FROM caja_movimientos
                          WHERE id_caja = c.id_caja AND tipo = 'egreso' AND estado_movimiento = 'activo'), 0) AS egresos
         FROM cajas c
         WHERE c.id_caja = ?
         LIMIT 1"
    );
    $stmt->execute([$idCaja]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return 0.0;
    }

    return round(
        (float) $row['saldo_inicial'] + (float) $row['ingresos'] - (float) $row['egresos'],
        2
    );
}

function cajaSaldoCajaAnterior(PDO $pdo, int $idUsuario): float
{
    if ($idUsuario <= 0) {
        return 0.0;
    }

    $stmt = $pdo->prepare(
        "SELECT id_caja, saldo_final
         FROM cajas
         WHERE id_usuario = ? AND estado = 'cerrado'
         ORDER BY COALESCE(fecha_cierre, fecha_apertura) DESC, id_caja DESC
         LIMIT 1"
    );
    $stmt->execute([$idUsuario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return 0.0;
    }

    if ($row['saldo_final'] !== null && $row['saldo_final'] !== '') {
        return round((float) $row['saldo_final'], 2);
    }

    return cajaCalcularSaldoVivo($pdo, (int) $row['id_caja']);
}
