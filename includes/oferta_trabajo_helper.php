<?php
declare(strict_types=1);

require_once __DIR__ . '/producto_slug_helper.php';
require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/cache_helper.php';

const OFERTA_TRABAJO_TITULO_MAX = 200;
const OFERTA_TRABAJO_DESC_MAX = 8000;
const OFERTA_TRABAJO_REQ_MAX = 4000;

/** @return list<string> */
function oferta_trabajo_modalidades(): array
{
    return ['presencial', 'remoto', 'hibrido'];
}

/** @return list<string> */
function oferta_trabajo_tipos_contrato(): array
{
    return ['tiempo_completo', 'medio_tiempo', 'temporal', 'practicas'];
}

/** @return list<string> */
function oferta_trabajo_salario_tipos(): array
{
    return ['rango', 'fijo', 'a_convenir', 'no_mostrar'];
}

/** @return list<string> */
function oferta_trabajo_estados(): array
{
    return ['publicado', 'cerrado', 'oculto'];
}

function oferta_trabajo_label_modalidad(string $modalidad): string
{
    return match ($modalidad) {
        'presencial' => 'Presencial',
        'remoto' => 'Remoto',
        'hibrido' => 'Híbrido',
        default => ucfirst($modalidad),
    };
}

function oferta_trabajo_label_contrato(string $tipo): string
{
    return match ($tipo) {
        'tiempo_completo' => 'Tiempo completo',
        'medio_tiempo' => 'Medio tiempo',
        'temporal' => 'Temporal',
        'practicas' => 'Prácticas',
        default => ucfirst(str_replace('_', ' ', $tipo)),
    };
}

function oferta_trabajo_label_salario(array $row): string
{
    $tipo = (string) ($row['salario_tipo'] ?? 'a_convenir');
    return match ($tipo) {
        'no_mostrar' => '',
        'a_convenir' => 'Salario a convenir',
        'fijo' => 'S/ ' . number_format((float) ($row['salario_min'] ?? 0), 2),
        'rango' => 'S/ ' . number_format((float) ($row['salario_min'] ?? 0), 0)
            . ' – S/ ' . number_format((float) ($row['salario_max'] ?? 0), 0),
        default => '',
    };
}

function oferta_trabajo_sanitizar_texto(string $text, int $maxLen): string
{
    $text = trim(strip_tags($text));
    if ($text === '') {
        return '';
    }
    if (mb_strlen($text, 'UTF-8') > $maxLen) {
        $text = mb_substr($text, 0, $maxLen, 'UTF-8');
    }
    return $text;
}

