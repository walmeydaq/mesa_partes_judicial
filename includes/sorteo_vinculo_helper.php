<?php
declare(strict_types=1);


require_once __DIR__ . '/security_helper.php';
require_once __DIR__ . '/sorteo_ticket_helper.php';

function sorteo_vinculo_guardar_token(string $token): void
{
    security_session_start();
    $_SESSION['sorteo_vinculo_token'] = trim($token);
}

function sorteo_vinculo_id_sorteo_activo(PDO $pdo): int
{
    security_session_start();
    $token = trim((string) ($_SESSION['sorteo_vinculo_token'] ?? ''));
    if ($token === '') {
        return 0;
    }
    $sorteo = sorteo_obtener_por_token($pdo, $token);
    if (!$sorteo || ($sorteo['estado'] ?? '') !== 'activo') {
        return 0;
    }
    return (int) $sorteo['id_sorteo'];
}

function sorteo_vinculo_sorteo_activo(PDO $pdo): ?array
{
    $id = sorteo_vinculo_id_sorteo_activo($pdo);
    return $id > 0 ? sorteo_obtener_por_id($pdo, $id) : null;
}

function sorteo_vinculo_aplica_a_pedido(array $sorteo, string $tipoEntrega): bool
{
    $mods = sorteo_modalidades_activas($sorteo);
    $tipoEntrega = trim($tipoEntrega);
    if ($tipoEntrega === 'tienda' && $mods['pedido_tienda']) {
        return true;
    }
    if ($tipoEntrega === 'delivery' && ($mods['pedido_delivery'] || $mods['productos_asociado'])) {
        return true;
    }
    return false;
}

function sorteo_vinculo_id_para_pedido(PDO $pdo, string $tipoEntrega): int
{
    $sorteo = sorteo_vinculo_sorteo_activo($pdo);
    if (!$sorteo) {
        return 0;
    }
    return sorteo_vinculo_aplica_a_pedido($sorteo, $tipoEntrega)
        ? (int) $sorteo['id_sorteo']
        : 0;
}
