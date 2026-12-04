<?php
declare(strict_types=1);

/**
 * Catálogo de assets del portal público.
 * Devuelve arrays para $pageScripts / $pageStyles; no renderiza en head.php.
 */

if (!function_exists('portal_asset_root')) {
    function portal_asset_root(): string
    {
        return dirname(__DIR__);
    }
}

if (!function_exists('portal_asset_ver')) {
    function portal_asset_ver(string $relativePath): string
    {
        if (preg_match('/^https?:\/\//i', $relativePath)) {
            return $relativePath;
        }

        $relativePath = ltrim($relativePath, '/');
        $absolutePath = portal_asset_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $publicUrl = '/' . $relativePath;

        if (is_file($absolutePath)) {
            return $publicUrl . '?v=' . filemtime($absolutePath);
        }

        return $publicUrl . '?v=' . time();
    }
}

if (!function_exists('portal_merge_scripts')) {
    /**
     * @param array<int, string> ...$lists
     * @return array<int, string>
     */
    function portal_merge_scripts(array ...$lists): array
    {
        $merged = [];
        foreach ($lists as $list) {
            foreach ($list as $url) {
                if ($url !== '' && !in_array($url, $merged, true)) {
                    $merged[] = $url;
                }
            }
        }

        return $merged;
    }
}

if (!function_exists('portal_merge_styles')) {
    /**
     * @param array<int, string> ...$lists
     * @return array<int, string>
     */
    function portal_merge_styles(array ...$lists): array
    {
        $merged = [];
        foreach ($lists as $list) {
            foreach ($list as $path) {
                if ($path !== '' && !in_array($path, $merged, true)) {
                    $merged[] = $path;
                }
            }
        }

        return $merged;
    }
}

if (!function_exists('portal_scripts_jquery_slick')) {
    /**
     * jQuery + Slick (directorio.js y carruseles).
     *
     * @return array<int, string>
     */
    function portal_scripts_jquery_slick(?string $themeName = null): array
    {
        $themeName = $themeName ?? (defined('THEME_NAME') ? THEME_NAME : 'chincha');
        $slickVendor = portal_asset_root() . '/themes/' . $themeName . '/assets/vendor/slick/slick.min.js';

        $scripts = [
            'https://code.jquery.com/jquery-3.6.0.min.js',
        ];

        if (is_file($slickVendor)) {
            $scripts[] = portal_asset_ver('themes/' . $themeName . '/assets/vendor/slick/slick.min.js');
        } else {
            $scripts[] = 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js';
        }

        return $scripts;
    }
}

if (!function_exists('portal_styles_slick')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_slick(?string $themeName = null): array
    {
        $themeName = $themeName ?? (defined('THEME_NAME') ? THEME_NAME : 'chincha');
        $localCss = portal_asset_root() . '/themes/' . $themeName . '/assets/vendor/slick/slick.min.css';

        if (is_file($localCss)) {
            return ['themes/' . $themeName . '/assets/vendor/slick/slick.min.css'];
        }

        return [
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css',
        ];
    }
}

if (!function_exists('portal_scripts_layout')) {
    /**
     * Scripts comunes del layout público (footer estándar).
     *
     * @return array<int, string>
     */
    function portal_scripts_layout(bool $loggedIn = false): array
    {
        global $webConfig;
        $theme = defined('THEME_NAME') ? THEME_NAME : (string) ($webConfig['theme'] ?? 'chincha');
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme) ?: 'chincha';

        $scripts = [
            portal_asset_ver('js/escape_html.js'),
            portal_asset_ver('js/toast.js'),
            portal_asset_ver('js/portal_dom.js'),
            portal_asset_ver('js/empty_state.js'),
            portal_asset_ver('js/auth.js'),
            portal_asset_ver('js/menu_lateral.js'),
            portal_asset_ver('js/pedido_seguimiento_header.js'),
            portal_asset_ver('js/newsletter_footer.js'),
            portal_asset_ver('themes/' . $theme . '/assets/vendor/qrcode/qrcode.min.js'),
            portal_asset_ver('js/afiliado_qr.js'),
            portal_asset_ver('js/site_qr.js'),
        ];

        if ($loggedIn) {
            $scripts[] = portal_asset_ver('js/credito_header.js');
            $scripts[] = portal_asset_ver('js/drawer_avatar.js');
        }

        return $scripts;
    }
}

if (!function_exists('portal_scripts_directorio')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_directorio(?string $themeName = null): array
    {
        return portal_merge_scripts(
            portal_scripts_jquery_slick($themeName),
            [portal_asset_ver('js/afiliado_sticky_offset.js')]
        );
    }
}