function oferta_trabajo_slug_en_uso(PDO $pdo, string $slug, ?int $excluirId = null): bool
{
    $slug = producto_slug_normalizar($slug);
    if ($slug === '') {
        return false;
    }
    if ($excluirId && $excluirId > 0) {
        $st = $pdo->prepare('SELECT id_oferta FROM oferta_trabajo WHERE slug = ? AND id_oferta != ? LIMIT 1');
        $st->execute([$slug, $excluirId]);
    } else {
        $st = $pdo->prepare('SELECT id_oferta FROM oferta_trabajo WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
    }
    return (bool) $st->fetchColumn();
}

function oferta_trabajo_slug_unico(PDO $pdo, string $titulo, ?int $excluirId = null): string
{
    $base = producto_slug_normalizar($titulo);
    if ($base === '') {
        $base = 'empleo';
    }
    $slug = $base;
    $n = 1;
    while (oferta_trabajo_slug_en_uso($pdo, $slug, $excluirId)) {
        $slug = $base . '-' . $n;
        $n++;
    }
    return $slug;
}

function oferta_trabajo_public_url(string $slug, ?string $baseUrl = null): string
{
    $slug = trim($slug);
    $path = '/empleo?slug=' . rawurlencode($slug);
    if ($baseUrl === null || $baseUrl === '') {
        return $path;
    }
    return rtrim($baseUrl, '/') . $path;
}

function oferta_trabajo_imagen_url(?string $path): string
{
    return directorio_imagen_url($path);
}

function oferta_trabajo_imagen_path_valida(string $path): bool
{
    $path = trim($path);
    if ($path === '') {
        return false;
    }
    return (bool) preg_match('#^img/ofertas_trabajo/[a-zA-Z0-9._-]+\.webp$#', $path);
}

function oferta_trabajo_imagen_dir_abs(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'ofertas_trabajo';
}

function oferta_trabajo_eliminar_imagen(?string $path): void
{
    $path = trim((string) $path);
    if (!oferta_trabajo_imagen_path_valida($path)) {
        return;
    }
    $base = realpath(oferta_trabajo_imagen_dir_abs());
    if (!$base) {
        return;
    }
    $full = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($full && str_starts_with($full, $base) && is_file($full)) {
        @unlink($full);
    }
}

function oferta_trabajo_procesar_imagen(string $field, ?string $actual): ?string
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
    $dir = oferta_trabajo_imagen_dir_abs();
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($origen);
        imagedestroy($lienzo);
        throw new RuntimeException('No se pudo crear directorio de imágenes');
    }
    $nombre = 'ot_' . time() . '_' . bin2hex(random_bytes(4)) . '.webp';
    $ruta = $dir . DIRECTORY_SEPARATOR . $nombre;
    if (!imagewebp($lienzo, $ruta, 85)) {
        imagedestroy($origen);
        imagedestroy($lienzo);
        throw new RuntimeException('No se pudo guardar la imagen WebP');
    }
    imagedestroy($origen);
    imagedestroy($lienzo);
    return 'img/ofertas_trabajo/' . $nombre;
}

function oferta_trabajo_where_publico(): string
{
    return "o.estado = 'publicado'
            AND (o.fecha_cierre IS NULL OR o.fecha_cierre >= NOW())";
}

function oferta_trabajo_select_base(): string
{
    return "SELECT o.*,
            c.nombre AS categoria_nombre, c.slug AS categoria_slug,
            a.nombre_comercial, a.slug AS afiliado_slug, a.logotipo
            FROM oferta_trabajo o
            LEFT JOIN oferta_trabajo_categoria c ON c.id_categoria = o.id_categoria
            LEFT JOIN directorio_afiliados a ON a.id_afiliado = o.id_afiliado";
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function oferta_trabajo_formatear_lista(array $row): array
{
    $id = (int) ($row['id_oferta'] ?? 0);
    $slug = (string) ($row['slug'] ?? '');
    return [
        'id_oferta' => $id,
        'id_afiliado' => (int) ($row['id_afiliado'] ?? 0),
        'id_categoria' => (int) ($row['id_categoria'] ?? 0) ?: null,
        'titulo' => (string) ($row['titulo'] ?? ''),
        'slug' => $slug,
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'requisitos' => (string) ($row['requisitos'] ?? ''),
        'empresa_nombre' => (string) ($row['empresa_nombre'] ?? ''),
        'modalidad' => (string) ($row['modalidad'] ?? ''),
        'modalidad_label' => oferta_trabajo_label_modalidad((string) ($row['modalidad'] ?? '')),
        'tipo_contrato' => (string) ($row['tipo_contrato'] ?? ''),
        'tipo_contrato_label' => oferta_trabajo_label_contrato((string) ($row['tipo_contrato'] ?? '')),
        'salario_tipo' => (string) ($row['salario_tipo'] ?? ''),
        'salario_min' => $row['salario_min'] ?? null,
        'salario_max' => $row['salario_max'] ?? null,
        'salario_label' => oferta_trabajo_label_salario($row),
        'ubicacion' => (string) ($row['ubicacion'] ?? ''),
        'contacto_email' => (string) ($row['contacto_email'] ?? ''),
        'contacto_telefono' => (string) ($row['contacto_telefono'] ?? ''),
        'contacto_whatsapp' => (string) ($row['contacto_whatsapp'] ?? ''),
        'estado' => (string) ($row['estado'] ?? ''),
        'visitas' => (int) ($row['visitas'] ?? 0),
        'fecha_registro' => (string) ($row['fecha_registro'] ?? ''),
        'fecha_cierre' => (string) ($row['fecha_cierre'] ?? ''),
        'categoria_nombre' => (string) ($row['categoria_nombre'] ?? ''),
        'categoria_slug' => (string) ($row['categoria_slug'] ?? ''),
        'nombre_comercial' => (string) ($row['nombre_comercial'] ?? ''),
        'afiliado_slug' => (string) ($row['afiliado_slug'] ?? ''),
        'afiliado_url' => directorio_afiliado_public_url((string) ($row['afiliado_slug'] ?? '')),
        'url_imagen' => oferta_trabajo_imagen_url($row['url_imagen'] ?? null),
        'url_imagen_path' => (string) ($row['url_imagen'] ?? ''),
        'url' => oferta_trabajo_public_url($slug),
    ];
}

function oferta_trabajo_invalidar_cache(): void
{
    if (function_exists('cache_delete_prefix')) {
        cache_delete_prefix('ofertas_trabajo:');
    }
}

function oferta_trabajo_format_visitas_label(int $visitas): string
{
    return directorio_format_visitas_label($visitas);
}

function oferta_trabajo_parse_fecha_cierre(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $value, new DateTimeZone('America/Lima'));
    if (!$dt) {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone('America/Lima'));
    }
    if (!$dt) {
        return null;
    }
    return $dt->format('Y-m-d') . ' 23:59:59';
}

