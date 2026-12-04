<?php
declare(strict_types=1);

/**
 * Helpers para registro de visitas web diarias y por producto.
 */

require_once __DIR__ . '/visita_web_diaria_helper.php';

const VISITA_HISTORIAL_MAX = 100;
const VISITA_HISTORIAL_DIAS = 30;
const VISITA_PRODUCTO_INTERVALO_MIN = 5;

/**
 * @return array{visitas:int,registrada:bool}|null null si el producto no es público
 */
function visita_registrar_producto(PDO $pdo, int $idProducto, ?int $idUsuario): ?array
{
    if ($idProducto <= 0) {
        return null;
    }

    require_once __DIR__ . '/../models/producto_publico.php';

    $row = producto_publico_fila_por_id($pdo, $idProducto);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_producto_tiene_visita_reciente($pdo, $idProducto, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE producto SET visitas = visitas + 1 WHERE id_producto = ?'
        );
        $stmtUp->execute([$idProducto]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO producto_visita_historial (id_producto, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idProducto, $idUsuario, $ip]);

        visita_purgar_historial_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM producto WHERE id_producto = ? LIMIT 1'
        );
        $stmtGet->execute([$idProducto]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_producto_tiene_visita_reciente(
    PDO $pdo,
    int $idProducto,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idProducto <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM producto_visita_historial
             WHERE id_producto = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idProducto, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM producto_visita_historial
         WHERE id_producto = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idProducto, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM producto_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM producto_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM producto_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM producto_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM producto_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM producto_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM producto_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM producto_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_anonimo_ip($pdo, $ip);
}

function visita_usuario_sesion_id(): ?int
{
    if (session_status() === PHP_SESSION_NONE) {
        return null;
    }
    $usuario = $_SESSION['usuario'] ?? null;
    if (!is_array($usuario)) {
        return null;
    }
    $id = (int) ($usuario['id_usuario'] ?? $usuario['id'] ?? 0);
    return $id > 0 ? $id : null;
}

function visita_es_pagina_publica(): bool
{
    $uri = strtolower((string) ($_SERVER['REQUEST_URI'] ?? '/'));
    if (str_contains($uri, '/admin/')) {
        return false;
    }
    if (str_contains($uri, '/models/')) {
        return false;
    }
    $script = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($script !== '' && preg_match('/\.(php)$/i', $script) === 0) {
        return false;
    }
    return true;
}

/**
 * @return array{visitas:int,registrada:bool}|null null si el afiliado no es público
 */
function visita_registrar_afiliado(PDO $pdo, int $idAfiliado, ?int $idUsuario): ?array
{
    if ($idAfiliado <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT visitas FROM directorio_afiliados WHERE id_afiliado = ? AND estado = ? LIMIT 1'
    );
    $stmt->execute([$idAfiliado, 'activo']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_afiliado_tiene_visita_reciente($pdo, $idAfiliado, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE directorio_afiliados SET visitas = visitas + 1 WHERE id_afiliado = ?'
        );
        $stmtUp->execute([$idAfiliado]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO directorio_afiliado_visita_historial (id_afiliado, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idAfiliado, $idUsuario, $ip]);

        visita_purgar_historial_afiliado_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1'
        );
        $stmtGet->execute([$idAfiliado]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_afiliado_tiene_visita_reciente(
    PDO $pdo,
    int $idAfiliado,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idAfiliado <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM directorio_afiliado_visita_historial
             WHERE id_afiliado = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idAfiliado, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM directorio_afiliado_visita_historial
         WHERE id_afiliado = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idAfiliado, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_afiliado_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_afiliado_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_afiliado_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM directorio_afiliado_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM directorio_afiliado_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_afiliado_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM directorio_afiliado_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM directorio_afiliado_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_afiliado_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_afiliado_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_afiliado_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_afiliado_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_afiliado_anonimo_ip($pdo, $ip);
}

/**
 * @return array{visitas:int,registrada:bool}|null null si el evento no es público
 */
function visita_registrar_evento_local(PDO $pdo, int $idEvento, ?int $idUsuario): ?array
{
    if ($idEvento <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT visitas FROM evento_local WHERE id_evento = ? AND estado = ? LIMIT 1'
    );
    $stmt->execute([$idEvento, 'publicado']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_evento_local_tiene_visita_reciente($pdo, $idEvento, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE evento_local SET visitas = visitas + 1 WHERE id_evento = ?'
        );
        $stmtUp->execute([$idEvento]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO evento_local_visita_historial (id_evento, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idEvento, $idUsuario, $ip]);

        visita_purgar_historial_evento_local_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM evento_local WHERE id_evento = ? LIMIT 1'
        );
        $stmtGet->execute([$idEvento]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_evento_local_tiene_visita_reciente(
    PDO $pdo,
    int $idEvento,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idEvento <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM evento_local_visita_historial
             WHERE id_evento = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idEvento, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM evento_local_visita_historial
         WHERE id_evento = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idEvento, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_evento_local_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM evento_local_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_evento_local_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM evento_local_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_evento_local_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM evento_local_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM evento_local_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM evento_local_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_evento_local_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM evento_local_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM evento_local_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM evento_local_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_evento_local_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_evento_local_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_evento_local_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_evento_local_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_evento_local_anonimo_ip($pdo, $ip);
}

/**
 * @return array{visitas:int,registrada:bool}|null null si el catálogo no es público
 */
function visita_registrar_catalogo_afiliado(PDO $pdo, int $idAfiliado, ?int $idUsuario): ?array
{
    if ($idAfiliado <= 0) {
        return null;
    }

    require_once __DIR__ . '/directorio_horario_helper.php';
    require_once __DIR__ . '/directorio_catalogo_helper.php';

    $st = $pdo->prepare(directorio_afiliado_select_base() . ' WHERE a.id_afiliado = ? LIMIT 1');
    $st->execute([$idAfiliado]);
    $afiliadoRow = $st->fetch(PDO::FETCH_ASSOC);
    if (!$afiliadoRow || !directorio_catalogo_publico_habilitado($pdo, $afiliadoRow)) {
        return null;
    }

    directorio_catalogo_config_asegurar($pdo, $idAfiliado);

    $cfg = directorio_catalogo_config_obtener($pdo, $idAfiliado);
    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($cfg['visitas'] ?? 0);

    if (visita_catalogo_afiliado_tiene_visita_reciente($pdo, $idAfiliado, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'UPDATE directorio_afiliado_catalogo_config SET visitas = visitas + 1 WHERE id_afiliado = ?'
        )->execute([$idAfiliado]);

        $pdo->prepare(
            'INSERT INTO directorio_afiliado_catalogo_visita_historial (id_afiliado, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        )->execute([$idAfiliado, $idUsuario, $ip]);

        visita_purgar_historial_catalogo_afiliado_actor($pdo, $idUsuario, $ip);

        $stGet = $pdo->prepare(
            'SELECT visitas FROM directorio_afiliado_catalogo_config WHERE id_afiliado = ? LIMIT 1'
        );
        $stGet->execute([$idAfiliado]);
        $visitas = (int) ($stGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_catalogo_afiliado_tiene_visita_reciente(
    PDO $pdo,
    int $idAfiliado,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idAfiliado <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM directorio_afiliado_catalogo_visita_historial
             WHERE id_afiliado = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idAfiliado, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM directorio_afiliado_catalogo_visita_historial
         WHERE id_afiliado = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idAfiliado, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_catalogo_afiliado_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_catalogo_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_catalogo_afiliado_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_catalogo_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_catalogo_afiliado_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM directorio_afiliado_catalogo_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_catalogo_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM directorio_afiliado_catalogo_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_catalogo_afiliado_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM directorio_afiliado_catalogo_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM directorio_afiliado_catalogo_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM directorio_afiliado_catalogo_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_catalogo_afiliado_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_catalogo_afiliado_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_catalogo_afiliado_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_catalogo_afiliado_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_catalogo_afiliado_anonimo_ip($pdo, $ip);
}

/**
 * @return array{visitas:int,registrada:bool}|null null si el punto no es público
 */
function visita_registrar_guia_punto(PDO $pdo, int $idPunto, ?int $idUsuario): ?array
{
    if ($idPunto <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT visitas FROM guia_punto WHERE id_punto = ? AND estado = ? LIMIT 1'
    );
    $stmt->execute([$idPunto, 'activo']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_guia_punto_tiene_visita_reciente($pdo, $idPunto, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE guia_punto SET visitas = visitas + 1 WHERE id_punto = ?'
        );
        $stmtUp->execute([$idPunto]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO guia_punto_visita_historial (id_punto, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idPunto, $idUsuario, $ip]);

        visita_purgar_historial_guia_punto_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM guia_punto WHERE id_punto = ? LIMIT 1'
        );
        $stmtGet->execute([$idPunto]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_guia_punto_tiene_visita_reciente(
    PDO $pdo,
    int $idPunto,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idPunto <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM guia_punto_visita_historial
             WHERE id_punto = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idPunto, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM guia_punto_visita_historial
         WHERE id_punto = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idPunto, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_guia_punto_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM guia_punto_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_guia_punto_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM guia_punto_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_guia_punto_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM guia_punto_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM guia_punto_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM guia_punto_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_guia_punto_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM guia_punto_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM guia_punto_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM guia_punto_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_guia_punto_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_guia_punto_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_guia_punto_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_guia_punto_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_guia_punto_anonimo_ip($pdo, $ip);
}

/**
 * @return array{visitas:int,registrada:bool}|null null si la alerta no es pública
 */
function visita_registrar_alerta_ciudadana(PDO $pdo, int $idAlerta, ?int $idUsuario): ?array
{
    if ($idAlerta <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT visitas FROM alerta_ciudadana WHERE id_alerta = ? AND estado = 'publicado' LIMIT 1"
    );
    $stmt->execute([$idAlerta]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_alerta_ciudadana_tiene_visita_reciente($pdo, $idAlerta, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE alerta_ciudadana SET visitas = visitas + 1 WHERE id_alerta = ?'
        );
        $stmtUp->execute([$idAlerta]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO alerta_ciudadana_visita_historial (id_alerta, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idAlerta, $idUsuario, $ip]);

        visita_purgar_historial_alerta_ciudadana_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM alerta_ciudadana WHERE id_alerta = ? LIMIT 1'
        );
        $stmtGet->execute([$idAlerta]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_alerta_ciudadana_tiene_visita_reciente(
    PDO $pdo,
    int $idAlerta,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idAlerta <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM alerta_ciudadana_visita_historial
             WHERE id_alerta = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idAlerta, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM alerta_ciudadana_visita_historial
         WHERE id_alerta = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idAlerta, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_alerta_ciudadana_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM alerta_ciudadana_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_alerta_ciudadana_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM alerta_ciudadana_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_alerta_ciudadana_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM alerta_ciudadana_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM alerta_ciudadana_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM alerta_ciudadana_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_alerta_ciudadana_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM alerta_ciudadana_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM alerta_ciudadana_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM alerta_ciudadana_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_alerta_ciudadana_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_alerta_ciudadana_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_alerta_ciudadana_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_alerta_ciudadana_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_alerta_ciudadana_anonimo_ip($pdo, $ip);
}

/**
 * @return array{visitas:int,registrada:bool}|null null si la noticia no es pública
 */
function visita_registrar_noticia(PDO $pdo, int $idPublicacion, ?int $idUsuario): ?array
{
    if ($idPublicacion <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT visitas FROM directorio_publicacion
         WHERE id_publicacion = ?
           AND tipo_contenido = 'noticia'
           AND estado = 'activo'
         LIMIT 1"
    );
    $stmt->execute([$idPublicacion]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (visita_noticia_tiene_visita_reciente($pdo, $idPublicacion, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $stmtUp = $pdo->prepare(
            'UPDATE directorio_publicacion SET visitas = visitas + 1 WHERE id_publicacion = ?'
        );
        $stmtUp->execute([$idPublicacion]);

        $stmtIns = $pdo->prepare(
            'INSERT INTO noticia_visita_historial (id_publicacion, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        );
        $stmtIns->execute([$idPublicacion, $idUsuario, $ip]);

        visita_purgar_historial_noticia_actor($pdo, $idUsuario, $ip);

        $stmtGet = $pdo->prepare(
            'SELECT visitas FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1'
        );
        $stmtGet->execute([$idPublicacion]);
        $visitas = (int) ($stmtGet->fetchColumn() ?: 0);

        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function visita_noticia_tiene_visita_reciente(
    PDO $pdo,
    int $idPublicacion,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = VISITA_PRODUCTO_INTERVALO_MIN
): bool {
    if ($idPublicacion <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM noticia_visita_historial
             WHERE id_publicacion = ?
               AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmt->execute([$idPublicacion, $idUsuario, $intervaloMin]);
        return (bool) $stmt->fetchColumn();
    }

    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM noticia_visita_historial
         WHERE id_publicacion = ?
           AND id_usuario IS NULL
           AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $stmt->execute([$idPublicacion, $ip, $intervaloMin]);
    return (bool) $stmt->fetchColumn();
}

function visita_purgar_historial_noticia_usuario_antiguo(PDO $pdo, int $idUsuario, int $dias = VISITA_HISTORIAL_DIAS): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM noticia_visita_historial
         WHERE id_usuario = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$idUsuario, $dias]);
}

function visita_purgar_historial_noticia_anonimo_antiguo(PDO $pdo, string $ip, int $dias = VISITA_HISTORIAL_DIAS): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $dias = max(1, $dias);
    $stmt = $pdo->prepare(
        'DELETE FROM noticia_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND fecha_visita < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$ip, $dias]);
}

function visita_purgar_historial_noticia_usuario(PDO $pdo, int $idUsuario, int $max = VISITA_HISTORIAL_MAX): void
{
    if ($idUsuario <= 0) {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM noticia_visita_historial WHERE id_usuario = ?'
    );
    $stmtCount->execute([$idUsuario]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM noticia_visita_historial
         WHERE id_usuario = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM noticia_visita_historial
               WHERE id_usuario = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$idUsuario, $idUsuario]);
}

function visita_purgar_historial_noticia_anonimo_ip(PDO $pdo, string $ip, int $max = VISITA_HISTORIAL_MAX): void
{
    $ip = trim($ip);
    if ($ip === '' || $ip === '0.0.0.0') {
        return;
    }
    $max = max(1, $max);
    $stmtCount = $pdo->prepare(
        'SELECT COUNT(*) FROM noticia_visita_historial WHERE id_usuario IS NULL AND ip = ?'
    );
    $stmtCount->execute([$ip]);
    if ((int) $stmtCount->fetchColumn() <= $max) {
        return;
    }
    $stmt = $pdo->prepare(
        'DELETE FROM noticia_visita_historial
         WHERE id_usuario IS NULL
           AND ip = ?
           AND id_historial NOT IN (
             SELECT id_historial FROM (
               SELECT id_historial
               FROM noticia_visita_historial
               WHERE id_usuario IS NULL AND ip = ?
               ORDER BY fecha_visita DESC, id_historial DESC
               LIMIT ' . (int) $max . '
             ) AS keep_rows
           )'
    );
    $stmt->execute([$ip, $ip]);
}

function visita_purgar_historial_noticia_actor(PDO $pdo, ?int $idUsuario, string $ip): void
{
    if ($idUsuario !== null && $idUsuario > 0) {
        visita_purgar_historial_noticia_usuario_antiguo($pdo, $idUsuario);
        visita_purgar_historial_noticia_usuario($pdo, $idUsuario);
        return;
    }
    visita_purgar_historial_noticia_anonimo_antiguo($pdo, $ip);
    visita_purgar_historial_noticia_anonimo_ip($pdo, $ip);
}

