<?php
declare(strict_types=1);

/**
 * Indica si la URL de avatar es vacía o placeholder (sin foto real subida).
 */
function usuario_avatar_url_es_placeholder(?string $url): bool
{
    $url = trim((string) $url);
    if ($url === '') {
        return true;
    }

    $lower = strtolower(str_replace('\\', '/', $url));

    return str_contains($lower, 'default.jpg')
        || str_contains($lower, 'default.webp')
        || str_contains($lower, 'default.png')
        || str_contains($lower, 'no-image')
        || str_contains($lower, 'imagen-no-disponible')
        || str_ends_with($lower, '/img/usuarios/default')
        || $lower === 'img/usuarios/default'
        || $lower === '/img/usuarios/default';
}

/** Usuario con foto de perfil real (no placeholder). */
function usuario_tiene_foto_avatar(?string $url): bool
{
    return !usuario_avatar_url_es_placeholder($url);
}

/** Primera letra del nombre para avatar sin foto. */
function usuario_avatar_inicial(?string $nombres, string $fallback = '?'): string
{
    $nombreTrim = trim((string) $nombres);
    if ($nombreTrim === '') {
        return $fallback;
    }

    return mb_strtoupper(mb_substr($nombreTrim, 0, 1, 'UTF-8'), 'UTF-8');
}

/** URL pública de la foto o cadena vacía si no hay foto real. */
function usuario_avatar_public_url(?string $url, callable $normalizeUrl): string
{
    if (!usuario_tiene_foto_avatar($url)) {
        return '';
    }

    return $normalizeUrl((string) $url);
}
