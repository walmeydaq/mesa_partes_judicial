<?php
declare(strict_types=1);

/** Tamaño máximo CV PDF (bytes). */
function trabaja_cv_max_bytes(): int
{
    return 5 * 1024 * 1024;
}

/** Directorio absoluto de almacenamiento. */
function trabaja_cv_dir_abs(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'trabaja_cv';
}

/**
 * Valida y guarda un CV PDF.
 *
 * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $file
 * @return array{ok:bool,msg?:string,ruta?:string,nombre_original?:string}
 */
function trabaja_cv_guardar_upload(array $file): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'msg' => 'Debes adjuntar tu currículum en PDF.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se pudo subir el archivo. Inténtalo de nuevo.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $orig = basename((string) ($file['name'] ?? 'cv.pdf'));

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de CV inválido.'];
    }
    if ($size <= 0 || $size > trabaja_cv_max_bytes()) {
        return ['ok' => false, 'msg' => 'El CV debe ser PDF y pesar como máximo 5 MB.'];
    }

    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['ok' => false, 'msg' => 'Solo se acepta currículum en formato PDF.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $mimesOk = ['application/pdf', 'application/x-pdf'];
    if (!in_array($mime, $mimesOk, true)) {
        // Algunos Windows reportan application/octet-stream; validar cabecera %PDF
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-' && $mime !== 'application/octet-stream') {
            return ['ok' => false, 'msg' => 'El archivo no es un PDF válido.'];
        }
        if ($head !== '%PDF-') {
            return ['ok' => false, 'msg' => 'El archivo no es un PDF válido.'];
        }
    }

    $dir = trabaja_cv_dir_abs();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'msg' => 'No se pudo preparar el almacenamiento del CV.'];
    }

    try {
        $token = bin2hex(random_bytes(8));
    } catch (Throwable $e) {
        $token = bin2hex((string) mt_rand(100000, 999999));
    }
    $nombre = date('YmdHis') . '_' . $token . '.pdf';
    $destAbs = $dir . DIRECTORY_SEPARATOR . $nombre;
    $rutaRel = 'uploads/trabaja_cv/' . $nombre;

    if (!preg_match('#^uploads/trabaja_cv/[A-Za-z0-9._-]+\.pdf$#', $rutaRel)) {
        return ['ok' => false, 'msg' => 'Ruta de CV no permitida.'];
    }

    if (!move_uploaded_file($tmp, $destAbs)) {
        return ['ok' => false, 'msg' => 'No se pudo guardar el CV.'];
    }
    @chmod($destAbs, 0644);

    $nombreSafe = mb_substr(preg_replace('/[^\p{L}\p{N}._\-\s]/u', '', $orig) ?? 'cv.pdf', 0, 200);
    if ($nombreSafe === '') {
        $nombreSafe = 'cv.pdf';
    }

    return [
        'ok' => true,
        'ruta' => $rutaRel,
        'nombre_original' => $nombreSafe,
    ];
}

/** Comprueba que la ruta relativa de CV sea segura. */
function trabaja_cv_ruta_valida(string $ruta): bool
{
    $ruta = str_replace('\\', '/', trim($ruta));
    return (bool) preg_match('#^uploads/trabaja_cv/[A-Za-z0-9._-]+\.pdf$#', $ruta);
}

/**
 * Ruta absoluta del archivo si existe y es válida.
 */
function trabaja_cv_abs_desde_ruta(string $rutaRel): ?string
{
    if (!trabaja_cv_ruta_valida($rutaRel)) {
        return null;
    }
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rutaRel);
    $realBase = realpath(trabaja_cv_dir_abs());
    $realFile = realpath($abs);
    if ($realBase === false || $realFile === false) {
        return null;
    }
    if (!str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) && $realFile !== $realBase) {
        return null;
    }
    if (!is_file($realFile)) {
        return null;
    }
    return $realFile;
}

function trabaja_cv_eliminar(string $rutaRel): void
{
    $abs = trabaja_cv_abs_desde_ruta($rutaRel);
    if ($abs !== null) {
        @unlink($abs);
    }
}
