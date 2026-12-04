<?php
declare(strict_types=1);

function producto_valoracion_usuario_id(): int
{
    if (session_status() === PHP_SESSION_NONE || !isset($_SESSION['usuario'])) {
        return 0;
    }
    return (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
}

function producto_valoracion_producto_publico(PDO $pdo, int $idProducto): bool
{
    if ($idProducto <= 0) {
        return false;
    }
    require_once __DIR__ . '/../models/producto_publico.php';
    return producto_publico_fila_por_id($pdo, $idProducto) !== null;
}

/**
 * @return array{promedio: float, total: int}
 */
function producto_valoracion_resumen(PDO $pdo, int $idProducto): array
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total, COALESCE(AVG(puntuacion), 0) AS promedio
         FROM producto_valoracion WHERE id_producto = ?'
    );
    $stmt->execute([$idProducto]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'promedio' => round((float) ($row['promedio'] ?? 0), 1),
        'total' => (int) ($row['total'] ?? 0),
    ];
}

function producto_valoracion_usuario(PDO $pdo, int $idUsuario, int $idProducto): ?int
{
    if ($idUsuario <= 0 || $idProducto <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT puntuacion FROM producto_valoracion
         WHERE id_usuario = ? AND id_producto = ? LIMIT 1'
    );
    $stmt->execute([$idUsuario, $idProducto]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (int) $val : null;
}

function producto_valoracion_guardar(PDO $pdo, int $idUsuario, int $idProducto, int $puntuacion): void
{
    if ($puntuacion < 1 || $puntuacion > 5) {
        throw new InvalidArgumentException('Puntuación inválida.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO producto_valoracion (id_producto, id_usuario, puntuacion)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE puntuacion = VALUES(puntuacion), fecha_actualizado = NOW()'
    );
    $stmt->execute([$idProducto, $idUsuario, $puntuacion]);
}
