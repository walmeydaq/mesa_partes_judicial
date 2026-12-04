<?php
declare(strict_types=1);

require_once __DIR__ . '/image_upload_helper.php';

/**
 * @return array<string, array{label:string, icon:string, color:string}>
 */
function se_busca_tipos(): array
{
    return [
        'persona' => [
            'label' => 'Persona',
            'icon' => 'fa-user',
            'color' => '#b45309',
        ],
        'animal' => [
            'label' => 'Animal',
            'icon' => 'fa-paw',
            'color' => '#0f766e',
        ],
    ];
}

function se_busca_tipo_es_valido(string $tipo): bool
{
    return array_key_exists($tipo, se_busca_tipos());
}

function se_busca_estado_label(string $estado): string
{
    $map = [
        'pendiente' => 'En revisión',
        'publicado' => 'Publicado',
        'rechazado' => 'Rechazado',
        'encontrado' => 'Encontrado',
        'cerrado' => 'Cerrado',
    ];

    return $map[$estado] ?? $estado;
}

function se_busca_url_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(
        ['á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü'],
        ['a', 'e', 'i', 'o', 'u', 'n', 'u'],
        $text
    );
    $text = preg_replace('/[^a-z0-9\s_-]/', '', $text) ?? '';
    $text = preg_replace('/[\s_]+/', '-', $text) ?? '';
    $text = preg_replace('/-+/', '-', $text) ?? '';

    return trim($text, '-') ?: 'aviso';
}

function se_busca_generar_slug(string $tipo, string $titulo, int $idAviso): string
{
    $idAviso = max(1, $idAviso);
    $tipoPart = se_busca_url_slugify($tipo);
    $titPart = se_busca_url_slugify(mb_substr(trim($titulo), 0, 80, 'UTF-8'));
    $base = trim($tipoPart . ($titPart !== '' && $titPart !== 'aviso' ? '-' . $titPart : ''), '-');
    $base = mb_substr($base, 0, 100, 'UTF-8');
    $base = rtrim($base, '-') ?: 'aviso';

    return $base . '-' . $idAviso;
}

function se_busca_asignar_slug(PDO $pdo, int $idAviso, string $tipo, string $titulo): string
{
    $idAviso = max(1, $idAviso);
    $slug = se_busca_generar_slug($tipo, $titulo, $idAviso);

    $stCheck = $pdo->prepare(
        'SELECT id_aviso FROM se_busca_aviso WHERE slug = ? AND id_aviso <> ? LIMIT 1'
    );
    $stCheck->execute([$slug, $idAviso]);
    if ($stCheck->fetchColumn()) {
        $slug = 'aviso-' . $idAviso;
    }

    $st = $pdo->prepare('UPDATE se_busca_aviso SET slug = ? WHERE id_aviso = ?');
    $st->execute([$slug, $idAviso]);

    return $slug;
}

function se_busca_parse_coord($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_numeric($value)) {
        return null;
    }
    $f = (float) $value;

    return is_finite($f) ? $f : null;
}

function se_busca_coords_validas(?float $lat, ?float $lng): bool
{
    if ($lat === null || $lng === null) {
        return false;
    }

    return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && ($lat !== 0.0 || $lng !== 0.0);
}

function se_busca_normalizar_whatsapp(string $raw): string
{
    return preg_replace('/\D+/', '', $raw) ?? '';
}

function se_busca_whatsapp_valido(string $digits): bool
{
    $len = strlen($digits);

    return $len >= 9 && $len <= 15;
}

function se_busca_whatsapp_link(string $digits): string
{
    $digits = se_busca_normalizar_whatsapp($digits);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 9 && str_starts_with($digits, '9')) {
        $digits = '51' . $digits;
    }

    return 'https://wa.me/' . $digits;
}

function se_busca_parse_bool(mixed $value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    $v = strtolower(trim((string) $value));

    return in_array($v, ['1', 'true', 'on', 'yes', 'si', 'sí'], true) ? 1 : 0;
}

function se_busca_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/se_busca/[a-zA-Z0-9_\-\.]+\.webp$#', $path);
}

