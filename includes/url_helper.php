<?php
declare(strict_types=1);

/**
 * Rutas públicas con slug (sin .php).
 * Clave: nombre del archivo PHP en raíz (sin extensión).
 */
function site_url_public_slug_map(): array
{
    return [
        'index' => '/',
        'eventos_locales' => '/eventos',
        'festividades' => '/festividades',
        'alertas_ciudadanas' => '/alertas_ciudadanas',
        'se_busca' => '/se-busca',
        'empleos' => '/empleos',
        'empleo' => '/empleo',
        'suscribe_afiliado' => '/afiliate',
        'clima_chincha' => '/clima-chincha-alta',
    ];
}

/** Admin: módulo => archivo principal si difiere del nombre del módulo. */
function site_url_admin_module_map(): array
{
    return [
        'productos_comentarios' => 'comentarios',
        'sesiones' => 'lista_sesiones',
    ];
}

function site_url_normalize_path(string $path): string
{
    $path = trim(str_replace('\\', '/', $path));
    if ($path === '') {
        return '';
    }
    if (preg_match('#^[a-zA-Z]:/#', $path)) {
        $path = preg_replace('#^.*?/htdocs/#i', '', $path);
    }
    if (preg_match('#(?:^|/)xampp/htdocs/#i', $path)) {
        $path = preg_replace('#.*(?:^|/)xampp/htdocs/#i', '', $path);
    }
    return ltrim($path, '/');
}

function site_url(string $path = '', array $query = []): string
{
    $path = trim($path);
    if ($path === '' || $path === '/') {
        $url = '/';
    } elseif (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        $url = $path;
    } else {
        $path = site_url_normalize_path($path);

        if (str_starts_with($path, 'admin/modules/') && preg_match('#^admin/modules/([a-z0-9_]+)/([a-z0-9_]+)\.php$#', $path, $m)) {
            $url = site_url_admin_module($m[1], $m[2]);
        } elseif (preg_match('#^modules/cuenta/cuenta\.php$#', $path) || preg_match('#^modules/cuenta/?$#', $path)) {
            $url = '/cuenta';
        } elseif (preg_match('#^modules/cuenta/([a-z0-9_]+)\.php$#', $path, $m)) {
            $url = $m[1] === 'cuenta' ? '/cuenta' : ('/cuenta/' . $m[1]);
        } elseif (preg_match('#^modules/afiliado/?$#', $path) || $path === 'modules/afiliado/afiliado.php') {
            $url = '/cuenta/mi_panel';
        } elseif (preg_match('#^([a-z0-9_/-]+)\.php$#i', $path, $m)) {
            $base = $m[1];
            $slugMap = site_url_public_slug_map();
            if (isset($slugMap[$base])) {
                $url = $slugMap[$base];
            } else {
                $url = '/' . $base;
            }
        } else {
            $slugMap = site_url_public_slug_map();
            if (isset($slugMap[$path])) {
                $url = $slugMap[$path];
            } else {
                $url = '/' . $path;
            }
        }
    }

    if ($query !== []) {
        $qs = http_build_query($query);
        if ($qs !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
        }
    }

    return $url;
}

function site_url_admin_module(string $module, ?string $file = null): string
{
    $module = preg_replace('/[^a-z0-9_]/', '', $module) ?? '';
    if ($module === '') {
        return '/admin';
    }

    $map = site_url_admin_module_map();
    $defaultFile = $map[$module] ?? $module;
    $file = $file !== null ? preg_replace('/[^a-z0-9_]/', '', $file) : $defaultFile;

    if ($file === '' || $file === $module || $file === $defaultFile) {
        return '/admin/' . $module;
    }

    return '/admin/' . $module . '/' . $file;
}

function site_url_admin_menu(string $url): string
{
    $url = trim(str_replace('\\', '/', $url));
    if ($url === '') {
        return '/admin';
    }
    if (preg_match('#^https?://#i', $url) || str_starts_with($url, '//')) {
        return $url;
    }
    if (str_starts_with($url, '/admin')) {
        return $url;
    }

    if (preg_match('#(?:\.\./)*modules/([a-z0-9_]+)/([a-z0-9_]+)\.php$#i', $url, $m)) {
        return site_url_admin_module($m[1], $m[2]);
    }
    if (preg_match('#(?:\.\./)+([a-z0-9_]+)/([a-z0-9_]+)\.php$#i', $url, $m)) {
        return site_url_admin_module($m[1], $m[2]);
    }
    if (preg_match('#^([a-z0-9_]+)/([a-z0-9_]+)\.php$#i', $url, $m)) {
        return site_url_admin_module($m[1], $m[2]);
    }
    if (preg_match('#(?:\.\./)*([a-z0-9_]+)\.php$#i', $url, $m)) {
        return site_url_admin_module($m[1]);
    }

    return '/admin';
}

function site_url_cuenta(string $page = ''): string
{
    $page = preg_replace('/[^a-z0-9_]/', '', $page) ?? '';
    if ($page === '' || $page === 'cuenta') {
        return '/cuenta';
    }
    return '/cuenta/' . $page;
}
