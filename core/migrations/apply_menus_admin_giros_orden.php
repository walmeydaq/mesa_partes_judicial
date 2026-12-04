<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require __DIR__ . '/../../admin/includes/menus_admin_helper.php';

try {
    if (!menus_admin_giros_tiene_orden($pdo)) {
        $sqlFile = __DIR__ . '/2026_06_30_menus_admin_giros_orden.sql';
        if (!is_file($sqlFile)) {
            throw new RuntimeException('No se encontró 2026_06_30_menus_admin_giros_orden.sql');
        }
        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL vacío');
        }
        $pdo->exec($sql);
    }

    $pdo->exec(
        'UPDATE menus_admin_giros mag
         INNER JOIN menus_admin m ON m.id_menu = mag.id_menu
         SET mag.orden = m.orden
         WHERE mag.orden = 0'
    );

    $n = menus_admin_reindex_orden_giro($pdo, 0, '');
    echo "OK: orden por giro aplicado. {$n} asignaciones reindexadas.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
