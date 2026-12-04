<?php
declare(strict_types=1);

/**
 * Helper: código y autorización de seguimiento de pedidos.
 */

/** @return list<string> */
function pedido_estados_en_transito(): array
{
    return [
        'pendiente',
        'pendiente_pago',
        'confirmado',
        'pagado',
        'aceptado_asociado',
        'por_recoger',
        'recogido',
        'en_camino',
    ];
}

function pedido_estados_en_transito_sql_in(): string
{
    $estados = pedido_estados_en_transito();
    $quoted = array_map(static function ($e) {
        return "'" . str_replace("'", "''", $e) . "'";
    }, $estados);
    return implode(',', $quoted);
}

function pedido_normalizar_codigo_seguimiento(?string $codigo): ?string
{
    if ($codigo === null) {
        return null;
    }
    $codigo = strtoupper(trim($codigo));
    if (!preg_match('/^[A-Z0-9]{6}$/', $codigo)) {
        return null;
    }
    return $codigo;
}

function pedido_generar_codigo_seguimiento(PDO $pdo): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $len = strlen($chars);

    $stmt = $pdo->prepare('SELECT 1 FROM pedido WHERE codigo_seguimiento = ? LIMIT 1');

    for ($attempt = 0; $attempt < 40; $attempt++) {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, $len - 1)];
        }
        $stmt->execute([$code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }

    throw new RuntimeException('No se pudo generar un código de seguimiento único.');
}

/**
 * @return array<string,mixed>|null
 */
function pedido_obtener_por_id_y_codigo(PDO $pdo, int $idPedido, string $codigo): ?array
{
    $codigoNorm = pedido_normalizar_codigo_seguimiento($codigo);
    if ($idPedido <= 0 || $codigoNorm === null) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id_pedido, id_usuario, codigo_seguimiento, estado, tipo_entrega
           FROM pedido
          WHERE id_pedido = ? AND codigo_seguimiento = ?
          LIMIT 1'
    );
    $stmt->execute([$idPedido, $codigoNorm]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function pedido_seguimiento_guardar_acceso_sesion(int $idPedido): void
{
    if ($idPedido <= 0) {
        return;
    }
    if (!isset($_SESSION['seguimiento_pedidos']) || !is_array($_SESSION['seguimiento_pedidos'])) {
        $_SESSION['seguimiento_pedidos'] = [];
    }
    $_SESSION['seguimiento_pedidos'][(string) $idPedido] = time();
}

function pedido_seguimiento_tiene_acceso_sesion(int $idPedido): bool
{
    if ($idPedido <= 0) {
        return false;
    }
    $accesos = $_SESSION['seguimiento_pedidos'] ?? [];
    if (!is_array($accesos)) {
        return false;
    }
    return isset($accesos[(string) $idPedido]);
}

/** URL pública de seguimiento (id + código de verificación). */
function pedido_seguimiento_url(int $idPedido, ?string $codigo = null): string
{
    $url = '/pedido_seguimiento.php?id=' . max(0, $idPedido);
    $codigoNorm = pedido_normalizar_codigo_seguimiento($codigo);
    if ($codigoNorm !== null) {
        $url .= '&codigo=' . rawurlencode($codigoNorm);
    }
    return $url;
}

/** Página/modal «Sigue tu pedido» cuando falta o es inválido el código en la URL. */
function pedido_seguimiento_url_buscar(): string
{
    return '/catalogo.php?seguimiento=1';
}

function pedido_seguimiento_redirigir_buscar(): never
{
    header('Location: ' . pedido_seguimiento_url_buscar(), true, 302);
    exit;
}

/**
 * Acceso al seguimiento: exige id + código válidos en la URL.
 *
 * @return array<string,mixed>|null
 */
function pedido_seguimiento_validar_acceso_url(PDO $pdo, int $idPedido, ?string $codigoInput): ?array
{
    if ($idPedido <= 0) {
        return null;
    }
    $codigoNorm = pedido_normalizar_codigo_seguimiento($codigoInput);
    if ($codigoNorm === null) {
        return null;
    }
    return pedido_obtener_por_id_y_codigo($pdo, $idPedido, $codigoNorm);
}

/** @param array<string,mixed>|null $usuario */
function pedido_seguimiento_usuario_puede_ver(PDO $pdo, int $idPedido, ?array $usuario, ?string $codigoInput = null): bool
{
    return pedido_seguimiento_validar_acceso_url($pdo, $idPedido, $codigoInput) !== null;
}
