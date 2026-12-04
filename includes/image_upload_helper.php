<?php
declare(strict_types=1);

/**
 * Aplica la orientación EXIF (fotos de celular) al recurso GD.
 * GD no rota solo; si no se corrige, el WebP queda de costado.
 *
 * @param \GdImage|resource $imagen
 * @return \GdImage|resource
 */
function image_upload_aplicar_orientacion_exif($imagen, string $rutaTmp, int $tipo)
{
    if ($tipo !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $imagen;
    }

    $exif = @exif_read_data($rutaTmp);
    if (!is_array($exif)) {
        return $imagen;
    }

    $orientacion = (int) ($exif['Orientation'] ?? 0);
    if ($orientacion < 2 || $orientacion > 8) {
        return $imagen;
    }

    if (function_exists('imageflip')) {
        if ($orientacion === 2 || $orientacion === 5 || $orientacion === 7) {
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
        } elseif ($orientacion === 4) {
            imageflip($imagen, IMG_FLIP_VERTICAL);
        }
    }

    $angulo = 0;
    if ($orientacion === 3) {
        $angulo = 180;
    } elseif ($orientacion === 6 || $orientacion === 7) {
        $angulo = 270;
    } elseif ($orientacion === 5 || $orientacion === 8) {
        $angulo = 90;
    }

    if ($angulo <= 0) {
        return $imagen;
    }

    $rotado = imagerotate($imagen, $angulo, 0);
    if ($rotado === false) {
        return $imagen;
    }
    imagedestroy($imagen);

    return $rotado;
}

