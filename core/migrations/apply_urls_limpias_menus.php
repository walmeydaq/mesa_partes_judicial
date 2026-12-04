<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/url_helper.php';

$pdo->exec("SET NAMES utf8mb4");

$sqlFile = __DIR__ . '/2026_06_21_urls_limpias_menus.sql';
$raw = file_get_contents($sqlFile);
if ($raw === false) {
    echo json_encode(['ok' => false, 'error' => 'No se encontró migración SQL']);
    exit(1);
}

$statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $raw)));
$applied = 0;
foreach ($statements as $stmt) {
    if ($stmt === '' || str_starts_with($stmt, '--')) {
        continue;
    }
    if (stripos($stmt, 'START TRANSACTION') !== false || stripos($stmt, 'COMMIT') !== false) {
        continue;
    }
    $pdo->exec($stmt);
    $applied++;
}

$menus = $pdo->query('SELECT id_menu, nombre, url FROM menus_portal ORDER BY orden ASC')->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'ok' => true,
    'statements' => $applied,
    'menus_portal' => $menus,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
