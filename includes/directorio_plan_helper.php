<?php
declare(strict_types=1);

/**
 * @return array<string, array{label:string, grupo:string, hint:string}>
 */
function directorio_plan_caracteristicas_catalogo(): array
{
    return [
        'logotipo' => [
            'label' => 'Logotipo',
            'grupo' => 'imagen',
            'hint' => 'Logo en tarjetas del directorio y en la ficha cuando el plan lo permite.',
            'icon' => 'fa-image',
        ],
        'portada' => [
            'label' => 'Imagen de portada',
            'grupo' => 'imagen',
            'hint' => 'Cabecera opcional del perfil. Sin foto, la ficha muestra el título y el contenido permitido, sin menú de pestañas.',
            'icon' => 'fa-panorama',
        ],
        'galeria' => [
            'label' => 'Galería de fotos',
            'grupo' => 'imagen',
            'hint' => 'Galería en el perfil público (límite según máx. fotos del plan).',
            'icon' => 'fa-images',
        ],
        'mapa' => [
            'label' => 'Mapa',
            'grupo' => 'contacto',
            'hint' => 'Mapa interactivo en datos de contacto.',
            'icon' => 'fa-map-location-dot',
        ],
        'ubicacion' => [
            'label' => 'Ubicación',
            'grupo' => 'contacto',
            'hint' => 'Dirección y distrito visibles en el perfil.',
            'icon' => 'fa-location-dot',
        ],
        'horarios' => [
            'label' => 'Horario de atención',
            'grupo' => 'contacto',
            'hint' => 'Horarios y estado abierto/cerrado.',
            'icon' => 'fa-clock',
        ],
        'whatsapp_celular' => [
            'label' => 'WhatsApp y celular',
            'grupo' => 'contacto',
            'hint' => 'Números de WhatsApp y celular visibles en el perfil y tarjetas.',
            'icon' => 'fa-mobile-screen-button',
        ],
        'datos_contacto' => [
            'label' => 'Datos de contacto',
            'grupo' => 'contacto',
            'hint' => 'Correo, redes sociales y enlace externo.',
            'icon' => 'fa-address-book',
        ],
        'perfil' => [
            'label' => 'Contenido de perfil',
            'grupo' => 'contenido',
            'hint' => 'Descripción detallada del negocio.',
            'icon' => 'fa-align-left',
        ],
        'comentarios' => [
            'label' => 'Comentarios y valoraciones',
            'grupo' => 'contenido',
            'hint' => 'Los visitantes con cuenta pueden dejar comentarios y calificar el negocio en la ficha pública.',
            'icon' => 'fa-comments',
        ],
        'rubro' => [
            'label' => 'Rubro',
            'grupo' => 'contenido',
            'hint' => 'Obligatorio en todos los planes. Categoría del negocio en el directorio.',
            'icon' => 'fa-tags',
        ],
        'datos_principales' => [
            'label' => 'Datos principales',
            'grupo' => 'contenido',
            'hint' => 'RUC, razón social, etiquetas y calificación en la ficha pública.',
            'icon' => 'fa-id-card',
        ],
        'perfil_publico' => [
            'label' => 'Página de perfil público',
            'grupo' => 'acceso',
            'hint' => 'Incluye página en /{slug}/ con las secciones activas del plan. Si se desactiva, solo aparece en búsquedas del directorio.',
            'icon' => 'fa-store',
        ],
        'catalogo' => [
            'label' => 'Catálogo de productos/servicios',
            'grupo' => 'acceso',
            'hint' => 'Permite publicar catálogo en /{slug}/catalogo y gestionarlo desde el panel.',
            'icon' => 'fa-box-open',
        ],
        'marketplace' => [
            'label' => 'Marketplace',
            'grupo' => 'acceso',
            'hint' => 'Publicar anuncios de productos; contacto por WhatsApp/tel. (comprador con cuenta).',
            'icon' => 'fa-basket-shopping',
        ],
        'sorteos' => [
            'label' => 'Sorteos gratuitos',
            'grupo' => 'acceso',
            'hint' => 'Proponer sorteos desde la cuenta; revisión del equipo antes de publicar.',
            'icon' => 'fa-gift',
        ],
        'publicaciones' => [
            'label' => 'Publicaciones',
            'grupo' => 'acceso',
            'hint' => 'Crear publicaciones en el feed desde la cuenta (como usuario o a nombre del negocio).',
            'icon' => 'fa-newspaper',
        ],
        'eventos' => [
            'label' => 'Eventos locales',
            'grupo' => 'acceso',
            'hint' => 'Enviar eventos locales para revisión y publicación en el directorio.',
            'icon' => 'fa-calendar-days',
        ],
        'empleos' => [
            'label' => 'Bolsa de empleos',
            'grupo' => 'acceso',
            'hint' => 'Publicar vacantes en la bolsa de trabajo vinculadas al negocio.',
            'icon' => 'fa-briefcase',
        ],
    ];
}