function se_busca_documento_path_valida(string $path): bool
{
    return (bool) preg_match(
        '#^uploads/se_busca/docs/[A-Za-z0-9._-]+\.(pdf|webp|jpg|jpeg|png)$#i',
        $path
    );
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function se_busca_subir_imagen(array $file): array
{
    return image_upload_procesar($file, 'img/se_busca', 'sb_', 1366);
}

function se_busca_docs_dir_abs(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'se_busca' . DIRECTORY_SEPARATOR . 'docs';
}

/**
 * Documento policial: PDF o imagen (imagen se guarda como WebP).
 *
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg?:string,db_url?:string}
 */
function se_busca_guardar_documento(array $file): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'msg' => 'Debes adjuntar el documento policial de pérdida.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se pudo subir el documento. Inténtalo de nuevo.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $orig = basename((string) ($file['name'] ?? 'documento'));

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de documento inválido.'];
    }
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        return ['ok' => false, 'msg' => 'El documento debe pesar como máximo 5 MB.'];
    }

    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);

    $esPdf = in_array($mime, ['application/pdf', 'application/x-pdf'], true)
        || ($ext === 'pdf' && (string) file_get_contents($tmp, false, null, 0, 5) === '%PDF-');

    if ($esPdf) {
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-') {
            return ['ok' => false, 'msg' => 'El archivo no es un PDF válido.'];
        }

        $dir = se_busca_docs_dir_abs();
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['ok' => false, 'msg' => 'No se pudo preparar el almacenamiento del documento.'];
        }

        try {
            $token = bin2hex(random_bytes(8));
        } catch (Throwable $e) {
            $token = bin2hex((string) mt_rand(100000, 999999));
        }
        $nombre = date('YmdHis') . '_' . $token . '.pdf';
        $destAbs = $dir . DIRECTORY_SEPARATOR . $nombre;
        $rutaRel = 'uploads/se_busca/docs/' . $nombre;

        if (!se_busca_documento_path_valida($rutaRel)) {
            return ['ok' => false, 'msg' => 'Ruta de documento no permitida.'];
        }
        if (!move_uploaded_file($tmp, $destAbs)) {
            return ['ok' => false, 'msg' => 'No se pudo guardar el documento.'];
        }

        return ['ok' => true, 'db_url' => $rutaRel];
    }

    $imgOk = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
        || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    if (!$imgOk) {
        return ['ok' => false, 'msg' => 'El documento debe ser PDF, JPG, PNG o WEBP.'];
    }

    $res = image_upload_procesar($file, 'uploads/se_busca/docs', 'doc_', 1600);
    if (!$res['ok'] || empty($res['db_url'])) {
        return ['ok' => false, 'msg' => $res['msg'] ?? 'No se pudo procesar la imagen del documento.'];
    }
    $url = (string) $res['db_url'];
    if (!se_busca_documento_path_valida($url)) {
        return ['ok' => false, 'msg' => 'Ruta de documento no permitida.'];
    }

    return ['ok' => true, 'db_url' => $url];
}

