<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$st = $pdo->prepare('SELECT id_menu, icono FROM menus_cuenta WHERE slug = ? LIMIT 1');
$st->execute(['mi_panel']);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo "No existe menú mi_panel; nada que actualizar.\n";
    exit(0);
}

$idMenu = (int) $row['id_menu'];
$iconoActual = (string) ($row['icono'] ?? '');

if ($iconoActual === 'fa-border-all') {
    echo "Icono de mi_panel ya es fa-border-all (id_menu={$idMenu}).\n";
} else {
    $pdo->prepare('UPDATE menus_cuenta SET icono = ? WHERE id_menu = ?')
        ->execute(['fa-border-all', $idMenu]);
    echo "Icono de mi_panel actualizado: {$iconoActual} → fa-border-all (id_menu={$idMenu}).\n";
}

if (function_exists('cuenta_menus_invalidar_cache')) {
    cuenta_menus_invalidar_cache($pdo);
    echo "Caché de menús de cuenta invalidada.\n";
}