/**
 * @return array<string, string>
 */
function directorio_plan_caracteristicas_grupos(): array
{
    return [
        'imagen' => 'Imagen y galería',
        'contenido' => 'Contenido',
        'contacto' => 'Contacto y ubicación',
        'acceso' => 'Acceso y herramientas',
    ];
}

/**
 * Características que no pueden desactivarse en ningún plan.
 *
 * @return list<string>
 */
function directorio_plan_caracteristicas_obligatorias(): array
{
    return ['rubro'];
}

/**
 * @return array<string, bool>
 */
function directorio_plan_caracteristicas_defaults(string $slug): array
{
    $slug = strtolower(trim($slug));
    $allTrue = [
        'logotipo' => true,
        'portada' => true,
        'mapa' => true,
        'galeria' => true,
        'horarios' => true,
        'perfil' => true,
        'comentarios' => true,
        'ubicacion' => true,
        'rubro' => true,
        'datos_principales' => true,
        'whatsapp_celular' => true,
        'datos_contacto' => true,
        'perfil_publico' => true,
        'catalogo' => true,
        'marketplace' => true,
        'sorteos' => true,
        'publicaciones' => true,
        'eventos' => true,
        'empleos' => true,
    ];

    return match ($slug) {
        'gratuito' => [
            'logotipo' => true,
            'portada' => false,
            'mapa' => false,
            'galeria' => false,
            'horarios' => false,
            'perfil' => true,
            'comentarios' => false,
            'ubicacion' => false,
            'rubro' => true,
            'datos_principales' => true,
            'whatsapp_celular' => true,
            'datos_contacto' => true,
            'perfil_publico' => true,
            'catalogo' => false,
            'marketplace' => false,
            'sorteos' => false,
            'publicaciones' => false,
            'eventos' => false,
            'empleos' => false,
        ],
        'basico' => [
            'logotipo' => true,
            'portada' => true,
            'mapa' => false,
            'galeria' => false,
            'horarios' => true,
            'perfil' => true,
            'comentarios' => true,
            'ubicacion' => false,
            'rubro' => true,
            'datos_principales' => true,
            'whatsapp_celular' => true,
            'datos_contacto' => true,
            'perfil_publico' => true,
            'catalogo' => true,
            'marketplace' => true,
            'sorteos' => false,
            'publicaciones' => true,
            'eventos' => true,
            'empleos' => false,
        ],
        'total' => $allTrue,
        default => $allTrue,
    };
}

/**
 * @param array<string,mixed> $planRow
 * @return array<string, bool>
 */
