<?php
declare(strict_types=1);

/**
 * Normaliza URL para preload (rutas internas o absolutas http(s)).
 */
function preload_normalize_href(string $url): string
{
    $url = trim(str_replace('\\', '/', $url));
    if ($url === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $url) === 1) {
        return $url;
    }
    if (preg_match('/^(javascript|data|vbscript):/i', $url) === 1) {
        return '';
    }

    return '/' . ltrim($url, '/');
}

function preload_fondo_public_url(array $webConfig): string
{
    $fondoRel = trim((string) ($webConfig['url_fondo_web'] ?? 'img/fondo/fondo.webp'));
    if ($fondoRel === '') {
        $fondoRel = 'img/fondo/fondo.webp';
    }
    $fondoPublic = preload_normalize_href($fondoRel);
    $fondoV = (int) ($webConfig['fondo_updated_at'] ?? 0);
    if ($fondoV > 0) {
        $fondoPublic .= (str_contains($fondoPublic, '?') ? '&' : '?') . 'v=' . $fondoV;
    }

    return $fondoPublic;
}

function preload_logo_public_url(array $webConfig): string
{
    return preload_normalize_href((string) ($webConfig['url_logo'] ?? 'img/logo.png'));
}

function preload_asset_ver(string $relativePath): string
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $root = dirname(__DIR__);
    $absolutePath = $root . '/' . $relativePath;
    if (is_file($absolutePath)) {
        return '/' . $relativePath . '?v=' . filemtime($absolutePath);
    }

    return '/' . $relativePath . '?v=' . time();
}

/**
 * @return list<array{href: string, as: string, fetchpriority?: string, crossorigin?: bool}>
 */
function portal_portada_preload_items(array $webConfig, array $bannersPortada = []): array
{
    $items = [];
    $seen = [];

    $push = static function (string $href, string $as, bool $highPriority = false) use (&$items, &$seen): void {
        if ($href === '' || isset($seen[$href])) {
            return;
        }
        $seen[$href] = true;
        $entry = ['href' => $href, 'as' => $as];
        if ($highPriority) {
            $entry['fetchpriority'] = 'high';
        }
        $items[] = $entry;
    };

    if ($bannersPortada !== []) {
        $first = $bannersPortada[0];
        $bannerImg = preload_normalize_href((string) ($first['url_imagen'] ?? ''));
        $push($bannerImg, 'image', true);
    }

    $push(preload_logo_public_url($webConfig), 'image', $bannersPortada === []);
    $push(preload_fondo_public_url($webConfig), 'image', false);

    $theme = defined('THEME_NAME') ? THEME_NAME : 'chincha';
    $heroCss = preload_asset_ver('themes/' . $theme . '/styles/directorio-home.css');
    $push($heroCss, 'style', false);

    return $items;
}

/**
 * Atributos HTML para un link rel=preload.
 *
 * @param array{href: string, as: string, fetchpriority?: string, crossorigin?: bool} $item
 */
function preload_link_attrs(array $item): string
{
    $attrs = [
        'rel="preload"',
        'href="' . htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') . '"',
        'as="' . htmlspecialchars((string) $item['as'], ENT_QUOTES, 'UTF-8') . '"',
    ];
    if (!empty($item['fetchpriority'])) {
        $attrs[] = 'fetchpriority="' . htmlspecialchars((string) $item['fetchpriority'], ENT_QUOTES, 'UTF-8') . '"';
    }
    if (!empty($item['crossorigin'])) {
        $attrs[] = 'crossorigin';
    }

    return implode(' ', $attrs);
}