if (!function_exists('portal_styles_directorio')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_directorio(?string $themeName = null): array
    {
        return portal_styles_slick($themeName);
    }
}

if (!function_exists('portal_scripts_shop_base')) {
    /**
     * Carrito, favoritos en tarjetas y modal de características.
     *
     * @return array<int, string>
     */
    function portal_scripts_shop_base(): array
    {
        return [
            portal_asset_ver('js/caracteristicas_ui.js'),
            portal_asset_ver('js/favoritos_card.js'),
            portal_asset_ver('js/carrito.js'),
        ];
    }
}

if (!function_exists('portal_styles_shop_base')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_shop_base(): array
    {
        return ['styles/catalogo.css'];
    }
}

if (!function_exists('portal_scripts_catalogo')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_catalogo(): array
    {
        return portal_merge_scripts(
            portal_scripts_shop_base(),
            [portal_asset_ver('js/catalogo.js')]
        );
    }
}

if (!function_exists('portal_styles_catalogo')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_catalogo(): array
    {
        return portal_styles_shop_base();
    }
}

if (!function_exists('portal_scripts_producto')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_producto(): array
    {
        return portal_merge_scripts(
            portal_scripts_shop_base(),
            [
                portal_asset_ver('js/producto.js'),
                portal_asset_ver('js/similares.js'),
                portal_asset_ver('js/destacados_lateral.js'),
            ]
        );
    }
}

if (!function_exists('portal_styles_producto')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_producto(): array
    {
        return portal_styles_shop_base();
    }
}

if (!function_exists('portal_scripts_ofertas')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_ofertas(): array
    {
        return portal_merge_scripts(
            portal_scripts_shop_base(),
            [portal_asset_ver('js/ofertas.js')]
        );
    }
}

if (!function_exists('portal_styles_ofertas')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_ofertas(): array
    {
        return portal_styles_shop_base();
    }
}

if (!function_exists('portal_scripts_sorteos')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_sorteos(): array
    {
        return [
            portal_asset_ver('admin/includes/pagination_admin.js'),
            portal_asset_ver('js/sorteos.js'),
        ];
    }
}

if (!function_exists('portal_scripts_sorteo_detalle')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_sorteo_detalle(): array
    {
        return [portal_asset_ver('js/sorteo_participar.js')];
    }
}

if (!function_exists('portal_styles_sorteos')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_sorteos(): array
    {
        return ['styles/sorteos.css'];
    }
}

if (!function_exists('portal_styles_celebraciones')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_celebraciones(): array
    {
        return ['styles/eventos.css'];
    }
}

if (!function_exists('portal_scripts_carousel')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_carousel(): array
    {
        return [portal_asset_ver('js/carousel.js')];
    }
}

if (!function_exists('portal_styles_carousel')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_carousel(): array
    {
        return ['styles/carousel.css'];
    }
}

if (!function_exists('portal_scripts_pedido_seguimiento')) {
    /**
     * @return array<int, string>
     */
    function portal_scripts_pedido_seguimiento(): array
    {
        return [portal_asset_ver('js/pedido_seguimiento.js')];
    }
}

if (!function_exists('portal_styles_pedido_seguimiento')) {
    /**
     * @return array<int, string>
     */
    function portal_styles_pedido_seguimiento(): array
    {
        return ['styles/pedido_seguimiento.css'];
    }
}

if (!function_exists('portal_prepare_page_assets')) {
    /**
     * Fusiona layout + scripts de página y resuelve estilos con autoVer en head.
     *
     * @param array<int, string> $scripts
     * @param array<int, string> $styles Rutas relativas (sin autoVer)
     */
    function portal_prepare_page_assets(array $scripts = [], array $styles = [], ?bool $loggedIn = null): void
    {
        global $pageScripts, $pageStyles;

        if ($loggedIn === null) {
            $loggedIn = !empty($_SESSION['usuario']);
        }

        if (!isset($pageScripts) || !is_array($pageScripts)) {
            $pageScripts = [];
        }

        if (!isset($pageStyles) || !is_array($pageStyles)) {
            $pageStyles = [];
        }

        $pageScripts = portal_merge_scripts(
            portal_scripts_layout($loggedIn),
            $scripts,
            $pageScripts
        );

        $pageStyles = portal_merge_styles($styles, $pageStyles);
        $GLOBALS['portalAssetsPrepared'] = true;
    }
}