function directorio_plan_caracteristicas(array $planRow): array
{
    $slug = strtolower(trim((string) ($planRow['slug'] ?? '')));
    $defaults = directorio_plan_caracteristicas_defaults($slug);
    $catalogo = directorio_plan_caracteristicas_catalogo();
    $raw = $planRow['caracteristicas_json'] ?? null;

    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach (array_keys($catalogo) as $key) {
                if (array_key_exists($key, $decoded)) {
                    $defaults[$key] = (bool) $decoded[$key];
                }
            }
            if (!array_key_exists('whatsapp_celular', $decoded)) {
                $defaults['whatsapp_celular'] = !empty($defaults['datos_contacto']);
            }
        }
    }

    foreach (directorio_plan_caracteristicas_obligatorias() as $key) {
        $defaults[$key] = true;
    }

    return $defaults;
}

/**
 * @param array<string,mixed> $afiliadoRow
 * @return array<string, bool>
 */
function directorio_afiliado_plan_features(PDO $pdo, array $afiliadoRow): array
{
    if (isset($afiliadoRow['caracteristicas_json']) || isset($afiliadoRow['plan_slug'])) {
        return directorio_plan_caracteristicas([
            'slug' => $afiliadoRow['plan_slug'] ?? '',
            'caracteristicas_json' => $afiliadoRow['caracteristicas_json'] ?? null,
        ]);
    }

    $idPlan = (int) ($afiliadoRow['id_plan'] ?? 0);
    if ($idPlan <= 0) {
        return directorio_plan_caracteristicas_defaults('gratuito');
    }

    $st = $pdo->prepare('SELECT slug, caracteristicas_json FROM directorio_plan WHERE id_plan = ? LIMIT 1');
    $st->execute([$idPlan]);
    $plan = $st->fetch(PDO::FETCH_ASSOC);

    if (!$plan) {
        return directorio_plan_caracteristicas_defaults('gratuito');
    }

    return directorio_plan_caracteristicas($plan);
}

/**
 * @param array<string,mixed> $row
 */
function directorio_afiliado_tiene(PDO $pdo, array $row, string $feat): bool
{
    $features = directorio_afiliado_plan_features($pdo, $row);
    return !empty($features[$feat]);
}

/**
 * Indica si el usuario tiene al menos un negocio activo cuyo plan incluye la característica.
 */
function directorio_usuario_tiene_caracteristica_plan(PDO $pdo, int $idUsuario, string $feat): bool
{
    if ($idUsuario <= 0 || $feat === '') {
        return false;
    }
    $catalogo = directorio_plan_caracteristicas_catalogo();
    if (!isset($catalogo[$feat])) {
        return false;
    }

    $st = $pdo->prepare(
        'SELECT p.slug, p.caracteristicas_json
         FROM directorio_afiliados a
         INNER JOIN directorio_plan p ON p.id_plan = a.id_plan
         WHERE a.id_usuario = ? AND a.estado = \'activo\''
    );
    $st->execute([$idUsuario]);
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $features = directorio_plan_caracteristicas($row);
        if (!empty($features[$feat])) {
            return true;
        }
    }

    return false;
}

/**
 * @param array<string,bool> $features
 * @return array<string,bool>
 */
function directorio_plan_caracteristicas_sanitizar(array $features): array
{
    $catalogo = directorio_plan_caracteristicas_catalogo();
    $out = [];
    foreach (array_keys($catalogo) as $key) {
        $out[$key] = !empty($features[$key]);
    }
    foreach (directorio_plan_caracteristicas_obligatorias() as $key) {
        $out[$key] = true;
    }
    return $out;
}

/**
 * @param array<string,bool> $features
 */
function directorio_plan_caracteristicas_to_json(array $features): string
{
    return json_encode(directorio_plan_caracteristicas_sanitizar($features), JSON_UNESCAPED_UNICODE);
}

/**
 * @return array<int, array<string,mixed>>
 */
