<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require __DIR__ . '/../../admin/includes/menus_admin_helper.php';

try {
    $sqlFile = __DIR__ . '/2026_06_30_quitar_directorio_solicitudes.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_06_30_quitar_directorio_solicitudes.sql');
    }
    $sql = file_get_contents($sqlFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('SQL vacío');
    }
    $pdo->exec($sql);

    if (menus_admin_giros_tiene_orden($pdo)) {
        menus_admin_reindex_orden_giro($pdo, 0, 'activo');
    }

    echo "OK: módulo directorio_solicitudes desactivado y afiliados pendientes activados.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
