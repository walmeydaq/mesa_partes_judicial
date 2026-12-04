<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function db_idx_exists(PDO $pdo, string $table, string $indexName): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $indexName]);
    return (int) $st->fetchColumn() > 0;
}

function db_idx_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function db_idx_columns_exist(PDO $pdo, string $table, array $columns): bool
{
    foreach ($columns as $col) {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $st->execute([$table, $col]);
        if ((int) $st->fetchColumn() === 0) {
            return false;
        }
    }
    return true;
}

/** @var list<array{table:string,name:string,cols:list<string>}> */
$indexes = [
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_rubro', 'cols' => ['estado', 'id_rubro']],
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_distrito', 'cols' => ['estado', 'id_distrito']],
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_rec_visitas', 'cols' => ['estado', 'recomendado', 'visitas']],
    ['table' => 'guia_punto', 'name' => 'idx_guia_estado_orden', 'cols' => ['estado', 'orden', 'nombre']],
    ['table' => 'guia_punto', 'name' => 'idx_guia_estado_tipo', 'cols' => ['estado', 'tipo']],
    ['table' => 'directorio_rubro_grupo', 'name' => 'idx_grupo_portada', 'cols' => ['estado', 'mostrar_portada', 'orden']],
    ['table' => 'directorio_publicacion', 'name' => 'idx_pub_autor_punto', 'cols' => ['tipo_autor', 'id_punto', 'estado', 'fecha_publicacion']],
    ['table' => 'oferta_trabajo', 'name' => 'idx_ot_estado_registro', 'cols' => ['estado', 'fecha_registro']],
];

$added = [];
foreach ($indexes as $idx) {
    if (!db_idx_table_exists($pdo, $idx['table'])) {
        continue;
    }
    if (!db_idx_columns_exist($pdo, $idx['table'], $idx['cols'])) {
        continue;
    }
    if (db_idx_exists($pdo, $idx['table'], $idx['name'])) {
        continue;
    }
    $colList = implode('`, `', $idx['cols']);
    $sql = "ALTER TABLE `{$idx['table']}` ADD INDEX `{$idx['name']}` (`{$colList}`)";
    try {
        $pdo->exec($sql);
        $added[] = $idx['table'] . '.' . $idx['name'];
    } catch (Throwable $e) {
        error_log('apply_db_integridad_indices_portal ' . $idx['name'] . ': ' . $e->getMessage());
    }
}

echo json_encode([
    'ok' => true,
    'msg' => 'Índices portal aplicados',
    'added' => $added,
], JSON_UNESCAPED_UNICODE);
