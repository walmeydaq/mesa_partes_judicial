<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/seo_helper.php';

/**
 * JSON-LD LocalBusiness para perfil de afiliado.
 *
 * @param array<string,mixed> $afiliado
 */
function directorio_schema_local_business(array $afiliado, string $baseUrl): array
{
    $slug = (string) ($afiliado['slug'] ?? '');
    $url = rtrim($baseUrl, '/') . directorio_afiliado_public_url($slug);
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => (string) ($afiliado['nombre_comercial'] ?? ''),
        'description' => strip_tags((string) ($afiliado['detalle'] ?? '')),
        'url' => $url,
        'image' => seo_resolve_og_image(
            (string) ($afiliado['imagen_portada'] ?? ''),
            $baseUrl,
            null,
            (string) ($afiliado['logotipo'] ?? '')
        ),
    ];

    if (!empty($afiliado['direccion'])) {
        $schema['address'] = [
            '@type' => 'PostalAddress',
            'streetAddress' => (string) $afiliado['direccion'],
            'addressLocality' => (string) ($afiliado['distrito_nombre'] ?? 'Chincha'),
            'addressCountry' => 'PE',
        ];
    }
    if (!empty($afiliado['latitud']) && !empty($afiliado['longitud'])) {
        $schema['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $afiliado['latitud'],
            'longitude' => (float) $afiliado['longitud'],
        ];
    }
    $telefono = trim((string) ($afiliado['whatsapp'] ?? ''));
    if ($telefono === '') {
        $telefono = trim((string) ($afiliado['celular'] ?? ''));
    }
    if ($telefono !== '') {
        $schema['telephone'] = '+51' . ltrim($telefono, '0');
    }
    if (isset($afiliado['promedio_valoracion']) && $afiliado['promedio_valoracion'] !== null) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $afiliado['promedio_valoracion'],
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    return $schema;
}
