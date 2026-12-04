<?php
declare(strict_types=1);

/**
 * @return array<string, array{icon:string, label:string, brand:bool, host?:string}>
 */
function directorio_redes_catalogo(): array
{
    return [
        'facebook' => [
            'icon' => 'fa-facebook-f',
            'label' => 'Facebook',
            'brand' => true,
            'host' => 'facebook.com',
        ],
        'instagram' => [
            'icon' => 'fa-instagram',
            'label' => 'Instagram',
            'brand' => true,
            'host' => 'instagram.com',
        ],
        'tiktok' => [
            'icon' => 'fa-tiktok',
            'label' => 'TikTok',
            'brand' => true,
            'host' => 'tiktok.com',
        ],
        'youtube' => [
            'icon' => 'fa-youtube',
            'label' => 'YouTube',
            'brand' => true,
            'host' => 'youtube.com',
        ],
        'x' => [
            'icon' => 'fa-x-twitter',
            'label' => 'X',
            'brand' => true,
            'host' => 'x.com',
        ],
        'linkedin' => [
            'icon' => 'fa-linkedin-in',
            'label' => 'LinkedIn',
            'brand' => true,
            'host' => 'linkedin.com',
        ],
        'enlace_externo' => [
            'icon' => 'fa-globe',
            'label' => 'Sitio web',
            'brand' => false,
        ],
    ];
}

function directorio_sanitizar_red_social(?string $value): ?string
{
    if ($value === null) {
        return null;
    }
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? '';

    return mb_substr($value, 0, 255);
}

function directorio_normalizar_url_social(string $key, string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }

    $catalogo = directorio_redes_catalogo();
    $meta = $catalogo[$key] ?? null;
    if ($meta === null) {
        return '';
    }

    if (!preg_match('#^https?://#i', $raw)) {
        if ($key === 'enlace_externo') {
            $raw = 'https://' . ltrim($raw, '/');
        } elseif (!empty($meta['host'])) {
            $raw = 'https://' . ltrim($meta['host'], '/') . '/' . ltrim($raw, '/');
        } else {
            $raw = 'https://' . ltrim($raw, '/');
        }
    }

    $validated = filter_var($raw, FILTER_VALIDATE_URL);
    if (!is_string($validated) || $validated === '') {
        return '';
    }

    $scheme = strtolower((string) parse_url($validated, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }

    return $validated;
}

/**
 * @param array<string,mixed> $planFeatures
 * @param array<string,mixed> $row
 * @return list<array{key:string, url:string, icon:string, label:string, brand:bool}>
 */
function directorio_afiliado_redes_lista(array $planFeatures, array $row): array
{
    if (empty($planFeatures['datos_contacto'])) {
        return [];
    }

    $redes = [];
    foreach (directorio_redes_catalogo() as $key => $meta) {
        $raw = trim((string) ($row[$key] ?? ''));
        if ($raw === '') {
            continue;
        }
        $url = directorio_normalizar_url_social($key, $raw);
        if ($url === '') {
            continue;
        }
        $redes[] = [
            'key' => $key,
            'url' => $url,
            'icon' => $meta['icon'],
            'label' => $meta['label'],
            'brand' => !empty($meta['brand']),
        ];
    }

    return $redes;
}

function directorio_afiliado_whatsapp_digits(string $whatsapp): string
{
    $digits = preg_replace('/\D/', '', trim($whatsapp)) ?? '';
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 9) {
        return '51' . $digits;
    }
    if (str_starts_with($digits, '51') && strlen($digits) >= 11) {
        return $digits;
    }
    return $digits;
}

function directorio_afiliado_whatsapp_mensaje(string $nombreComercial): string
{
    $nombre = trim($nombreComercial);
    if ($nombre === '') {
        return 'Hola, vi su ficha en el directorio y deseo consultar.';
    }
    return 'Hola, vi su ficha en el directorio y deseo consultar con ' . $nombre . '.';
}

function directorio_afiliado_whatsapp_url(string $whatsapp, string $nombreComercial): string
{
    $phone = directorio_afiliado_whatsapp_digits($whatsapp);
    if ($phone === '') {
        return '';
    }
    return 'https://api.whatsapp.com/send?phone=' . rawurlencode($phone)
        . '&text=' . rawurlencode(directorio_afiliado_whatsapp_mensaje($nombreComercial));
}

