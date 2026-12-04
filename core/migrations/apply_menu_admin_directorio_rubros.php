<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");
date_default_timezone_set('America/Lima');

$sqlFile = __DIR__ . '/2026_06_20_menu_admin_directorio_rubros.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "No se encontró el archivo SQL.\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "El archivo SQL está vacío.\n");
    exit(1);
}

$pdo->exec($sql);

$menuId = (int) $pdo->query(
    "SELECT id_menu FROM menus_admin WHERE current_page = 'directorio_rubros' LIMIT 1"
)->fetchColumn();

if ($menuId > 0) {
    $admins = $pdo->query(
        "SELECT id_usuario FROM usuario WHERE rol = 'admin' AND estado = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    $stmtCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM usuario_menus_admin WHERE id_usuario = ? AND id_menu = ?'
    );
    $stmtInsert = $pdo->prepare(
        'INSERT INTO usuario_menus_admin (id_usuario, id_menu, puede_ver) VALUES (?, ?, 1)'
    );

    foreach ($admins as $adminId) {
        $adminId = (int) $adminId;
        if ($adminId <= 0) {
            continue;
        }
        $stmtCheck->execute([$adminId, $menuId]);
        if ((int) $stmtCheck->fetchColumn() === 0) {
            $stmtInsert->execute([$adminId, $menuId]);
        }
    }
}

echo "Migración menú Rubros Directorio aplicada correctamente.\n";
