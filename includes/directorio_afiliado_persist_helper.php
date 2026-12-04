<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/directorio_plan_helper.php';
require_once __DIR__ . '/directorio_social_helper.php';
require_once __DIR__ . '/cache_helper.php';

function directorio_afiliado_persist_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function directorio_afiliado_persist_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    if ($v === '') {
        return $default;
    }
    return (int) $v;
}

function directorio_afiliado_persist_post_float_null(string $key): ?float
{
    if (!array_key_exists($key, $_POST)) {
        return null;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? null : (float) $v;
}

/** id_usuario opcional desde POST (admin); cadena vacía = null. */
function directorio_afiliado_persist_post_id_usuario_opcional(): ?int
{
    if (!array_key_exists('id_usuario', $_POST)) {
        return null;
    }
    $v = trim((string) $_POST['id_usuario']);
    if ($v === '') {
        return null;
    }
    $id = (int) $v;
    return $id > 0 ? $id : null;
}

function directorio_afiliado_persist_validar_usuario(PDO $pdo, ?int $idUsuario): void
{
    if ($idUsuario === null || $idUsuario <= 0) {
        return;
    }
    $st = $pdo->prepare('SELECT 1 FROM usuario WHERE id_usuario = ? LIMIT 1');
    $st->execute([$idUsuario]);
    if (!$st->fetchColumn()) {
        throw new Exception('El usuario seleccionado no existe');
    }
}

function directorio_afiliado_persist_plan_features(PDO $pdo, int $idPlan): array
{
    if ($idPlan <= 0) {
        return directorio_plan_caracteristicas_defaults('gratuito');
    }
    $st = $pdo->prepare('SELECT slug, caracteristicas_json, max_fotos FROM directorio_plan WHERE id_plan = ? LIMIT 1');
    $st->execute([$idPlan]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return directorio_plan_caracteristicas_defaults('gratuito');
    }
    return directorio_plan_caracteristicas($row);
}

function directorio_afiliado_persist_plan_max_fotos(PDO $pdo, int $idPlan): int
{
    if ($idPlan <= 0) {
        return 3;
    }
    $st = $pdo->prepare('SELECT max_fotos FROM directorio_plan WHERE id_plan = ? LIMIT 1');
    $st->execute([$idPlan]);
    return max(1, (int) ($st->fetchColumn() ?: 3));
}

function directorio_afiliado_persist_procesar_imagen(string $field, ?string $actual, string $prefix): ?string
{
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $actual;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error al subir imagen');
    }
    $tmp = $_FILES[$field]['tmp_name'];
    if (!is_uploaded_file($tmp) || $_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new Exception('Imagen no válida o muy grande');
    }
    $info = @getimagesize($tmp);
    if (!$info) {
        throw new Exception('Archivo no es imagen');
    }
    $origen = match ((int) $info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        default => null,
    };
    if (!$origen) {
        throw new Exception('Formato no soportado');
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
    $dir = __DIR__ . '/../img/afiliados';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!function_exists('imagewebp')) {
        throw new Exception('El servidor no soporta conversión WebP');
    }
    $nombre = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.webp';
    if (!imagewebp($lienzo, $dir . '/' . $nombre, 85)) {
        throw new Exception('No se pudo guardar la imagen WebP');
    }
    imagedestroy($origen);
    imagedestroy($lienzo);
    return 'img/afiliados/' . $nombre;
}

function directorio_afiliado_persist_dias_validos(): array
{
    return ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
}

