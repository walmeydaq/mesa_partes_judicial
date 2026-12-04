<?php
declare(strict_types=1);

function asociado_estados_logisticos_validos(): array
{
    return ['stand-by', 'en-ruta', 'descanso', 'offline'];
}

function asociado_dia_semana_es(DateTimeInterface $fecha): string
{
    $map = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];
    return $map[(int) $fecha->format('N')] ?? 'Lunes';
}

function asociado_tiene_horarios_configurados(PDO $pdo, int $idAsociado): bool
{
    if ($idAsociado <= 0) {
        return false;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM asociados_horarios
         WHERE id_asociado = ? AND estado = 'activo'"
    );
    $stmt->execute([$idAsociado]);
    return (int) $stmt->fetchColumn() > 0;
}

function asociado_en_horario_activo(PDO $pdo, int $idAsociado, ?DateTimeInterface $ahora = null): bool
{
    if ($idAsociado <= 0) {
        return false;
    }
    if (!asociado_tiene_horarios_configurados($pdo, $idAsociado)) {
        return true;
    }

    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $fecha = $ahora instanceof DateTimeInterface
        ? DateTimeImmutable::createFromInterface($ahora)
        : new DateTimeImmutable('now', $tz);
    $dia = asociado_dia_semana_es($fecha);
    $horaActual = $fecha->format('H:i:s');

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM asociados_horarios
         WHERE id_asociado = ?
           AND estado = 'activo'
           AND dia_semana = ?
           AND hora_inicio <= ?
           AND hora_fin >= ?"
    );
    $stmt->execute([$idAsociado, $dia, $horaActual, $horaActual]);
    return (int) $stmt->fetchColumn() > 0;
}

function asociado_estado_logistico(PDO $pdo, int $idAsociado): ?string
{
    if ($idAsociado <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT estado_logistico FROM asociados
         WHERE id_asociado = ? AND estado = 'activo' LIMIT 1"
    );
    $stmt->execute([$idAsociado]);
    $val = $stmt->fetchColumn();
    return ($val !== false && $val !== null) ? (string) $val : null;
}

function asociado_motivo_solo_programado(PDO $pdo, int $idAsociado, ?DateTimeInterface $ahora = null): ?string
{
    if ($idAsociado <= 0) {
        return 'sin_asociado';
    }

    $estado = asociado_estado_logistico($pdo, $idAsociado);
    if ($estado === null) {
        return 'inactivo';
    }
    if ($estado === 'descanso') {
        return 'descanso';
    }
    if ($estado !== 'stand-by') {
        return 'offline';
    }
    if (!asociado_en_horario_activo($pdo, $idAsociado, $ahora)) {
        return 'fuera_horario';
    }
    return null;
}

function asociado_acepta_envio_inmediato(PDO $pdo, int $idAsociado, ?DateTimeInterface $ahora = null): bool
{
    return asociado_motivo_solo_programado($pdo, $idAsociado, $ahora) === null;
}

function asociado_descanso_tabla_existe(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'asociado_descansos'");
        $cache = (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function asociado_descanso_activo(PDO $pdo, int $idAsociado): ?array
{
    if ($idAsociado <= 0 || !asociado_descanso_tabla_existe($pdo)) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT id_descanso, fecha_inicio
         FROM asociado_descansos
         WHERE id_asociado = ? AND estado = 'activo'
         ORDER BY id_descanso DESC
         LIMIT 1"
    );
    $stmt->execute([$idAsociado]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array{total:int,finalizados:int,prom_minutos:float,total_minutos:int,hoy:int,activos:int}
 */
function asociado_descanso_stats(PDO $pdo, ?int $idAsociado = null): array
{
    $empty = [
        'total' => 0,
        'finalizados' => 0,
        'prom_minutos' => 0.0,
        'total_minutos' => 0,
        'hoy' => 0,
        'activos' => 0,
    ];
    if (!asociado_descanso_tabla_existe($pdo)) {
        return $empty;
    }

    $where = '';
    $params = [];
    if ($idAsociado !== null && $idAsociado > 0) {
        $where = ' WHERE id_asociado = ? ';
        $params[] = $idAsociado;
    }

    $sql = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'finalizado' THEN 1 ELSE 0 END) AS finalizados,
                AVG(CASE WHEN duracion_minutos IS NOT NULL THEN duracion_minutos END) AS prom_minutos,
                COALESCE(SUM(CASE WHEN duracion_minutos IS NOT NULL THEN duracion_minutos ELSE 0 END), 0) AS total_minutos,
                SUM(CASE WHEN DATE(fecha_inicio) = CURDATE() THEN 1 ELSE 0 END) AS hoy,
                SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) AS activos
            FROM asociado_descansos
            $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'total' => (int) ($row['total'] ?? 0),
        'finalizados' => (int) ($row['finalizados'] ?? 0),
        'prom_minutos' => round((float) ($row['prom_minutos'] ?? 0), 1),
        'total_minutos' => (int) ($row['total_minutos'] ?? 0),
        'hoy' => (int) ($row['hoy'] ?? 0),
        'activos' => (int) ($row['activos'] ?? 0),
    ];
}

function asociado_descanso_payload_control(PDO $pdo, int $idAsociado, string $rol): array
{
    $estado = asociado_estado_logistico($pdo, $idAsociado) ?? 'offline';
    $esAsociado = ($rol === 'asociado');

    return [
        'estado_logistico' => $estado,
        'puede_descansar' => $esAsociado && $estado === 'stand-by',
        'puede_standby' => $esAsociado && $estado === 'descanso',
    ];
}

function asociado_motivo_solo_programado_label(?string $motivo): string
{
    return match ($motivo) {
        'descanso' => 'en descanso',
        'offline' => 'no disponible',
        'fuera_horario' => 'fuera de horario',
        'inactivo' => 'inactivo',
        default => 'no disponible',
    };
}
