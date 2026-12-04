<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function db_int_tipos_column_type(PDO $pdo, string $table, string $column): ?string
{
    $st = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    $type = $st->fetchColumn();
    return $type !== false ? strtolower((string) $type) : null;
}

function db_int_tipos_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

$changes = [];

if (db_int_tipos_table_exists($pdo, 'directorio_afiliado_catalogo_config')) {
    $type = db_int_tipos_column_type($pdo, 'directorio_afiliado_catalogo_config', 'id_afiliado');
    if ($type !== null && $type !== 'int(11)') {
        $maxId = (int) $pdo->query('SELECT COALESCE(MAX(id_afiliado), 0) FROM directorio_afiliado_catalogo_config')->fetchColumn();
        if ($maxId > 2147483647) {
            throw new RuntimeException('id_afiliado en catalogo_config excede INT(11)');
        }
        $pdo->exec(
            'ALTER TABLE `directorio_afiliado_catalogo_config`
             MODIFY COLUMN `id_afiliado` INT(11) NOT NULL'
        );
        $changes[] = 'directorio_afiliado_catalogo_config.id_afiliado -> INT(11)';
    }
}

if (db_int_tipos_table_exists($pdo, 'directorio_afiliado_catalogo_visita_historial')) {
    $type = db_int_tipos_column_type($pdo, 'directorio_afiliado_catalogo_visita_historial', 'id_afiliado');
    if ($type !== null && $type !== 'int(11)') {
        $pdo->exec(
            'ALTER TABLE `directorio_afiliado_catalogo_visita_historial`
             MODIFY COLUMN `id_afiliado` INT(11) NOT NULL'
        );
        $changes[] = 'directorio_afiliado_catalogo_visita_historial.id_afiliado -> INT(11)';
    }
}

foreach (
    [
        ['directorio_afiliados', 'visitas'],
        ['oferta_trabajo', 'visitas'],
        ['guia_punto', 'visitas'],
        ['evento_local', 'visitas'],
    ] as [$table, $column]
) {
    if (!db_int_tipos_table_exists($pdo, $table)) {
        continue;
    }
    $type = db_int_tipos_column_type($pdo, $table, $column);
    if ($type === null) {
        continue;
    }
    if ($type !== 'int(10) unsigned' && $type !== 'int(11) unsigned') {
        $pdo->exec(
            "ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` INT(10) UNSIGNED NOT NULL DEFAULT 0"
        );
        $changes[] = "{$table}.{$column} -> INT UNSIGNED";
    }
}

echo json_encode([
    'ok' => true,
    'msg' => 'Tipos portal alineados',
    'changes' => $changes,
], JSON_UNESCAPED_UNICODE);
