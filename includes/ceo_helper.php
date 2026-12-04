<?php
declare(strict_types=1);

/**
 * Perfil /ceo: textos en tabla `ceo_perfil`, imágenes en img/ceo/.
 * Solo el bloque hero (nombre, lead, intro, chips) es editable; el resto de la página es fijo.
 */

require_once __DIR__ . '/image_upload_helper.php';

function ceo_project_root(): string
{
    return dirname(__DIR__);
}

function ceo_img_dir_rel(): string
{
    return 'img/ceo';
}

function ceo_img_dir_fs(): string
{
    return ceo_project_root() . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'ceo';
}

/**
 * @return array{
 *   nombre:string,lead:string,lead_destacado:string,intro:string,intro_destacado:string,
 *   chip1:string,chip2:string,chip3:string
 * }
 */
function ceo_contenido_defaults(): array
{
    return [
        'nombre' => 'Walter Almeyda',
        'lead' => 'Soy chinchano de corazón. Programador de aplicaciones web y móviles.',
        'lead_destacado' => 'Programador de aplicaciones web y móviles',
        'intro' => 'Impulso {titulo_web} porque amo Chincha y creo que el talento local puede construir herramientas de primer nivel. Mi meta es clara: que Chincha sea la primera ciudad tecnológica del país, con un portal hecho aquí, para la gente de aquí.',
        'intro_destacado' => 'primera ciudad tecnológica del país',
        'chip1' => 'Programador de aplicaciones web y móviles',
        'chip2' => 'SISMYPE · soporte de sistemas',
        'chip3' => 'Soporte para más de 500 empresas',
    ];
}

/**
 * @return array{
 *   nombre:string,lead:string,lead_destacado:string,intro:string,intro_destacado:string,
 *   chip1:string,chip2:string,chip3:string
 * }
 */
function ceo_contenido_cargar(PDO $pdo): array
{
    $defaults = ceo_contenido_defaults();
    try {
        $st = $pdo->query(
            'SELECT nombre, lead, lead_destacado, intro, intro_destacado, chip1, chip2, chip3
             FROM ceo_perfil WHERE id = 1 LIMIT 1'
        );
        $row = $st ? $st->fetch(PDO::FETCH_ASSOC) : false;
    } catch (Throwable $e) {
        error_log('ceo_contenido_cargar: ' . $e->getMessage());
        return $defaults;
    }
    if (!$row) {
        return $defaults;
    }
    $out = $defaults;
    foreach (array_keys($defaults) as $k) {
        if (array_key_exists($k, $row) && $row[$k] !== null) {
            $out[$k] = trim((string) $row[$k]);
        }
    }
    if ($out['nombre'] === '') {
        $out['nombre'] = $defaults['nombre'];
    }
    return $out;
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,msg:string}
 */
