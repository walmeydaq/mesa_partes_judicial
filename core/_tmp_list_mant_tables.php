<?php
require dirname(__DIR__) . '/db.php';
$patterns = ['pedido%', 'producto%', 'tarif%', 'pwa%', '%estadist%', '%visita_historial%', 'carrito%'];
$seen = [];
foreach ($patterns as $like) {
    $st = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($like));
    while ($name = $st->fetchColumn()) {
        $seen[$name] = true;
    }
}
ksort($seen);
echo implode(PHP_EOL, array_keys($seen)) . PHP_EOL;
