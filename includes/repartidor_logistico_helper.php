<?php
declare(strict_types=1);

function repartidor_dia_semana_es(DateTimeInterface $fecha): string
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

function repartidor_tiene_horarios_configurados(PDO $pdo, int $idRepartidor): bool
{
    if ($idRepartidor <= 0) {
        return false;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM repartidores_horarios
         WHERE id_repartidor = ? AND estado = 'activo'"
    );
    $stmt->execute([$idRepartidor]);
    return (int) $stmt->fetchColumn() > 0;
}

function repartidor_en_horario_activo(PDO $pdo, int $idRepartidor, ?DateTimeInterface $ahora = null): bool
{
    if ($idRepartidor <= 0) {
        return false;
    }
    if (!repartidor_tiene_horarios_configurados($pdo, $idRepartidor)) {
        return true;
    }

    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $fecha = $ahora instanceof DateTimeInterface
        ? DateTimeImmutable::createFromInterface($ahora)
        : new DateTimeImmutable('now', $tz);
    $dia = repartidor_dia_semana_es($fecha);
    $horaActual = $fecha->format('H:i:s');

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM repartidores_horarios
         WHERE id_repartidor = ?
           AND estado = 'activo'
           AND dia_semana = ?
           AND hora_inicio <= ?
           AND hora_fin >= ?"
    );
    $stmt->execute([$idRepartidor, $dia, $horaActual, $horaActual]);
    return (int) $stmt->fetchColumn() > 0;
}

function repartidor_estado_logistico(PDO $pdo, int $idRepartidor): ?string
{
    if ($idRepartidor <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT estado_logistico FROM repartidores
         WHERE id_repartidor = ? AND estado = 'activo' LIMIT 1"
    );
    $stmt->execute([$idRepartidor]);
    $val = $stmt->fetchColumn();
    return ($val !== false && $val !== null) ? (string) $val : null;
}

function repartidor_motivo_no_disponible(PDO $pdo, int $idRepartidor, ?DateTimeInterface $ahora = null): ?string
{
    if ($idRepartidor <= 0) {
        return 'sin_repartidor';
    }

    $estado = repartidor_estado_logistico($pdo, $idRepartidor);
    if ($estado === null) {
        return 'inactivo';
    }
    if ($estado === 'descanso') {
        return 'descanso';
    }
    if (!in_array($estado, ['stand-by', 'en-ruta'], true)) {
        return 'offline';
    }
    if (!repartidor_en_horario_activo($pdo, $idRepartidor, $ahora)) {
        return 'fuera_horario';
    }
    return null;
}

function repartidor_motivo_no_disponible_label(?string $motivo): string
{
    return match ($motivo) {
        'descanso' => 'en descanso',
        'offline' => 'no disponible',
        'fuera_horario' => 'fuera de horario',
        'inactivo' => 'inactivo',
        default => 'no disponible',
    };
}
