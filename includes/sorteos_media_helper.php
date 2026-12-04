<?php
declare(strict_types=1);

/**
 * Rutas de medios del módulo sorteos (bajo img/sorteos/).
 */
function sorteos_media_path(string $tipo): string
{
    return match ($tipo) {
        'banners' => 'img/sorteos/sorteos_banners/',
        'evidencias' => 'img/sorteos/sorteos_evidencias/',
        'tickets_fisicos' => 'img/sorteos/sorteos_tickets_fisicos/',
        'ganadores' => 'img/sorteos/sorteos_ganadores/',
        'general' => 'img/sorteos/sorteos/',
        default => throw new InvalidArgumentException('Tipo de media de sorteo no válido: ' . $tipo),
    };
}

function sorteos_media_default_banner(): string
{
    return sorteos_media_path('general') . 'default.jpg';
}

/**
 * @return list<string>
 */
function sorteos_media_monitor_dirs(): array
{
    return [
        'img/sorteos',
        sorteos_media_path('banners'),
        sorteos_media_path('evidencias'),
        sorteos_media_path('tickets_fisicos'),
        sorteos_media_path('ganadores'),
        sorteos_media_path('general'),
    ];
}

/**
 * Convierte una URL almacenada con rutas antiguas a la estructura actual.
 */
function sorteos_media_normalize_db_url(string $url): string
{
    $url = trim(str_replace('\\', '/', $url));
    if ($url === '') {
        return $url;
    }

    $map = [
        'img/sorteos_banners/' => sorteos_media_path('banners'),
        'img/sorteos_evidencias/' => sorteos_media_path('evidencias'),
        'img/sorteos_tickets_fisicos/' => sorteos_media_path('tickets_fisicos'),
        'img/sorteos_ganadores/' => sorteos_media_path('ganadores'),
    ];
    foreach ($map as $old => $new) {
        if (str_starts_with($url, $old)) {
            return $new . substr($url, strlen($old));
        }
    }

    if (preg_match('#^img/sorteos/(?!sorteos_)#', $url) === 1) {
        return preg_replace('#^img/sorteos/#', sorteos_media_path('general'), $url) ?? $url;
    }

    return $url;
}

/**
 * Mueve carpetas/archivos legacy a img/sorteos/* (idempotente).
 */
function sorteos_media_migrate_filesystem(string $projectRoot): array
{
    $projectRoot = rtrim(str_replace('\\', '/', realpath($projectRoot) ?: $projectRoot), '/');
    $moved = [];

    $dirMoves = [
        'img/sorteos_banners' => 'img/sorteos/sorteos_banners',
        'img/sorteos_evidencias' => 'img/sorteos/sorteos_evidencias',
        'img/sorteos_tickets_fisicos' => 'img/sorteos/sorteos_tickets_fisicos',
        'img/sorteos_ganadores' => 'img/sorteos/sorteos_ganadores',
    ];

    foreach ($dirMoves as $fromRel => $toRel) {
        $from = $projectRoot . '/' . $fromRel;
        $to = $projectRoot . '/' . $toRel;
        if (!is_dir($from)) {
            continue;
        }
        if (!is_dir(dirname($to))) {
            mkdir(dirname($to), 0755, true);
        }
        if (is_dir($to)) {
            sorteos_media_merge_dir($from, $to);
            sorteos_media_remove_dir($from);
        } else {
            rename($from, $to);
        }
        $moved[] = $fromRel . ' → ' . $toRel;
    }

    $sorteosRoot = $projectRoot . '/img/sorteos';
    $generalDir = $projectRoot . '/' . trim(sorteos_media_path('general'), '/');
    if (is_dir($sorteosRoot)) {
        if (!is_dir($generalDir)) {
            mkdir($generalDir, 0755, true);
        }
        foreach (scandir($sorteosRoot) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $sorteosRoot . '/' . $item;
            if (!is_file($path)) {
                continue;
            }
            $dest = $generalDir . '/' . $item;
            if (!is_file($dest)) {
                rename($path, $dest);
                $moved[] = 'img/sorteos/' . $item . ' → ' . sorteos_media_path('general') . $item;
            }
        }
    }

    return $moved;
}

function sorteos_media_merge_dir(string $from, string $to): void
{
    foreach (scandir($from) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $src = $from . DIRECTORY_SEPARATOR . $item;
        $dst = $to . DIRECTORY_SEPARATOR . $item;
        if (is_dir($src)) {
            if (!is_dir($dst)) {
                mkdir($dst, 0755, true);
            }
            sorteos_media_merge_dir($src, $dst);
            sorteos_media_remove_dir($src);
        } elseif (!is_file($dst)) {
            rename($src, $dst);
        }
    }
}

function sorteos_media_remove_dir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            sorteos_media_remove_dir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

/**
 * @return array{sorteos:int,participaciones:int,tickets:int,ganadores:int}
 */
function sorteos_media_migrate_database(PDO $pdo): array
{
    $counts = ['sorteos' => 0, 'participaciones' => 0, 'tickets' => 0, 'ganadores' => 0];

    $st = $pdo->query('SELECT id_sorteo, url_imagen_banner FROM sorteos WHERE url_imagen_banner IS NOT NULL AND url_imagen_banner != \'\'');
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $new = sorteos_media_normalize_db_url((string) $row['url_imagen_banner']);
        if ($new !== $row['url_imagen_banner']) {
            $pdo->prepare('UPDATE sorteos SET url_imagen_banner = ? WHERE id_sorteo = ?')->execute([$new, $row['id_sorteo']]);
            $counts['sorteos']++;
        }
    }

    $st = $pdo->query('SELECT id_participacion, url_imagen_evidencia FROM sorteo_participaciones WHERE url_imagen_evidencia IS NOT NULL AND url_imagen_evidencia != \'\'');
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $new = sorteos_media_normalize_db_url((string) $row['url_imagen_evidencia']);
        if ($new !== $row['url_imagen_evidencia']) {
            $pdo->prepare('UPDATE sorteo_participaciones SET url_imagen_evidencia = ? WHERE id_participacion = ?')->execute([$new, $row['id_participacion']]);
            $counts['participaciones']++;
        }
    }

    $st = $pdo->query('SELECT id_ticket, url_foto_fisica FROM sorteo_tickets WHERE url_foto_fisica IS NOT NULL AND url_foto_fisica != \'\'');
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $new = sorteos_media_normalize_db_url((string) $row['url_foto_fisica']);
        if ($new !== $row['url_foto_fisica']) {
            $pdo->prepare('UPDATE sorteo_tickets SET url_foto_fisica = ? WHERE id_ticket = ?')->execute([$new, $row['id_ticket']]);
            $counts['tickets']++;
        }
    }

    $st = $pdo->query('SELECT id_foto, url_foto FROM sorteo_ganadores_fotos WHERE url_foto IS NOT NULL AND url_foto != \'\'');
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $new = sorteos_media_normalize_db_url((string) $row['url_foto']);
        if ($new !== $row['url_foto']) {
            $pdo->prepare('UPDATE sorteo_ganadores_fotos SET url_foto = ? WHERE id_foto = ?')->execute([$new, $row['id_foto']]);
            $counts['ganadores']++;
        }
    }

    return $counts;
}
