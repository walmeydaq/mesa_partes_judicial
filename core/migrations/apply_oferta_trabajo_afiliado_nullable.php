<?php
declare(strict_types=1);
/**
 * oferta_trabajo.id_afiliado nullable: vacantes de miembros Comunidad sin negocio.
 */
$pdo = $pdo ?? null;
if (!$pdo instanceof PDO) {
    require_once dirname(__DIR__, 2) . '/core/config_load.php';
}

$col = $pdo->query(
    "SELECT IS_NULLABLE, COLUMN_TYPE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'oferta_trabajo'
       AND COLUMN_NAME = 'id_afiliado'
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

if (!$col) {
    echo "Columna id_afiliado no encontrada.\n";
    return;
}

if (strtoupper((string) ($col['IS_NULLABLE'] ?? '')) === 'YES') {
    echo "id_afiliado ya admite NULL.\n";
    return;
}

$pdo->exec('ALTER TABLE oferta_trabajo MODIFY id_afiliado INT NULL');
echo "OK: oferta_trabajo.id_afiliado ahora admite NULL.\n";
