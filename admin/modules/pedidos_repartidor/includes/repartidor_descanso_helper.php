<?php
declare(strict_types=1);

function rep_descanso_tabla_existe(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'repartidor_descansos'");
        $cache = (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function rep_descanso_estado_repartidor(PDO $pdo, int $idRepartidor): ?string
{
    if ($idRepartidor <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT estado_logistico FROM repartidores WHERE id_repartidor = ? AND estado = \'activo\' LIMIT 1');
    $stmt->execute([$idRepartidor]);
    $val = $stmt->fetchColumn();
    return ($val !== false && $val !== null) ? (string) $val : null;
}

function rep_descanso_activo(PDO $pdo, int $idRepartidor): ?array
{
    if ($idRepartidor <= 0 || !rep_descanso_tabla_existe($pdo)) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT id_descanso, fecha_inicio
         FROM repartidor_descansos
         WHERE id_repartidor = ? AND estado = 'activo'
         ORDER BY id_descanso DESC
         LIMIT 1"
    );
    $stmt->execute([$idRepartidor]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array{total:int,finalizados:int,prom_minutos:float,total_minutos:int,hoy:int,activos:int}
 */
function rep_descanso_stats(PDO $pdo, ?int $idRepartidor = null): array
{
    $empty = [
        'total' => 0,
        'finalizados' => 0,
        'prom_minutos' => 0.0,
        'total_minutos' => 0,
        'hoy' => 0,
        'activos' => 0,
    ];
    if (!rep_descanso_tabla_existe($pdo)) {
        return $empty;
    }

    $where = '';
    $params = [];
    if ($idRepartidor !== null && $idRepartidor > 0) {
        $where = ' WHERE id_repartidor = ? ';
        $params[] = $idRepartidor;
    }

    $sql = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'finalizado' THEN 1 ELSE 0 END) AS finalizados,
                AVG(CASE WHEN duracion_minutos IS NOT NULL THEN duracion_minutos END) AS prom_minutos,
                COALESCE(SUM(CASE WHEN duracion_minutos IS NOT NULL THEN duracion_minutos ELSE 0 END), 0) AS total_minutos,
                SUM(CASE WHEN DATE(fecha_inicio) = CURDATE() THEN 1 ELSE 0 END) AS hoy,
                SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) AS activos
            FROM repartidor_descansos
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

function rep_descanso_payload_control(PDO $pdo, int $idRepartidor, string $rol): array
{
    $estado = rep_descanso_estado_repartidor($pdo, $idRepartidor) ?? 'offline';
    $esRepartidor = ($rol === 'repartidor');

    return [
        'estado_logistico' => $estado,
        'puede_descansar' => $esRepartidor && $estado === 'stand-by',
        'puede_standby' => $esRepartidor && $estado === 'descanso',
    ];
}
