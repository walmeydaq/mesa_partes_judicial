<?php
declare(strict_types=1);

require_once __DIR__ . '/image_upload_helper.php';
require_once __DIR__ . '/directorio_horario_helper.php';

function contenido_pagina_imagen_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    return directorio_imagen_url($path, '');
}

/**
 * @return list<array<string,mixed>>
 */
function contenido_pagina_listar_seccion(PDO $pdo, string $seccion, bool $soloActivos = true): array
{
    $seccion = trim($seccion);
    if ($seccion === '') {
        return [];
    }
    $sql = 'SELECT id_contenido, slug, seccion, titulo, contenido_html, imagen,
                   meta_titulo, meta_descripcion, estado, orden, fecha_actualizacion
            FROM contenido_pagina
            WHERE seccion = ?';
    if ($soloActivos) {
        $sql .= " AND estado = 'activo'";
    }
    $sql .= ' ORDER BY orden ASC, titulo ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$seccion]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['imagen_url'] = contenido_pagina_imagen_url($row['imagen'] ?? null);
        $row['galeria'] = contenido_pagina_galeria_listar($pdo, (int) ($row['id_contenido'] ?? 0), $soloActivos);
        if ($row['imagen_url'] === '' && $row['galeria'] !== []) {
            $row['imagen_url'] = (string) ($row['galeria'][0]['url'] ?? '');
        }
    }
    unset($row);
    return $rows;
}

/**
 * @return array<string,mixed>|null
 */
function contenido_pagina_por_slug(PDO $pdo, string $slug, ?string $seccion = null): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }
    $sql = 'SELECT * FROM contenido_pagina WHERE slug = ?';
    $params = [$slug];
    if ($seccion !== null && $seccion !== '') {
        $sql .= ' AND seccion = ?';
        $params[] = $seccion;
    }
    $sql .= ' LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['imagen_url'] = contenido_pagina_imagen_url($row['imagen'] ?? null);
    $row['galeria'] = contenido_pagina_galeria_listar($pdo, (int) ($row['id_contenido'] ?? 0), true);
    if ($row['imagen_url'] === '' && $row['galeria'] !== []) {
        $row['imagen_url'] = (string) ($row['galeria'][0]['url'] ?? '');
    }
    return $row;
}

/**
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function contenido_pagina_guardar_imagen(array $file): array
{
    $result = image_upload_procesar($file, 'img/contenido_pagina/', 'cont_', 1400);
    if (!$result['ok']) {
        return $result;
    }
    $dbUrl = (string) ($result['db_url'] ?? '');
    if ($dbUrl === '' || !preg_match('#^img/contenido_pagina/[A-Za-z0-9._-]+\.webp$#', $dbUrl)) {
        return ['ok' => false, 'msg' => 'Ruta de imagen no válida.'];
    }
    return $result;
}

function contenido_pagina_borrar_archivo_imagen(?string $dbPath): void
{
    $dbPath = trim((string) $dbPath);
    if ($dbPath === '' || !preg_match('#^img/contenido_pagina/[A-Za-z0-9._-]+\.webp$#', $dbPath)) {
        return;
    }
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dbPath);
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * @return list<array{id_imagen:int,url_imagen:string,orden:int,url:string}>
 */