function se_busca_documento_url_segura(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '' || !se_busca_documento_path_valida($path)) {
        return '';
    }

    return '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function se_busca_borrar_archivo_relativo(string $rel): void
{
    $rel = str_replace('\\', '/', trim($rel));
    if ($rel === '' || str_contains($rel, '..')) {
        return;
    }
    if (!se_busca_imagen_path_valida($rel) && !se_busca_documento_path_valida($rel)) {
        return;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * @return list<array{name:string,type:string,tmp_name:string,error:int,size:int}>
 */
function se_busca_files_desde_request(string $field = 'foto_imagen'): array
{
    if (empty($_FILES[$field])) {
        return [];
    }

    $files = $_FILES[$field];
    if (!is_array($files['name'] ?? null)) {
        if (($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }

        return [[
            'name' => (string) ($files['name'] ?? ''),
            'type' => (string) ($files['type'] ?? ''),
            'tmp_name' => (string) ($files['tmp_name'] ?? ''),
            'error' => (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($files['size'] ?? 0),
        ]];
    }

    $out = [];
    foreach ($files['name'] as $i => $name) {
        $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => (string) $name,
            'type' => (string) ($files['type'][$i] ?? ''),
            'tmp_name' => (string) ($files['tmp_name'][$i] ?? ''),
            'error' => $error,
            'size' => (int) ($files['size'][$i] ?? 0),
        ];
    }

    return $out;
}

function se_busca_guardar_imagenes(PDO $pdo, int $idAviso, array $urlsDb): void
{
    if ($idAviso <= 0 || $urlsDb === []) {
        return;
    }

    $st = $pdo->prepare(
        "INSERT INTO se_busca_aviso_imagen (id_aviso, url_imagen, orden, estado)
         VALUES (?, ?, ?, 'activo')"
    );
    foreach (array_values($urlsDb) as $i => $url) {
        $url = trim((string) $url);
        if ($url === '' || !se_busca_imagen_path_valida($url)) {
            continue;
        }
        $st->execute([$idAviso, $url, $i + 1]);
    }
}

function se_busca_imagen_url_publica(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '/img/imagen-no-disponible.webp';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    return '/' . ltrim(str_replace('\\', '/', $path), '/');
}

/**
 * @param list<int> $ids
 * @return array<int, list<string>>
 */
function se_busca_imagenes_por_avisos(PDO $pdo, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        "SELECT id_aviso, url_imagen
         FROM se_busca_aviso_imagen
         WHERE id_aviso IN ($placeholders) AND estado = 'activo'
         ORDER BY orden ASC, id_imagen ASC"
    );
    $st->execute($ids);

    $out = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $id = (int) ($row['id_aviso'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $out[$id][] = se_busca_imagen_url_publica((string) ($row['url_imagen'] ?? ''));
    }

    return $out;
}

function se_busca_public_url(int $idAviso, ?string $baseUrl = null, ?string $slug = null): string
{
    $idAviso = max(1, $idAviso);
    $slug = trim((string) $slug);
    if ($slug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        $path = '/se-busca/' . rawurlencode($slug);
    } else {
        $path = '/se-busca/' . $idAviso;
    }
    if ($baseUrl !== null && $baseUrl !== '') {
        return rtrim($baseUrl, '/') . $path;
    }

    return $path;
}

/**
 * @param array<string,mixed> $row
 * @param list<string>|null $imagenesUrls
 * @return array<string,mixed>
 */
function se_busca_fila_publica(array $row, ?array $imagenesUrls = null, bool $incluirDocumento = false): array
{
    $tipo = (string) ($row['tipo'] ?? '');
    $meta = se_busca_tipos()[$tipo] ?? ['label' => $tipo, 'icon' => 'fa-magnifying-glass', 'color' => '#6b7280'];
    $img = '';
    if ($imagenesUrls !== null && $imagenesUrls !== []) {
        $img = (string) $imagenesUrls[0];
    }
    if ($img === '') {
        $img = se_busca_imagen_url_publica('');
    }
    if ($imagenesUrls === null) {
        $imagenesUrls = [$img];
    }
    $fecha = (string) ($row['fecha_publicacion'] ?? $row['fecha_registro'] ?? '');
    $fechaFmt = $fecha !== '' ? date('d/m/Y H:i', strtotime($fecha)) : '';
    $wa = se_busca_normalizar_whatsapp((string) ($row['whatsapp_contacto'] ?? ''));
    $tieneRec = (int) ($row['tiene_recompensa'] ?? 0) === 1;
    $monto = $row['recompensa_monto'] !== null && $row['recompensa_monto'] !== ''
        ? (float) $row['recompensa_monto']
        : null;

    $out = [
        'id_aviso' => (int) ($row['id_aviso'] ?? 0),
        'slug' => (string) ($row['slug'] ?? ''),
        'tipo' => $tipo,
        'tipo_label' => $meta['label'],
        'tipo_icon' => $meta['icon'],
        'tipo_color' => $meta['color'],
        'titulo' => (string) ($row['titulo'] ?? ''),
        'nombre_buscado' => (string) ($row['nombre_buscado'] ?? ''),
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'edad_aprox' => (string) ($row['edad_aprox'] ?? ''),
        'sexo' => (string) ($row['sexo'] ?? ''),
        'rasgos' => (string) ($row['rasgos'] ?? ''),
        'especie' => (string) ($row['especie'] ?? ''),
        'raza' => (string) ($row['raza'] ?? ''),
        'color' => (string) ($row['color'] ?? ''),
        'tamanio' => (string) ($row['tamanio'] ?? ''),
        'fecha_extravio' => (string) ($row['fecha_extravio'] ?? ''),
        'fecha_extravio_fmt' => !empty($row['fecha_extravio'])
            ? date('d/m/Y', strtotime((string) $row['fecha_extravio']))
            : '',
        'direccion_referencia' => (string) ($row['direccion_referencia'] ?? ''),
        'latitud' => (float) ($row['latitud'] ?? 0),
        'longitud' => (float) ($row['longitud'] ?? 0),
        'url_imagen' => $imagenesUrls[0] ?? $img,
        'imagenes' => $imagenesUrls,
        'tiene_recompensa' => $tieneRec,
        'recompensa_monto' => $monto,
        'recompensa_detalle' => (string) ($row['recompensa_detalle'] ?? ''),
        'whatsapp_contacto' => $wa,
        'whatsapp_link' => se_busca_whatsapp_link($wa),
        'estado' => (string) ($row['estado'] ?? ''),
        'estado_label' => se_busca_estado_label((string) ($row['estado'] ?? '')),
        'visitas' => (int) ($row['visitas'] ?? 0),
        'fecha_publicacion' => $fecha,
        'fecha_publicacion_fmt' => $fechaFmt,
        'url' => se_busca_public_url(
            (int) ($row['id_aviso'] ?? 0),
            null,
            (string) ($row['slug'] ?? '')
        ),
    ];

    if ($incluirDocumento) {
        $doc = trim((string) ($row['url_documento_policial'] ?? ''));
        $out['url_documento_policial'] = $doc;
        $out['documento_url'] = se_busca_documento_url_segura($doc);
        $out['tiene_documento'] = $doc !== '' && se_busca_documento_path_valida($doc);
    }

    return $out;
}

/**
 * @param array<string,mixed> $row
 * @param list<string>|null $imagenesUrls
 * @return array<string,mixed>
 */
function se_busca_fila_cuenta(array $row, ?array $imagenesUrls = null): array
{
    $base = se_busca_fila_publica($row, $imagenesUrls, true);
    $base['motivo_rechazo'] = (string) ($row['motivo_rechazo'] ?? '');
    $base['fecha_registro'] = (string) ($row['fecha_registro'] ?? '');
    $base['fecha_registro_fmt'] = $base['fecha_registro'] !== ''
        ? date('d/m/Y H:i', strtotime($base['fecha_registro']))
        : '';

    return $base;
}

function se_busca_invalidar_cache(): void
{
    if (!function_exists('cache_delete_prefix')) {
        require_once __DIR__ . '/cache_helper.php';
    }
    cache_delete_prefix('se_busca_list_');
}

/**
 * @return array<string,mixed>|null
 */
function se_busca_por_id_publicado(PDO $pdo, int $idAviso): ?array
{
    if ($idAviso <= 0) {
        return null;
    }

    $st = $pdo->prepare(
        "SELECT * FROM se_busca_aviso
         WHERE id_aviso = ? AND estado = 'publicado'
         LIMIT 1"
    );
    $st->execute([$idAviso]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $imagenesLote = se_busca_imagenes_por_avisos($pdo, [$idAviso]);

    return se_busca_fila_publica($row, $imagenesLote[$idAviso] ?? null, false);
}

/**
 * @return array<string,mixed>|null
 */
function se_busca_por_ref_publicado(PDO $pdo, string $ref): ?array
{
    $ref = trim($ref);
    if ($ref === '') {
        return null;
    }

    if (ctype_digit($ref)) {
        return se_busca_por_id_publicado($pdo, (int) $ref);
    }

    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $ref)) {
        return null;
    }

    $st = $pdo->prepare(
        "SELECT * FROM se_busca_aviso
         WHERE slug = ? AND estado = 'publicado'
         LIMIT 1"
    );
    $st->execute([$ref]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $idAviso = (int) ($row['id_aviso'] ?? 0);
    $imagenesLote = se_busca_imagenes_por_avisos($pdo, [$idAviso]);

    return se_busca_fila_publica($row, $imagenesLote[$idAviso] ?? null, false);
}

function se_busca_format_visitas_label(int $visitas): string
{
    require_once __DIR__ . '/directorio_horario_helper.php';

    return directorio_format_visitas_label($visitas);
}

/** Quién puede publicar avisos: admin o miembro activo de la Comunidad. */
function se_busca_puede_publicar(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rol = strtolower(trim((string) ($stRol->fetchColumn() ?: '')));
    if ($rol === 'admin') {
        return true;
    }
    require_once __DIR__ . '/comunidad_helper.php';

    return comunidad_es_miembro_activo($pdo, $idUsuario);
}
