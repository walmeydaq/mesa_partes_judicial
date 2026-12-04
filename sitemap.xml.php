<?php
declare(strict_types=1);

header('Content-Type: application/xml; charset=UTF-8');

require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/cache_helper.php';
require_once __DIR__ . '/includes/producto_slug_helper.php';
require_once __DIR__ . '/includes/url_helper.php';
require_once __DIR__ . '/includes/directorio_horario_helper.php';
require_once __DIR__ . '/includes/directorio_plan_helper.php';
require_once __DIR__ . '/includes/directorio_catalogo_helper.php';
require_once __DIR__ . '/includes/evento_local_helper.php';
require_once __DIR__ . '/includes/guia_turistica_helper.php';
require_once __DIR__ . '/includes/oferta_trabajo_helper.php';
require_once __DIR__ . '/includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/includes/alerta_ciudadana_helper.php';
require_once __DIR__ . '/includes/marketplace_helper.php';
require_once __DIR__ . '/includes/seo_helper.php';

/** @var array<string, mixed> $webConfig */
$webConfig = isset($webConfig) && is_array($webConfig) ? $webConfig : obtenerConfiguracion();
$baseUrl = seo_base_url($webConfig);

if ($baseUrl === '') {
    http_response_code(503);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
    exit;
}

$ttl = 600;
$cacheKey = 'sitemap_xml_v4:' . md5($baseUrl);

