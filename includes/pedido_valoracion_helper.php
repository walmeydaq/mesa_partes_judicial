<?php
declare(strict_types=1);

/**
 * Calificaciones post-entrega: asociado y repartidor por pedido.
 */

function pedido_valoracion_tabla_existe(PDO $pdo, string $tabla): bool
{
    static $cache = [];
    if (isset($cache[$tabla])) {
        return $cache[$tabla];
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
          WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stmt->execute([$tabla]);
    $cache[$tabla] = ((int) $stmt->fetchColumn()) > 0;
    return $cache[$tabla];
}

function pedido_valoracion_tablas_listas(PDO $pdo): bool
{
    return pedido_valoracion_tabla_existe($pdo, 'pedido_asociado_valoracion')
        && pedido_valoracion_tabla_existe($pdo, 'pedido_repartidor_valoracion');
}

function pedido_valoracion_sanitizar_comentario(?string $comentario): ?string
{
    if ($comentario === null) {
        return null;
    }
    $comentario = trim(strip_tags($comentario));
    if ($comentario === '') {
        return null;
    }
    if (function_exists('mb_substr')) {
        return mb_substr($comentario, 0, 500);
    }
    return substr($comentario, 0, 500);
}

function pedido_valoracion_validar_puntuacion(int $puntuacion): int
{
    if ($puntuacion < 1 || $puntuacion > 5) {
        throw new InvalidArgumentException('Puntuación inválida (1-5).');
    }
    return $puntuacion;
}

/**
 * @return array<string,mixed>|null
 */
function pedido_valoracion_obtener_pedido(PDO $pdo, int $idPedido): ?array
{
    if ($idPedido <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id_pedido, id_usuario, id_repartidor, estado, codigo_seguimiento
           FROM pedido WHERE id_pedido = ? LIMIT 1'
    );
    $stmt->execute([$idPedido]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** @param array<string,mixed>|null $usuario */
function pedido_valoracion_usuario_puede_acceder(
    PDO $pdo,
    int $idPedido,
    ?string $codigoInput,
    ?array $usuario
): bool {
    if ($idPedido <= 0) {
        return false;
    }
    require_once __DIR__ . '/pedido_seguimiento_helper.php';
    if (pedido_seguimiento_validar_acceso_url($pdo, $idPedido, $codigoInput) !== null) {
        return true;
    }
    $idUsuario = (int) ($usuario['id_usuario'] ?? $usuario['id'] ?? 0);
    if ($idUsuario <= 0) {
        return false;
    }
    $ped = pedido_valoracion_obtener_pedido($pdo, $idPedido);
    return $ped !== null && (int) ($ped['id_usuario'] ?? 0) === $idUsuario;
}

function pedido_valoracion_exigir_entregado(array $ped): void
{
    if ((string) ($ped['estado'] ?? '') !== 'entregado') {
        throw new RuntimeException('Solo puedes calificar pedidos entregados.');
    }
}

/** @return list<int> */
function pedido_valoracion_asociados_pedido(PDO $pdo, int $idPedido): array
{
    $stmt = $pdo->prepare(
        'SELECT id_asociado FROM pedido_asociados
          WHERE id_pedido = ? AND estado <> \'cancelado\'
          ORDER BY id_pedido_asociado ASC'
    );
    $stmt->execute([$idPedido]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * @return array{
 *   puede_valorar: bool,
 *   repartidor: array{puntuacion:int,comentario:?string}|null,
 *   asociados: array<string,array{puntuacion:int,comentario:?string}>
 * }
 */
function pedido_valoracion_estado(PDO $pdo, int $idPedido): array
{
    $out = [
        'puede_valorar' => false,
        'repartidor'    => null,
        'asociados'     => [],
    ];
    if ($idPedido <= 0 || !pedido_valoracion_tablas_listas($pdo)) {
        return $out;
    }

    $ped = pedido_valoracion_obtener_pedido($pdo, $idPedido);
    if (!$ped || (string) ($ped['estado'] ?? '') !== 'entregado') {
        return $out;
    }
    $out['puede_valorar'] = true;

    $stmtA = $pdo->prepare(
        'SELECT id_asociado, puntuacion, comentario
           FROM pedido_asociado_valoracion WHERE id_pedido = ?'
    );
    $stmtA->execute([$idPedido]);
    foreach ($stmtA->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $out['asociados'][(string) (int) $row['id_asociado']] = [
            'puntuacion' => (int) $row['puntuacion'],
            'comentario' => $row['comentario'] !== null ? (string) $row['comentario'] : null,
        ];
    }

    if (!empty($ped['id_repartidor'])) {
        $stmtR = $pdo->prepare(
            'SELECT puntuacion, comentario FROM pedido_repartidor_valoracion WHERE id_pedido = ? LIMIT 1'
        );
        $stmtR->execute([$idPedido]);
        $rowR = $stmtR->fetch(PDO::FETCH_ASSOC);
        if ($rowR) {
            $out['repartidor'] = [
                'puntuacion' => (int) $rowR['puntuacion'],
                'comentario' => $rowR['comentario'] !== null ? (string) $rowR['comentario'] : null,
            ];
        }
    }

    return $out;
}

function pedido_valoracion_tiene_pendientes(PDO $pdo, int $idPedido): bool
{
    $est = pedido_valoracion_estado($pdo, $idPedido);
    if (!$est['puede_valorar']) {
        return false;
    }
    $ped = pedido_valoracion_obtener_pedido($pdo, $idPedido);
    if (!$ped) {
        return false;
    }
    foreach (pedido_valoracion_asociados_pedido($pdo, $idPedido) as $idAsoc) {
        if (!isset($est['asociados'][(string) $idAsoc])) {
            return true;
        }
    }
    if (!empty($ped['id_repartidor']) && $est['repartidor'] === null) {
        return true;
    }
    return false;
}

/**
 * @return array{puntuacion:float|null,cantidad:int}
 */
function pedido_valoracion_promedio_repartidor(PDO $pdo, ?int $idRepartidor): array
{
    if (!pedido_valoracion_tablas_listas($pdo)) {
        return ['puntuacion' => null, 'cantidad' => 0];
    }
    $sql = 'SELECT AVG(puntuacion) AS prom, COUNT(*) AS cnt FROM pedido_repartidor_valoracion';
    $params = [];
    if ($idRepartidor !== null && $idRepartidor > 0) {
        $sql .= ' WHERE id_repartidor = ?';
        $params[] = $idRepartidor;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $cnt = (int) ($row['cnt'] ?? 0);
    $prom = $row['prom'] !== null ? round((float) $row['prom'], 1) : null;
    return ['puntuacion' => $prom, 'cantidad' => $cnt];
}

/**
 * Carga valoraciones por lote para listados admin.
 *
 * @param list<int> $idsPedidos
 * @return array{
 *   repartidor: array<int,array{puntuacion:int,comentario:?string}>,
 *   asociados: array<int,array<int,array{puntuacion:int,comentario:?string}>>
 * }
 */
function pedido_valoracion_por_pedidos(PDO $pdo, array $idsPedidos): array
{
    $out = ['repartidor' => [], 'asociados' => []];
    if (!$idsPedidos || !pedido_valoracion_tablas_listas($pdo)) {
        return $out;
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $idsPedidos))));
    if (!$ids) {
        return $out;
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $stmtR = $pdo->prepare(
        "SELECT id_pedido, puntuacion, comentario
           FROM pedido_repartidor_valoracion WHERE id_pedido IN ($ph)"
    );
    $stmtR->execute($ids);
    foreach ($stmtR->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $out['repartidor'][(int) $row['id_pedido']] = [
            'puntuacion' => (int) $row['puntuacion'],
            'comentario' => $row['comentario'] !== null ? (string) $row['comentario'] : null,
        ];
    }

    $stmtA = $pdo->prepare(
        "SELECT id_pedido, id_asociado, puntuacion, comentario
           FROM pedido_asociado_valoracion WHERE id_pedido IN ($ph)"
    );
    $stmtA->execute($ids);
    foreach ($stmtA->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $idPed = (int) $row['id_pedido'];
        $idAsoc = (int) $row['id_asociado'];
        if (!isset($out['asociados'][$idPed])) {
            $out['asociados'][$idPed] = [];
        }
        $out['asociados'][$idPed][$idAsoc] = [
            'puntuacion' => (int) $row['puntuacion'],
            'comentario' => $row['comentario'] !== null ? (string) $row['comentario'] : null,
        ];
    }

    return $out;
}

/** Resumen para Mi cuenta (promedio asociados + repartidor). */
function pedido_valoracion_resumen_pedido(PDO $pdo, int $idPedido): array
{
    $est = pedido_valoracion_estado($pdo, $idPedido);
    $puntosAsoc = [];
    foreach ($est['asociados'] as $v) {
        $puntosAsoc[] = (int) $v['puntuacion'];
    }
    $promAsoc = $puntosAsoc ? round(array_sum($puntosAsoc) / count($puntosAsoc), 1) : null;
    $puntosRep = $est['repartidor'] ? (int) $est['repartidor']['puntuacion'] : null;
    return [
        'promedio_asociados' => $promAsoc,
        'puntuacion_repartidor' => $puntosRep,
        'pendiente' => pedido_valoracion_tiene_pendientes($pdo, $idPedido),
    ];
}

function pedido_valoracion_guardar_asociado(
    PDO $pdo,
    int $idPedido,
    int $idAsociado,
    int $puntuacion,
    ?string $comentario
): void {
    if (!pedido_valoracion_tablas_listas($pdo)) {
        throw new RuntimeException('El sistema de calificaciones no está disponible.');
    }
    $puntuacion = pedido_valoracion_validar_puntuacion($puntuacion);
    $comentario = pedido_valoracion_sanitizar_comentario($comentario);

    $ped = pedido_valoracion_obtener_pedido($pdo, $idPedido);
    if (!$ped) {
        throw new RuntimeException('Pedido no encontrado.');
    }
    pedido_valoracion_exigir_entregado($ped);

    $asocs = pedido_valoracion_asociados_pedido($pdo, $idPedido);
    if (!in_array($idAsociado, $asocs, true)) {
        throw new RuntimeException('Asociado no válido para este pedido.');
    }

    $chk = $pdo->prepare(
        'SELECT id_valoracion FROM pedido_asociado_valoracion
          WHERE id_pedido = ? AND id_asociado = ? LIMIT 1'
    );
    $chk->execute([$idPedido, $idAsociado]);
    if ($chk->fetch()) {
        throw new RuntimeException('Ya calificaste a este asociado.');
    }

    $ins = $pdo->prepare(
        'INSERT INTO pedido_asociado_valoracion (id_pedido, id_asociado, puntuacion, comentario)
         VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$idPedido, $idAsociado, $puntuacion, $comentario]);
}

function pedido_valoracion_guardar_repartidor(
    PDO $pdo,
    int $idPedido,
    int $puntuacion,
    ?string $comentario
): void {
    if (!pedido_valoracion_tablas_listas($pdo)) {
        throw new RuntimeException('El sistema de calificaciones no está disponible.');
    }
    $puntuacion = pedido_valoracion_validar_puntuacion($puntuacion);
    $comentario = pedido_valoracion_sanitizar_comentario($comentario);

    $ped = pedido_valoracion_obtener_pedido($pdo, $idPedido);
    if (!$ped) {
        throw new RuntimeException('Pedido no encontrado.');
    }
    pedido_valoracion_exigir_entregado($ped);

    $idRep = (int) ($ped['id_repartidor'] ?? 0);
    if ($idRep <= 0) {
        throw new RuntimeException('Este pedido no tiene repartidor asignado.');
    }

    $chk = $pdo->prepare('SELECT id_valoracion FROM pedido_repartidor_valoracion WHERE id_pedido = ? LIMIT 1');
    $chk->execute([$idPedido]);
    if ($chk->fetch()) {
        throw new RuntimeException('Ya calificaste la entrega.');
    }

    $ins = $pdo->prepare(
        'INSERT INTO pedido_repartidor_valoracion (id_pedido, id_repartidor, puntuacion, comentario)
         VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$idPedido, $idRep, $puntuacion, $comentario]);
}