/**
 * @param array<string,mixed> $post
 * @return array<string,mixed>
 */
function oferta_trabajo_normalizar_campos(array $post, bool $esAdmin = false): array
{
    $titulo = oferta_trabajo_sanitizar_texto((string) ($post['titulo'] ?? ''), OFERTA_TRABAJO_TITULO_MAX);
    $descripcion = oferta_trabajo_sanitizar_texto((string) ($post['descripcion'] ?? ''), OFERTA_TRABAJO_DESC_MAX);
    $requisitos = oferta_trabajo_sanitizar_texto((string) ($post['requisitos'] ?? ''), OFERTA_TRABAJO_REQ_MAX);
    $modalidad = (string) ($post['modalidad'] ?? 'presencial');
    if (!in_array($modalidad, oferta_trabajo_modalidades(), true)) {
        $modalidad = 'presencial';
    }
    $tipoContrato = (string) ($post['tipo_contrato'] ?? 'tiempo_completo');
    if (!in_array($tipoContrato, oferta_trabajo_tipos_contrato(), true)) {
        $tipoContrato = 'tiempo_completo';
    }
    $salarioTipo = (string) ($post['salario_tipo'] ?? 'a_convenir');
    if (!in_array($salarioTipo, oferta_trabajo_salario_tipos(), true)) {
        $salarioTipo = 'a_convenir';
    }
    $salarioMin = isset($post['salario_min']) && $post['salario_min'] !== ''
        ? max(0, (float) $post['salario_min']) : null;
    $salarioMax = isset($post['salario_max']) && $post['salario_max'] !== ''
        ? max(0, (float) $post['salario_max']) : null;
    if ($salarioTipo === 'fijo') {
        $salarioMax = $salarioMin;
    }
    if ($salarioTipo === 'a_convenir' || $salarioTipo === 'no_mostrar') {
        $salarioMin = null;
        $salarioMax = null;
    }
    $estado = (string) ($post['estado'] ?? 'publicado');
    if (!in_array($estado, oferta_trabajo_estados(), true)) {
        $estado = 'publicado';
    }
    if (!$esAdmin && $estado === 'oculto') {
        $estado = 'publicado';
    }
    return [
        'titulo' => $titulo,
        'descripcion' => $descripcion,
        'requisitos' => $requisitos,
        'id_categoria' => max(0, (int) ($post['id_categoria'] ?? 0)) ?: null,
        'empresa_nombre' => oferta_trabajo_sanitizar_texto((string) ($post['empresa_nombre'] ?? ''), 150),
        'modalidad' => $modalidad,
        'tipo_contrato' => $tipoContrato,
        'salario_tipo' => $salarioTipo,
        'salario_min' => $salarioMin,
        'salario_max' => $salarioMax,
        'ubicacion' => oferta_trabajo_sanitizar_texto((string) ($post['ubicacion'] ?? ''), 255),
        'id_distrito' => max(0, (int) ($post['id_distrito'] ?? 0)) ?: null,
        'contacto_email' => filter_var(trim((string) ($post['contacto_email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: null,
        'contacto_telefono' => preg_replace('/[^\d+\-\s]/', '', trim((string) ($post['contacto_telefono'] ?? ''))) ?: null,
        'contacto_whatsapp' => preg_replace('/[^\d]/', '', trim((string) ($post['contacto_whatsapp'] ?? ''))) ?: null,
        'fecha_cierre' => oferta_trabajo_parse_fecha_cierre($post['fecha_cierre'] ?? null),
        'estado' => $estado,
    ];
}

/**
 * @return array{visitas:int,registrada:bool}|null
 */
function oferta_trabajo_registrar_visita(PDO $pdo, int $idOferta, ?int $idUsuario): ?array
{
    require_once __DIR__ . '/visita_helper.php';

    if ($idOferta <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT visitas FROM oferta_trabajo WHERE id_oferta = ? AND estado = ? LIMIT 1'
    );
    $stmt->execute([$idOferta, 'publicado']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $ip = visita_cliente_ip();
    $visitasActuales = (int) ($row['visitas'] ?? 0);

    if (oferta_trabajo_tiene_visita_reciente($pdo, $idOferta, $idUsuario, $ip)) {
        return ['visitas' => $visitasActuales, 'registrada' => false];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE oferta_trabajo SET visitas = visitas + 1 WHERE id_oferta = ?')
            ->execute([$idOferta]);
        $pdo->prepare(
            'INSERT INTO oferta_trabajo_visita_historial (id_oferta, id_usuario, ip, fecha_visita)
             VALUES (?, ?, ?, NOW())'
        )->execute([$idOferta, $idUsuario, $ip]);
        $visitas = (int) $pdo->query(
            'SELECT visitas FROM oferta_trabajo WHERE id_oferta = ' . (int) $idOferta
        )->fetchColumn();
        $pdo->commit();
        return ['visitas' => $visitas, 'registrada' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function oferta_trabajo_tiene_visita_reciente(
    PDO $pdo,
    int $idOferta,
    ?int $idUsuario,
    string $ip,
    int $intervaloMin = 5
): bool {
    if ($idOferta <= 0) {
        return false;
    }
    $intervaloMin = max(1, $intervaloMin);

    if ($idUsuario !== null && $idUsuario > 0) {
        $st = $pdo->prepare(
            'SELECT 1 FROM oferta_trabajo_visita_historial
             WHERE id_oferta = ? AND id_usuario = ?
               AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $st->execute([$idOferta, $idUsuario, $intervaloMin]);
        return (bool) $st->fetchColumn();
    }

    if ($ip === '') {
        return false;
    }
    $st = $pdo->prepare(
        'SELECT 1 FROM oferta_trabajo_visita_historial
         WHERE id_oferta = ? AND ip = ?
           AND fecha_visita >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         LIMIT 1'
    );
    $st->execute([$idOferta, $ip, $intervaloMin]);
    return (bool) $st->fetchColumn();
}

function oferta_trabajo_categorias_activas(PDO $pdo): array
{
    return $pdo->query(
        "SELECT id_categoria, nombre, slug FROM oferta_trabajo_categoria
         WHERE estado = 'activo' ORDER BY nombre ASC"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @param array<string,mixed> $post
 * @return array{ok:bool,msg?:string,id_oferta?:int}
 */
function oferta_trabajo_guardar(
    PDO $pdo,
    array $post,
    int $idAfiliado,
    int $idUsuario,
    bool $esAdmin,
    ?int $idOfertaScope = null
): array {
    require_once __DIR__ . '/directorio_publicacion_helper.php';
    require_once __DIR__ . '/comunidad_helper.php';

    $afiliado = null;
    if ($idAfiliado > 0) {
        if ($esAdmin) {
            $afiliado = directorio_publicacion_afiliado_activo($pdo, $idAfiliado);
            if (!$afiliado) {
                // Admin puede asociar también a pendiente.
                $stAf = $pdo->prepare(
                    "SELECT id_afiliado, nombre_comercial, slug, logotipo, estado
                     FROM directorio_afiliados
                     WHERE id_afiliado = ? AND estado IN ('activo','pendiente')
                     LIMIT 1"
                );
                $stAf->execute([$idAfiliado]);
                $afiliado = $stAf->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        } else {
            $owned = directorio_afiliado_por_usuario_e_id($pdo, $idUsuario, $idAfiliado);
            $estadoAf = strtolower((string) ($owned['estado'] ?? ''));
            if (!$owned || !in_array($estadoAf, ['activo', 'pendiente'], true)) {
                return ['ok' => false, 'msg' => 'Negocio no válido o no disponible'];
            }
            $afiliado = $owned;
        }
    } elseif (!$esAdmin && !comunidad_es_miembro_activo($pdo, $idUsuario)) {
        return ['ok' => false, 'msg' => 'Debes ser miembro de la Comunidad o indicar un negocio del directorio'];
    }

    $id = max(0, (int) ($post['id_oferta'] ?? 0));
    if ($idOfertaScope !== null && $id > 0 && $id !== $idOfertaScope) {
        return ['ok' => false, 'msg' => 'No autorizado'];
    }

    $campos = oferta_trabajo_normalizar_campos($post, $esAdmin);
    if ($campos['titulo'] === '') {
        return ['ok' => false, 'msg' => 'El título es obligatorio'];
    }
    if ($campos['descripcion'] === '') {
        return ['ok' => false, 'msg' => 'La descripción es obligatoria'];
    }
    if ($campos['empresa_nombre'] === '' && $afiliado) {
        $campos['empresa_nombre'] = (string) ($afiliado['nombre_comercial'] ?? '');
    }
    if ($campos['empresa_nombre'] === '') {
        return ['ok' => false, 'msg' => 'Indica el nombre de la empresa'];
    }

    $idAfiliadoDb = $idAfiliado > 0 ? $idAfiliado : null;

    $imagenActual = trim((string) ($post['url_imagen_actual'] ?? ''));
    $oldImg = null;
    if ($id > 0) {
        $stOld = $pdo->prepare('SELECT id_afiliado, id_usuario, url_imagen, slug FROM oferta_trabajo WHERE id_oferta = ? LIMIT 1');
        $stOld->execute([$id]);
        $oldRow = $stOld->fetch(PDO::FETCH_ASSOC);
        if (!$oldRow) {
            return ['ok' => false, 'msg' => 'Oferta no encontrada'];
        }
        if (!$esAdmin) {
            $oldAf = (int) ($oldRow['id_afiliado'] ?? 0);
            $oldUser = (int) ($oldRow['id_usuario'] ?? 0);
            $okOwner = ($oldAf > 0 && $oldAf === $idAfiliado)
                || ($oldAf <= 0 && $oldUser === $idUsuario)
                || ($idAfiliado <= 0 && $oldUser === $idUsuario);
            if (!$okOwner) {
                return ['ok' => false, 'msg' => 'No autorizado'];
            }
        }
        $oldImg = $oldRow['url_imagen'] ?? null;
        $slug = (string) ($oldRow['slug'] ?? '');
        if ($slug === '') {
            $slug = oferta_trabajo_slug_unico($pdo, $campos['titulo'], $id);
        }
    } else {
        $slug = oferta_trabajo_slug_unico($pdo, $campos['titulo'], null);
    }

    try {
        $imagen = oferta_trabajo_procesar_imagen('imagen', $imagenActual !== '' ? $imagenActual : null);
    } catch (RuntimeException $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    if ($id > 0) {
        if ($imagen !== $oldImg && $oldImg) {
            oferta_trabajo_eliminar_imagen((string) $oldImg);
        }
        $pdo->prepare(
            'UPDATE oferta_trabajo SET
                titulo = ?, slug = ?, descripcion = ?, requisitos = ?,
                id_categoria = ?, id_afiliado = ?, empresa_nombre = ?,
                modalidad = ?, tipo_contrato = ?, salario_tipo = ?,
                salario_min = ?, salario_max = ?, ubicacion = ?, id_distrito = ?,
                contacto_email = ?, contacto_telefono = ?, contacto_whatsapp = ?,
                url_imagen = ?, fecha_cierre = ?, estado = ?, fecha_actualizacion = NOW()
             WHERE id_oferta = ?'
        )->execute([
            $campos['titulo'], $slug, $campos['descripcion'], $campos['requisitos'] ?: null,
            $campos['id_categoria'], $idAfiliadoDb, $campos['empresa_nombre'],
            $campos['modalidad'], $campos['tipo_contrato'], $campos['salario_tipo'],
            $campos['salario_min'], $campos['salario_max'], $campos['ubicacion'] ?: null, $campos['id_distrito'],
            $campos['contacto_email'], $campos['contacto_telefono'], $campos['contacto_whatsapp'],
            $imagen, $campos['fecha_cierre'], $campos['estado'], $id,
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO oferta_trabajo (
                titulo, slug, descripcion, requisitos, id_categoria, id_afiliado, id_usuario,
                empresa_nombre, modalidad, tipo_contrato, salario_tipo, salario_min, salario_max,
                ubicacion, id_distrito, contacto_email, contacto_telefono, contacto_whatsapp,
                url_imagen, fecha_cierre, estado
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $campos['titulo'], $slug, $campos['descripcion'], $campos['requisitos'] ?: null,
            $campos['id_categoria'], $idAfiliadoDb, $idUsuario, $campos['empresa_nombre'],
            $campos['modalidad'], $campos['tipo_contrato'], $campos['salario_tipo'],
            $campos['salario_min'], $campos['salario_max'], $campos['ubicacion'] ?: null, $campos['id_distrito'],
            $campos['contacto_email'], $campos['contacto_telefono'], $campos['contacto_whatsapp'],
            $imagen, $campos['fecha_cierre'], $campos['estado'],
        ]);
        $id = (int) $pdo->lastInsertId();
    }

    oferta_trabajo_invalidar_cache();
    return ['ok' => true, 'msg' => 'Oferta guardada', 'id_oferta' => $id];
}

/**
 * Pueden publicar vacantes: admin, miembros activos de la Comunidad
 * o titulares de un negocio registrado en el directorio (activo o pendiente:
 * si el pago/registro está en revisión ya pueden publicar).
 */
function oferta_trabajo_puede_publicar(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    require_once __DIR__ . '/comunidad_helper.php';

    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rol = strtolower(trim((string) ($stRol->fetchColumn() ?: '')));
    if ($rol === 'admin') {
        return true;
    }

    if (comunidad_es_miembro_activo($pdo, $idUsuario)) {
        return true;
    }

    // Negocio registrado: activo o pendiente (pago / alta en revisión).
    try {
        $st = $pdo->prepare(
            "SELECT 1
             FROM directorio_afiliados a
             WHERE a.id_usuario = ?
               AND a.estado IN ('activo', 'pendiente')
             LIMIT 1"
        );
        $st->execute([$idUsuario]);
        if ($st->fetchColumn()) {
            return true;
        }

        // Suscripción de directorio pendiente de activación / cobro.
        $stSus = $pdo->prepare(
            "SELECT 1
             FROM directorio_afiliados a
             INNER JOIN directorio_suscripcion s ON s.id_afiliado = a.id_afiliado
             WHERE a.id_usuario = ?
               AND s.estado = 'pendiente'
             LIMIT 1"
        );
        $stSus->execute([$idUsuario]);
        return (bool) $stSus->fetchColumn();
    } catch (Throwable $e) {
        error_log('oferta_trabajo_puede_publicar: ' . $e->getMessage());
        return false;
    }
}
