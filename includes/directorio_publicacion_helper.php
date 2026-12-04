<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/usuario_avatar_helper.php';
require_once __DIR__ . '/guia_turistica_helper.php';

const DIRECTORIO_PUBLICACION_MAX_LEN = 2000;
const DIRECTORIO_PUBLICACION_COMENTARIO_MAX_LEN = 500;
const DIRECTORIO_PUBLICACION_COMENTARIO_COOLDOWN_SEC = 30;
const DIRECTORIO_PUBLICACION_COOLDOWN_SEC = 60;
const DIRECTORIO_PUBLICACION_MAX_POR_HORA = 10;
const DIRECTORIO_PUBLICACION_IP_MAX_POR_HORA = 20;

/**
 * @return array{cooldown_seg: int, max_por_hora: int}
 */
function directorio_publicacion_rate_limit_params(PDO $pdo): array
{
    $cooldown = DIRECTORIO_PUBLICACION_COOLDOWN_SEC;
    $maxHora = DIRECTORIO_PUBLICACION_MAX_POR_HORA;
    try {
        if (function_exists('pub_moderacion_config')) {
            $cfg = pub_moderacion_config($pdo);
            if (isset($cfg['pub_cooldown_seg'])) {
                $cooldown = max(0, (int) $cfg['pub_cooldown_seg']);
            }
            if (isset($cfg['pub_max_por_hora'])) {
                $maxHora = max(1, (int) $cfg['pub_max_por_hora']);
            }
        } else {
            $st = $pdo->query('SELECT pub_cooldown_seg, pub_max_por_hora FROM configuracion LIMIT 1');
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                if (array_key_exists('pub_cooldown_seg', $row)) {
                    $cooldown = max(0, (int) $row['pub_cooldown_seg']);
                }
                if (array_key_exists('pub_max_por_hora', $row)) {
                    $maxHora = max(1, (int) $row['pub_max_por_hora']);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('directorio_publicacion_rate_limit_params: ' . $e->getMessage());
    }
    return ['cooldown_seg' => $cooldown, 'max_por_hora' => $maxHora];
}

/**
 * Verifica cooldown y tope horario por usuario. Retorna mensaje de error o null si OK.
 */
function directorio_publicacion_rate_limit_check(PDO $pdo, int $idUsuario): ?string
{
    if ($idUsuario <= 0) {
        return 'Sesión inválida';
    }
    $params = directorio_publicacion_rate_limit_params($pdo);
    $cooldown = $params['cooldown_seg'];
    $maxHora = $params['max_por_hora'];

    if ($cooldown > 0) {
        $stCd = $pdo->prepare(
            'SELECT id_publicacion FROM directorio_publicacion
             WHERE id_usuario = ?
               AND fecha_publicacion >= DATE_SUB(NOW(), INTERVAL ? SECOND)
             ORDER BY fecha_publicacion DESC LIMIT 1'
        );
        $stCd->execute([$idUsuario, $cooldown]);
        if ($stCd->fetchColumn()) {
            return 'Espera un momento antes de publicar de nuevo.';
        }
    }

    $stCount = $pdo->prepare(
        'SELECT COUNT(*) FROM directorio_publicacion
         WHERE id_usuario = ?
           AND fecha_publicacion >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
    );
    $stCount->execute([$idUsuario]);
    if ((int) $stCount->fetchColumn() >= $maxHora) {
        return 'Has alcanzado el límite de publicaciones por hora. Inténtalo más tarde.';
    }

    return null;
}

/**
 * Red de seguridad por IP (scripts / abuso sin sesión válida repetida).
 */
function directorio_publicacion_rate_limit_ip_check(): ?string
{
    if (!function_exists('rate_limit_hit') || !function_exists('client_ip')) {
        return null;
    }
    $rl = rate_limit_hit(
        'pub_guardar',
        client_ip(),
        DIRECTORIO_PUBLICACION_IP_MAX_POR_HORA,
        3600
    );
    if ($rl['blocked']) {
        return 'Demasiadas publicaciones desde esta conexión. Inténtalo más tarde.';
    }
    return null;
}

function directorio_publicacion_usuario_id(): int
{
    if (session_status() === PHP_SESSION_NONE || !isset($_SESSION['usuario'])) {
        return 0;
    }
    return (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
}

function directorio_publicacion_sanitizar_contenido(string $text): string
{
    $text = trim(strip_tags($text));
    if ($text === '') {
        return '';
    }
    $len = mb_strlen($text, 'UTF-8');
    if ($len > DIRECTORIO_PUBLICACION_MAX_LEN) {
        $text = mb_substr($text, 0, DIRECTORIO_PUBLICACION_MAX_LEN, 'UTF-8');
    }
    return $text;
}

function directorio_publicacion_sanitizar_comentario(string $text): string
{
    $text = trim(strip_tags($text));
    if ($text === '') {
        return '';
    }
    $len = mb_strlen($text, 'UTF-8');
    if ($len > DIRECTORIO_PUBLICACION_COMENTARIO_MAX_LEN) {
        $text = mb_substr($text, 0, DIRECTORIO_PUBLICACION_COMENTARIO_MAX_LEN, 'UTF-8');
    }
    return $text;
}

function directorio_publicacion_afiliado_por_usuario(PDO $pdo, int $idUsuario): ?array
{
    if ($idUsuario <= 0) {
        return null;
    }
    // Negocio principal: primer activo por fecha de registro (compat. empleos / panel afiliado).
    $st = $pdo->prepare(
        "SELECT a.*, r.nombre AS rubro_nombre
         FROM directorio_afiliados a
         LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro
         WHERE a.id_usuario = ? AND a.estado = 'activo'
         ORDER BY a.fecha_registro ASC, a.id_afiliado ASC
         LIMIT 1"
    );
    $st->execute([$idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array{items: list<array<string,mixed>>, total: int, page: int, per_page: int, total_pages: int}
 */
function directorio_afiliados_listar_por_usuario(PDO $pdo, int $idUsuario, int $page = 1, int $perPage = 10): array
{
    $page = max(1, $page);
    $perPage = max(1, min(50, $perPage));
    if ($idUsuario <= 0) {
        return ['items' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage, 'total_pages' => 0];
    }
    $stCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliados WHERE id_usuario = ?');
    $stCount->execute([$idUsuario]);
    $total = (int) $stCount->fetchColumn();
    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;
    $sql = directorio_afiliado_select_base()
        . ' WHERE a.id_usuario = ? ORDER BY a.fecha_registro DESC, a.id_afiliado DESC LIMIT '
        . (int) $perPage . ' OFFSET ' . (int) $offset;
    $st = $pdo->prepare($sql);
    $st->execute([$idUsuario]);
    return [
        'items' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [],
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
    ];
}

function directorio_afiliados_contar_por_usuario(PDO $pdo, int $idUsuario): int
{
    if ($idUsuario <= 0) {
        return 0;
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliados WHERE id_usuario = ?');
    $st->execute([$idUsuario]);
    return (int) $st->fetchColumn();
}

function directorio_afiliado_por_usuario_e_id(PDO $pdo, int $idUsuario, int $idAfiliado): ?array
{
    if ($idUsuario <= 0 || $idAfiliado <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        directorio_afiliado_select_base() . ' WHERE a.id_afiliado = ? AND a.id_usuario = ? LIMIT 1'
    );
    $st->execute([$idAfiliado, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return list<array<string,mixed>>
 */
function directorio_afiliados_activos_por_usuario(PDO $pdo, int $idUsuario): array
{
    if ($idUsuario <= 0) {
        return [];
    }
    $st = $pdo->prepare(
        "SELECT a.id_afiliado, a.nombre_comercial, a.slug, a.estado
         FROM directorio_afiliados a
         WHERE a.id_usuario = ? AND a.estado = 'activo'
         ORDER BY a.fecha_registro ASC, a.id_afiliado ASC"
    );
    $st->execute([$idUsuario]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Negocios del usuario aptos para publicar vacantes (activo o pendiente / en revisión).
 *
 * @return list<array<string,mixed>>
 */
function directorio_afiliados_para_empleos_por_usuario(PDO $pdo, int $idUsuario): array
{
    if ($idUsuario <= 0) {
        return [];
    }
    $st = $pdo->prepare(
        "SELECT a.id_afiliado, a.nombre_comercial, a.slug, a.estado
         FROM directorio_afiliados a
         WHERE a.id_usuario = ? AND a.estado IN ('activo', 'pendiente')
         ORDER BY a.fecha_registro ASC, a.id_afiliado ASC"
    );
    $st->execute([$idUsuario]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function directorio_afiliado_nombre_skeleton(PDO $pdo, int $idUsuario): string
{
    $base = 'Mi negocio';
    $st = $pdo->prepare(
        "SELECT nombre_comercial FROM directorio_afiliados
         WHERE id_usuario = ? AND nombre_comercial LIKE ?
         ORDER BY id_afiliado DESC"
    );
    $st->execute([$idUsuario, $base . '%']);
    $rows = $st->fetchAll(PDO::FETCH_COLUMN);
    if ($rows === []) {
        return $base;
    }
    $max = 1;
    foreach ($rows as $nombre) {
        $nombre = (string) $nombre;
        if ($nombre === $base) {
            $max = max($max, 2);
            continue;
        }
        if (preg_match('/^Mi negocio (\d+)$/', $nombre, $m)) {
            $max = max($max, (int) $m[1] + 1);
        }
    }
    return $max <= 1 ? $base : $base . ' ' . $max;
}

function directorio_publicacion_afiliado_activo(PDO $pdo, int $idAfiliado): ?array
{
    if ($idAfiliado <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        "SELECT id_afiliado, nombre_comercial, slug, logotipo, estado
         FROM directorio_afiliados
         WHERE id_afiliado = ? AND estado = 'activo'
         LIMIT 1"
    );
    $st->execute([$idAfiliado]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function directorio_publicacion_fecha_relativa(string $fecha): string
{
    try {
        $dt = new DateTime($fecha, new DateTimeZone('America/Lima'));
        $now = new DateTime('now', new DateTimeZone('America/Lima'));
        $diff = $now->getTimestamp() - $dt->getTimestamp();
        if ($diff < 60) {
            return 'Hace un momento';
        }
        if ($diff < 3600) {
            $m = (int) floor($diff / 60);
            return 'Hace ' . $m . ' min';
        }
        if ($diff < 86400) {
            $h = (int) floor($diff / 3600);
            return 'Hace ' . $h . ' h';
        }
        if ($diff < 604800) {
            $d = (int) floor($diff / 86400);
            return 'Hace ' . $d . ' d';
        }
        return $dt->format('d/m/Y H:i');
    } catch (Throwable $e) {
        return $fecha;
    }
}

function directorio_publicacion_periodo_carpeta(?string $fecha = null): string
{
    try {
        $dt = ($fecha !== null && $fecha !== '')
            ? new DateTime($fecha, new DateTimeZone('America/Lima'))
            : new DateTime('now', new DateTimeZone('America/Lima'));
    } catch (Throwable $e) {
        $dt = new DateTime('now', new DateTimeZone('America/Lima'));
    }
    return $dt->format('Ym');
}

function directorio_publicacion_imagen_path_valida(string $path): bool
{
    $path = trim($path);
    if ($path === '') {
        return false;
    }
    return (bool) preg_match('#^img/publicaciones/(?:[0-9]{6}/)?[a-zA-Z0-9._-]+$#', $path);
}

function directorio_publicacion_imagen_dir_abs(): string
{
    return __DIR__ . '/../img/publicaciones';
}

function directorio_publicacion_procesar_imagen(string $field, ?string $actual, ?string $fechaCreacion = null): ?string
{
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $actual;
    }
    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Error al subir imagen');
    }
    $tmp = $_FILES[$field]['tmp_name'];
    if (!is_uploaded_file($tmp) || ($_FILES[$field]['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Imagen no válida o muy grande (máx. 5 MB)');
    }
    $info = @getimagesize($tmp);
    if (!$info) {
        throw new RuntimeException('El archivo no es una imagen válida');
    }
    $origen = match ((int) $info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        default => null,
    };
    if (!$origen) {
        throw new RuntimeException('Formato de imagen no soportado');
    }
    if (!function_exists('imagewebp')) {
        imagedestroy($origen);
        throw new RuntimeException('El servidor no soporta conversión WebP');
    }
    $w = (int) $info[0];
    $h = (int) $info[1];
    $max = 1200;
    if ($w > $max) {
        $nh = (int) round($h * ($max / $w));
        $w = $max;
        $h = $nh;
    }
    $lienzo = imagecreatetruecolor($w, $h);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $w, $h, (int) $info[0], (int) $info[1]);
    $periodo = directorio_publicacion_periodo_carpeta($fechaCreacion);
    $dir = directorio_publicacion_imagen_dir_abs() . '/' . $periodo;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($origen);
        imagedestroy($lienzo);
        throw new RuntimeException('No se pudo crear directorio de imágenes');
    }
    $nombre = 'pub_' . time() . '_' . bin2hex(random_bytes(4)) . '.webp';
    $ruta = $dir . '/' . $nombre;
    if (!imagewebp($lienzo, $ruta, 85)) {
        imagedestroy($origen);
        imagedestroy($lienzo);
        throw new RuntimeException('No se pudo guardar la imagen WebP');
    }
    imagedestroy($origen);
    imagedestroy($lienzo);
    return 'img/publicaciones/' . $periodo . '/' . $nombre;
}

function directorio_publicacion_eliminar_imagen(?string $path): void
{
    $path = trim((string) $path);
    if (!directorio_publicacion_imagen_path_valida($path)) {
        return;
    }
    $base = realpath(directorio_publicacion_imagen_dir_abs());
    if (!$base) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($full && str_starts_with($full, $base) && is_file($full)) {
        @unlink($full);
    }
}

function directorio_publicacion_select_base(): string
{
    return "SELECT p.*,
            a.nombre_comercial, a.slug AS afiliado_slug, a.logotipo, a.verificado AS afiliado_verificado,
            g.nombre AS guia_nombre, g.slug AS guia_slug, g.url_imagen AS guia_imagen, g.estado AS guia_estado,
            u.nombres AS autor_nombres, u.apellidos AS autor_apellidos, u.url_imagen AS autor_avatar,
            nc.nombre AS categoria_nombre, nc.slug AS categoria_slug
            FROM directorio_publicacion p
            INNER JOIN usuario u ON u.id_usuario = p.id_usuario
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
            LEFT JOIN guia_punto g ON g.id_punto = p.id_punto
            LEFT JOIN noticia_categoria nc ON nc.id_categoria = p.id_categoria";
}

/**
 * Pueden crear publicaciones: admin, miembros de la Comunidad o afiliados con plan que incluya publicaciones.
 */
function directorio_publicacion_puede_publicar(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    require_once __DIR__ . '/comunidad_helper.php';
    require_once __DIR__ . '/directorio_plan_helper.php';

    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rol = strtolower(trim((string) ($stRol->fetchColumn() ?: '')));
    if ($rol === 'admin') {
        return true;
    }
    if (comunidad_es_miembro_activo($pdo, $idUsuario)) {
        return true;
    }

    return directorio_usuario_tiene_caracteristica_plan($pdo, $idUsuario, 'publicaciones');
}

/**
 * @return array{tipo_autor: string, id_afiliado: int|null, id_punto: int|null}
 */
function directorio_publicacion_validar_autor(PDO $pdo, int $idUsuario, string $tipo, int $idAfiliado, int $idPunto = 0): array
{
    if ($idUsuario <= 0) {
        throw new RuntimeException('Sesión inválida');
    }
    if ($tipo === 'guia') {
        if ($idPunto <= 0) {
            throw new RuntimeException('Seleccione el punto de guía turística');
        }
        if (!guia_usuario_puede_gestionar($pdo, $idUsuario, $idPunto)) {
            throw new RuntimeException('Punto de guía no válido o inactivo');
        }
        return ['tipo_autor' => 'guia', 'id_afiliado' => null, 'id_punto' => $idPunto];
    }
    if ($tipo === 'usuario') {
        require_once __DIR__ . '/comunidad_helper.php';
        require_once __DIR__ . '/directorio_plan_helper.php';
        $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
        $stRol->execute([$idUsuario]);
        $rolUsuario = strtolower((string) ($stRol->fetchColumn() ?: ''));
        if ($rolUsuario !== 'admin'
            && !comunidad_es_miembro_activo($pdo, $idUsuario)
            && !directorio_usuario_tiene_caracteristica_plan($pdo, $idUsuario, 'publicaciones')) {
            throw new RuntimeException('Tu plan no incluye publicaciones o debes ser miembro de la Comunidad.');
        }
        return ['tipo_autor' => 'usuario', 'id_afiliado' => null, 'id_punto' => null];
    }
    if ($idAfiliado <= 0) {
        throw new RuntimeException('Seleccione la página del negocio');
    }
    $af = directorio_afiliado_por_usuario_e_id($pdo, $idUsuario, $idAfiliado);
    if (!$af || (string) ($af['estado'] ?? '') !== 'activo') {
        throw new RuntimeException('Negocio no válido o inactivo');
    }
    require_once __DIR__ . '/comunidad_helper.php';
    require_once __DIR__ . '/directorio_plan_helper.php';
    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rolUsuario = strtolower((string) ($stRol->fetchColumn() ?: ''));
    if ($rolUsuario !== 'admin'
        && !comunidad_es_miembro_activo($pdo, $idUsuario)
        && !directorio_afiliado_tiene($pdo, $af, 'publicaciones')) {
        throw new RuntimeException('El plan de este negocio no incluye publicaciones.');
    }
    return ['tipo_autor' => 'afiliado', 'id_afiliado' => $idAfiliado, 'id_punto' => null];
}

/**
 * @return list<array<string,mixed>>
 */
function directorio_publicacion_opciones_autor(PDO $pdo, int $idUsuario): array
{
    if ($idUsuario <= 0) {
        return [];
    }
    $st = $pdo->prepare(
        'SELECT nombres, apellidos, url_imagen FROM usuario WHERE id_usuario = ? LIMIT 1'
    );
    $st->execute([$idUsuario]);
    $u = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $nombres = trim((string) ($u['nombres'] ?? ''));
    $nombre = trim($nombres . ' ' . (string) ($u['apellidos'] ?? ''));
    $avatar = usuario_tiene_foto_avatar($u['url_imagen'] ?? null)
        ? directorio_imagen_url((string) ($u['url_imagen'] ?? ''))
        : '';
    $opts = [[
        'tipo' => 'usuario',
        'id_afiliado' => 0,
        'id_punto' => 0,
        'label' => $nombre !== '' ? $nombre : 'Yo',
        'nombres' => $nombres !== '' ? $nombres : 'Yo',
        'avatar' => $avatar,
        'slug' => '',
    ]];
    $stAf = $pdo->prepare(
        "SELECT id_afiliado, nombre_comercial, slug, logotipo
         FROM directorio_afiliados
         WHERE id_usuario = ? AND estado = 'activo'
         ORDER BY fecha_registro ASC, id_afiliado ASC"
    );
    $stAf->execute([$idUsuario]);
    while ($row = $stAf->fetch(PDO::FETCH_ASSOC)) {
        $opts[] = [
            'tipo' => 'afiliado',
            'id_afiliado' => (int) ($row['id_afiliado'] ?? 0),
            'id_punto' => 0,
            'label' => (string) ($row['nombre_comercial'] ?? ''),
            'avatar' => directorio_imagen_url($row['logotipo'] ?? null),
            'slug' => (string) ($row['slug'] ?? ''),
        ];
    }
    foreach (guia_puntos_por_usuario($pdo, $idUsuario, true) as $gp) {
        $opts[] = [
            'tipo' => 'guia',
            'id_afiliado' => 0,
            'id_punto' => (int) ($gp['id_punto'] ?? 0),
            'label' => (string) ($gp['nombre'] ?? ''),
            'avatar' => guia_imagen_url($gp['url_imagen'] ?? null),
            'slug' => (string) ($gp['slug'] ?? ''),
        ];
    }
    return $opts;
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function directorio_publicacion_formatear_feed(array $row, ?int $idUsuario = null): array
{
    $idPub = (int) ($row['id_publicacion'] ?? 0);
    $tipoAutor = (string) ($row['tipo_autor'] ?? 'afiliado');
    if (!in_array($tipoAutor, ['usuario', 'afiliado', 'guia'], true)) {
        $tipoAutor = 'afiliado';
    }
    $tipoContenido = (string) ($row['tipo_contenido'] ?? 'social');
    if (!in_array($tipoContenido, ['social', 'noticia'], true)) {
        $tipoContenido = 'social';
    }
    $autorNombres = trim((string) ($row['autor_nombres'] ?? ''));
    $autorApellidos = trim((string) ($row['autor_apellidos'] ?? ''));
    $autorNombre = trim($autorNombres . ' ' . $autorApellidos);
    $slug = (string) ($row['afiliado_slug'] ?? '');
    $tieneFoto = false;
    if ($tipoAutor === 'usuario') {
        $displayNombre = $autorNombres !== '' ? $autorNombres : 'Usuario';
        $avatarRaw = $row['autor_avatar'] ?? null;
        $tieneFoto = usuario_tiene_foto_avatar($avatarRaw);
        $logotipo = $tieneFoto ? directorio_imagen_url((string) $avatarRaw) : '';
        $afiliadoUrl = '';
    } elseif ($tipoAutor === 'guia') {
        $displayNombre = (string) ($row['guia_nombre'] ?? '');
        $guiaImg = trim((string) ($row['guia_imagen'] ?? ''));
        $tieneFoto = $guiaImg !== '' && !usuario_avatar_url_es_placeholder($guiaImg);
        $logotipo = $tieneFoto ? guia_imagen_url($guiaImg) : '';
        $slug = (string) ($row['guia_slug'] ?? '');
        $afiliadoUrl = $slug !== '' ? guia_punto_public_url($slug) : '';
    } else {
        $displayNombre = (string) ($row['nombre_comercial'] ?? '');
        $logoRaw = trim((string) ($row['logotipo'] ?? ''));
        $tieneFoto = $logoRaw !== '' && !usuario_avatar_url_es_placeholder($logoRaw);
        $logotipo = $tieneFoto ? directorio_imagen_url($logoRaw) : '';
        $afiliadoUrl = directorio_afiliado_public_url($slug);
    }
    $avatarInicial = usuario_avatar_inicial($displayNombre !== '' ? $displayNombre : 'U');
    $imagen = trim((string) ($row['imagen'] ?? ''));
    $noticiaSlug = trim((string) ($row['slug'] ?? ''));
    $titulo = trim((string) ($row['titulo'] ?? ''));
    $categoriaNombre = trim((string) ($row['categoria_nombre'] ?? ''));
    $categoriaSlug = trim((string) ($row['categoria_slug'] ?? ''));
    $shareUrl = $tipoContenido === 'noticia' && $noticiaSlug !== ''
        ? noticia_public_url($noticiaSlug)
        : '/?pub=' . $idPub . '#pub-' . $idPub;
    return [
        'id_publicacion' => $idPub,
        'tipo_autor' => $tipoAutor,
        'tipo_contenido' => $tipoContenido,
        'id_afiliado' => (int) ($row['id_afiliado'] ?? 0),
        'id_punto' => (int) ($row['id_punto'] ?? 0),
        'id_categoria' => (int) ($row['id_categoria'] ?? 0),
        'titulo' => $titulo,
        'slug' => $noticiaSlug,
        'categoria_nombre' => $categoriaNombre,
        'categoria_slug' => $categoriaSlug,
        'noticia_url' => $tipoContenido === 'noticia' && $noticiaSlug !== ''
            ? noticia_public_url($noticiaSlug)
            : '',
        'contenido' => (string) ($row['contenido'] ?? ''),
        'imagen' => $imagen !== '' ? directorio_imagen_url($imagen) : '',
        'estado' => (string) ($row['estado'] ?? 'activo'),
        'motivo_moderacion' => (string) ($row['motivo_moderacion'] ?? ''),
        'reportes_count' => (int) ($row['reportes_count'] ?? 0),
        'likes' => (int) ($row['likes'] ?? 0),
        'comentarios' => (int) ($row['comentarios'] ?? 0),
        'compartidos' => (int) ($row['compartidos'] ?? 0),
        'visitas' => (int) ($row['visitas'] ?? 0),
        'fecha_publicacion' => (string) ($row['fecha_publicacion'] ?? ''),
        'fecha_relativa' => directorio_publicacion_fecha_relativa((string) ($row['fecha_publicacion'] ?? '')),
        'nombre_comercial' => $displayNombre,
        'autor_display' => $displayNombre,
        'afiliado_slug' => $slug,
        'afiliado_url' => $afiliadoUrl,
        'share_url' => $shareUrl,
        'logotipo' => $logotipo,
        'tiene_foto' => $tieneFoto,
        'avatar_inicial' => $avatarInicial,
        'verificado' => $tipoAutor === 'afiliado' && (int) ($row['afiliado_verificado'] ?? $row['verificado'] ?? 0) === 1,
        'usuario_dio_like' => !empty($row['usuario_dio_like']),
        'autor_nombre' => $tipoAutor === 'usuario' ? $displayNombre : $autorNombre,
    ];
}

function directorio_publicacion_usuario_dio_like(PDO $pdo, int $idPublicacion, int $idUsuario): bool
{
    if ($idPublicacion <= 0 || $idUsuario <= 0) {
        return false;
    }
    $st = $pdo->prepare(
        'SELECT 1 FROM directorio_publicacion_like WHERE id_publicacion = ? AND id_usuario = ? LIMIT 1'
    );
    $st->execute([$idPublicacion, $idUsuario]);
    return (bool) $st->fetchColumn();
}

/**
 * @param list<int> $idsPublicacion
 * @return array<int, bool> id_publicacion => true si el usuario dio like
 */
function directorio_publicacion_likes_usuario_batch(PDO $pdo, array $idsPublicacion, int $idUsuario): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $idsPublicacion), static fn(int $id): bool => $id > 0)));
    $liked = [];
    if ($idUsuario <= 0 || $ids === []) {
        return $liked;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        "SELECT id_publicacion FROM directorio_publicacion_like
         WHERE id_usuario = ? AND id_publicacion IN ($placeholders)"
    );
    $st->execute(array_merge([$idUsuario], $ids));
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $idPub = (int) ($row['id_publicacion'] ?? 0);
        if ($idPub > 0) {
            $liked[$idPub] = true;
        }
    }

    return $liked;
}

function directorio_publicacion_sync_contadores(PDO $pdo, int $idPublicacion): void
{
    if ($idPublicacion <= 0) {
        return;
    }
    $stL = $pdo->prepare('SELECT COUNT(*) FROM directorio_publicacion_like WHERE id_publicacion = ?');
    $stL->execute([$idPublicacion]);
    $likes = (int) $stL->fetchColumn();

    $stC = $pdo->prepare(
        "SELECT COUNT(*) FROM directorio_publicacion_comentario WHERE id_publicacion = ? AND estado = 'activo'"
    );
    $stC->execute([$idPublicacion]);
    $comentarios = (int) $stC->fetchColumn();

    $stS = $pdo->prepare('SELECT COUNT(*) FROM directorio_publicacion_compartido WHERE id_publicacion = ?');
    $stS->execute([$idPublicacion]);
    $compartidos = (int) $stS->fetchColumn();

    $pdo->prepare(
        'UPDATE directorio_publicacion SET likes = ?, comentarios = ?, compartidos = ? WHERE id_publicacion = ?'
    )->execute([$likes, $comentarios, $compartidos, $idPublicacion]);
}

/** Publicación visible en el feed (usuario / afiliado activo / guía activa). */
function directorio_publicacion_existe_activa(PDO $pdo, int $idPublicacion): bool
{
    if ($idPublicacion <= 0) {
        return false;
    }
    $st = $pdo->prepare(
        "SELECT p.id_publicacion
         FROM directorio_publicacion p
         LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
         LEFT JOIN guia_punto g ON g.id_punto = p.id_punto
         WHERE p.id_publicacion = ?
           AND p.estado = 'activo'
           AND (
             p.tipo_autor = 'usuario'
             OR (p.tipo_autor = 'afiliado' AND a.estado = 'activo')
             OR (p.tipo_autor = 'guia' AND g.estado = 'activo')
           )
         LIMIT 1"
    );
    $st->execute([$idPublicacion]);
    return (bool) $st->fetchColumn();
}

function directorio_publicacion_puede_editar(array $publicacion, int $idUsuario, string $rol, ?array $afiliadoUsuario): bool
{
    if ($rol === 'admin') {
        return true;
    }
    if ($rol === 'reportero' && (string) ($publicacion['tipo_contenido'] ?? '') === 'noticia') {
        return true;
    }
    if (($publicacion['tipo_autor'] ?? '') === 'guia') {
        return (int) ($publicacion['id_usuario'] ?? 0) === $idUsuario && $idUsuario > 0;
    }
    if ($afiliadoUsuario && (int) ($publicacion['id_afiliado'] ?? 0) === (int) ($afiliadoUsuario['id_afiliado'] ?? 0)) {
        return true;
    }
    return (int) ($publicacion['id_usuario'] ?? 0) === $idUsuario && $idUsuario > 0;
}

function noticia_public_url(string $slug): string
{
    $slug = trim($slug);
    if ($slug === '') {
        return '/noticias';
    }
    return '/noticias/' . rawurlencode($slug);
}

function noticia_slug_en_uso(PDO $pdo, string $slug, ?int $excluirId = null): bool
{
    $slug = directorio_slugify($slug);
    if ($slug === '') {
        return false;
    }
    if ($excluirId && $excluirId > 0) {
        $st = $pdo->prepare(
            'SELECT id_publicacion FROM directorio_publicacion WHERE slug = ? AND id_publicacion != ? LIMIT 1'
        );
        $st->execute([$slug, $excluirId]);
    } else {
        $st = $pdo->prepare('SELECT id_publicacion FROM directorio_publicacion WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
    }
    return (bool) $st->fetchColumn();
}

function noticia_slug_unico(PDO $pdo, string $titulo, ?int $excluirId = null): string
{
    $base = directorio_slugify($titulo);
    if ($base === '') {
        $base = 'noticia';
    }
    $slug = $base;
    $n = 1;
    while (noticia_slug_en_uso($pdo, $slug, $excluirId)) {
        $slug = $base . '-' . $n;
        $n++;
        if ($n > 500) {
            $slug = $base . '-' . bin2hex(random_bytes(3));
            break;
        }
    }
    return $slug;
}

/**
 * @return list<array{id_categoria:int,nombre:string,slug:string,orden:int}>
 */
function noticia_categorias_activas(PDO $pdo): array
{
    try {
        $st = $pdo->query(
            "SELECT id_categoria, nombre, slug, orden
             FROM noticia_categoria
             WHERE estado = 'activo'
             ORDER BY orden ASC, nombre ASC"
        );
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['id_categoria'] = (int) ($row['id_categoria'] ?? 0);
            $row['orden'] = (int) ($row['orden'] ?? 0);
            $row['nombre'] = (string) ($row['nombre'] ?? '');
            $row['slug'] = (string) ($row['slug'] ?? '');
        }
        unset($row);
        return $rows;
    } catch (Throwable $e) {
        error_log('noticia_categorias_activas: ' . $e->getMessage());
        return [];
    }
}

function noticia_categoria_activa(PDO $pdo, int $idCategoria): bool
{
    if ($idCategoria <= 0) {
        return false;
    }
    try {
        $st = $pdo->prepare(
            "SELECT 1 FROM noticia_categoria WHERE id_categoria = ? AND estado = 'activo' LIMIT 1"
        );
        $st->execute([$idCategoria]);
        return (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * @return array<string,mixed>|null
 */
function noticia_por_slug(PDO $pdo, string $slug): ?array
{
    $slug = directorio_slugify($slug);
    if ($slug === '') {
        return null;
    }
    $st = $pdo->prepare(
        directorio_publicacion_select_base()
        . " WHERE p.slug = ? AND p.tipo_contenido = 'noticia' AND p.estado = 'activo' LIMIT 1"
    );
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

