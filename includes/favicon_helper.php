<?php
declare(strict_types=1);

function favicon_mime_from_path(string $path): string
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'ico' => 'image/x-icon',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'jpg', 'jpeg' => 'image/jpeg',
        default => 'image/x-icon',
    };
}

/**
 * @param array<string,mixed> $webConfig
 * @return array{href:string,type:string}
 */
function favicon_resolve(array $webConfig, ?string $projectRoot = null): array
{
    $root = $projectRoot ?? dirname(__DIR__);
    $href = '';
    $type = 'image/x-icon';

    $urlFavicon = trim((string) ($webConfig['url_favicon'] ?? ''));
    if ($urlFavicon !== '') {
        if (preg_match('/^https?:\/\//i', $urlFavicon)) {
            $href = $urlFavicon;
            $type = favicon_mime_from_path((string) (parse_url($urlFavicon, PHP_URL_PATH) ?: ''));
        } else {
            $rel = ltrim(str_replace('\\', '/', $urlFavicon), '/');
            if (preg_match('#^img/favicon\.(ico|webp|png|gif)$#i', $rel)) {
                $fs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (is_file($fs)) {
                    $href = '/' . $rel . '?v=' . filemtime($fs);
                    $type = favicon_mime_from_path($rel);
                }
            }
        }
    }

    if ($href === '') {
        $themeSlug = defined('THEME_NAME')
            ? (string) THEME_NAME
            : preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($webConfig['theme'] ?? 'elonperu'));
        $themeFs = $root . '/themes/' . $themeSlug . '/favicon.ico';
        if (is_file($themeFs)) {
            $href = '/themes/' . $themeSlug . '/favicon.ico?v=' . filemtime($themeFs);
            $type = 'image/x-icon';
        }
    }

    if ($href === '' && !empty($webConfig['url_logo']) && trim((string) $webConfig['url_logo']) !== '#') {
        $logoRef = (string) $webConfig['url_logo'];
        if (preg_match('/^https?:\/\//i', $logoRef)) {
            $href = $logoRef;
            $type = favicon_mime_from_path((string) (parse_url($logoRef, PHP_URL_PATH) ?: ''));
        } else {
            $rel = ltrim(str_replace('\\', '/', $logoRef), '/');
            $fs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($fs)) {
                $href = '/' . $rel . '?v=' . filemtime($fs);
                $type = favicon_mime_from_path($rel);
            }
        }
    }

    if ($href === '') {
        $href = '/favicon.ico';
    }

    return ['href' => $href, 'type' => $type];
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function favicon_upload_procesar(array $file, string $projectRoot): array
{
    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se recibió el icono o hubo un error en la subida.'];
    }

    $origName = basename((string) ($file['name'] ?? ''));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed = ['ico', 'jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'msg' => 'Formato no permitido. Use .ico o imagen (JPG, PNG, WebP, GIF).'];
    }

    if ($ext === 'ico') {
        return favicon_upload_guardar_ico($file, $projectRoot);
    }

    favicon_eliminar_archivos_antiguos($projectRoot, 'webp');

    return favicon_upload_guardar_webp($file, $projectRoot);
}

