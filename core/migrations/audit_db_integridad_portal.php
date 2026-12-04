<?php
declare(strict_types=1);

/**
 * Auditoría de integridad BD — módulo portal (solo lectura).
 * Uso: php core/migrations/audit_db_integridad_portal.php [--pretty]
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$pretty = in_array('--pretty', $argv ?? [], true);

/** @var list<string> */
$portalTables = [
    'directorio_afiliados',
    'directorio_afiliado_horarios',
    'directorio_afiliado_galeria',
    'directorio_afiliado_valoracion',
    'directorio_afiliado_favorito',
    'directorio_afiliado_visita_historial',
    'directorio_afiliado_solicitud',
    'directorio_rubro',
    'directorio_rubro_grupo',
    'directorio_plan',
    'directorio_suscripcion',
    'directorio_afiliado_catalogo_config',
    'directorio_afiliado_catalogo_categoria',
    'directorio_afiliado_catalogo_item',
    'directorio_afiliado_catalogo_atributo',
    'directorio_afiliado_catalogo_imagen',
    'directorio_afiliado_catalogo_visita_historial',
    'directorio_busqueda_log',
    'directorio_publicacion',
    'directorio_publicacion_like',
    'directorio_publicacion_comentario',
    'directorio_publicacion_compartido',
    'directorio_publicacion_reporte',
    'guia_punto',
    'guia_punto_galeria',
    'guia_punto_visita_historial',
    'evento_local',
    'evento_local_categoria',
    'evento_local_solicitud',
    'evento_local_visita_historial',
    'oferta_trabajo',
    'oferta_trabajo_categoria',
    'oferta_trabajo_visita_historial',
    'contenido_pagina',
];