function ceo_contenido_guardar(PDO $pdo, array $data): array
{
    $defaults = ceo_contenido_defaults();
    $nombre = trim((string) ($data['nombre'] ?? ''));
    if ($nombre === '') {
        return ['ok' => false, 'msg' => 'El nombre es obligatorio.'];
    }

    $campos = [
        'nombre' => mb_substr($nombre, 0, 80),
        'lead' => mb_substr(trim((string) ($data['lead'] ?? '')), 0, 400),
        'lead_destacado' => mb_substr(trim((string) ($data['lead_destacado'] ?? '')), 0, 160),
        'intro' => mb_substr(trim((string) ($data['intro'] ?? '')), 0, 2000),
        'intro_destacado' => mb_substr(trim((string) ($data['intro_destacado'] ?? '')), 0, 200),
        'chip1' => mb_substr(trim((string) ($data['chip1'] ?? '')), 0, 120),
        'chip2' => mb_substr(trim((string) ($data['chip2'] ?? '')), 0, 120),
        'chip3' => mb_substr(trim((string) ($data['chip3'] ?? '')), 0, 120),
    ];
    if ($campos['lead'] === '') {
        $campos['lead'] = $defaults['lead'];
    }
    if ($campos['intro'] === '') {
        $campos['intro'] = $defaults['intro'];
    }

    try {
        $st = $pdo->prepare(
            'INSERT INTO ceo_perfil
              (id, nombre, lead, lead_destacado, intro, intro_destacado, chip1, chip2, chip3, fecha_actualizacion)
             VALUES
              (1, :nombre, :lead, :lead_destacado, :intro, :intro_destacado, :chip1, :chip2, :chip3, NOW())
             ON DUPLICATE KEY UPDATE
              nombre = VALUES(nombre),
              lead = VALUES(lead),
              lead_destacado = VALUES(lead_destacado),
              intro = VALUES(intro),
              intro_destacado = VALUES(intro_destacado),
              chip1 = VALUES(chip1),
              chip2 = VALUES(chip2),
              chip3 = VALUES(chip3),
              fecha_actualizacion = NOW()'
        );
        $st->execute([
            ':nombre' => $campos['nombre'],
            ':lead' => $campos['lead'],
            ':lead_destacado' => $campos['lead_destacado'],
            ':intro' => $campos['intro'],
            ':intro_destacado' => $campos['intro_destacado'],
            ':chip1' => $campos['chip1'],
            ':chip2' => $campos['chip2'],
            ':chip3' => $campos['chip3'],
        ]);
    } catch (Throwable $e) {
        error_log('ceo_contenido_guardar: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo guardar. ¿Ejecutaste la migración apply_ceo_perfil?'];
    }

    return ['ok' => true, 'msg' => 'Datos del CEO guardados.'];
}

function ceo_texto_con_titulo(string $texto, string $tituloWeb): string
{
    return str_replace('{titulo_web}', $tituloWeb, $texto);
}

/**
 * Resalta una frase dentro de un texto (HTML escapado).
 */
function ceo_html_con_destacado(string $textoPlano, string $destacadoPlano): string
{
    $textoEsc = htmlspecialchars($textoPlano, ENT_QUOTES, 'UTF-8');
    $dest = trim($destacadoPlano);
    if ($dest === '') {
        return $textoEsc;
    }
    $destEsc = htmlspecialchars($dest, ENT_QUOTES, 'UTF-8');
    $pos = mb_stripos($textoEsc, $destEsc);
    if ($pos === false) {
        return $textoEsc;
    }
    return preg_replace(
        '/' . preg_quote($destEsc, '/') . '/iu',
        '<strong>' . $destEsc . '</strong>',
        $textoEsc,
        1
    ) ?? $textoEsc;
}

/**
 * @return array{url:string,fs:string}|null
 */
function ceo_perfil_resolver(): ?array
{
    $dir = ceo_img_dir_fs();
    foreach (['perfil.webp', 'perfil.png', 'perfil.jpg', 'perfil.jpeg'] as $name) {
        $fs = $dir . DIRECTORY_SEPARATOR . $name;
        if (is_file($fs)) {
            return [
                'url' => '/' . ceo_img_dir_rel() . '/' . $name,
                'fs' => $fs,
            ];
        }
    }
    return null;
}

function ceo_perfil_preview_url(): string
{
    $p = ceo_perfil_resolver();
    if ($p === null) {
        return '/img/imagen-no-disponible.webp';
    }
    return $p['url'] . '?v=' . (string) filemtime($p['fs']);
}

/**
 * @return list<array{archivo:string,url:string}>
 */
function ceo_galeria_listar(): array
{
    $dir = ceo_img_dir_fs();
    if (!is_dir($dir)) {
        return [];
    }
    $nombres = scandir($dir) ?: [];
    $files = [];
    foreach ($nombres as $name) {
        if (preg_match('/^galeria\d+\.(jpe?g|png|webp)$/i', $name) === 1) {
            $files[] = $name;
        }
    }
    natsort($files);
    $out = [];
    foreach (array_values($files) as $file) {
        $fs = $dir . DIRECTORY_SEPARATOR . $file;
        $url = '/' . ceo_img_dir_rel() . '/' . $file;
        if (is_file($fs)) {
            $url .= '?v=' . (string) filemtime($fs);
        }
        $out[] = [
            'archivo' => $file,
            'url' => $url,
        ];
    }
    return $out;
}