/**
 * Procesa una imagen subida vía $_FILES, validando contenido real (no extensión),
 * recomprime con GD y la guarda como WebP. Devuelve la ruta relativa a la raíz
 * del proyecto (sin barra inicial) lista para guardar en BD.
 *
 * @param array<string,mixed> $file        Elemento de $_FILES (con 'tmp_name', 'error', 'size', etc.).
 * @param string              $relDir      Directorio relativo al docroot, ej. 'img/eventos/'.
 * @param string              $prefix      Prefijo del nombre, ej. 'evt_'.
 * @param int                 $maxAncho    Ancho máximo en píxeles (alto se ajusta proporcional).
 * @param int                 $maxBytes    Tamaño máximo del archivo (por defecto 5 MB).
 * @param string|null         $projectRoot Raíz del proyecto. Por defecto, dos niveles arriba de este archivo.
 *
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function image_upload_procesar(
    array $file,
    string $relDir,
    string $prefix = 'img_',
    int $maxAncho = 1366,
    int $maxBytes = 5 * 1024 * 1024,
    ?string $projectRoot = null
): array {
    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se recibió la imagen o hubo un error en la subida.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de subida no válido.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'msg' => 'El archivo supera el tamaño permitido.'];
    }

    $info = @getimagesize($tmp);
    if (!$info || !is_array($info)) {
        return ['ok' => false, 'msg' => 'El archivo no es una imagen válida.'];
    }

    $anchoOrig = (int) $info[0];
    $altoOrig  = (int) $info[1];
    $tipo      = (int) $info[2];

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

    $origen = image_upload_aplicar_orientacion_exif($origen, $tmp, $tipo);
    $anchoOrig = (int) imagesx($origen);
    $altoOrig  = (int) imagesy($origen);

    $nuevoAncho = $anchoOrig;
    $nuevoAlto  = $altoOrig;
    if ($maxAncho > 0 && $anchoOrig > $maxAncho) {
        $ratio      = $anchoOrig / $maxAncho;
        $nuevoAncho = $maxAncho;
        $nuevoAlto  = (int) round($altoOrig / $ratio);
    }

    $destino = imagecreatetruecolor((int) $nuevoAncho, (int) $nuevoAlto);
    imagealphablending($destino, false);
    imagesavealpha($destino, true);
    $transparente = imagecolorallocatealpha($destino, 255, 255, 255, 127);
    imagefilledrectangle($destino, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $transparente);
    imagecopyresampled(
        $destino,
        $origen,
        0, 0, 0, 0,
        (int) $nuevoAncho, (int) $nuevoAlto,
        $anchoOrig, $altoOrig
    );

    $root = $projectRoot ?? dirname(__DIR__);
    $relDirNorm = trim(str_replace('\\', '/', $relDir), '/');
    $uploadDir  = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDirNorm) . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        imagedestroy($origen);
        imagedestroy($destino);
        return ['ok' => false, 'msg' => 'No se pudo crear el directorio de imágenes.'];
    }

    $safePrefix = preg_replace('/[^A-Za-z0-9_\-]/', '', $prefix) ?: 'img_';
    try {
        $rand = bin2hex(random_bytes(4));
    } catch (Throwable $e) {
        $rand = substr(md5((string) microtime(true)), 0, 8);
    }
    $fileName  = $safePrefix . time() . '_' . $rand . '.webp';
    $targetPath = $uploadDir . $fileName;

    $okWrite = imagewebp($destino, $targetPath, 80);
    imagedestroy($origen);
    imagedestroy($destino);

    if (!$okWrite) {
        return ['ok' => false, 'msg' => 'No se pudo guardar la imagen.'];
    }

    return [
        'ok'     => true,
        'msg'    => '',
        'db_url' => $relDirNorm . '/' . $fileName,
    ];
}

/**
 * Guarda una imagen como WebP con nombre fijo (sobrescribe el anterior).
 * Útil para fondo global del sitio: img/fondo/fondo.webp
 *
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function image_upload_procesar_webp_fijo(
    array $file,
    string $relDir = 'img/fondo',
    string $fileName = 'fondo.webp',
    int $maxAncho = 2560,
    int $maxBytes = 8 * 1024 * 1024,
    ?string $projectRoot = null
): array {
    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se recibió la imagen o hubo un error en la subida.'];
    }

    $fileName = trim(str_replace('\\', '/', $fileName), '/');
    if ($fileName === '' || !preg_match('/\.webp$/i', $fileName) || str_contains($fileName, '/')) {
        return ['ok' => false, 'msg' => 'Nombre de archivo no válido.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de subida no válido.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'msg' => 'El archivo supera el tamaño permitido (máx. 8 MB).'];
    }

    $info = @getimagesize($tmp);
    if (!$info || !is_array($info)) {
        return ['ok' => false, 'msg' => 'El archivo no es una imagen válida.'];
    }

    $anchoOrig = (int) $info[0];
    $altoOrig  = (int) $info[1];
    $tipo      = (int) $info[2];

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

    $origen = image_upload_aplicar_orientacion_exif($origen, $tmp, $tipo);
    $anchoOrig = (int) imagesx($origen);
    $altoOrig  = (int) imagesy($origen);

    $nuevoAncho = $anchoOrig;
    $nuevoAlto  = $altoOrig;
    if ($maxAncho > 0 && $anchoOrig > $maxAncho) {
        $ratio      = $anchoOrig / $maxAncho;
        $nuevoAncho = $maxAncho;
        $nuevoAlto  = (int) round($altoOrig / $ratio);
    }

    $destino = imagecreatetruecolor((int) $nuevoAncho, (int) $nuevoAlto);
    $blanco  = imagecolorallocate($destino, 255, 255, 255);
    imagefill($destino, 0, 0, $blanco);
    imagecopyresampled(
        $destino,
        $origen,
        0, 0, 0, 0,
        (int) $nuevoAncho, (int) $nuevoAlto,
        $anchoOrig, $altoOrig
    );

    $root = $projectRoot ?? dirname(__DIR__);
    $relDirNorm = trim(str_replace('\\', '/', $relDir), '/');
    $uploadDir  = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDirNorm) . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        imagedestroy($origen);
        imagedestroy($destino);
        return ['ok' => false, 'msg' => 'No se pudo crear el directorio de imágenes.'];
    }

    $targetPath = $uploadDir . $fileName;
    $okWrite = imagewebp($destino, $targetPath, 82);
    imagedestroy($origen);
    imagedestroy($destino);

    if (!$okWrite) {
        return ['ok' => false, 'msg' => 'No se pudo guardar la imagen de fondo.'];
    }

    return [
        'ok'     => true,
        'msg'    => '',
        'db_url' => $relDirNorm . '/' . $fileName,
    ];
}