function directorio_afiliado_persist_procesar_galeria_archivo(array $file, string $prefix): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception('Error al subir imagen de galería');
    }
    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp) || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new Exception('Imagen de galería no válida o muy grande');
    }
    $info = @getimagesize($tmp);
    if (!$info) {
        throw new Exception('Archivo no es imagen');
    }
    $origen = match ((int) $info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        default => null,
    };
    if (!$origen) {
        throw new Exception('Formato de galería no soportado');
    }
    $w = (int) $info[0];
    $h = (int) $info[1];
    $max = 1400;
    if ($w > $max) {
        $nh = (int) round($h * ($max / $w));
        $w = $max;
        $h = $nh;
    }
    $lienzo = imagecreatetruecolor($w, $h);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $w, $h, (int) $info[0], (int) $info[1]);
    $dir = __DIR__ . '/../img/afiliados/galeria';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!function_exists('imagewebp')) {
        throw new Exception('El servidor no soporta conversión WebP');
    }
    $nombre = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.webp';
    if (!imagewebp($lienzo, $dir . '/' . $nombre, 85)) {
        throw new Exception('No se pudo guardar la imagen WebP');
    }
    imagedestroy($origen);
    imagedestroy($lienzo);
    return 'img/afiliados/galeria/' . $nombre;
}

function directorio_afiliado_persist_eliminar_archivo_galeria(?string $url): void
{
    if ($url === null || $url === '') {
        return;
    }
    if (!preg_match('#^img/afiliados/galeria/[A-Za-z0-9._-]+\.webp$#', $url)) {
        return;
    }
    $ruta = realpath(__DIR__ . '/../' . $url);
    $base = realpath(__DIR__ . '/../img/afiliados/galeria');
    if ($ruta && $base && str_starts_with($ruta, $base) && is_file($ruta)) {
        @unlink($ruta);
    }
}

function directorio_afiliado_touch_actualizacion(PDO $pdo, int $idAfiliado): void
{
    if ($idAfiliado <= 0) {
        return;
    }
    $pdo->prepare('UPDATE directorio_afiliados SET fecha_actualizacion = NOW() WHERE id_afiliado = ?')
        ->execute([$idAfiliado]);
}

function directorio_afiliado_persist_invalidar_cache(): void
{
    cache_invalidate_directorio_afiliado_related();
}

/**
 * @param array<string,mixed>|null $existente Fila actual (modo cuenta update)
 * @return array{ok: true, id_afiliado: int, msg: string}
 */
