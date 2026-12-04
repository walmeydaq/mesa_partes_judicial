<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../includes/directorio_schema_helper.php';
require_once __DIR__ . '/../includes/directorio_plan_helper.php';
require_once __DIR__ . '/../includes/directorio_social_helper.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);

if ($slug === '' && $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Slug requerido']);
    exit;
}

$idUsuario = null;
if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_session_start();
}
if (!empty($_SESSION['usuario']['id'])) {
    $idUsuario = (int) $_SESSION['usuario']['id'];
}

try {
    $sql = directorio_afiliado_select_base() . " WHERE a.estado = 'activo' AND ";
    if ($slug !== '') {
        $sql .= 'a.slug = :slug LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':slug' => $slug]);
    } else {
        $sql .= 'a.id_afiliado = :id LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Afiliado no encontrado']);
        exit;
    }

    $planFeatures = directorio_afiliado_plan_features($pdo, $row);
    if (empty($planFeatures['perfil_publico']) && !directorio_afiliado_es_busqueda_internet($row)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Este afiliado no tiene página de perfil público']);
        exit;
    }

    $idAfiliado = (int) $row['id_afiliado'];
    $card = directorio_formatear_afiliado_card($pdo, $row, $idUsuario);

    $horarios = [];
    if (!empty($planFeatures['horarios'])) {
        $stHor = $pdo->prepare(
            "SELECT dia_semana, hora_inicio, hora_fin FROM directorio_afiliado_horarios
             WHERE id_afiliado = ? AND estado = 'activo'
             ORDER BY FIELD(dia_semana,'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo')"
        );
        $stHor->execute([$idAfiliado]);
        $horarios = $stHor->fetchAll(PDO::FETCH_ASSOC);
    }

    $galeria = [];
    if (!empty($planFeatures['galeria'])) {
        $maxFotos = max(1, (int) ($row['plan_max_fotos'] ?? 3));
        $stGal = $pdo->prepare(
            "SELECT url_imagen FROM directorio_afiliado_galeria
             WHERE id_afiliado = ? AND estado = 'activo' ORDER BY orden ASC, id_galeria ASC
             LIMIT " . (int) $maxFotos
        );
        $stGal->execute([$idAfiliado]);
        $galeria = array_map(
            static fn(array $g): string => directorio_imagen_url($g['url_imagen']),
            $stGal->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    $valoraciones = [];
    if (!empty($planFeatures['comentarios'])) {
        $stVal = $pdo->prepare(
            "SELECT v.puntuacion, v.comentario, v.fecha_valoracion, u.nombres
             FROM directorio_afiliado_valoracion v
             INNER JOIN usuario u ON u.id_usuario = v.id_usuario
             WHERE v.id_afiliado = ? AND v.estado = 'activo'
             ORDER BY v.fecha_valoracion DESC LIMIT 20"
        );
        $stVal->execute([$idAfiliado]);
        $valoraciones = $stVal->fetchAll(PDO::FETCH_ASSOC);
    }

    $stFav = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliado_favorito WHERE id_afiliado = ?');
    $stFav->execute([$idAfiliado]);
    $favoritosCount = (int) $stFav->fetchColumn();

    $imagenPortada = '';
    if (!empty($planFeatures['portada'])) {
        $imagenPortada = directorio_imagen_url($row['imagen_portada'] ?? null);
    }

    $logotipoUrl = '';
    if (!empty($planFeatures['logotipo'])) {
        $logotipoUrl = directorio_imagen_url($row['logotipo'] ?? null);
    }

    $direccion = !empty($planFeatures['ubicacion']) ? (string) ($row['direccion'] ?? '') : '';
    $distritoNombre = !empty($planFeatures['ubicacion']) ? (string) ($row['distrito_nombre'] ?? '') : '';

    $detalleCompleto = !empty($planFeatures['perfil']) ? (string) ($row['detalle'] ?? '') : '';
    $etiquetas = [];
    if (!empty($planFeatures['datos_principales'])) {
        $etiquetas = array_values(array_filter(array_map(
            static fn(string $t): string => trim($t),
            explode(',', (string) ($row['etiquetas'] ?? ''))
        ), static fn(string $t): bool => $t !== ''));
    }

    $whatsapp = !empty($planFeatures['whatsapp_celular']) ? (string) ($row['whatsapp'] ?? '') : '';
    $celular = !empty($planFeatures['whatsapp_celular']) ? (string) ($row['celular'] ?? '') : '';
    $correo = !empty($planFeatures['datos_contacto']) ? (string) ($row['correo'] ?? '') : '';
    $facebook = !empty($planFeatures['datos_contacto']) ? (string) ($row['facebook'] ?? '') : '';
    $instagram = !empty($planFeatures['datos_contacto']) ? (string) ($row['instagram'] ?? '') : '';
    $tiktok = !empty($planFeatures['datos_contacto']) ? (string) ($row['tiktok'] ?? '') : '';
    $youtube = !empty($planFeatures['datos_contacto']) ? (string) ($row['youtube'] ?? '') : '';
    $linkedin = !empty($planFeatures['datos_contacto']) ? (string) ($row['linkedin'] ?? '') : '';
    $enlaceExterno = !empty($planFeatures['datos_contacto']) ? (string) ($row['enlace_externo'] ?? '') : '';
    $ruc = !empty($planFeatures['datos_principales']) ? (string) ($row['ruc'] ?? '') : '';

    $latitud = !empty($planFeatures['ubicacion']) ? ($row['latitud'] ?? null) : null;
    $longitud = !empty($planFeatures['ubicacion']) ? ($row['longitud'] ?? null) : null;

    require_once __DIR__ . '/../includes/directorio_catalogo_helper.php';
    $catalogoHabilitado = directorio_catalogo_publico_habilitado($pdo, $row);
    $catalogoUrl = $catalogoHabilitado ? directorio_catalogo_url((string) ($row['slug'] ?? '')) : '';

    $puedePublicar = false;
    if ($idUsuario !== null && $idUsuario > 0
        && (int) ($row['id_usuario'] ?? 0) === $idUsuario
        && !empty($planFeatures['publicaciones'])
    ) {
        $puedePublicar = true;
    }

    $bannersPerfil = [];
    $planSlug = strtolower(trim((string) ($row['plan_slug'] ?? $card['plan_slug'] ?? '')));
    if ($planSlug === 'gratuito' && empty($card['es_busqueda_internet'])) {
        require_once __DIR__ . '/../includes/banner_helper.php';
        $bannersPerfil = banner_get_por_ubicacion($pdo, 'perfil_afiliado');
    }

    echo json_encode([
        'ok' => true,
        'afiliado' => array_merge($card, [
            'razon_social' => (string) ($row['razon_social'] ?? ''),
            'ruc' => $ruc,
            'detalle_completo' => $detalleCompleto,
            'direccion' => $direccion,
            'distrito_nombre' => $distritoNombre,
            'rubro' => !empty($planFeatures['datos_principales']) ? (string) ($row['rubro_nombre'] ?? '') : '',
            'rubro_slug' => !empty($planFeatures['datos_principales']) ? (string) ($row['rubro_slug'] ?? '') : '',
            'imagen_portada' => $imagenPortada,
            'logotipo' => $logotipoUrl,
            'facebook' => $facebook,
            'instagram' => $instagram,
            'tiktok' => $tiktok,
            'youtube' => $youtube,
            'linkedin' => $linkedin,
            'correo' => $correo,
            'enlace_externo' => $enlaceExterno,
            'redes_sociales' => directorio_afiliado_redes_lista($planFeatures, $row),
            'plan_nombre' => (string) ($row['plan_nombre'] ?? ''),
            'plan_features' => $planFeatures,
            'plan_max_fotos' => (int) ($row['plan_max_fotos'] ?? 3),
            'horarios' => $horarios,
            'galeria' => $galeria,
            'valoraciones' => $valoraciones,
            'favoritos_count' => $favoritosCount,
            'etiquetas' => $etiquetas,
            'meta_titulo' => (string) ($row['meta_titulo'] ?? ''),
            'meta_descripcion' => (string) ($row['meta_descripcion'] ?? ''),
            'latitud' => $latitud,
            'longitud' => $longitud,
            'whatsapp' => $whatsapp,
            'celular' => $celular,
            'catalogo_habilitado' => $catalogoHabilitado,
            'catalogo_url' => $catalogoUrl,
            'puede_publicar' => $puedePublicar,
            'banners_perfil' => $bannersPerfil,
            'fecha_actualizacion' => (string) ($row['fecha_actualizacion'] ?? ''),
            'fecha_actualizacion_texto' => portal_format_fecha_actualizacion($row['fecha_actualizacion'] ?? null, false),
        ]),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al obtener afiliado']);
}
