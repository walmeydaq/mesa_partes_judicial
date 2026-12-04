<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$st = $pdo->prepare('SELECT id_menu, icono FROM menus_admin WHERE current_page = ? LIMIT 1');
$st->execute(['alertas_ciudadanas']);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo "No existe menú admin con current_page=alertas_ciudadanas; nada que actualizar.\n";
    exit(0);
}

$idMenu = (int) $row['id_menu'];
$iconoActual = (string) ($row['icono'] ?? '');
$iconoNuevo = 'fas fa-bell';

if ($iconoActual === $iconoNuevo) {
    echo "Icono de alertas_ciudadanas ya es {$iconoNuevo} (id_menu={$idMenu}).\n";
    exit(0);
}

$pdo->prepare('UPDATE menus_admin SET icono = ? WHERE id_menu = ?')
    ->execute([$iconoNuevo, $idMenu]);

echo "Icono de alertas_ciudadanas actualizado: {$iconoActual} → {$iconoNuevo} (id_menu={$idMenu}).\n";
