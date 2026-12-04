<?php
declare(strict_types=1);

/**
 * Globos numéricos del menú lateral admin.
 * Extender: añadir entrada en admin_menu_badge_providers() (current_page => config).
 *
 * Variantes: danger (rojo), success (verde oscuro). Letras siempre blancas.
 */

/**
 * @return array<string, array{
 *   count: callable(PDO):int,
 *   variant?: string,
 *   title_one?: string,
 *   title_many?: string
 * }>
 */
function admin_menu_badge_providers(): array
{
    return [
        'comunidad' => [
            'variant' => 'danger',
            'title_one' => '1 pendiente en revisión',
            'title_many' => '%d pendientes en revisión',
            'count' => static function (PDO $pdo): int {
                return (int) $pdo->query(
                    "SELECT COUNT(*) FROM comunidad_pago WHERE pago_estado = 'en_revision'"
                )->fetchColumn();
            },
        ],
        'caja' => [
            'variant' => 'success',
            'title_one' => '1 caja aperturada',
            'title_many' => '%d cajas aperturadas',
            'count' => static function (PDO $pdo): int {
                return (int) $pdo->query(
                    "SELECT COUNT(*) FROM cajas WHERE estado = 'aperturado'"
                )->fetchColumn();
            },
        ],
        'cupones' => [
            'variant' => 'danger',
            'title_one' => '1 solicitud de cupón pendiente',
            'title_many' => '%d solicitudes de cupón pendientes',
            'count' => static function (PDO $pdo): int {
                return (int) $pdo->query(
                    "SELECT COUNT(*) FROM directorio_cupon_solicitud WHERE estado = 'pendiente'"
                )->fetchColumn();
            },
        ],
        'eventos_locales' => [
            'variant' => 'danger',
            'title_one' => '1 evento pendiente de publicar',
            'title_many' => '%d eventos pendientes de publicar',
            'count' => static function (PDO $pdo): int {
                return (int) $pdo->query(
                    "SELECT COUNT(*) FROM evento_local_solicitud WHERE estado = 'pendiente'"
                )->fetchColumn();
            },
        ],
        'marketplace' => [
            'variant' => 'danger',
            'title_one' => '1 anuncio nuevo por revisar',
            'title_many' => '%d anuncios nuevos por revisar',
            'count' => static function (PDO $pdo): int {
                if (function_exists('marketplace_count_nuevos_admin')) {
                    return marketplace_count_nuevos_admin($pdo);
                }
                return (int) $pdo->query(
                    'SELECT COUNT(*) FROM marketplace_producto WHERE visto_admin = 0'
                )->fetchColumn();
            },
        ],
    ];
}

/**
 * Colores por variante (fondo; texto siempre blanco).
 *
 * @return array{bg:string, class:string}
 */
function admin_menu_badge_variant_style(string $variant): array
{
    return match ($variant) {
        'success' => ['bg' => '#166534', 'class' => 'admin-menu-badge--success'],
        default => ['bg' => '#dc2626', 'class' => 'admin-menu-badge--danger'],
    };
}

/**
 * @return array<string, array{count:int, variant:string, title_one:string, title_many:string}>
 */
function admin_menu_badges_conteos(PDO $pdo): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $out = [];
    foreach (admin_menu_badge_providers() as $page => $cfg) {
        $page = (string) $page;
        $fn = $cfg['count'] ?? null;
        if ($page === '' || !is_callable($fn)) {
            continue;
        }
        try {
            $n = (int) $fn($pdo);
            if ($n > 0) {
                $out[$page] = [
                    'count' => $n,
                    'variant' => (string) ($cfg['variant'] ?? 'danger'),
                    'title_one' => (string) ($cfg['title_one'] ?? '1 pendiente'),
                    'title_many' => (string) ($cfg['title_many'] ?? '%d pendientes'),
                ];
            }
        } catch (Throwable $e) {
            error_log('admin_menu_badge[' . $page . ']: ' . $e->getMessage());
        }
    }

    $cache = $out;
    return $cache;
}

/**
 * @param array<string,mixed> $menu
 * @param array<string, array{count:int, variant:string, title_one:string, title_many:string}> $badges
 * @return array{count:int, variant:string, title_one:string, title_many:string}|null
 */
function admin_menu_badge_data_for_item(array $menu, array $badges): ?array
{
    if ($badges === []) {
        return null;
    }
    $page = (string) ($menu['current_page'] ?? '');
    if ($page !== '' && isset($badges[$page])) {
        return $badges[$page];
    }

    $url = str_replace('\\', '/', strtolower((string) ($menu['url'] ?? '')));
    $nombre = strtolower((string) ($menu['nombre'] ?? ''));
    foreach ($badges as $key => $data) {
        $k = strtolower((string) $key);
        if ($k === '' || (int) ($data['count'] ?? 0) <= 0) {
            continue;
        }
        if ($page === $k
            || str_contains($url, '/' . $k . '/')
            || str_contains($url, $k . '.php')
            || str_contains($url, '/' . $k)
            || $nombre === $k
        ) {
            return $data;
        }
    }
    return null;
}

/**
 * @param array{count:int, variant?:string, title_one?:string, title_many?:string} $data
 */
function admin_menu_badge_markup_from_data(array $data): string
{
    $n = (int) ($data['count'] ?? 0);
    if ($n <= 0) {
        return '';
    }
    $shown = $n > 99 ? '99+' : (string) $n;
    $titleOne = (string) ($data['title_one'] ?? '1 pendiente');
    $titleMany = (string) ($data['title_many'] ?? '%d pendientes');
    $title = $n === 1 ? $titleOne : sprintf($titleMany, $n);
    $variant = (string) ($data['variant'] ?? 'danger');
    $styleInfo = admin_menu_badge_variant_style($variant);
    $bg = $styleInfo['bg'];
    $cls = 'admin-menu-badge ' . $styleInfo['class'];

    $style = 'display:inline-flex;align-items:center;justify-content:center;'
        . 'min-width:1.25rem;height:1.25rem;padding:0 0.35rem;margin-left:auto;'
        . 'border-radius:999px;background:' . $bg . ';color:#fff !important;'
        . 'font-size:0.68rem;font-weight:700;line-height:1;flex-shrink:0;';

    return '<span class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" style="' . $style . '"'
        . ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"'
        . ' aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
        . htmlspecialchars($shown, ENT_QUOTES, 'UTF-8')
        . '</span>';
}

/**
 * @param array<string,mixed> $menu
 * @param array<string, array{count:int, variant:string, title_one:string, title_many:string}> $badges
 */
function admin_menu_badge_markup_for_item(array $menu, array $badges): string
{
    $data = admin_menu_badge_data_for_item($menu, $badges);
    return $data ? admin_menu_badge_markup_from_data($data) : '';
}

/**
 * Compatibilidad: badges planos current_page => int (se asume danger).
 *
 * @param array<string,int|array{count:int, variant?:string, title_one?:string, title_many?:string}> $badges
 */
function admin_menu_badge_markup(string $currentPage, array $badges): string
{
    $raw = $badges[$currentPage] ?? null;
    if ($raw === null) {
        return '';
    }
    if (is_array($raw)) {
        return admin_menu_badge_markup_from_data($raw);
    }
    return admin_menu_badge_markup_from_data([
        'count' => (int) $raw,
        'variant' => 'danger',
    ]);
}
