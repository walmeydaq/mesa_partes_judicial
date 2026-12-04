<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function cup_uso_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
    );
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

function cup_uso_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    return (bool) $st->fetchColumn();
}

if (!cup_uso_table_exists($pdo, 'directorio_cupon')) {
    echo "No existe directorio_cupon\n";
    exit(1);
}

if (!cup_uso_table_exists($pdo, 'directorio_cupon_uso')) {
    $pdo->exec(
        "CREATE TABLE `directorio_cupon_uso` (
          `id_uso` INT(11) NOT NULL AUTO_INCREMENT,
          `id_cupon` INT(11) NOT NULL,
          `modulo` ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio',
          `id_usuario` INT(11) DEFAULT NULL,
          `ref_tipo` VARCHAR(40) DEFAULT NULL,
          `ref_id` INT(11) DEFAULT NULL,
          `detalle` VARCHAR(255) DEFAULT NULL,
          `precio_lista` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          `descuento` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          `importe_cobrar` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          `fecha_uso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_uso`),
          KEY `idx_cupon_uso_cupon` (`id_cupon`),
          KEY `idx_cupon_uso_fecha` (`fecha_uso`),
          KEY `idx_cupon_uso_usuario` (`id_usuario`),
          KEY `idx_cupon_uso_ref` (`ref_tipo`, `ref_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "OK: tabla directorio_cupon_uso\n";
} else {
    echo "SKIP: directorio_cupon_uso ya existe\n";
}

$ins = $pdo->prepare(
    'INSERT INTO directorio_cupon_uso
     (id_cupon, modulo, id_usuario, ref_tipo, ref_id, detalle, precio_lista, descuento, importe_cobrar, fecha_uso)
     SELECT ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
     FROM DUAL
     WHERE NOT EXISTS (
       SELECT 1 FROM directorio_cupon_uso u
       WHERE u.ref_tipo = ? AND u.ref_id = ?
     )'
);

$backDir = 0;
if (
    cup_uso_table_exists($pdo, 'directorio_suscripcion')
    && cup_uso_col_exists($pdo, 'directorio_suscripcion', 'id_cupon')
    && cup_uso_table_exists($pdo, 'directorio_afiliado')
) {
    $sql = 'SELECT s.id_suscripcion, s.id_cupon, s.precio_lista, s.descuento, s.importe_cobrar,
                   s.fecha_inicio, a.id_usuario, IFNULL(p.nombre, \'\') AS plan_nombre
            FROM directorio_suscripcion s
            INNER JOIN directorio_afiliado a ON a.id_afiliado = s.id_afiliado
            LEFT JOIN directorio_plan p ON p.id_plan = s.id_plan
            WHERE s.id_cupon IS NOT NULL AND s.id_cupon > 0';
    try {
        foreach ($pdo->query($sql) as $row) {
            $refId = (int) $row['id_suscripcion'];
            $detalle = 'Suscripción directorio'
                . ($row['plan_nombre'] !== '' ? (': ' . $row['plan_nombre']) : '');
            $fecha = !empty($row['fecha_inicio'])
                ? ((string) $row['fecha_inicio'] . ' 00:00:00')
                : date('Y-m-d H:i:s');
            $ins->execute([
                (int) $row['id_cupon'],
                'directorio',
                (int) ($row['id_usuario'] ?? 0) ?: null,
                'directorio_suscripcion',
                $refId,
                $detalle,
                (float) ($row['precio_lista'] ?? 0),
                (float) ($row['descuento'] ?? 0),
                (float) ($row['importe_cobrar'] ?? 0),
                $fecha,
                'directorio_suscripcion',
                $refId,
            ]);
            if ($ins->rowCount() > 0) {
                $backDir++;
            }
        }
    } catch (Throwable $e) {
        echo 'WARN backfill directorio: ' . $e->getMessage() . "\n";
    }
}
echo "Backfill directorio: {$backDir}\n";

$backCom = 0;
if (
    cup_uso_table_exists($pdo, 'comunidad_pago')
    && cup_uso_col_exists($pdo, 'comunidad_pago', 'id_cupon')
) {
    $sql = 'SELECT id_pago, id_cupon, id_usuario, precio_lista, descuento, monto, fecha_solicitud, periodo
            FROM comunidad_pago
            WHERE id_cupon IS NOT NULL AND id_cupon > 0';
    try {
        foreach ($pdo->query($sql) as $row) {
            $refId = (int) $row['id_pago'];
            $periodo = trim((string) ($row['periodo'] ?? ''));
            $detalle = 'Pago comunidad' . ($periodo !== '' ? (' (' . $periodo . ')') : '');
            $fecha = !empty($row['fecha_solicitud'])
                ? (string) $row['fecha_solicitud']
                : date('Y-m-d H:i:s');
            $ins->execute([
                (int) $row['id_cupon'],
                'comunidad',
                (int) ($row['id_usuario'] ?? 0) ?: null,
                'comunidad_pago',
                $refId,
                $detalle,
                (float) ($row['precio_lista'] ?? 0),
                (float) ($row['descuento'] ?? 0),
                (float) ($row['monto'] ?? 0),
                $fecha,
                'comunidad_pago',
                $refId,
            ]);
            if ($ins->rowCount() > 0) {
                $backCom++;
            }
        }
    } catch (Throwable $e) {
        echo 'WARN backfill comunidad: ' . $e->getMessage() . "\n";
    }
}
echo "Backfill comunidad: {$backCom}\n";
echo "Listo apply_cupon_historial_uso\n";
