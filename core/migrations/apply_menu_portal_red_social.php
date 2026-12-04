<?php
declare(strict_types=1);

/**
 * Idempotente: inserta Red Social en menus_portal e invalida caché del menú.
 */
require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';

date_default_timezone_set('America/Lima');

header('Content-Type: application/json; charset=utf-8');

try {
    $stTable = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stTable->execute(['menus_portal']);
    if ((int) $stTable->fetchColumn() === 0) {
        throw new RuntimeException('No existe la tabla menus_portal');
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_portal WHERE seccion = ?');
    $st->execute(['red_social']);
    if ((int) $st->fetchColumn() === 0) {
        $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_portal')->fetchColumn();
        $pdo->prepare(
            "INSERT INTO menus_portal (nombre, seccion, url, orden, estado)
             VALUES ('Red Social', 'red_social', '/red_social', ?, 'activo')"
        )->execute([$orden]);
        $msg = 'Menú portal Red Social creado';
    } else {
        $pdo->prepare(
            "UPDATE menus_portal
             SET nombre = 'Red Social', url = '/red_social', estado = 'activo'
             WHERE seccion = 'red_social'"
        )->execute();
        $msg = 'Menú portal Red Social ya existía (actualizado)';
    }

    cache_delete('menus_portal_activos:v1');

    echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
