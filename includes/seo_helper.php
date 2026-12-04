<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';

/**
 * Normaliza una URL absoluta de sitio (scheme + host [+ puerto] [+ path base]).
 */
function seo_normalizar_base_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        return '';
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return '';
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }
    $host = strtolower(trim((string) $parts['host']));
    if ($host === '' || str_contains($host, '..') || preg_match('/\s/', $host) === 1) {
        return '';
    }
    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';
    if ($path === '/' || $path === '\\') {
        $path = '';
    }

    return $scheme . '://' . $host . $port . $path;
}

/**
 * URL base canónica del sitio (https://dominio).
 * Prioridad: configuracion.url_web / url_sitio. No confía en Host arbitrario
 * (mitiga host-header poisoning). Fallback solo localhost / 127.0.0.1 / ::1.
 *
 * @param array<string, mixed>|null $webConfig
 */
function seo_base_url(?array $webConfig = null): string
{
    if ($webConfig === null) {
        global $webConfig;
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    $fromCfg = trim((string) ($cfg['url_web'] ?? $cfg['url_sitio'] ?? ''));
    $normalized = seo_normalizar_base_url($fromCfg);
    if ($normalized !== '') {
        return $normalized;
    }

    $hostHeader = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (
        $hostHeader !== ''
        && preg_match('/^([a-z0-9.-]+|\[[0-9a-fA-F:]+\])(:\d{1,5})?$/', $hostHeader) === 1
    ) {
        $hostOnly = strtolower((string) preg_replace('/:\d+$/', '', $hostHeader));
        $hostOnly = trim($hostOnly, '[]');
        if (in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true)) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
            $scheme = $https ? 'https' : 'http';

            return $scheme . '://' . $hostHeader;
        }
    }

    error_log('seo_base_url: falta url_web válido en configuración del sitio');
    return '';
}

/**
 * Convierte ruta relativa o URL absoluta en URL absoluta sin doble barra.
 */
function seo_absolute_url(string $pathOrUrl, string $baseUrl): string
{
    $pathOrUrl = trim($pathOrUrl);
    if ($pathOrUrl === '') {
        return rtrim($baseUrl, '/');
    }
    if (preg_match('#^https?://#i', $pathOrUrl)) {
        return $pathOrUrl;
    }

    return rtrim($baseUrl, '/') . '/' . ltrim(str_replace('\\', '/', $pathOrUrl), '/');
}

/**
 * Indica si la ruta de imagen es usable para OG (no vacía ni placeholder).
 */
function seo_imagen_es_valida(?string $path): bool
{
    $path = trim((string) $path);
    if ($path === '') {
        return false;
    }
    if (str_contains($path, 'imagen-no-disponible')) {
        return false;
    }

    return true;
}

/**
 * Resuelve imagen OG: entidad → fallback logo → logo del sitio.
 *
 * @param array<string,mixed>|null $webConfig
 */
function seo_resolve_og_image(
    ?string $entityPath,
    string $baseUrl,
    ?array $webConfig = null,
    ?string $fallbackPath = null
): string {
    if (seo_imagen_es_valida($entityPath)) {
        return seo_absolute_url($entityPath, $baseUrl);
    }
    if (seo_imagen_es_valida($fallbackPath)) {
        return seo_absolute_url($fallbackPath, $baseUrl);
    }
    $logoPath = is_array($webConfig) ? (string) ($webConfig['url_logo'] ?? 'img/logo.png') : 'img/logo.png';

    return seo_absolute_url($logoPath, $baseUrl);
}

/**
 * Facebook solo documenta JPEG, PNG o GIF en og:image. Si la foto del sitio es WebP,
 * genera un JPEG de respaldo (sidecar .og.jpg) para el preview al compartir.
 */
function seo_og_image_for_facebook(string $pathOrUrl): string
{
    $pathOrUrl = trim(str_replace('\\', '/', $pathOrUrl));
    if ($pathOrUrl === '' || preg_match('#^https?://#i', $pathOrUrl)) {
        return $pathOrUrl;
    }
    $rel = ltrim($pathOrUrl, '/');
    if ($rel === '' || str_contains($rel, '..') || !str_starts_with($rel, 'img/')) {
        return $pathOrUrl;
    }
    $ext = strtolower((string) pathinfo($rel, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        return $rel;
    }
    if ($ext !== 'webp' || !function_exists('imagecreatefromwebp') || !function_exists('imagejpeg')) {
        return $rel;
    }

    $root = dirname(__DIR__);
    $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_file($abs)) {
        return $rel;
    }

    $jpegRel = (string) preg_replace('/\.webp$/i', '.og.jpg', $rel);
    $jpegAbs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $jpegRel);
    if (is_file($jpegAbs) && filemtime($jpegAbs) >= filemtime($abs)) {
        return $jpegRel;
    }

    $im = @imagecreatefromwebp($abs);
    if ($im === false) {
        return $rel;
    }
    $ok = @imagejpeg($im, $jpegAbs, 85);
    imagedestroy($im);

    return ($ok && is_file($jpegAbs)) ? $jpegRel : $rel;
}

