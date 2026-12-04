<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/url_helper.php';

$pdo->exec("SET NAMES utf8mb4");

$rows = $pdo->query('SELECT id_menu, url FROM menus_admin')->fetchAll(PDO::FETCH_ASSOC);
$updated = 0;
$changes = [];

$stmt = $pdo->prepare('UPDATE menus_admin SET url = ? WHERE id_menu = ?');

foreach ($rows as $row) {
    $id = (int) ($row['id_menu'] ?? 0);
    $old = trim((string) ($row['url'] ?? ''));
    if ($id <= 0 || $old === '') {
        continue;
    }
    $new = site_url_admin_menu($old);
    if ($new === $old || $new === '/admin') {
        continue;
    }
    $stmt->execute([$new, $id]);
    $updated++;
    $changes[] = ['id_menu' => $id, 'from' => $old, 'to' => $new];
}

echo json_encode([
    'ok' => true,
    'updated' => $updated,
    'changes' => $changes,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