function directorio_plan_listar_activos(PDO $pdo): array
{
    $st = $pdo->query("SELECT * FROM directorio_plan WHERE estado = 'activo' ORDER BY orden ASC, id_plan ASC");
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @param array<string,mixed> $planRow
 * @return list<string>
 */
function directorio_plan_caracteristicas_labels_activas(array $planRow): array
{
    $features = directorio_plan_caracteristicas($planRow);
    $catalogo = directorio_plan_caracteristicas_catalogo();
    $labels = [];
    foreach ($features as $key => $active) {
        if ($active && isset($catalogo[$key])) {
            $labels[] = $catalogo[$key]['label'];
        }
    }
    if (!empty($features['galeria'])) {
        $max = max(1, (int) ($planRow['max_fotos'] ?? 3));
        $labels[] = 'Hasta ' . $max . ' fotos en galería';
    }
    return $labels;
}

/**
 * Beneficios extra del plan (destacado, banner, verificado, fotos).
 *
 * @param array<string,mixed> $planRow
 * @return list<array{key:string, label:string, icon:string, active:bool}>
 */
function directorio_plan_beneficios_extra(array $planRow): array
{
    $features = directorio_plan_caracteristicas($planRow);
    $maxFotos = max(0, (int) ($planRow['max_fotos'] ?? 0));
    $galeriaActiva = !empty($features['galeria']) && $maxFotos > 0;
    return [
        [
            'key' => 'max_fotos',
            'label' => $galeriaActiva
                ? 'Hasta ' . $maxFotos . ' fotos en galería'
                : 'Sin galería de fotos',
            'icon' => 'fa-camera',
            'active' => $galeriaActiva,
        ],
        [
            'key' => 'destacado',
            'label' => 'Destacado en el directorio',
            'icon' => 'fa-star',
            'active' => (int) ($planRow['destacado'] ?? 0) === 1,
        ],
        [
            'key' => 'banner',
            'label' => 'Banner promocional',
            'icon' => 'fa-rectangle-ad',
            'active' => (int) ($planRow['banner'] ?? 0) === 1,
        ],
        [
            'key' => 'verificado',
            'label' => 'Insignia verificado',
            'icon' => 'fa-circle-check',
            'active' => (int) ($planRow['verificado'] ?? 0) === 1,
        ],
    ];
}

/**
 * Características agrupadas para vitrina pública (p. ej. /afiliate).
 *
 * @param array<string,mixed> $planRow
 * @return list<array{grupo:string, label:string, items:list<array{key:string, label:string, hint:string, icon:string, active:bool}>}>
 */
function directorio_plan_vitrina(array $planRow): array
{
    $features = directorio_plan_caracteristicas($planRow);
    $catalogo = directorio_plan_caracteristicas_catalogo();
    $grupos = directorio_plan_caracteristicas_grupos();
    $maxFotos = max(0, (int) ($planRow['max_fotos'] ?? 0));
    $out = [];

    foreach ($grupos as $grupoKey => $grupoLabel) {
        $items = [];
        foreach ($catalogo as $key => $meta) {
            if (($meta['grupo'] ?? '') !== $grupoKey) {
                continue;
            }
            $label = (string) ($meta['label'] ?? '');
            $hint = (string) ($meta['hint'] ?? '');
            if ($key === 'galeria') {
                if (!empty($features['galeria']) && $maxFotos > 0) {
                    $label = $label . ' — hasta ' . $maxFotos . ' fotos';
                    $hint = 'Máximo ' . $maxFotos . ' imágenes en la galería del perfil.';
                } elseif (empty($features['galeria'])) {
                    $hint = 'Galería no incluida en este plan.';
                }
            }
            $items[] = [
                'key' => $key,
                'label' => $label,
                'hint' => $hint,
                'icon' => $meta['icon'] ?? 'fa-check',
                'active' => !empty($features[$key]),
                'max_fotos' => $key === 'galeria' ? $maxFotos : null,
            ];
        }
        if ($items !== []) {
            $out[] = [
                'grupo' => $grupoKey,
                'label' => $grupoLabel,
                'items' => $items,
            ];
        }
    }

    return $out;
}