/** @var list<array{child:string,column:string,parent:string,parent_column?:string,where?:string}> */
$expectedRelations = [
    ['child' => 'directorio_afiliado_horarios', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_galeria', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_valoracion', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_favorito', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_visita_historial', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliados', 'column' => 'id_rubro', 'parent' => 'directorio_rubro'],
    ['child' => 'directorio_afiliados', 'column' => 'id_plan', 'parent' => 'directorio_plan'],
    ['child' => 'directorio_afiliados', 'column' => 'id_usuario', 'parent' => 'usuario'],
    ['child' => 'directorio_afiliados', 'column' => 'id_distrito', 'parent' => 'distritos'],
    ['child' => 'directorio_rubro', 'column' => 'id_grupo', 'parent' => 'directorio_rubro_grupo'],
    ['child' => 'directorio_publicacion', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados', 'where' => "p.tipo_autor = 'afiliado' AND p.id_afiliado IS NOT NULL"],
    ['child' => 'directorio_publicacion', 'column' => 'id_punto', 'parent' => 'guia_punto', 'where' => "p.tipo_autor = 'guia' AND p.id_punto IS NOT NULL"],
    ['child' => 'directorio_publicacion_like', 'column' => 'id_publicacion', 'parent' => 'directorio_publicacion'],
    ['child' => 'directorio_publicacion_comentario', 'column' => 'id_publicacion', 'parent' => 'directorio_publicacion'],
    ['child' => 'directorio_publicacion_compartido', 'column' => 'id_publicacion', 'parent' => 'directorio_publicacion'],
    ['child' => 'directorio_publicacion_reporte', 'column' => 'id_publicacion', 'parent' => 'directorio_publicacion'],
    ['child' => 'guia_punto_galeria', 'column' => 'id_punto', 'parent' => 'guia_punto'],
    ['child' => 'guia_punto_visita_historial', 'column' => 'id_punto', 'parent' => 'guia_punto'],
    ['child' => 'guia_punto', 'column' => 'id_usuario', 'parent' => 'usuario'],
    ['child' => 'evento_local_visita_historial', 'column' => 'id_evento', 'parent' => 'evento_local'],
    ['child' => 'evento_local', 'column' => 'id_categoria', 'parent' => 'evento_local_categoria'],
    ['child' => 'oferta_trabajo', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'oferta_trabajo', 'column' => 'id_categoria', 'parent' => 'oferta_trabajo_categoria'],
    ['child' => 'directorio_afiliado_catalogo_config', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_catalogo_categoria', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_catalogo_item', 'column' => 'id_afiliado', 'parent' => 'directorio_afiliados'],
    ['child' => 'directorio_afiliado_catalogo_item', 'column' => 'id_categoria', 'parent' => 'directorio_afiliado_catalogo_categoria'],
    ['child' => 'directorio_afiliado_catalogo_atributo', 'column' => 'id_item', 'parent' => 'directorio_afiliado_catalogo_item'],
    ['child' => 'directorio_afiliado_catalogo_imagen', 'column' => 'id_item', 'parent' => 'directorio_afiliado_catalogo_item'],
];

/** @var list<array{table:string,name:string,columns:list<string>}> */
$suggestedIndexes = [
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_rubro', 'columns' => ['estado', 'id_rubro']],
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_distrito', 'columns' => ['estado', 'id_distrito']],
    ['table' => 'directorio_afiliados', 'name' => 'idx_af_estado_rec_visitas', 'columns' => ['estado', 'recomendado', 'visitas']],
    ['table' => 'guia_punto', 'name' => 'idx_guia_estado_orden', 'columns' => ['estado', 'orden', 'nombre']],
    ['table' => 'guia_punto', 'name' => 'idx_guia_estado_tipo', 'columns' => ['estado', 'tipo']],
    ['table' => 'directorio_rubro_grupo', 'name' => 'idx_grupo_portada', 'columns' => ['estado', 'mostrar_portada', 'orden']],
    ['table' => 'directorio_publicacion', 'name' => 'idx_pub_autor_punto', 'columns' => ['tipo_autor', 'id_punto', 'estado', 'fecha_publicacion']],
    ['table' => 'oferta_trabajo', 'name' => 'idx_ot_estado_registro', 'columns' => ['estado', 'fecha_registro']],
];

/** @var list<array{child:string,parent:string,constraint:string}> */
$expectedFk = [
    ['child' => 'directorio_afiliado_horarios', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_dah_afiliado'],
    ['child' => 'directorio_afiliado_galeria', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_dag_afiliado'],
    ['child' => 'directorio_afiliado_valoracion', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_dav_afiliado'],
    ['child' => 'directorio_afiliado_favorito', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_daf_afiliado'],
    ['child' => 'directorio_afiliado_visita_historial', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_avh_afiliado'],
    ['child' => 'directorio_afiliado_catalogo_config', 'parent' => 'directorio_afiliados', 'constraint' => 'fk_catalogo_cfg_afiliado'],
    ['child' => 'guia_punto_galeria', 'parent' => 'guia_punto', 'constraint' => 'fk_guia_galeria_punto'],
    ['child' => 'guia_punto_visita_historial', 'parent' => 'guia_punto', 'constraint' => 'fk_gpv_punto'],
    ['child' => 'evento_local_visita_historial', 'parent' => 'evento_local', 'constraint' => 'fk_evh_evento'],
];

function audit_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function audit_column_type(PDO $pdo, string $table, string $column): ?string
{
    $st = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    $type = $st->fetchColumn();
    return $type !== false ? (string) $type : null;
}

function audit_index_exists(PDO $pdo, string $table, string $indexName): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $indexName]);
    return (int) $st->fetchColumn() > 0;
}

function audit_fk_list(PDO $pdo): array
{
    $st = $pdo->query(
        "SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND REFERENCED_TABLE_NAME IS NOT NULL
         ORDER BY TABLE_NAME, CONSTRAINT_NAME"
    );
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function audit_primary_keys(PDO $pdo, array $tables): array
{
    $issues = [];
    foreach ($tables as $table) {
        if (!audit_table_exists($pdo, $table)) {
            $issues[] = ['table' => $table, 'issue' => 'table_missing'];
            continue;
        }
        $st = $pdo->prepare(
            "SELECT COLUMN_NAME, COLUMN_KEY, EXTRA
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_KEY = 'PRI'"
        );
        $st->execute([$table]);
        $pkCols = $st->fetchAll(PDO::FETCH_ASSOC);
        if ($pkCols === []) {
            $issues[] = ['table' => $table, 'issue' => 'no_primary_key'];
        }
    }
    return $issues;
}

function audit_type_mismatches(PDO $pdo, array $relations): array
{
    $mismatches = [];
    foreach ($relations as $rel) {
        $child = $rel['child'];
        $parent = $rel['parent'];
        $col = $rel['column'];
        $parentCol = $rel['parent_column'] ?? $col;
        if (!audit_table_exists($pdo, $child) || !audit_table_exists($pdo, $parent)) {
            continue;
        }
        $childType = audit_column_type($pdo, $child, $col);
        $parentType = audit_column_type($pdo, $parent, $parentCol);
        if ($childType === null || $parentType === null) {
            continue;
        }
        if ($childType !== $parentType) {
            $mismatches[] = [
                'child_table' => $child,
                'child_column' => $col,
                'child_type' => $childType,
                'parent_table' => $parent,
                'parent_column' => $parentCol,
                'parent_type' => $parentType,
            ];
        }
    }
    return $mismatches;
}

function audit_resolve_parent_column(string $parent, string $childColumn): string
{
    return match ($parent) {
        'directorio_afiliados' => 'id_afiliado',
        'guia_punto' => 'id_punto',
        'directorio_publicacion' => 'id_publicacion',
        'directorio_afiliado_catalogo_categoria' => 'id_categoria',
        'directorio_afiliado_catalogo_item' => 'id_item',
        'evento_local' => 'id_evento',
        'evento_local_categoria' => 'id_categoria',
        'oferta_trabajo_categoria' => 'id_categoria',
        'directorio_rubro' => 'id_rubro',
        'directorio_plan' => 'id_plan',
        'directorio_rubro_grupo' => 'id_grupo',
        'usuario' => 'id_usuario',
        'distritos' => 'id_distrito',
        default => $childColumn,
    };
}

function audit_orphans(PDO $pdo, array $relations, int $sampleLimit = 20): array
{
    $results = [];
    foreach ($relations as $rel) {
        $child = $rel['child'];
        $parent = $rel['parent'];
        $col = $rel['column'];
        $parentCol = $rel['parent_column'] ?? audit_resolve_parent_column($parent, $col);
        if (!audit_table_exists($pdo, $child) || !audit_table_exists($pdo, $parent)) {
            continue;
        }
        if (audit_column_type($pdo, $child, $col) === null) {
            continue;
        }

        $childAlias = 'c';
        $parentAlias = 'p';
        $whereExtra = $rel['where'] ?? '';
        $nullCheck = " AND {$childAlias}.`{$col}` IS NOT NULL";
        if (str_contains($col, 'id_') && $col !== 'id_usuario') {
            $nullCheck .= " AND {$childAlias}.`{$col}` > 0";
        }
        $whereSql = $whereExtra !== '' ? " AND ({$whereExtra})" : '';

        $countSql = "SELECT COUNT(*) FROM `{$child}` {$childAlias}
            LEFT JOIN `{$parent}` {$parentAlias} ON {$parentAlias}.`{$parentCol}` = {$childAlias}.`{$col}`
            WHERE {$parentAlias}.`{$parentCol}` IS NULL{$nullCheck}{$whereSql}";
        try {
            $count = (int) $pdo->query($countSql)->fetchColumn();
        } catch (Throwable $e) {
            $results[] = [
                'child' => $child,
                'column' => $col,
                'parent' => $parent,
                'error' => $e->getMessage(),
            ];
            continue;
        }

        $sampleIds = [];
        if ($count > 0) {
            $pkGuess = match ($child) {
                'directorio_publicacion_like' => 'id_like',
                'directorio_publicacion_comentario' => 'id_comentario',
                'directorio_publicacion_compartido' => 'id_compartido',
                'directorio_publicacion_reporte' => 'id_reporte',
                default => null,
            };
            if ($pkGuess === null) {
                $stPk = $pdo->prepare(
                    "SELECT COLUMN_NAME FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_KEY = 'PRI' LIMIT 1"
                );
                $stPk->execute([$child]);
                $pkGuess = (string) ($stPk->fetchColumn() ?: $col);
            }
            $sampleSql = "SELECT {$childAlias}.`{$pkGuess}` AS orphan_id, {$childAlias}.`{$col}` AS ref_id
                FROM `{$child}` {$childAlias}
                LEFT JOIN `{$parent}` {$parentAlias} ON {$parentAlias}.`{$parentCol}` = {$childAlias}.`{$col}`
                WHERE {$parentAlias}.`{$parentCol}` IS NULL{$nullCheck}{$whereSql}
                LIMIT {$sampleLimit}";
            $sampleIds = $pdo->query($sampleSql)->fetchAll(PDO::FETCH_ASSOC);
        }

        $results[] = [
            'child' => $child,
            'column' => $col,
            'parent' => $parent,
            'orphan_count' => $count,
            'sample' => $sampleIds,
        ];
    }
    return $results;
}

function audit_missing_indexes(PDO $pdo, array $suggested): array
{
    $missing = [];
    foreach ($suggested as $idx) {
        if (!audit_table_exists($pdo, $idx['table'])) {
            continue;
        }
        foreach ($idx['columns'] as $col) {
            if (audit_column_type($pdo, $idx['table'], $col) === null) {
                continue 2;
            }
        }
        if (!audit_index_exists($pdo, $idx['table'], $idx['name'])) {
            $missing[] = $idx;
        }
    }
    return $missing;
}

function audit_explain_queries(PDO $pdo): array
{
    $queries = [
        'directorio_listado' => "SELECT a.id_afiliado FROM directorio_afiliados a
            WHERE a.estado = 'activo' ORDER BY a.recomendado DESC, a.visitas DESC LIMIT 12",
        'directorio_rubro' => "SELECT a.id_afiliado FROM directorio_afiliados a
            WHERE a.estado = 'activo' AND a.id_rubro = 1 LIMIT 12",
        'guia_listado' => "SELECT id_punto FROM guia_punto WHERE estado = 'activo' ORDER BY orden ASC, nombre ASC LIMIT 12",
        'guia_tipo' => "SELECT id_punto FROM guia_punto WHERE estado = 'activo' AND tipo = 'turismo' LIMIT 12",
        'publicacion_feed' => "SELECT id_publicacion FROM directorio_publicacion
            WHERE estado = 'activo' ORDER BY fecha_publicacion DESC LIMIT 20",
        'publicacion_guia' => "SELECT id_publicacion FROM directorio_publicacion
            WHERE tipo_autor = 'guia' AND id_punto = 1 AND estado = 'activo'
            ORDER BY fecha_publicacion DESC LIMIT 20",
        'rubro_grupo_portada' => "SELECT id_grupo FROM directorio_rubro_grupo
            WHERE estado = 'activo' AND mostrar_portada = 1 ORDER BY orden ASC",
        'oferta_listado' => "SELECT id_oferta FROM oferta_trabajo WHERE estado = 'publicado' ORDER BY fecha_registro DESC LIMIT 12",
    ];

    $explains = [];
    foreach ($queries as $name => $sql) {
        try {
            $rows = $pdo->query('EXPLAIN ' . $sql)->fetchAll(PDO::FETCH_ASSOC);
            $explains[$name] = $rows;
        } catch (Throwable $e) {
            $explains[$name] = ['error' => $e->getMessage()];
        }
    }
    return $explains;
}

function audit_row_counts(PDO $pdo, array $tables): array
{
    $counts = [];
    foreach ($tables as $table) {
        if (!audit_table_exists($pdo, $table)) {
            $counts[$table] = null;
            continue;
        }
        $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }
    return $counts;
}

$existingFk = audit_fk_list($pdo);
$fkPortal = array_values(array_filter(
    $existingFk,
    static fn(array $row): bool => in_array($row['TABLE_NAME'], $GLOBALS['portalTables'], true)
        || in_array($row['REFERENCED_TABLE_NAME'], $GLOBALS['portalTables'], true)
));

$missingExpectedFk = [];
foreach ($expectedFk as $exp) {
    if (!audit_table_exists($pdo, $exp['child'])) {
        continue;
    }
    $found = false;
    foreach ($existingFk as $fk) {
        if ($fk['TABLE_NAME'] === $exp['child']
            && $fk['REFERENCED_TABLE_NAME'] === $exp['parent']
            && ($fk['CONSTRAINT_NAME'] === $exp['constraint'] || true)) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $missingExpectedFk[] = $exp;
    }
}

$report = [
    'generated_at' => date('Y-m-d H:i:s'),
    'database' => $pdo->query('SELECT DATABASE()')->fetchColumn(),
    'row_counts' => audit_row_counts($pdo, $portalTables),
    'primary_key_issues' => audit_primary_keys($pdo, $portalTables),
    'type_mismatches' => audit_type_mismatches($pdo, $expectedRelations),
    'orphans' => ($orphans = audit_orphans($pdo, $expectedRelations)),
    'orphan_total' => array_sum(array_map(
        static fn(array $o): int => (int) ($o['orphan_count'] ?? 0),
        $orphans
    )),
    'missing_suggested_indexes' => audit_missing_indexes($pdo, $suggestedIndexes),
    'foreign_keys_portal' => $fkPortal,
    'missing_expected_foreign_keys' => $missingExpectedFk,
    'explain' => audit_explain_queries($pdo),
    'afiliados_activos' => audit_table_exists($pdo, 'directorio_afiliados')
        ? (int) $pdo->query("SELECT COUNT(*) FROM directorio_afiliados WHERE estado = 'activo'")->fetchColumn()
        : null,
];

$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
echo json_encode($report, $pretty ? ($flags | JSON_PRETTY_PRINT) : $flags) . "\n";
