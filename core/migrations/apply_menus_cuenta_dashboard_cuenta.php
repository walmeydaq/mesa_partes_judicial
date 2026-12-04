<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$stOld = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
$stOld->execute(['mi_cuenta']);
$idOld = (int) ($stOld->fetchColumn() ?: 0);

$stNew = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
$stNew->execute(['dashboard_cuenta']);
$idNew = (int) ($stNew->fetchColumn() ?: 0);

if ($idOld > 0 && $idNew === 0) {
    $pdo->prepare('UPDATE menus_cuenta SET slug = ? WHERE id_menu = ?')
        ->execute(['dashboard_cuenta', $idOld]);
    echo "Slug mi_cuenta renombrado a dashboard_cuenta (id_menu={$idOld}).\n";
} elseif ($idNew > 0) {
    echo "Slug dashboard_cuenta ya existe (id_menu={$idNew}).\n";
} else {
    $pdo->prepare(
        "INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
         VALUES ('dashboard_cuenta', 'Mi Cuenta', 'fa-user', 'principal', 1, 'activo', 1)"
    )->execute();
    $idNew = (int) $pdo->lastInsertId();
    foreach (['usuario', 'afiliado', 'admin', 'asociado', 'repartidor'] as $rol) {
        $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE activo = 1'
        )->execute([$idNew, $rol]);
    }
    echo "Menú dashboard_cuenta creado (id_menu={$idNew}).\n";
}

if (function_exists('cuenta_menus_invalidar_cache')) {
    cuenta_menus_invalidar_cache($pdo);
    echo "Caché de menús de cuenta invalidada.\n";
}