function directorio_render_whatsapp_icon_html(string $whatsapp, string $nombreComercial, string $extraClass = ''): string
{
    $url = directorio_afiliado_whatsapp_url($whatsapp, $nombreComercial);
    if ($url === '') {
        return '';
    }
    $class = trim('afiliado-social-wa ' . $extraClass);
    $classAttr = $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"' : '';
    return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
        . $classAttr
        . ' target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">'
        . '<i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>';
}

/**
 * Iconos de contacto: WhatsApp + redes (sin sitio web).
 *
 * @param list<array{key?:string, url:string, icon:string, label:string, brand?:bool}> $redes
 */
function directorio_render_contact_social_icons_html(array $redes, string $whatsapp = '', string $nombreComercial = ''): string
{
    $html = '';
    if (trim($whatsapp) !== '') {
        $html .= directorio_render_whatsapp_icon_html($whatsapp, $nombreComercial, 'afiliado-contact-list__social-wa');
    }
    $html .= directorio_render_redes_iconos_html(directorio_afiliado_redes_sin_web($redes));
    return $html;
}

/**
 * @param list<array{key?:string, url:string, icon:string, label:string, brand?:bool}> $redes
 */
function directorio_render_redes_iconos_html(array $redes, string $wrapperClass = ''): string
{
    if ($redes === []) {
        return '';
    }

    $html = $wrapperClass !== '' ? '<div class="' . htmlspecialchars($wrapperClass, ENT_QUOTES, 'UTF-8') . '">' : '';
    foreach ($redes as $red) {
        $url = htmlspecialchars((string) ($red['url'] ?? ''), ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars((string) ($red['label'] ?? 'Enlace'), ENT_QUOTES, 'UTF-8');
        $icon = htmlspecialchars((string) ($red['icon'] ?? 'fa-link'), ENT_QUOTES, 'UTF-8');
        $brand = !empty($red['brand']);
        $iconClass = $brand ? 'fa-brands ' . $icon : 'fa-solid ' . $icon;
        $html .= '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" aria-label="' . $label . '">'
            . '<i class="' . $iconClass . '" aria-hidden="true"></i></a>';
    }
    $html .= $wrapperClass !== '' ? '</div>' : '';

    return $html;
}

/**
 * Redes sin sitio web (enlace_externo va en fila aparte como texto).
 *
 * @param list<array{key?:string, url:string, icon:string, label:string, brand?:bool}> $redes
 * @return list<array{key?:string, url:string, icon:string, label:string, brand?:bool}>
 */
function directorio_afiliado_redes_sin_web(array $redes): array
{
    return array_values(array_filter(
        $redes,
        static fn(array $red): bool => ($red['key'] ?? '') !== 'enlace_externo'
    ));
}

function directorio_enlace_externo_url(array $planFeatures, array $row): string
{
    if (empty($planFeatures['datos_contacto'])) {
        return '';
    }
    $raw = trim((string) ($row['enlace_externo'] ?? ''));
    if ($raw === '') {
        return '';
    }
    return directorio_normalizar_url_social('enlace_externo', $raw);
}

function directorio_enlace_externo_etiqueta(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $host = (string) parse_url($url, PHP_URL_HOST);
    $path = (string) parse_url($url, PHP_URL_PATH);
    if ($host !== '') {
        $text = $host . ($path !== '' && $path !== '/' ? rtrim($path, '/') : '');
        return $text !== '' ? $text : $url;
    }
    return preg_replace('#^https?://#i', '', $url) ?? $url;
}

/**
 * Fila de lista de contacto: Redes Sociales con iconos.
 *
 * @param list<array{key?:string, url:string, icon:string, label:string, brand?:bool}> $redes
 */
function directorio_render_contact_redes_row(array $redes, string $whatsapp = '', string $nombreComercial = ''): string
{
    $iconos = directorio_render_contact_social_icons_html($redes, $whatsapp, $nombreComercial);
    if ($iconos === '') {
        return '';
    }
    return '<li><span class="afiliado-contact-list__label">Redes Sociales :</span>'
        . '<span class="afiliado-contact-list__value"><span class="afiliado-contact-list__social">' . $iconos . '</span></span></li>';
}

/** Fila de lista de contacto: Página web como enlace de texto. */
function directorio_render_contact_web_row(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $href = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $texto = htmlspecialchars(directorio_enlace_externo_etiqueta($url), ENT_QUOTES, 'UTF-8');
    return '<li><span class="afiliado-contact-list__label">Página web :</span>'
        . '<span class="afiliado-contact-list__value"><a href="' . $href . '" target="_blank" rel="noopener noreferrer">'
        . $texto . '</a></span></li>';
}
