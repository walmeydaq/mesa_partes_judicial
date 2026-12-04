<?php
declare(strict_types=1);

/**
 * Aplica un pago Mercado Pago aprobado a pedido o recarga de monedero.
 */

require_once __DIR__ . '/mercadopago_helper.php';
require_once __DIR__ . '/pedido_delivery_helper.php';
require_once __DIR__ . '/caja_helper.php';
require_once __DIR__ . '/credito_helper.php';
require_once __DIR__ . '/pedido_seguimiento_helper.php';

/**
 * @param array<string,mixed> $payment
 * @return array{ok:bool,msg:string,tipo?:string,id?:int,redirect_url?:string,codigo_seguimiento?:string,saldo?:float}
 */
function mercadopago_aplicar_pago_aprobado(PDO $pdo, array $payment): array
{
    if (!mercadopago_pago_esta_aprobado($payment)) {
        $status = (string) ($payment['status'] ?? 'unknown');
        return ['ok' => false, 'msg' => 'Pago no aprobado (status=' . $status . ')'];
    }

    $paymentId = (string) ($payment['id'] ?? '');
    $externalRef = (string) ($payment['external_reference'] ?? '');
    $parsed = mercadopago_parse_external_reference($externalRef);

    if ($parsed['tipo'] === 'pedido') {
        return mercadopago_aplicar_pago_pedido($pdo, $parsed['id'], $paymentId, $payment);
    }
    if ($parsed['tipo'] === 'recarga') {
        return mercadopago_aplicar_pago_recarga($pdo, $parsed['id'], $paymentId, $payment);
    }

    return ['ok' => false, 'msg' => 'external_reference no reconocida: ' . $externalRef];
}

/**
 * @param array<string,mixed> $payment
 * @return array{ok:bool,msg:string,tipo?:string,id?:int,redirect_url?:string,codigo_seguimiento?:string}
 */
function mercadopago_aplicar_pago_pedido(PDO $pdo, int $idPedido, string $paymentId, array $payment): array
{
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido'];
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id_pedido, id_usuario, total, pago_estado, codigo_seguimiento, mp_payment_id
               FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            throw new RuntimeException('Pedido no encontrado');
        }

        if ((string) ($ped['pago_estado'] ?? '') === 'pagado') {
            if ($ownTx) {
                $pdo->commit();
            }
            $codigo = pedido_normalizar_codigo_seguimiento((string) ($ped['codigo_seguimiento'] ?? '')) ?? '';
            return [
                'ok' => true,
                'msg' => 'Pedido ya pagado',
                'tipo' => 'pedido',
                'id' => $idPedido,
                'codigo_seguimiento' => $codigo,
                'redirect_url' => pedido_seguimiento_url($idPedido, $codigo),
            ];
        }

        $pagoRef = $paymentId;
        $creditoNota = '';
        if (!empty($payment['metadata']['credito_aplicado'])) {
            $creditoNota = '+CREDITO-' . number_format((float) $payment['metadata']['credito_aplicado'], 2, '.', '');
            $pagoRef .= $creditoNota;
        }

        $pdo->prepare(
            "UPDATE pedido
                SET pago_estado = 'pagado',
                    pago_metodo = 'mercadopago',
                    mp_payment_id = ?,
                    pago_referencia = ?
              WHERE id_pedido = ?"
        )->execute([$paymentId, $pagoRef, $idPedido]);

        $idUsuario = (int) ($ped['id_usuario'] ?? 0);
        pedido_delivery_cambiar_estado($pdo, $idPedido, 'pagado', $idUsuario > 0 ? $idUsuario : null, 'Pago Mercado Pago aprobado');
        pedido_delivery_post_pago_aprobado($pdo, $idPedido, $idUsuario);

        $resCaja = caja_registrar_ingreso_pedido(
            $pdo,
            $idPedido,
            (float) ($ped['total'] ?? 0),
            'mercadopago',
            $paymentId,
            0,
            'Cobro pedido Mercado Pago #' . $idPedido,
            false
        );
        if (!$resCaja['ok']) {
            throw new RuntimeException($resCaja['msg']);
        }

        $stmtCod = $pdo->prepare('SELECT codigo_seguimiento FROM pedido WHERE id_pedido = ? LIMIT 1');
        $stmtCod->execute([$idPedido]);
        $codigo = pedido_normalizar_codigo_seguimiento((string) ($stmtCod->fetchColumn() ?: '')) ?? '';

        if ($ownTx) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'msg' => 'Pago aplicado al pedido',
            'tipo' => 'pedido',
            'id' => $idPedido,
            'codigo_seguimiento' => $codigo,
            'redirect_url' => pedido_seguimiento_url($idPedido, $codigo),
        ];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * @param array<string,mixed> $payment
 * @return array{ok:bool,msg:string,tipo?:string,id?:int,saldo?:float}
 */
function mercadopago_aplicar_pago_recarga(PDO $pdo, int $idRecarga, string $paymentId, array $payment): array
{
    if ($idRecarga <= 0) {
        return ['ok' => false, 'msg' => 'Recarga inválida'];
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id_recarga, id_usuario, monto, pago_estado, mp_payment_id
               FROM credito_recarga WHERE id_recarga = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$idRecarga]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Recarga no encontrada');
        }

        if ((string) ($row['pago_estado'] ?? '') === 'pagado') {
            $saldo = credito_obtener_saldo($pdo, (int) $row['id_usuario']);
            if ($ownTx) {
                $pdo->commit();
            }
            return [
                'ok' => true,
                'msg' => 'Recarga ya pagada',
                'tipo' => 'recarga',
                'id' => $idRecarga,
                'saldo' => $saldo,
            ];
        }

        $pdo->prepare(
            'UPDATE credito_recarga
                SET mp_payment_id = ?, pago_referencia = ?, pago_metodo = \'mercadopago\'
              WHERE id_recarga = ?'
        )->execute([$paymentId, $paymentId, $idRecarga]);

        $ap = credito_aprobar_recarga($pdo, $idRecarga, 0);
        if (!$ap['ok']) {
            throw new RuntimeException($ap['mensaje'] ?? 'No se pudo aprobar la recarga');
        }

        if ($ownTx) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'msg' => 'Recarga abonada',
            'tipo' => 'recarga',
            'id' => $idRecarga,
            'saldo' => (float) ($ap['saldo'] ?? 0),
        ];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}
