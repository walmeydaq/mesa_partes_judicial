<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

try {
    $st = $pdo->query("SHOW TABLES LIKE 'menus_cuenta'");
    if (!$st->fetchColumn()) {
        throw new RuntimeException('Tabla menus_cuenta no existe');
    }

    $existsOld = $pdo->query("SELECT id_menu FROM menus_cuenta WHERE slug = 'mi_catalogo' LIMIT 1")->fetchColumn();
    $existsNew = $pdo->query("SELECT id_menu FROM menus_cuenta WHERE slug = 'mis_catalogos' LIMIT 1")->fetchColumn();

    if ($existsOld && !$existsNew) {
        $sqlFile = __DIR__ . '/2026_07_12_mis_catalogos_slug.sql';
        if (!is_readable($sqlFile)) {
            throw new RuntimeException('No se encontró 2026_07_12_mis_catalogos_slug.sql');
        }
        $pdo->exec((string) file_get_contents($sqlFile));
    }

    cuenta_menus_invalidar_cache($pdo);

    echo json_encode([
        'ok' => true,
        'msg' => 'Slug mis_catalogos aplicado',
        'renombrado' => (bool) $existsOld,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