function contenido_pagina_galeria_listar(PDO $pdo, int $idContenido, bool $soloActivos = true): array
{
    if ($idContenido <= 0) {
        return [];
    }
    try {
        $sql = 'SELECT id_imagen, url_imagen, orden FROM contenido_pagina_imagen WHERE id_contenido = ?';
        if ($soloActivos) {
            $sql .= " AND estado = 'activo'";
        }
        $sql .= ' ORDER BY orden ASC, id_imagen ASC';
        $st = $pdo->prepare($sql);
        $st->execute([$idContenido]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
    foreach ($rows as &$row) {
        $row['id_imagen'] = (int) ($row['id_imagen'] ?? 0);
        $row['orden'] = (int) ($row['orden'] ?? 0);
        $row['url'] = contenido_pagina_imagen_url($row['url_imagen'] ?? null);
    }
    unset($row);
    return $rows;
}

function contenido_pagina_galeria_sincronizar_portada(PDO $pdo, int $idContenido): void
{
    if ($idContenido <= 0) {
        return;
    }
    $st = $pdo->prepare(
        "SELECT url_imagen FROM contenido_pagina_imagen
         WHERE id_contenido = ? AND estado = 'activo'
         ORDER BY orden ASC, id_imagen ASC LIMIT 1"
    );
    $st->execute([$idContenido]);
    $url = $st->fetchColumn();
    $url = $url !== false ? (string) $url : null;
    $pdo->prepare('UPDATE contenido_pagina SET imagen = ? WHERE id_contenido = ?')->execute([
        $url !== '' ? $url : null,
        $idContenido,
    ]);
}

/**
 * @return array{ok:bool,msg:string,insertados?:int}
 */
function contenido_pagina_galeria_subir_archivos(PDO $pdo, int $idContenido, array $filesField): array
{
    if ($idContenido <= 0) {
        return ['ok' => false, 'msg' => 'Contenido no válido.'];
    }
    if (empty($filesField['name'])) {
        return ['ok' => false, 'msg' => 'No se recibieron imágenes.'];
    }
    if (!is_array($filesField['name'])) {
        $filesField = [
            'name' => [$filesField['name']],
            'type' => [$filesField['type']],
            'tmp_name' => [$filesField['tmp_name']],
            'error' => [$filesField['error']],
            'size' => [$filesField['size']],
        ];
    }
    $stOrd = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM contenido_pagina_imagen WHERE id_contenido = ?');
    $stOrd->execute([$idContenido]);
    $orden = (int) $stOrd->fetchColumn();
    $insertados = 0;
    $total = count($filesField['name']);
    $ins = $pdo->prepare(
        'INSERT INTO contenido_pagina_imagen (id_contenido, url_imagen, orden, estado) VALUES (?,?,?,?)'
    );
    for ($i = 0; $i < $total; $i++) {
        if (($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $file = [
            'name' => $filesField['name'][$i],
            'type' => $filesField['type'][$i],
            'tmp_name' => $filesField['tmp_name'][$i],
            'error' => $filesField['error'][$i],
            'size' => $filesField['size'][$i],
        ];
        $up = contenido_pagina_guardar_imagen($file);
        if (!$up['ok']) {
            continue;
        }
        $orden++;
        $ins->execute([$idContenido, (string) ($up['db_url'] ?? ''), $orden, 'activo']);
        $insertados++;
    }
    if ($insertados === 0) {
        return ['ok' => false, 'msg' => 'No se pudo procesar ninguna imagen.'];
    }
    contenido_pagina_galeria_sincronizar_portada($pdo, $idContenido);
    return ['ok' => true, 'msg' => 'Imágenes agregadas.', 'insertados' => $insertados];
}

function contenido_pagina_galeria_eliminar(PDO $pdo, int $idContenido, int $idImagen): array
{
    if ($idContenido <= 0 || $idImagen <= 0) {
        return ['ok' => false, 'msg' => 'Datos de galería inválidos.'];
    }
    $st = $pdo->prepare(
        'SELECT url_imagen FROM contenido_pagina_imagen WHERE id_imagen = ? AND id_contenido = ? LIMIT 1'
    );
    $st->execute([$idImagen, $idContenido]);
    $url = $st->fetchColumn();
    if ($url === false) {
        return ['ok' => false, 'msg' => 'Imagen no encontrada.'];
    }
    $pdo->prepare('DELETE FROM contenido_pagina_imagen WHERE id_imagen = ? AND id_contenido = ?')
        ->execute([$idImagen, $idContenido]);
    contenido_pagina_borrar_archivo_imagen((string) $url);
    contenido_pagina_galeria_sincronizar_portada($pdo, $idContenido);
    return ['ok' => true, 'msg' => 'Imagen eliminada.'];
}

function contenido_pagina_galeria_borrar_todas(PDO $pdo, int $idContenido): void
{
    if ($idContenido <= 0) {
        return;
    }
    $st = $pdo->prepare('SELECT url_imagen FROM contenido_pagina_imagen WHERE id_contenido = ?');
    $st->execute([$idContenido]);
    $urls = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $pdo->prepare('DELETE FROM contenido_pagina_imagen WHERE id_contenido = ?')->execute([$idContenido]);
    foreach ($urls as $url) {
        contenido_pagina_borrar_archivo_imagen((string) $url);
    }
}

function contenido_pagina_url_publica(string $seccion, string $slug): string
{
    $seccion = trim($seccion);
    $slug = trim($slug);
    if ($seccion === '' || $slug === '' || $slug === $seccion) {
        return '/' . rawurlencode($seccion !== '' ? $seccion : $slug);
    }
    return '/' . rawurlencode($seccion) . '/' . rawurlencode($slug);
}
