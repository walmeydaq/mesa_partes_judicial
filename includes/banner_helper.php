<?php
declare(strict_types=1);

function banner_normalize_asset_url(string $url): string
{
    $url = trim(str_replace('\\', '/', $url));
    if ($url === '') {
        return '';
    }
    if (strncmp($url, '#', 1) === 0) {
        return $url;
    }
    if (preg_match('/^(https?:)?\/\//i', $url) === 1) {
        return $url;
    }
    if (preg_match('/^(javascript|data|vbscript):/i', $url) === 1) {
        return '';
    }

    $url = preg_replace('#^(\./|\.\./)+#', '', $url) ?? $url;

    return '/' . ltrim($url, '/');
}

/**
 * @return list<string>
 */
function banner_ubicaciones_validas(): array
{
    return ['principal', 'ofertas', 'pie_pagina', 'cuenta_usuario', 'login', 'noticias_sidebar', 'perfil_afiliado'];
}

function banner_cache_key(string $ubicacion): string
{
    return 'banner_ubicacion:' . $ubicacion . ':v1';
}

function banner_invalidar_cache(?string $ubicacion = null): void
{
    require_once __DIR__ . '/cache_helper.php';

    if ($ubicacion !== null && $ubicacion !== '') {
        $ubicacion = trim($ubicacion);
        if (in_array($ubicacion, banner_ubicaciones_validas(), true)) {
            cache_delete(banner_cache_key($ubicacion));
        }

        return;
    }

    foreach (banner_ubicaciones_validas() as $u) {
        cache_delete(banner_cache_key($u));
    }
}

/**
 * @return list<array{id_banner:int,titulo:string,url_imagen:string,url_seccion:string,orden:int}>
 */
function banner_fetch_por_ubicacion(PDO $pdo, string $ubicacion): array
{
    try {
        $stmt = $pdo->prepare(
            "SELECT id_banner, titulo, url_imagen, url_seccion, orden
             FROM banner
             WHERE estado = 'activo' AND ubicacion = :u
             ORDER BY orden ASC, id_banner DESC"
        );
        $stmt->execute([':u' => $ubicacion]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $banners = [];

        foreach ($rows as $row) {
            $img = banner_normalize_asset_url((string) ($row['url_imagen'] ?? ''));
            if ($img === '') {
                continue;
            }
            $banners[] = [
                'id_banner' => (int) ($row['id_banner'] ?? 0),
                'titulo' => (string) ($row['titulo'] ?? ''),
                'url_imagen' => $img,
                'url_seccion' => banner_normalize_asset_url((string) ($row['url_seccion'] ?? '')),
                'orden' => (int) ($row['orden'] ?? 0),
            ];
        }

        return $banners;
    } catch (Throwable $e) {
        error_log('banner_fetch_por_ubicacion: ' . $e->getMessage());
        return [];
    }
}

function banner_get_portada_principal(PDO $pdo): array
{
    return banner_get_por_ubicacion($pdo, 'principal');
}

function banner_get_por_ubicacion(PDO $pdo, string $ubicacion): array
{
    $ubicacion = trim($ubicacion);
    if ($ubicacion === '' || !in_array($ubicacion, banner_ubicaciones_validas(), true)) {
        return [];
    }

    require_once __DIR__ . '/cache_helper.php';

    $cached = cache_remember(banner_cache_key($ubicacion), 300, static function () use ($pdo, $ubicacion): array {
        return banner_fetch_por_ubicacion($pdo, $ubicacion);
    });

    return is_array($cached) ? $cached : [];
}