/**
 * Dimensiones de imagen local para og:image:width/height.
 *
 * @return array{width:int,height:int}|null
 */
function seo_probe_image_size(?string $relativePath): ?array
{
    $relativePath = trim((string) $relativePath);
    if ($relativePath === '' || preg_match('#^https?://#i', $relativePath)) {
        return null;
    }
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
    if (!is_file($abs)) {
        return null;
    }
    $info = @getimagesize($abs);
    if ($info === false || !isset($info[0], $info[1])) {
        return null;
    }

    return ['width' => (int) $info[0], 'height' => (int) $info[1]];
}

/**
 * Canonical limpio para listados (sin query string de filtros).
 */
function seo_canonical_listado(string $path, ?string $baseUrl = null): string
{
    $base = $baseUrl ?? seo_base_url();
    $path = '/' . ltrim($path, '/');

    return rtrim($base, '/') . $path;
}

/**
 * Formato W3C para lastmod en sitemap.
 */
function seo_sitemap_lastmod(?string $datetime): ?string
{
    if ($datetime === null || trim($datetime) === '') {
        return null;
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return null;
    }

    return gmdate('Y-m-d', $ts);
}

/**
 * JSON-LD Event para eventos locales.
 *
 * @param array<string,mixed> $evento
 */
function seo_schema_event(array $evento, string $baseUrl): array
{
    require_once __DIR__ . '/evento_local_helper.php';

    $slug = (string) ($evento['slug'] ?? '');
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => (string) ($evento['titulo'] ?? ''),
        'description' => strip_tags((string) ($evento['descripcion'] ?? '')),
        'url' => evento_local_public_url($slug, $baseUrl),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    ];

    if (!empty($evento['fecha_evento'])) {
        $schema['startDate'] = date('c', strtotime((string) $evento['fecha_evento']));
    } elseif (!empty($evento['fecha_inicio'])) {
        $schema['startDate'] = date('c', strtotime((string) $evento['fecha_inicio']));
    }
    if (!empty($evento['lugar'])) {
        $schema['location'] = [
            '@type' => 'Place',
            'name' => (string) $evento['lugar'],
        ];
    }
    if (seo_imagen_es_valida($evento['url_imagen'] ?? null)) {
        $schema['image'] = seo_absolute_url((string) $evento['url_imagen'], $baseUrl);
    }

    return $schema;
}

/**
 * JSON-LD JobPosting para ofertas de trabajo.
 *
 * @param array<string,mixed> $oferta
 */
function seo_schema_job_posting(array $oferta, string $baseUrl): array
{
    require_once __DIR__ . '/oferta_trabajo_helper.php';

    $slug = (string) ($oferta['slug'] ?? '');
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => (string) ($oferta['titulo'] ?? ''),
        'description' => strip_tags((string) ($oferta['descripcion'] ?? '')),
        'url' => oferta_trabajo_public_url($slug, $baseUrl),
        'hiringOrganization' => [
            '@type' => 'Organization',
            'name' => (string) ($oferta['empresa_nombre'] ?? $oferta['nombre_comercial'] ?? ''),
        ],
        'datePosted' => !empty($oferta['fecha_registro'])
            ? date('c', strtotime((string) $oferta['fecha_registro']))
            : date('c'),
    ];

    if (!empty($oferta['ubicacion'])) {
        $schema['jobLocation'] = [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => (string) $oferta['ubicacion'],
                'addressCountry' => 'PE',
            ],
        ];
    }
    $imgPath = !empty($oferta['url_imagen'])
        ? (string) $oferta['url_imagen']
        : (string) ($oferta['logotipo'] ?? '');
    if (seo_imagen_es_valida($imgPath)) {
        $schema['image'] = seo_absolute_url($imgPath, $baseUrl);
    }

    return $schema;
}

/**
 * JSON-LD TouristAttraction para puntos de guía turística.
 *
 * @param array<string,mixed> $punto
 */
function seo_schema_tourist_attraction(array $punto, string $baseUrl): array
{
    require_once __DIR__ . '/guia_turistica_helper.php';

    $slug = (string) ($punto['slug'] ?? '');
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'TouristAttraction',
        'name' => (string) ($punto['nombre'] ?? ''),
        'description' => strip_tags((string) ($punto['descripcion'] ?? '')),
        'url' => seo_absolute_url(guia_punto_public_url($slug), $baseUrl),
    ];

    if (!empty($punto['latitud']) && !empty($punto['longitud'])) {
        $schema['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $punto['latitud'],
            'longitude' => (float) $punto['longitud'],
        ];
    }
    $imgPath = (string) ($punto['url_imagen'] ?? '');
    if ($imgPath !== '' && str_starts_with($imgPath, '/')) {
        $imgPath = ltrim($imgPath, '/');
    }
    if (seo_imagen_es_valida($imgPath)) {
        $schema['image'] = seo_absolute_url($imgPath, $baseUrl);
    }

    return $schema;
}

