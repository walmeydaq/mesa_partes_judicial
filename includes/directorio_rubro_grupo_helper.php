<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';

/**
 * Grupos de rubros del directorio.
 */

function directorio_grupo_rubro_por_slug(PDO $pdo, string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }
    $st = $pdo->prepare(
        "SELECT id_grupo, nombre, slug, icono, orden, estado, mostrar_portada
         FROM directorio_rubro_grupo
         WHERE slug = ? AND estado = 'activo'
         LIMIT 1"
    );
    $st->execute([$slug]);

    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function directorio_grupo_rubro_ids_activos(PDO $pdo, int $idGrupo): array
{
    if ($idGrupo <= 0) {
        return [];
    }
    $st = $pdo->prepare(
        "SELECT id_rubro FROM directorio_rubro
         WHERE id_grupo = ? AND estado = 'activo'
         ORDER BY orden ASC, nombre ASC"
    );
    $st->execute([$idGrupo]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Resuelve rubro_slug de URL: primero grupo, luego rubro individual.
 *
 * @return array{
 *   tipo: 'ninguno'|'grupo'|'rubro',
 *   grupo: ?array,
 *   rubro_id: int,
 *   rubro_nombre: string,
 *   grupo_slug: string,
 *   grupo_nombre: string
 * }
 */
function directorio_resolver_filtro_rubro_slug(PDO $pdo, string $slug): array
{
    $base = [
        'tipo' => 'ninguno',
        'grupo' => null,
        'rubro_id' => 0,
        'rubro_nombre' => '',
        'grupo_slug' => '',
        'grupo_nombre' => '',
    ];

    $slug = trim($slug);
    if ($slug === '') {
        return $base;
    }

    $grupo = directorio_grupo_rubro_por_slug($pdo, $slug);
    if ($grupo !== null) {
        return [
            'tipo' => 'grupo',
            'grupo' => $grupo,
            'rubro_id' => 0,
            'rubro_nombre' => '',
            'grupo_slug' => (string) ($grupo['slug'] ?? ''),
            'grupo_nombre' => (string) ($grupo['nombre'] ?? ''),
        ];
    }

    $st = $pdo->prepare("SELECT id_rubro, nombre FROM directorio_rubro WHERE slug = ? AND estado = 'activo' LIMIT 1");
    $st->execute([$slug]);
    $rubro = $st->fetch(PDO::FETCH_ASSOC);
    if ($rubro) {
        return [
            'tipo' => 'rubro',
            'grupo' => null,
            'rubro_id' => (int) ($rubro['id_rubro'] ?? 0),
            'rubro_nombre' => (string) ($rubro['nombre'] ?? ''),
            'grupo_slug' => '',
            'grupo_nombre' => '',
        ];
    }

    return $base;
}

function directorio_grupos_rubros_listar_activos(PDO $pdo, bool $soloPortada = false): array
{
    $sql = "SELECT id_grupo, nombre, slug, icono, orden, mostrar_portada
            FROM directorio_rubro_grupo
            WHERE estado = 'activo'";
    if ($soloPortada) {
        $sql .= ' AND mostrar_portada = 1';
    }
    $sql .= ' ORDER BY orden ASC, nombre ASC';

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function directorio_grupos_rubros_invalidar_cache(): void
{
    if (function_exists('cache_invalidate_rubros')) {
        cache_invalidate_rubros();
    }
    if (function_exists('cache_delete')) {
        cache_delete('directorio_grupos_rubros:v1');
        cache_delete('directorio_grupos_rubros:v2');
        cache_delete('directorio_grupos_rubros:portada:v1');
    }
    if (function_exists('cache_invalidate_directorio_listar')) {
        cache_invalidate_directorio_listar();
    }
}

function directorio_grupo_slug_unico(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = directorio_slugify($base);
    if ($slug === '') {
        $slug = 'grupo';
    }
    $candidate = $slug;
    $n = 1;
    while (true) {
        $sql = 'SELECT id_grupo FROM directorio_rubro_grupo WHERE slug = ?';
        $params = [$candidate];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id_grupo != ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetchColumn()) {
            return $candidate;
        }
        $candidate = $slug . '-' . $n;
        $n++;
    }
}

function directorio_grupo_rubro_id_otros(PDO $pdo): int
{
    $st = $pdo->prepare("SELECT id_grupo FROM directorio_rubro_grupo WHERE slug = 'otros' AND estado = 'activo' LIMIT 1");
    $st->execute();

    return (int) ($st->fetchColumn() ?: 0);
}