$xml = cache_remember($cacheKey, $ttl, static function () use ($pdo, $baseUrl): string {
    /** @var list<array{loc:string,lastmod:?string}> */
    $entries = [];

    $addUrl = static function (string $loc, ?string $lastmod = null) use (&$entries): void {
        $entries[] = ['loc' => $loc, 'lastmod' => $lastmod];
    };

    /** Rutas públicas en la raíz del sitio (URLs limpias) */
    $staticPaths = [
        '/',
        '/catalogo',
        '/directorio',
        '/guia_turistica',
        '/eventos',
        '/festividades',
        '/alertas_ciudadanas',
        '/sorteos',
        '/empleos',
        '/conoce_chincha',
        '/afiliate',
        '/comunidad',
        '/marketplace',
        '/preguntas_frecuentes',
        '/mapa_sitio',
        '/libro_reclamaciones',
        '/sugerencias',
        '/encuestas',
        '/noticias',
        '/contacto',
        '/nosotros',
        '/ceo',
        '/ofertas',
        '/registrar_cita',
    ];

    foreach ($staticPaths as $i => $path) {
        if ($path === '/') {
            continue;
        }
        $phpFile = preg_replace('#^/([a-z0-9_]+)$#', '$1.php', $path);
        $slugMap = site_url_public_slug_map();
        foreach ($slugMap as $phpBase => $slugPath) {
            if ($slugPath === $path) {
                $phpFile = $phpBase . '.php';
                break;
            }
        }
        $fs = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $phpFile);
        if (!is_file($fs)) {
            unset($staticPaths[$i]);
        }
    }
    $staticPaths = array_values($staticPaths);

    foreach ($staticPaths as $path) {
        $addUrl($baseUrl . $path);
    }

    try {
        $sql = 'SELECT p.id_producto, p.slug
                FROM producto p
                INNER JOIN categoria c ON c.id_categoria = p.id_categoria
                WHERE p.estado = \'activo\'
                  AND c.estado = \'activo\'
                  AND p.url_imagen IS NOT NULL
                  AND p.url_imagen != \'\'
                  AND p.url_imagen NOT LIKE \'%imagen-no-disponible%\'
                  AND p.stock > 1
                  AND p.precio > 0
                ORDER BY p.id_producto ASC';

        $stmt = $pdo->query($sql);
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (int) ($r['id_producto'] ?? 0);
            if ($id > 0) {
                $addUrl(producto_publico_url($r, $baseUrl));
            }
        }
    } catch (Throwable $e) {
        // Sitemap de páginas estáticas aunque falle el listado de productos
    }

    try {
        $stmtAf = $pdo->query(
            "SELECT a.id_afiliado, a.slug, p.caracteristicas_json, p.slug AS plan_slug,
                    COALESCE(cfg.catalogo_activo, 0) AS catalogo_activo
             FROM directorio_afiliados a
             LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan
             LEFT JOIN directorio_afiliado_catalogo_config cfg ON cfg.id_afiliado = a.id_afiliado
             WHERE a.estado = 'activo'
             ORDER BY a.id_afiliado ASC"
        );
        while ($r = $stmtAf->fetch(PDO::FETCH_ASSOC)) {
            $features = directorio_plan_caracteristicas($r);
            if (empty($features['perfil_publico'])) {
                continue;
            }
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $addUrl($baseUrl . directorio_afiliado_public_url($slug));
            if (!empty($features['catalogo']) && (int) ($r['catalogo_activo'] ?? 0) === 1) {
                $addUrl($baseUrl . directorio_catalogo_url($slug));
            }
        }
    } catch (Throwable $e) {
        // directorio opcional
    }

    try {
        $stmtEv = $pdo->query(
            "SELECT slug, fecha_registro
             FROM evento_local
             WHERE estado = 'publicado' AND slug != ''
             ORDER BY fecha_inicio DESC"
        );
        while ($r = $stmtEv->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    evento_local_public_url($slug, $baseUrl),
                    seo_sitemap_lastmod((string) ($r['fecha_registro'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // eventos opcional
    }

    try {
        $stmtGuia = $pdo->query(
            "SELECT slug, fecha_registro
             FROM guia_punto
             WHERE estado = 'activo' AND slug != ''
             ORDER BY orden ASC, id_punto ASC"
        );
        while ($r = $stmtGuia->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    seo_absolute_url(guia_punto_public_url($slug), $baseUrl),
                    seo_sitemap_lastmod((string) ($r['fecha_registro'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // guía opcional
    }

    try {
        $stmtEmp = $pdo->query(
            'SELECT o.slug, COALESCE(o.fecha_actualizacion, o.fecha_registro) AS lastmod
             FROM oferta_trabajo o
             WHERE ' . oferta_trabajo_where_publico() . "
             ORDER BY o.fecha_registro DESC"
        );
        while ($r = $stmtEmp->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    oferta_trabajo_public_url($slug, $baseUrl),
                    seo_sitemap_lastmod((string) ($r['lastmod'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // empleos opcional
    }

    try {
        $stmtNot = $pdo->query(
            "SELECT slug, COALESCE(fecha_actualizacion, fecha_publicacion) AS lastmod
             FROM directorio_publicacion
             WHERE tipo_contenido = 'noticia' AND estado = 'activo' AND slug != ''
             ORDER BY fecha_publicacion DESC"
        );
        while ($r = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    seo_absolute_url(noticia_public_url($slug), $baseUrl),
                    seo_sitemap_lastmod((string) ($r['lastmod'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // noticias opcional
    }

    try {
        $stmtAl = $pdo->query(
            "SELECT id_alerta, slug, COALESCE(fecha_publicacion, fecha_registro) AS lastmod
             FROM alerta_ciudadana
             WHERE estado = 'publicado'
             ORDER BY id_alerta DESC"
        );
        while ($r = $stmtAl->fetch(PDO::FETCH_ASSOC)) {
            $id = (int) ($r['id_alerta'] ?? 0);
            if ($id > 0) {
                $addUrl(
                    alerta_ciudadana_public_url($id, $baseUrl, (string) ($r['slug'] ?? '')),
                    seo_sitemap_lastmod((string) ($r['lastmod'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // alertas opcional
    }

    try {
        $stmtMp = $pdo->query(
            "SELECT slug, COALESCE(fecha_actualizacion, fecha_registro) AS lastmod
             FROM marketplace_producto
             WHERE estado = 'activo' AND slug != ''
             ORDER BY id_producto DESC"
        );
        while ($r = $stmtMp->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    seo_absolute_url(marketplace_public_url($slug), $baseUrl),
                    seo_sitemap_lastmod((string) ($r['lastmod'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // marketplace opcional
    }

    try {
        $stmtEn = $pdo->query(
            "SELECT slug, COALESCE(fecha_actualizacion, fecha_creacion) AS lastmod
             FROM encuesta
             WHERE estado IN ('activa', 'cerrada')
               AND slug IS NOT NULL AND slug != ''
             ORDER BY id_encuesta DESC"
        );
        while ($r = $stmtEn->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string) ($r['slug'] ?? ''));
            if ($slug !== '') {
                $addUrl(
                    $baseUrl . '/encuesta/' . rawurlencode($slug),
                    seo_sitemap_lastmod((string) ($r['lastmod'] ?? ''))
                );
            }
        }
    } catch (Throwable $e) {
        // encuestas opcional
    }

    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($entries as $entry) {
        $esc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $out .= '  <url><loc>' . $esc . '</loc>';
        if (!empty($entry['lastmod'])) {
            $out .= '<lastmod>' . htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
        }
        $out .= "</url>\n";
    }
    $out .= '</urlset>';

    return $out;
});

echo is_string($xml) ? $xml : '';