/**
 * JSON-LD NewsArticle para noticias del portal.
 *
 * @param array<string,mixed> $noticia Fila formateada (directorio_publicacion_formatear_feed) o cruda.
 */
function seo_schema_article(array $noticia, string $baseUrl): array
{
    require_once __DIR__ . '/directorio_publicacion_helper.php';

    $slug = (string) ($noticia['slug'] ?? '');
    $url = seo_absolute_url(noticia_public_url($slug), $baseUrl);
    $titulo = (string) ($noticia['titulo'] ?? '');

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => mb_substr($titulo, 0, 110, 'UTF-8'),
        'description' => mb_substr(strip_tags((string) ($noticia['contenido'] ?? '')), 0, 200, 'UTF-8'),
        'url' => $url,
        'mainEntityOfPage' => $url,
    ];

    if (!empty($noticia['fecha_publicacion'])) {
        $schema['datePublished'] = date('c', strtotime((string) $noticia['fecha_publicacion']));
    }
    if (!empty($noticia['fecha_actualizacion'])) {
        $schema['dateModified'] = date('c', strtotime((string) $noticia['fecha_actualizacion']));
    } elseif (!empty($noticia['fecha_publicacion'])) {
        $schema['dateModified'] = $schema['datePublished'];
    }

    $img = (string) ($noticia['imagen'] ?? ($noticia['url_imagen'] ?? ''));
    if (seo_imagen_es_valida($img)) {
        $schema['image'] = seo_absolute_url($img, $baseUrl);
    }

    $autor = trim((string) ($noticia['autor_nombre'] ?? ($noticia['autor_display'] ?? '')));
    if ($autor !== '') {
        $schema['author'] = [
            '@type' => 'Person',
            'name' => $autor,
        ];
    }

    return $schema;
}

/**
 * JSON-LD Product para un anuncio del Marketplace.
 *
 * @param array<string,mixed> $producto
 */
function seo_schema_product_marketplace(array $producto, string $baseUrl): array
{
    require_once __DIR__ . '/marketplace_helper.php';

    $slug = (string) ($producto['slug'] ?? '');
    $url = seo_absolute_url(marketplace_public_url($slug), $baseUrl);
    $titulo = (string) ($producto['titulo'] ?? '');
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $titulo,
        'description' => mb_substr(strip_tags((string) ($producto['descripcion'] ?? $titulo)), 0, 300, 'UTF-8'),
        'url' => $url,
    ];

    $img = '';
    if (!empty($producto['imagenes'][0]['url_imagen'])) {
        $img = (string) $producto['imagenes'][0]['url_imagen'];
    } elseif (!empty($producto['imagen_principal_url'])) {
        $img = (string) $producto['imagen_principal_url'];
    }
    if (seo_imagen_es_valida($img)) {
        $schema['image'] = [seo_absolute_url($img, $baseUrl)];
    }

    $precio = isset($producto['precio']) ? (float) $producto['precio'] : 0.0;
    $schema['offers'] = [
        '@type' => 'Offer',
        'url' => $url,
        'priceCurrency' => 'PEN',
        'price' => number_format($precio, 2, '.', ''),
        'availability' => 'https://schema.org/InStock',
    ];

    $vendedor = trim((string) ($producto['vendedor_nombre'] ?? ''));
    if ($vendedor !== '') {
        $schema['seller'] = [
            '@type' => 'Person',
            'name' => $vendedor,
        ];
    }

    return $schema;
}

/**
 * JSON-LD BreadcrumbList a partir de items [name, url].
 *
 * @param list<array{name:string,url?:string}> $items
 */
function seo_schema_breadcrumb(array $items, string $baseUrl): array
{
    $elements = [];
    $pos = 1;
    foreach ($items as $it) {
        $name = trim((string) ($it['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $element = [
            '@type' => 'ListItem',
            'position' => $pos,
            'name' => $name,
        ];
        if (!empty($it['url'])) {
            $element['item'] = seo_absolute_url((string) $it['url'], $baseUrl);
        }
        $elements[] = $element;
        $pos++;
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $elements,
    ];
}

/**
 * Codifica JSON-LD de forma segura para inyectar en HTML.
 *
 * @param array<string,mixed>|array<int,mixed> $data
 */
function seo_json_ld_encode(array $data): string
{
    return json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
    ) ?: '';
}