/**
 * Guarda favicon.webp conservando transparencia (PNG, WebP, GIF).
 *
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function favicon_upload_guardar_webp(array $file, string $projectRoot): array
{
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de subida no válido.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 1024 * 1024) {
        return ['ok' => false, 'msg' => 'El archivo supera el tamaño permitido (máx. 1 MB).'];
    }

    $info = @getimagesize($tmp);
    if (!$info || !is_array($info)) {
        return ['ok' => false, 'msg' => 'El archivo no es una imagen válida.'];
    }

    $anchoOrig = (int) $info[0];
    $altoOrig = (int) $info[1];
    $tipo = (int) $info[2];

    $origen = null;
    if ($tipo === IMAGETYPE_JPEG) {
        $origen = @imagecreatefromjpeg($tmp);
    } elseif ($tipo === IMAGETYPE_PNG) {
        $origen = @imagecreatefrompng($tmp);
    } elseif ($tipo === IMAGETYPE_WEBP) {
        $origen = @imagecreatefromwebp($tmp);
    } elseif ($tipo === IMAGETYPE_GIF) {
        $origen = @imagecreatefromgif($tmp);
    }
    if (!$origen) {
        return ['ok' => false, 'msg' => 'Formato de imagen no soportado.'];
    }

    $maxAncho = 256;
    $nuevoAncho = $anchoOrig;
    $nuevoAlto = $altoOrig;
    if ($anchoOrig > $maxAncho || $altoOrig > $maxAncho) {
        $ratio = max($anchoOrig, $altoOrig) / $maxAncho;
        $nuevoAncho = (int) round($anchoOrig / $ratio);
        $nuevoAlto = (int) round($altoOrig / $ratio);
    }

    $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    imagealphablending($destino, false);
    imagesavealpha($destino, true);
    $transparente = imagecolorallocatealpha($destino, 0, 0, 0, 127);
    imagefilledrectangle($destino, 0, 0, $nuevoAncho, $nuevoAlto, $transparente);
    imagealphablending($destino, true);
    imagecopyresampled(
        $destino,
        $origen,
        0, 0, 0, 0,
        $nuevoAncho, $nuevoAlto,
        $anchoOrig, $altoOrig
    );
    imagealphablending($destino, false);
    imagesavealpha($destino, true);

    $uploadDir = $projectRoot . DIRECTORY_SEPARATOR . 'img';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        imagedestroy($origen);
        imagedestroy($destino);
        return ['ok' => false, 'msg' => 'No se pudo crear el directorio img/.'];
    }

    $target = $uploadDir . DIRECTORY_SEPARATOR . 'favicon.webp';
    $okWrite = imagewebp($destino, $target, 90);
    imagedestroy($origen);
    imagedestroy($destino);

    if (!$okWrite) {
        return ['ok' => false, 'msg' => 'No se pudo guardar el icono.'];
    }

    @chmod($target, 0644);

    return [
        'ok' => true,
        'msg' => '',
        'db_url' => 'img/favicon.webp',
    ];
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function favicon_upload_guardar_ico(array $file, string $projectRoot): array
{
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de subida no válido.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 512 * 1024) {
        return ['ok' => false, 'msg' => 'El archivo .ico supera el tamaño permitido (máx. 512 KB).'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $mimesOk = ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico', 'application/octet-stream'];
    if (!in_array($mime, $mimesOk, true)) {
        return ['ok' => false, 'msg' => 'El archivo no es un icono .ico válido.'];
    }

    $uploadDir = $projectRoot . DIRECTORY_SEPARATOR . 'img';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'msg' => 'No se pudo crear el directorio img/.'];
    }

    favicon_eliminar_archivos_antiguos($projectRoot, 'ico');
    $target = $uploadDir . DIRECTORY_SEPARATOR . 'favicon.ico';

    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'msg' => 'No se pudo guardar el icono .ico.'];
    }

    @chmod($target, 0644);

    return [
        'ok' => true,
        'msg' => '',
        'db_url' => 'img/favicon.ico',
    ];
}

function favicon_eliminar_archivos_antiguos(string $projectRoot, string $keepType): void
{
    $imgDir = $projectRoot . DIRECTORY_SEPARATOR . 'img';
    if ($keepType !== 'ico') {
        $ico = $imgDir . DIRECTORY_SEPARATOR . 'favicon.ico';
        if (is_file($ico)) {
            @unlink($ico);
        }
    }
    if ($keepType !== 'webp') {
        $webp = $imgDir . DIRECTORY_SEPARATOR . 'favicon.webp';
        if (is_file($webp)) {
            @unlink($webp);
        }
    }
}

function favicon_preview_url(?string $path, string $projectRoot): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    $rel = ltrim(str_replace('\\', '/', $path), '/');
    if (!preg_match('#^img/favicon\.(ico|webp|png|gif)$#i', $rel)) {
        return '';
    }
    $fs = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_file($fs)) {
        return '';
    }
    return '/' . $rel . '?v=' . filemtime($fs);
}
