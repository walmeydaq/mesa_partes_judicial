<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');

try {
    $st = $pdo->query("SHOW TABLES LIKE 'menus_cuenta'");
    if (!$st->fetchColumn()) {
        throw new RuntimeException('Tabla menus_cuenta no existe. Ejecute apply_menus_cuenta.php primero.');
    }

    cuenta_menus_reindex_orden($pdo);
    cuenta_menus_invalidar_cache($pdo);

    echo "OK: orden normalizado (activos 1..N, inactivos 0).\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
