<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/contenido_pagina_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function contenido_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('/[^a-z0-9_]+/', '_', $text) ?? '';
    return trim($text, '_');
}

function contenido_existe(PDO $pdo, int $id): bool
{
    if ($id <= 0) {
        return false;
    }
    $st = $pdo->prepare('SELECT id_contenido FROM contenido_pagina WHERE id_contenido = ? LIMIT 1');
    $st->execute([$id]);
    return (bool) $st->fetchColumn();
}

try {
    if ($action === 'listar') {
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $seccion = trim((string) ($_GET['seccion'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'orden');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'slug' => 'slug',
            'titulo' => 'titulo',
            'seccion' => 'seccion',
            'orden' => 'orden',
            'estado' => 'estado',
            'fecha_actualizacion' => 'fecha_actualizacion',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(slug LIKE :q OR titulo LIKE :q2 OR seccion LIKE :q3)';
            $params[':q'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
            $params[':q3'] = '%' . $q . '%';
        }
        if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
            $where[] = 'estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($seccion !== '') {
            $where[] = 'seccion = :seccion';
            $params[':seccion'] = $seccion;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $countSt = $pdo->prepare('SELECT COUNT(*) FROM contenido_pagina' . $whereSql);
        $countSt->execute($params);
        $total = (int) $countSt->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $st = $pdo->prepare(
            'SELECT id_contenido, slug, seccion, titulo, imagen, estado, orden, fecha_actualizacion
             FROM contenido_pagina'
            . $whereSql
            . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ', id_contenido ASC
             LIMIT :lim OFFSET :off'
        );
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $meta['per_page'], PDO::PARAM_INT);
        $st->bindValue(':off', $meta['offset'], PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['imagen_url'] = contenido_pagina_imagen_url($row['imagen'] ?? null);
            if ($row['imagen_url'] === '') {
                $gal = contenido_pagina_galeria_listar($pdo, (int) ($row['id_contenido'] ?? 0), true);
                if ($gal !== []) {
                    $row['imagen_url'] = (string) ($gal[0]['url'] ?? '');
                }
            }
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            admin_api_deny(400, 'ID inválido');
        }
        $st = $pdo->prepare('SELECT * FROM contenido_pagina WHERE id_contenido = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            admin_api_deny(404, 'Página no encontrada');
        }
        $row['imagen_url'] = contenido_pagina_imagen_url($row['imagen'] ?? null);
        $row['galeria'] = contenido_pagina_galeria_listar($pdo, $id, false);
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_listar') {
        $id = (int) ($_GET['id_contenido'] ?? 0);
        if (!contenido_existe($pdo, $id)) {
            admin_api_deny(404, 'Página no encontrada');
        }
        $data = contenido_pagina_galeria_listar($pdo, $id, false);
        echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_subir' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_contenido'] ?? 0);
        if (!contenido_existe($pdo, $id)) {
            admin_api_deny(404, 'Página no encontrada');
        }
        $files = $_FILES['galeria'] ?? null;
        if (!is_array($files)) {
            admin_api_deny(400, 'No se recibieron imágenes');
        }
        $res = contenido_pagina_galeria_subir_archivos($pdo, $id, $files);
        if (!$res['ok']) {
            admin_api_deny(400, $res['msg'] ?? 'No se pudo subir');
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_contenido'] ?? 0);
        $idImagen = (int) ($_POST['id_imagen'] ?? 0);
        if (!contenido_existe($pdo, $id)) {
            admin_api_deny(404, 'Página no encontrada');
        }
        $res = contenido_pagina_galeria_eliminar($pdo, $id, $idImagen);
        if (!$res['ok']) {
            admin_api_deny(400, $res['msg'] ?? 'No se pudo eliminar');
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_contenido'] ?? 0);
        $slug = contenido_slugify((string) ($_POST['slug'] ?? ''));
        $seccion = contenido_slugify((string) ($_POST['seccion'] ?? ''));
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $contenidoHtml = (string) ($_POST['contenido_html'] ?? '');
        $metaTitulo = trim((string) ($_POST['meta_titulo'] ?? '')) ?: null;
        $metaDescripcion = trim((string) ($_POST['meta_descripcion'] ?? '')) ?: null;
        $estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
        $orden = (int) ($_POST['orden'] ?? 0);

        if ($slug === '' || $titulo === '') {
            admin_api_deny(400, 'Slug y título son obligatorios');
        }
        if ($seccion === '') {
            $seccion = $slug;
        }

        $stSlug = $pdo->prepare('SELECT id_contenido FROM contenido_pagina WHERE slug = ? AND id_contenido <> ? LIMIT 1');
        $stSlug->execute([$slug, $id]);
        if ($stSlug->fetchColumn()) {
            admin_api_deny(400, 'El slug ya está en uso');
        }

        $imagenActual = null;
        if ($id > 0) {
            $stImg = $pdo->prepare('SELECT imagen FROM contenido_pagina WHERE id_contenido = ? LIMIT 1');
            $stImg->execute([$id]);
            $imagenActual = $stImg->fetchColumn();
            $imagenActual = $imagenActual !== false ? (string) $imagenActual : null;
        }

        if ($id > 0) {
            if (!contenido_existe($pdo, $id)) {
                admin_api_deny(404, 'Página no encontrada');
            }
            $pdo->prepare(
                'UPDATE contenido_pagina
                 SET slug = ?, seccion = ?, titulo = ?, contenido_html = ?,
                     meta_titulo = ?, meta_descripcion = ?, estado = ?, orden = ?
                 WHERE id_contenido = ?'
            )->execute([
                $slug, $seccion, $titulo, $contenidoHtml,
                $metaTitulo, $metaDescripcion, $estado, $orden, $id,
            ]);
        } else {
            $pdo->prepare(
                'INSERT INTO contenido_pagina
                 (slug, seccion, titulo, contenido_html, imagen, meta_titulo, meta_descripcion, estado, orden)
                 VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?)'
            )->execute([
                $slug, $seccion, $titulo, $contenidoHtml,
                $metaTitulo, $metaDescripcion, $estado, $orden,
            ]);
            $id = (int) $pdo->lastInsertId();
        }

        if (!empty($_FILES['galeria']['name'])) {
            contenido_pagina_galeria_subir_archivos($pdo, $id, $_FILES['galeria']);
        } else {
            contenido_pagina_galeria_sincronizar_portada($pdo, $id);
        }

        echo json_encode([
            'ok' => true,
            'msg' => 'Contenido guardado correctamente',
            'id_contenido' => $id,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_contenido'] ?? 0);
        if ($id <= 0) {
            admin_api_deny(400, 'ID inválido');
        }

        $st = $pdo->prepare('SELECT id_contenido, imagen FROM contenido_pagina WHERE id_contenido = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            admin_api_deny(404, 'Página no encontrada');
        }

        contenido_pagina_galeria_borrar_todas($pdo, $id);
        contenido_pagina_borrar_archivo_imagen($row['imagen'] ?? null);
        $pdo->prepare('DELETE FROM contenido_pagina WHERE id_contenido = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Página eliminada correctamente'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(500, $e->getMessage());
}
