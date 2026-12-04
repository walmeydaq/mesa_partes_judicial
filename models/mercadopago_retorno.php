<?php
declare(strict_types=1);

/**
 * Retorno del comprador desde Checkout Pro (success / pending).
 * Confirma el pago consultando la API e intenta aplicar el cobro.
 */

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/mercadopago_helper.php';
require_once __DIR__ . '/../includes/mercadopago_pago_helper.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';
require_once __DIR__ . '/../includes/pedido_crear_helper.php';

$origen = (string) ($_GET['origen'] ?? '');
$paymentId = trim((string) ($_GET['payment_id'] ?? $_GET['collection_id'] ?? ''));
$status = strtolower(trim((string) ($_GET['status'] ?? $_GET['collection_status'] ?? '')));
$externalRef = trim((string) ($_GET['external_reference'] ?? ''));

$idPedido = (int) ($_GET['id_pedido'] ?? 0);
$idRecarga = (int) ($_GET['id_recarga'] ?? 0);

if ($externalRef !== '') {
    $parsed = mercadopago_parse_external_reference($externalRef);
    if ($parsed['tipo'] === 'pedido' && $idPedido <= 0) {
        $idPedido = $parsed['id'];
        $origen = 'pedido';
    }
    if ($parsed['tipo'] === 'recarga' && $idRecarga <= 0) {
        $idRecarga = $parsed['id'];
        $origen = 'recarga';
    }
}

$flashOk = null;
$flashErr = null;
$redirect = '/';

try {
    if ($paymentId !== '' && preg_match('/^\d+$/', $paymentId) && mercadopago_esta_configurado()) {
        $resp = mercadopago_obtener_pago($paymentId);
        if ($resp['ok'] && !empty($resp['payment']) && mercadopago_pago_esta_aprobado($resp['payment'])) {
            $applied = mercadopago_aplicar_pago_aprobado($pdo, $resp['payment']);
            if ($applied['ok']) {
                if (($applied['tipo'] ?? '') === 'pedido') {
                    $idPedido = (int) ($applied['id'] ?? $idPedido);
                    pedido_seguimiento_guardar_acceso_sesion($idPedido);
                    pedido_checkout_limpiar_sesion();
                    $redirect = (string) ($applied['redirect_url'] ?? pedido_seguimiento_url($idPedido, (string) ($applied['codigo_seguimiento'] ?? '')));
                    $flashOk = 'Pago con Mercado Pago confirmado.';
                } elseif (($applied['tipo'] ?? '') === 'recarga') {
                    $redirect = '/cuenta/mi_monedero?mp=success';
                    $flashOk = 'Recarga abonada al monedero.';
                }
            } else {
                $flashErr = $applied['msg'] ?? 'No se pudo confirmar el pago.';
            }
        } elseif ($status === 'approved' || $status === 'pending') {
            // Buscar por referencia si no vino payment_id usable
            if ($externalRef !== '') {
                $search = mercadopago_buscar_por_referencia($externalRef);
                if ($search['ok']) {
                    foreach ($search['results'] ?? [] as $p) {
                        if (mercadopago_pago_esta_aprobado($p)) {
                            $applied = mercadopago_aplicar_pago_aprobado($pdo, $p);
                            if ($applied['ok'] && ($applied['tipo'] ?? '') === 'pedido') {
                                $idPedido = (int) ($applied['id'] ?? $idPedido);
                                pedido_seguimiento_guardar_acceso_sesion($idPedido);
                                pedido_checkout_limpiar_sesion();
                                $redirect = (string) ($applied['redirect_url'] ?? '/');
                                $flashOk = 'Pago con Mercado Pago confirmado.';
                            } elseif ($applied['ok'] && ($applied['tipo'] ?? '') === 'recarga') {
                                $redirect = '/cuenta/mi_monedero?mp=success';
                                $flashOk = 'Recarga abonada al monedero.';
                            }
                            break;
                        }
                    }
                }
            }
        }
    }

    if ($flashOk === null && $flashErr === null) {
        if ($origen === 'pedido' && $idPedido > 0) {
            // Intento por referencia del pedido
            $search = mercadopago_buscar_por_referencia(mercadopago_ref_pedido($idPedido));
            if ($search['ok']) {
                foreach ($search['results'] ?? [] as $p) {
                    if (mercadopago_pago_esta_aprobado($p)) {
                        $applied = mercadopago_aplicar_pago_aprobado($pdo, $p);
                        if ($applied['ok']) {
                            pedido_seguimiento_guardar_acceso_sesion($idPedido);
                            pedido_checkout_limpiar_sesion();
                            $redirect = (string) ($applied['redirect_url'] ?? pedido_seguimiento_url($idPedido, ''));
                            $flashOk = 'Pago con Mercado Pago confirmado.';
                        }
                        break;
                    }
                }
            }
            if ($flashOk === null) {
                $redirect = '/pedido_pago.php?id=' . $idPedido . '&mp=pending';
                $flashErr = 'El pago estÃ¡ pendiente o no se confirmÃ³ aÃºn. Si ya pagaste, el seguimiento se actualizarÃ¡ en breve.';
            }
        } elseif ($origen === 'recarga') {
            if ($idRecarga > 0) {
                $search = mercadopago_buscar_por_referencia(mercadopago_ref_recarga($idRecarga));
                if ($search['ok']) {
                    foreach ($search['results'] ?? [] as $p) {
                        if (mercadopago_pago_esta_aprobado($p)) {
                            $applied = mercadopago_aplicar_pago_aprobado($pdo, $p);
                            if ($applied['ok']) {
                                $redirect = '/cuenta/mi_monedero?mp=success';
                                $flashOk = 'Recarga abonada al monedero.';
                            }
                            break;
                        }
                    }
                }
            }
            if ($flashOk === null) {
                $redirect = '/cuenta/mi_monedero?mp=pending';
                $flashErr = 'La recarga estÃ¡ pendiente de confirmaciÃ³n.';
            }
        }
    }
} catch (Throwable $e) {
    error_log('mercadopago_retorno: ' . $e->getMessage());
    $flashErr = 'Error al procesar el retorno de pago.';
    $redirect = $origen === 'recarga'
        ? '/cuenta/mi_monedero?mp=error'
        : ($idPedido > 0 ? '/pedido_pago.php?id=' . $idPedido . '&mp=error' : '/pedido_previo.php');
}

if ($flashOk !== null) {
    $_SESSION['flash_pago'] = $flashOk;
}
if ($flashErr !== null) {
    $_SESSION['flash_pago'] = $flashErr;
}

header('Location: ' . $redirect);
exit;
