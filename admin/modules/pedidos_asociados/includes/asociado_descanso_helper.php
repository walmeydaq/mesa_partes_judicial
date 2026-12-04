<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/asociado_logistico_helper.php';

function asoc_descanso_tabla_existe(PDO $pdo): bool
{
    return asociado_descanso_tabla_existe($pdo);
}

function asoc_del_usuario(PDO $pdo, int $idUsuario): ?int
{
    if ($idUsuario <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT id_asociado FROM asociados WHERE id_usuario = ? AND estado = 'activo' LIMIT 1"
    );
    $stmt->execute([$idUsuario]);
    $id = $stmt->fetchColumn();
    return ($id !== false && $id !== null) ? (int) $id : null;
}

function asoc_descanso_payload_control(PDO $pdo, int $idAsociado, string $rol): array
{
    return asociado_descanso_payload_control($pdo, $idAsociado, $rol);
}

function asoc_descanso_stats(PDO $pdo, ?int $idAsociado = null): array
{
    return asociado_descanso_stats($pdo, $idAsociado);
}