function directorio_afiliado_persist_guardar(PDO $pdo, array $opts = [], ?array $existente = null): array
{
    $modoCuenta = !empty($opts['modo_cuenta']);
    $idUsuarioForzado = isset($opts['id_usuario']) ? (int) $opts['id_usuario'] : 0;

    $id = directorio_afiliado_persist_post_int('id_afiliado', 0);
    $crearNuevo = !empty($opts['crear']) && $id <= 0;
    if ($modoCuenta && $id <= 0 && !$crearNuevo) {
        throw new Exception('ID de negocio requerido');
    }
    if ($modoCuenta && $crearNuevo && $idUsuarioForzado <= 0) {
        throw new Exception('Usuario requerido para crear negocio');
    }

    $nombre = directorio_afiliado_persist_post_str('nombre_comercial', '') ?? '';
    if ($nombre === '') {
        throw new Exception('Nombre comercial requerido');
    }

    $slug = directorio_afiliado_persist_post_str('slug', '') ?? '';
    if ($modoCuenta) {
        if ($id > 0 && $existente) {
            $slug = trim((string) ($existente['slug'] ?? ''));
            if ($slug === '') {
                $slug = directorio_slug_unico($pdo, $nombre, $id);
            }
        } else {
            $slug = directorio_slug_unico($pdo, $nombre, null);
        }
    } elseif ($slug === '') {
        $slug = directorio_slug_unico($pdo, $nombre, $id > 0 ? $id : null);
    } else {
        try {
            $slug = directorio_afiliado_slug_validar($pdo, $slug, $id > 0 ? $id : null);
        } catch (InvalidArgumentException $e) {
            throw new Exception($e->getMessage());
        }
    }

    $idPlan = directorio_afiliado_persist_post_int('id_plan', (int) ($existente['id_plan'] ?? 1));
    if ($modoCuenta && $existente) {
        $idPlan = (int) ($existente['id_plan'] ?? $idPlan);
    }
    if ($idPlan <= 0) {
        $idPlan = 1;
    }
    $planFeatures = directorio_afiliado_persist_plan_features($pdo, $idPlan);

    $logoActual = directorio_afiliado_persist_post_str('logotipo_actual');
    $portadaActual = directorio_afiliado_persist_post_str('portada_actual');
    $logo = !empty($planFeatures['logotipo'])
        ? directorio_afiliado_persist_procesar_imagen('logotipo', $logoActual, 'af_logo')
        : $logoActual;
    $portada = !empty($planFeatures['portada'])
        ? directorio_afiliado_persist_procesar_imagen('imagen_portada', $portadaActual, 'af_port')
        : $portadaActual;

    $idRubro = directorio_afiliado_persist_post_int('id_rubro', 0);
    if ($idRubro <= 0) {
        throw new Exception('El rubro es obligatorio');
    }
    $idDepartamento = directorio_afiliado_persist_post_int('id_departamento', 0);
    $idProvincia = directorio_afiliado_persist_post_int('id_provincia', 0);
    $idDistrito = directorio_afiliado_persist_post_int('id_distrito', 0);

    if ($modoCuenta) {
        $recomendado = (int) ($existente['recomendado'] ?? 0);
        $destacado = (int) ($existente['destacado'] ?? 0);
        $verificado = (int) ($existente['verificado'] ?? 0);
        $estado = 'activo';
    } else {
        $recomendado = directorio_afiliado_persist_post_int('recomendado', directorio_afiliado_persist_post_int('destacado', 0)) ? 1 : 0;
        $destacado = $recomendado;
        $verificado = directorio_afiliado_persist_post_int('verificado', 0);
        $estado = directorio_afiliado_persist_post_str('estado', 'pendiente') ?? 'pendiente';
    }

    $direccion = !empty($planFeatures['ubicacion']) ? directorio_afiliado_persist_post_str('direccion') : null;
    $latitud = !empty($planFeatures['ubicacion']) || !empty($planFeatures['mapa'])
        ? directorio_afiliado_persist_post_float_null('latitud')
        : null;
    $longitud = !empty($planFeatures['ubicacion']) || !empty($planFeatures['mapa'])
        ? directorio_afiliado_persist_post_float_null('longitud')
        : null;
    $detalle = !empty($planFeatures['perfil']) ? directorio_afiliado_persist_post_str('detalle') : null;
    $etiquetas = (!$modoCuenta || !empty($planFeatures['datos_principales']))
        ? directorio_afiliado_persist_post_str('etiquetas')
        : null;
    if (!empty($planFeatures['datos_principales'])) {
        $razonSocial = directorio_afiliado_persist_post_str('razon_social');
        $ruc = directorio_afiliado_persist_post_str('ruc');
    } elseif ($existente) {
        $razonSocial = trim((string) ($existente['razon_social'] ?? '')) ?: null;
        $ruc = trim((string) ($existente['ruc'] ?? '')) ?: null;
    } else {
        $razonSocial = null;
        $ruc = null;
    }
    if (!empty($planFeatures['whatsapp_celular'])) {
        $whatsapp = directorio_afiliado_persist_post_str('whatsapp');
        $celular = directorio_afiliado_persist_post_str('celular');
    } elseif ($existente) {
        $whatsapp = trim((string) ($existente['whatsapp'] ?? '')) ?: null;
        $celular = trim((string) ($existente['celular'] ?? '')) ?: null;
    } else {
        $whatsapp = null;
        $celular = null;
    }
    $correo = (!$modoCuenta || !empty($planFeatures['datos_contacto']))
        ? directorio_afiliado_persist_post_str('correo')
        : null;
    $facebook = !empty($planFeatures['datos_contacto']) ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('facebook')) : null;
    $instagram = !empty($planFeatures['datos_contacto']) ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('instagram')) : null;
    $tiktok = !empty($planFeatures['datos_contacto']) ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('tiktok')) : null;
    $youtube = !empty($planFeatures['datos_contacto']) ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('youtube')) : null;
    $linkedin = !empty($planFeatures['datos_contacto']) ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('linkedin')) : null;
    $enlaceExterno = (!$modoCuenta || !empty($planFeatures['datos_contacto']))
        ? directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('enlace_externo'))
        : null;

    $idUsuarioFinal = null;
    if ($modoCuenta) {
        if ($crearNuevo && $idUsuarioForzado > 0) {
            $idUsuarioFinal = $idUsuarioForzado;
        } elseif ($existente) {
            $idUsuarioExistente = (int) ($existente['id_usuario'] ?? 0);
            $idUsuarioFinal = $idUsuarioExistente > 0 ? $idUsuarioExistente : null;
        }
    } else {
        $idUsuarioFinal = directorio_afiliado_persist_post_id_usuario_opcional();
        directorio_afiliado_persist_validar_usuario($pdo, $idUsuarioFinal);
    }

    $data = [
        $razonSocial,
        $ruc,
        $slug,
        $idRubro > 0 ? $idRubro : null,
        $idPlan,
        $idDepartamento > 0 ? $idDepartamento : null,
        $idProvincia > 0 ? $idProvincia : null,
        $idDistrito > 0 ? $idDistrito : null,
        $direccion,
        $latitud,
        $longitud,
        $detalle,
        $logo,
        $portada,
        $whatsapp,
        $celular,
        $correo,
        $facebook,
        $instagram,
        $tiktok,
        $youtube,
        $linkedin,
        $enlaceExterno,
        $recomendado,
        $destacado,
        $verificado,
        $estado,
        directorio_afiliado_persist_post_str('meta_titulo'),
        directorio_afiliado_persist_post_str('meta_descripcion'),
        $etiquetas,
    ];

    if ($id > 0) {
        if ($modoCuenta) {
            $pdo->prepare(
                'UPDATE directorio_afiliados SET nombre_comercial=?,razon_social=?,ruc=?,slug=?,id_rubro=?,id_plan=?,id_departamento=?,id_provincia=?,id_distrito=?,direccion=?,latitud=?,longitud=?,detalle=?,logotipo=?,imagen_portada=?,whatsapp=?,celular=?,correo=?,facebook=?,instagram=?,tiktok=?,youtube=?,linkedin=?,enlace_externo=?,recomendado=?,destacado=?,verificado=?,estado=?,meta_titulo=?,meta_descripcion=?,etiquetas=? WHERE id_afiliado=?'
            )->execute([$nombre, ...$data, $id]);
        } else {
            $pdo->prepare(
                'UPDATE directorio_afiliados SET nombre_comercial=?,razon_social=?,ruc=?,slug=?,id_rubro=?,id_plan=?,id_departamento=?,id_provincia=?,id_distrito=?,direccion=?,latitud=?,longitud=?,detalle=?,logotipo=?,imagen_portada=?,whatsapp=?,celular=?,correo=?,facebook=?,instagram=?,tiktok=?,youtube=?,linkedin=?,enlace_externo=?,recomendado=?,destacado=?,verificado=?,estado=?,meta_titulo=?,meta_descripcion=?,etiquetas=?,id_usuario=? WHERE id_afiliado=?'
            )->execute([$nombre, ...$data, $idUsuarioFinal, $id]);
        }
        $idRet = $id;
    } else {
        array_unshift($data, $nombre);
        $pdo->prepare(
            'INSERT INTO directorio_afiliados (nombre_comercial,razon_social,ruc,slug,id_rubro,id_plan,id_departamento,id_provincia,id_distrito,direccion,latitud,longitud,detalle,logotipo,imagen_portada,whatsapp,celular,correo,facebook,instagram,tiktok,youtube,linkedin,enlace_externo,recomendado,destacado,verificado,estado,meta_titulo,meta_descripcion,etiquetas,id_usuario) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([...$data, $idUsuarioFinal]);
        $idRet = (int) $pdo->lastInsertId();
    }

    directorio_afiliado_touch_actualizacion($pdo, $idRet);
    directorio_afiliado_persist_invalidar_cache();
    return ['ok' => true, 'id_afiliado' => $idRet, 'msg' => 'Guardado correctamente'];
}
