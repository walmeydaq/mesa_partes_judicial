<?php
declare(strict_types=1);

/**
 * Limpieza de huérfanos — módulo portal.
 * Uso:
 *   php core/migrations/apply_db_integridad_cleanup_portal.php           # dry-run (default)
 *   php core/migrations/apply_db_integridad_cleanup_portal.php --apply  # ejecutar
 *   php core/migrations/apply_db_integridad_cleanup_portal.php --apply --backup
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$argv = $argv ?? [];
$apply = in_array('--apply', $argv, true);
$backup = in_array('--backup', $argv, true);

function cleanup_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function cleanup_count_orphans(PDO $pdo, string $sql): int
{
    return (int) $pdo->query($sql)->fetchColumn();
}

function cleanup_backup_table(PDO $pdo, string $table): void
{
    $backupName = '_backup_' . $table . '_' . date('Ymd_His');
    $pdo->exec("CREATE TABLE `{$backupName}` AS SELECT * FROM `{$table}`");
    echo "Backup: {$backupName}\n";
}

/** @var list<array{label:string,count_sql:string,delete_sql?:string,fix_sql?:string}> */
$operations = [
    [
        'label' => 'horarios sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_horarios h
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = h.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE h FROM directorio_afiliado_horarios h
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = h.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'galería sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_galeria g
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = g.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE g FROM directorio_afiliado_galeria g
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = g.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'valoraciones sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_valoracion v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE v FROM directorio_afiliado_valoracion v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'favoritos sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_favorito f
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = f.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE f FROM directorio_afiliado_favorito f
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = f.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'visitas afiliado sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_visita_historial v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE v FROM directorio_afiliado_visita_historial v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'publicaciones afiliado sin afiliado',
        'count_sql' => "SELECT COUNT(*) FROM directorio_publicacion p
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
            WHERE p.tipo_autor = 'afiliado' AND p.id_afiliado IS NOT NULL AND a.id_afiliado IS NULL",
        'delete_sql' => "DELETE p FROM directorio_publicacion p
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
            WHERE p.tipo_autor = 'afiliado' AND p.id_afiliado IS NOT NULL AND a.id_afiliado IS NULL",
    ],
    [
        'label' => 'publicaciones guía sin punto',
        'count_sql' => "SELECT COUNT(*) FROM directorio_publicacion p
            LEFT JOIN guia_punto g ON g.id_punto = p.id_punto
            WHERE p.tipo_autor = 'guia' AND p.id_punto IS NOT NULL AND g.id_punto IS NULL",
        'delete_sql' => "DELETE p FROM directorio_publicacion p
            LEFT JOIN guia_punto g ON g.id_punto = p.id_punto
            WHERE p.tipo_autor = 'guia' AND p.id_punto IS NOT NULL AND g.id_punto IS NULL",
    ],
    [
        'label' => 'likes sin publicación',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_publicacion_like l
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = l.id_publicacion
            WHERE p.id_publicacion IS NULL',
        'delete_sql' => 'DELETE l FROM directorio_publicacion_like l
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = l.id_publicacion
            WHERE p.id_publicacion IS NULL',
    ],
    [
        'label' => 'comentarios sin publicación',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_publicacion_comentario c
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = c.id_publicacion
            WHERE p.id_publicacion IS NULL',
        'delete_sql' => 'DELETE c FROM directorio_publicacion_comentario c
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = c.id_publicacion
            WHERE p.id_publicacion IS NULL',
    ],
    [
        'label' => 'compartidos sin publicación',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_publicacion_compartido c
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = c.id_publicacion
            WHERE p.id_publicacion IS NULL',
        'delete_sql' => 'DELETE c FROM directorio_publicacion_compartido c
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = c.id_publicacion
            WHERE p.id_publicacion IS NULL',
    ],
    [
        'label' => 'reportes sin publicación',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_publicacion_reporte r
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = r.id_publicacion
            WHERE p.id_publicacion IS NULL',
        'delete_sql' => 'DELETE r FROM directorio_publicacion_reporte r
            LEFT JOIN directorio_publicacion p ON p.id_publicacion = r.id_publicacion
            WHERE p.id_publicacion IS NULL',
    ],
    [
        'label' => 'galería guía sin punto',
        'count_sql' => 'SELECT COUNT(*) FROM guia_punto_galeria g
            LEFT JOIN guia_punto p ON p.id_punto = g.id_punto
            WHERE p.id_punto IS NULL',
        'delete_sql' => 'DELETE g FROM guia_punto_galeria g
            LEFT JOIN guia_punto p ON p.id_punto = g.id_punto
            WHERE p.id_punto IS NULL',
    ],
    [
        'label' => 'ofertas sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM oferta_trabajo o
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = o.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE o FROM oferta_trabajo o
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = o.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'config catálogo sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_catalogo_config c
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = c.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE c FROM directorio_afiliado_catalogo_config c
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = c.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
    [
        'label' => 'visitas catálogo sin afiliado',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_afiliado_catalogo_visita_historial v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
        'delete_sql' => 'DELETE v FROM directorio_afiliado_catalogo_visita_historial v
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
            WHERE a.id_afiliado IS NULL',
    ],
];

if (cleanup_table_exists($pdo, 'directorio_rubro') && cleanup_table_exists($pdo, 'directorio_rubro_grupo')) {
    $operations[] = [
        'label' => 'rubros con id_grupo inválido (asignar Otros)',
        'count_sql' => 'SELECT COUNT(*) FROM directorio_rubro r
            LEFT JOIN directorio_rubro_grupo g ON g.id_grupo = r.id_grupo
            WHERE r.id_grupo IS NOT NULL AND g.id_grupo IS NULL',
        'fix_sql' => "UPDATE directorio_rubro r
            LEFT JOIN directorio_rubro_grupo g ON g.id_grupo = r.id_grupo
            INNER JOIN directorio_rubro_grupo otros ON otros.slug = 'otros'
            SET r.id_grupo = otros.id_grupo
            WHERE r.id_grupo IS NOT NULL AND g.id_grupo IS NULL",
    ];
}

$report = ['mode' => $apply ? 'apply' : 'dry-run', 'operations' => []];
$totalAffected = 0;

foreach ($operations as $op) {
    try {
        $count = cleanup_count_orphans($pdo, $op['count_sql']);
    } catch (Throwable $e) {
        $report['operations'][] = ['label' => $op['label'], 'error' => $e->getMessage()];
        continue;
    }

    $entry = ['label' => $op['label'], 'count' => $count, 'applied' => false];
    if ($apply && $count > 0) {
        if ($backup) {
            if (!empty($op['delete_sql'])) {
                preg_match('/FROM\s+`?(\w+)`?/i', $op['delete_sql'], $m);
                if (!empty($m[1]) && cleanup_table_exists($pdo, $m[1])) {
                    cleanup_backup_table($pdo, $m[1]);
                }
            }
        }
        if (!empty($op['fix_sql'])) {
            $pdo->exec($op['fix_sql']);
            $entry['applied'] = true;
            $entry['action'] = 'fix';
        } elseif (!empty($op['delete_sql'])) {
            $deleted = $pdo->exec($op['delete_sql']);
            $entry['applied'] = true;
            $entry['action'] = 'delete';
            $entry['deleted_rows'] = $deleted;
        }
        $totalAffected += $count;
    }
    $report['operations'][] = $entry;
}

$report['total_affected'] = $totalAffected;
echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
