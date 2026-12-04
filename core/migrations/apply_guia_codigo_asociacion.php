<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/guia_turistica_helper.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

$indexExists = static function (PDO $pdo, string $table, string $index): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $index]);
    return (int) $st->fetchColumn() > 0;
};

if (!$colExists($pdo, 'guia_punto', 'codigo_asociacion')) {
    $pdo->exec(
        'ALTER TABLE `guia_punto`
         ADD COLUMN `codigo_asociacion` VARCHAR(16) NULL DEFAULT NULL AFTER `id_usuario`'
    );
    echo "Columna guia_punto.codigo_asociacion agregada.\n";
} else {
    echo "Columna guia_punto.codigo_asociacion ya existe.\n";
}

if (!$indexExists($pdo, 'guia_punto', 'uk_guia_punto_codigo_asociacion')) {
    try {
        $pdo->exec(
            'ALTER TABLE `guia_punto`
             ADD UNIQUE KEY `uk_guia_punto_codigo_asociacion` (`codigo_asociacion`)'
        );
        echo "Índice uk_guia_punto_codigo_asociacion agregado.\n";
    } catch (Throwable $e) {
        echo "Índice codigo_asociacion (opcional): " . $e->getMessage() . "\n";
    }
}

if (!$colExists($pdo, 'configuracion', 'correo_admin_notificaciones')) {
    $pdo->exec(
        'ALTER TABLE `configuracion`
         ADD COLUMN `correo_admin_notificaciones` VARCHAR(255) NULL DEFAULT NULL AFTER `Whatsapp_Central`'
    );
    echo "Columna configuracion.correo_admin_notificaciones agregada.\n";
} else {
    echo "Columna configuracion.correo_admin_notificaciones ya existe.\n";
}

$stSinCodigo = $pdo->query(
    "SELECT id_punto FROM guia_punto
     WHERE codigo_asociacion IS NULL OR TRIM(codigo_asociacion) = ''"
);
$ids = $stSinCodigo ? ($stSinCodigo->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
$stUpd = $pdo->prepare('UPDATE guia_punto SET codigo_asociacion = ? WHERE id_punto = ?');
$backfill = 0;
foreach ($ids as $idPunto) {
    $codigo = guia_codigo_asociacion_generar($pdo);
    $stUpd->execute([$codigo, (int) $idPunto]);
    $backfill++;
}
echo "Backfill códigos guía: {$backfill} filas.\n";

$stMenu = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
$stMenu->execute(['mi_guia']);
$idMenuGuia = (int) $stMenu->fetchColumn();
if ($idMenuGuia > 0) {
    $stRol = $pdo->prepare(
        'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
         VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE activo = 1'
    );
    $stRol->execute([$idMenuGuia, 'usuario']);
    echo "Menú mi_guia activado para rol usuario.\n";
}

if (function_exists('cuenta_menus_invalidar_cache')) {
    require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
    cuenta_menus_invalidar_cache($pdo);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'msg' => 'Migración código asociación guía aplicada',
    'backfill' => $backfill,
], JSON_UNESCAPED_UNICODE);
