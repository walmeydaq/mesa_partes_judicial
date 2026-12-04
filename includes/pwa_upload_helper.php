<?php
declare(strict_types=1);

/**
 * Subida segura de imágenes PWA (webp + optimización GD).
 * Referencia: Elonperu/core/pwa_upload_helper.php
 */
function pwa_upload_root(): string
{
    return dirname(__DIR__);
}

function pwa_upload_dir(): string
{
    $dir = pwa_upload_root() . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'pwa' . DIRECTORY_SEPARATOR;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function pwa_relative_path(string $filename): string
{
    return 'img/pwa/' . ltrim($filename, '/');
}

function pwa_absolute_path(string $relative): ?string
{
    $relative = ltrim(str_replace(['\\', '..'], ['/', ''], $relative), '/');
    if ($relative === '' || !str_starts_with($relative, 'img/pwa/')) {
        return null;
    }
    $absolute = pwa_upload_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($absolute) ? $absolute : null;
}

/** @return array{ok: bool, msg?: string, image?: \GdImage, width?: int, height?: int} */
function pwa_upload_load_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'Error al subir el archivo'];
    }

    $maxBytes = 5 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'msg' => 'La imagen no debe superar 5 MB'];
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return ['ok' => false, 'msg' => 'El archivo no es una imagen válida'];
    }

    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!in_array($info[2], $allowed, true)) {
        return ['ok' => false, 'msg' => 'Formato no permitido. Use JPG, PNG o WebP'];
    }

    $image = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG => @imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
        default => false,
    };

    if ($image === false) {
        return ['ok' => false, 'msg' => 'No se pudo procesar la imagen'];
    }

    return [
        'ok' => true,
        'image' => $image,
        'width' => (int) $info[0],
        'height' => (int) $info[1],
    ];
}

function pwa_upload_save_webp(\GdImage $canvas, string $absolutePath, int $quality = 85): bool
{
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    return imagewebp($canvas, $absolutePath, $quality);
}

function pwa_upload_resize_cover(\GdImage $src, int $targetW, int $targetH): \GdImage
{
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $scale = max($targetW / $srcW, $targetH / $srcH);
    $cropW = (int) round($targetW / $scale);
    $cropH = (int) round($targetH / $scale);
    $srcX = (int) max(0, floor(($srcW - $cropW) / 2));
    $srcY = (int) max(0, floor(($srcH - $cropH) / 2));

    $dst = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);
    imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

    return $dst;
}

function pwa_upload_resize_fit(\GdImage $src, int $maxW, int $maxH): \GdImage
{
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $ratio = min($maxW / $srcW, $maxH / $srcH, 1);
    $newW = (int) max(1, round($srcW * $ratio));
    $newH = (int) max(1, round($srcH * $ratio));

    $dst = imagecreatetruecolor($newW, $newH);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

    return $dst;
}

/**
 * Encaja el logo completo en un cuadrado: ancho al 100%, fondo transparente, sin borde.
 *
 * @param float $padRatio Margen interior (0–0.4). Usar 0 para ancho completo.
 */
function pwa_upload_resize_contain_square(\GdImage $src, int $size, float $padRatio = 0.0): \GdImage
{
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $padRatio = max(0.0, min(0.4, $padRatio));
    $padding = (int) round($size * $padRatio);
    $inner = max(1, $size - ($padding * 2));

    // Priorizar ancho al 100% del área interior.
    $scale = $inner / $srcW;
    $newW = $inner;
    $newH = (int) max(1, round($srcH * $scale));
    if ($newH > $inner) {
        $scale = $inner / $srcH;
        $newH = $inner;
        $newW = (int) max(1, round($srcW * $scale));
    }
    $dstX = (int) round(($size - $newW) / 2);
    $dstY = (int) round(($size - $newH) / 2);

    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);

    imagealphablending($dst, true);
    imagecopyresampled($dst, $src, $dstX, $dstY, 0, 0, $newW, $newH, $srcW, $srcH);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);

    return $dst;
}

function pwa_invalidate_icon_cache(): void
{
    $dir = pwa_upload_dir();
    $known = [
        'icon-192.png',
        'icon-512.png',
        'icon-512-maskable.png',
    ];
    foreach ($known as $file) {
        $path = $dir . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
    foreach (glob($dir . 'icon-*.png') ?: [] as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function pwa_delete_stored_file(?string $relativePath): void
{
    if ($relativePath === null || trim($relativePath) === '') {
        return;
    }
    $relative = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
    if ($relative === '') {
        return;
    }
    $absolute = pwa_upload_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (is_file($absolute)) {
        @unlink($absolute);
    }
}

/** @return array{ok: bool, msg?: string, path?: string} */
function pwa_process_icon_upload(array $file): array
{
    if (!extension_loaded('gd') || !function_exists('imagewebp')) {
        return ['ok' => false, 'msg' => 'El servidor no soporta procesamiento de imágenes WebP'];
    }

    $loaded = pwa_upload_load_image($file);
    if (!$loaded['ok']) {
        return $loaded;
    }

    $src = $loaded['image'];
    // Logos anchos (p. ej. CHINCHA.pe): contain completo; el margen seguro lo aplica icon.php.
    $canvas = pwa_upload_resize_contain_square($src, 512, 0.0);
    imagedestroy($src);

    $filename = 'app-icon.webp';
    $absolute = pwa_upload_dir() . $filename;
    if (!pwa_upload_save_webp($canvas, $absolute, 88)) {
        imagedestroy($canvas);
        return ['ok' => false, 'msg' => 'No se pudo guardar el icono'];
    }
    imagedestroy($canvas);

    pwa_invalidate_icon_cache();

    return ['ok' => true, 'path' => pwa_relative_path($filename)];
}

/** @return array{ok: bool, msg?: string, path?: string} */
function pwa_process_splash_upload(array $file): array
{
    if (!extension_loaded('gd') || !function_exists('imagewebp')) {
        return ['ok' => false, 'msg' => 'El servidor no soporta procesamiento de imágenes WebP'];
    }

    $loaded = pwa_upload_load_image($file);
    if (!$loaded['ok']) {
        return $loaded;
    }

    $src = $loaded['image'];
    $maskable = pwa_upload_resize_cover($src, 512, 512);
    $canvas = pwa_upload_resize_fit($src, 1080, 1920);
    imagedestroy($src);

    $filename = 'splash-screen.webp';
    $maskableFile = 'splash-maskable.webp';
    $absolute = pwa_upload_dir() . $filename;
    $maskableAbsolute = pwa_upload_dir() . $maskableFile;

    if (!pwa_upload_save_webp($canvas, $absolute, 85)) {
        imagedestroy($canvas);
        imagedestroy($maskable);
        return ['ok' => false, 'msg' => 'No se pudo guardar la imagen de bienvenida'];
    }
    imagedestroy($canvas);

    if (!pwa_upload_save_webp($maskable, $maskableAbsolute, 88)) {
        imagedestroy($maskable);
        return ['ok' => false, 'msg' => 'No se pudo generar el icono maskable del splash'];
    }
    imagedestroy($maskable);

    pwa_invalidate_icon_cache();

    return ['ok' => true, 'path' => pwa_relative_path($filename)];
}