function ceo_galeria_siguiente_nombre(): string
{
    $max = 0;
    foreach (ceo_galeria_listar() as $item) {
        if (preg_match('/^galeria(\d+)\./i', $item['archivo'], $m)) {
            $max = max($max, (int) $m[1]);
        }
    }
    return 'galeria' . ($max + 1) . '.webp';
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,url?:string}
 */
function ceo_perfil_subir(array $file): array
{
    $res = image_upload_procesar_webp_fijo(
        $file,
        ceo_img_dir_rel(),
        'perfil.webp',
        1200,
        5 * 1024 * 1024,
        ceo_project_root()
    );
    if (!$res['ok']) {
        return $res;
    }
    $dir = ceo_img_dir_fs();
    foreach (['perfil.png', 'perfil.jpg', 'perfil.jpeg'] as $old) {
        $p = $dir . DIRECTORY_SEPARATOR . $old;
        if (is_file($p)) {
            @unlink($p);
        }
    }
    return [
        'ok' => true,
        'msg' => 'Foto de perfil actualizada.',
        'url' => ceo_perfil_preview_url(),
    ];
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,item?:array{archivo:string,url:string},galeria?:list<array{archivo:string,url:string}>}
 */
function ceo_galeria_subir_uno(array $file): array
{
    $nombre = ceo_galeria_siguiente_nombre();
    $tmpRes = image_upload_procesar(
        $file,
        ceo_img_dir_rel() . '/',
        'ceo_gal_',
        1600,
        5 * 1024 * 1024,
        ceo_project_root()
    );
    if (!$tmpRes['ok'] || empty($tmpRes['db_url'])) {
        return ['ok' => false, 'msg' => $tmpRes['msg'] ?? 'No se pudo subir la foto.'];
    }

    $root = ceo_project_root();
    $tmpRel = str_replace('\\', '/', (string) $tmpRes['db_url']);
    $tmpFs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $tmpRel);
    $destFs = ceo_img_dir_fs() . DIRECTORY_SEPARATOR . $nombre;
    if (!is_file($tmpFs)) {
        return ['ok' => false, 'msg' => 'No se encontró el archivo temporal.'];
    }
    if (!@rename($tmpFs, $destFs) && !(@copy($tmpFs, $destFs) && @unlink($tmpFs))) {
        @unlink($tmpFs);
        return ['ok' => false, 'msg' => 'No se pudo guardar la foto en la galería.'];
    }

    $galeria = ceo_galeria_listar();
    $item = null;
    foreach ($galeria as $g) {
        if ($g['archivo'] === $nombre) {
            $item = $g;
            break;
        }
    }

    return [
        'ok' => true,
        'msg' => 'Foto agregada a la galería.',
        'item' => $item,
        'galeria' => $galeria,
    ];
}

/**
 * @return array{ok:bool,msg:string,galeria?:list<array{archivo:string,url:string}>}
 */
function ceo_galeria_eliminar(string $archivo): array
{
    $archivo = basename(str_replace('\\', '/', $archivo));
    if (preg_match('/^galeria\d+\.(jpe?g|png|webp)$/i', $archivo) !== 1) {
        return ['ok' => false, 'msg' => 'Archivo de galería no válido.'];
    }
    $fs = ceo_img_dir_fs() . DIRECTORY_SEPARATOR . $archivo;
    if (!is_file($fs)) {
        return ['ok' => false, 'msg' => 'La foto no existe.'];
    }
    if (!@unlink($fs)) {
        return ['ok' => false, 'msg' => 'No se pudo eliminar la foto.'];
    }
    return [
        'ok' => true,
        'msg' => 'Foto eliminada.',
        'galeria' => ceo_galeria_listar(),
    ];
}

/**
 * @return array{contenido:array<string,string>,perfil_url:string,galeria:list<array{archivo:string,url:string}>}
 */
function ceo_estado_completo(PDO $pdo): array
{
    return [
        'contenido' => ceo_contenido_cargar($pdo),
        'perfil_url' => ceo_perfil_preview_url(),
        'galeria' => ceo_galeria_listar(),
    ];
}
