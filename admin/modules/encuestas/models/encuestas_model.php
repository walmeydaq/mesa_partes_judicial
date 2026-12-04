<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap([
    'auth' => 'admin',
    'csrf' => true,
]);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/encuesta_helper.php';
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';

/** @var PDO $pdo */
$pdo = $GLOBALS['pdo'];

/**
 * @param array<string,mixed>|null $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function encuestas_admin_procesar_imagen(?array $file, string $relDir, string $prefix): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'msg' => '', 'db_url' => ''];
    }
    return image_upload_procesar($file, $relDir, $prefix, 1366, 5 * 1024 * 1024);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
    if ($method === 'GET' && $action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $ambito = trim((string) ($_GET['ambito'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));

        $where = '1=1';
        $params = [];
        if ($ambito !== '' && isset(encuesta_ambitos()[$ambito])) {
            $where .= ' AND e.ambito = :ambito';
            $params[':ambito'] = $ambito;
        }
        if ($estado !== '' && isset(encuesta_estados()[$estado])) {
            $where .= ' AND e.estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($q !== '') {
            $where .= ' AND (e.titulo LIKE :q OR e.slug LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM encuesta e WHERE $where");
        $stmtTot->execute($params);
        $totalItems = (int) $stmtTot->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT e.*,
                       (SELECT COUNT(*) FROM encuesta_respuesta r WHERE r.id_encuesta = e.id_encuesta) AS total_respuestas
                FROM encuesta e
                WHERE $where
                ORDER BY e.fecha_creacion DESC
                LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_pages' => $meta['total_pages'],
            'total_items' => $meta['total_items'],
            'pagination' => $meta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $enc = encuesta_obtener($pdo, $id);
        if (!$enc) {
            echo json_encode(['ok' => false, 'msg' => 'No encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $enc['preguntas'] = encuesta_cargar_preguntas($pdo, $id);
        $enc['total_respuestas'] = encuesta_contar_respuestas($pdo, $id);
        echo json_encode(['ok' => true, 'data' => $enc], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'resultados') {
        $id = (int) ($_GET['id'] ?? 0);
        if (!encuesta_obtener($pdo, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'No encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => true, 'data' => encuesta_agregar_resultados($pdo, $id)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'export_csv') {
        $id = (int) ($_GET['id'] ?? 0);
        $enc = encuesta_obtener($pdo, $id);
        if (!$enc) {
            http_response_code(404);
            echo 'No encontrada';
            exit;
        }
        $preguntas = encuesta_cargar_preguntas($pdo, $id);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="encuesta-' . preg_replace('/[^a-z0-9\-]/i', '', (string) $enc['slug']) . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        $headers = ['id_respuesta', 'id_usuario', 'fecha_envio'];
        foreach ($preguntas as $p) {
            $headers[] = 'P' . $p['id_pregunta'] . '_' . mb_substr(preg_replace('/\s+/', '_', (string) $p['enunciado']) ?? '', 0, 40);
        }
        fputcsv($out, $headers);

        $st = $pdo->prepare(
            'SELECT id_respuesta, id_usuario, fecha_envio FROM encuesta_respuesta WHERE id_encuesta = ? ORDER BY id_respuesta ASC'
        );
        $st->execute([$id]);
        $respuestas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stI = $pdo->prepare(
            'SELECT id_pregunta, id_opcion, valor_texto, valor_numero FROM encuesta_respuesta_item WHERE id_respuesta = ?'
        );
        $opMap = [];
        foreach ($preguntas as $p) {
            foreach ($p['opciones'] as $op) {
                $opMap[(int) $op['id_opcion']] = $op['texto'];
            }
        }
        foreach ($respuestas as $r) {
            $stI->execute([(int) $r['id_respuesta']]);
            $byQ = [];
            foreach ($stI->fetchAll(PDO::FETCH_ASSOC) ?: [] as $it) {
                $qid = (int) $it['id_pregunta'];
                $parts = $byQ[$qid] ?? [];
                if (!empty($it['id_opcion'])) {
                    $parts[] = $opMap[(int) $it['id_opcion']] ?? ('#' . $it['id_opcion']);
                } elseif ($it['valor_numero'] !== null) {
                    $parts[] = (string) $it['valor_numero'];
                } elseif ($it['valor_texto'] !== null) {
                    $parts[] = (string) $it['valor_texto'];
                }
                $byQ[$qid] = $parts;
            }
            $line = [$r['id_respuesta'], $r['id_usuario'], $r['fecha_envio']];
            foreach ($preguntas as $p) {
                $qid = (int) $p['id_pregunta'];
                $line[] = isset($byQ[$qid]) ? implode(' | ', $byQ[$qid]) : '';
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    if ($method === 'POST' && $action === 'guardar') {
        $id = (int) ($_POST['id_encuesta'] ?? 0);
        $ambito = (string) ($_POST['ambito'] ?? 'publico');
        if (!isset(encuesta_ambitos()[$ambito])) {
            $ambito = 'publico';
        }
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        if ($titulo === '') {
            echo json_encode(['ok' => false, 'msg' => 'El título es obligatorio.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $estado = (string) ($_POST['estado'] ?? 'borrador');
        if (!isset(encuesta_estados()[$estado])) {
            $estado = 'borrador';
        }
        $mostrar = !empty($_POST['mostrar_resultados']) ? 1 : 0;
        $exige = isset($_POST['exige_login']) ? (!empty($_POST['exige_login']) ? 1 : 0) : 1;
        $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($_POST['fecha_fin'] ?? ''));
        $fi = ($fechaInicio !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $fechaInicio)) ? $fechaInicio : null;
        $ff = ($fechaFin !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $fechaFin)) ? $fechaFin : null;

        $slugIn = trim((string) ($_POST['slug'] ?? ''));
        $slugBase = $slugIn !== '' ? $slugIn : $titulo;

        $preguntasRaw = $_POST['preguntas'] ?? '[]';
        if (is_string($preguntasRaw)) {
            $preguntas = json_decode($preguntasRaw, true);
        } else {
            $preguntas = $preguntasRaw;
        }
        if (!is_array($preguntas)) {
            $preguntas = [];
        }

        // Imágenes de preguntas y opciones (por índice del array JSON)
        foreach ($preguntas as $idx => &$pRef) {
            if (!is_array($pRef)) {
                continue;
            }
            $fileKey = 'pregunta_imagen_' . (int) $idx;
            $file = $_FILES[$fileKey] ?? null;
            if (is_array($file) && isset($file['error']) && (int) $file['error'] === UPLOAD_ERR_OK) {
                $resQ = encuestas_admin_procesar_imagen($file, 'img/encuestas/preguntas', 'encq_');
                if (!$resQ['ok'] || empty($resQ['db_url']) || !encuesta_pregunta_imagen_path_valida((string) $resQ['db_url'])) {
                    echo json_encode(['ok' => false, 'msg' => $resQ['msg'] ?: 'No se pudo subir la imagen de una pregunta.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $pRef['url_imagen'] = (string) $resQ['db_url'];
            } else {
                $keep = trim((string) ($pRef['url_imagen'] ?? ''));
                $pRef['url_imagen'] = encuesta_pregunta_imagen_path_valida($keep) ? $keep : '';
            }

            $ops = $pRef['opciones'] ?? [];
            if (!is_array($ops)) {
                $ops = [];
            }
            $opsNorm = [];
            foreach ($ops as $oi => $op) {
                if (is_string($op)) {
                    $texto = trim($op);
                    $opUrl = '';
                } elseif (is_array($op)) {
                    $texto = trim((string) ($op['texto'] ?? ''));
                    $opUrl = trim((string) ($op['url_imagen'] ?? ''));
                } else {
                    continue;
                }
                if ($texto === '') {
                    continue;
                }
                $fileOp = $_FILES['opcion_imagen_' . (int) $idx . '_' . (int) $oi] ?? null;
                if (is_array($fileOp) && isset($fileOp['error']) && (int) $fileOp['error'] === UPLOAD_ERR_OK) {
                    $resO = encuestas_admin_procesar_imagen($fileOp, 'img/encuestas/opciones', 'enco_');
                    if (!$resO['ok'] || empty($resO['db_url']) || !encuesta_opcion_imagen_path_valida((string) $resO['db_url'])) {
                        echo json_encode(['ok' => false, 'msg' => $resO['msg'] ?: 'No se pudo subir la imagen de una opción.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    $opUrl = (string) $resO['db_url'];
                } elseif (!encuesta_opcion_imagen_path_valida($opUrl)) {
                    $opUrl = '';
                }
                $opsNorm[] = ['texto' => $texto, 'url_imagen' => $opUrl];
            }
            $pRef['opciones'] = $opsNorm;
        }
        unset($pRef);

        $quitarImagen = !empty($_POST['quitar_imagen']);
        $nuevaImgEnc = '';
        $fileEnc = $_FILES['imagen'] ?? null;
        if (is_array($fileEnc) && isset($fileEnc['error']) && (int) $fileEnc['error'] === UPLOAD_ERR_OK) {
            $resE = encuestas_admin_procesar_imagen($fileEnc, 'img/encuestas', 'enc_');
            if (!$resE['ok'] || empty($resE['db_url']) || !encuesta_imagen_path_valida((string) $resE['db_url'])) {
                echo json_encode(['ok' => false, 'msg' => $resE['msg'] ?: 'No se pudo subir la imagen de la encuesta.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $nuevaImgEnc = (string) $resE['db_url'];
        }

        if ($id > 0) {
            $exist = encuesta_obtener($pdo, $id);
            if (!$exist) {
                echo json_encode(['ok' => false, 'msg' => 'No encontrada'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $slug = encuesta_slug_unico($pdo, $slugBase, $id);
            $oldImg = trim((string) ($exist['url_imagen'] ?? ''));
            $urlImg = $oldImg;
            if ($nuevaImgEnc !== '') {
                $urlImg = $nuevaImgEnc;
            } elseif ($quitarImagen) {
                $urlImg = '';
            }
            if ($urlImg !== '' && !encuesta_imagen_path_valida($urlImg)) {
                $urlImg = '';
            }

            $pdo->prepare(
                'UPDATE encuesta SET ambito=?, titulo=?, slug=?, descripcion=?, url_imagen=?, estado=?, exige_login=?, mostrar_resultados=?,
                 fecha_inicio=?, fecha_fin=? WHERE id_encuesta=?'
            )->execute([$ambito, mb_substr($titulo, 0, 200), $slug, $descripcion !== '' ? $descripcion : null, $urlImg, $estado, $exige, $mostrar, $fi, $ff, $id]);

            if ($oldImg !== '' && $oldImg !== $urlImg) {
                encuesta_borrar_archivo_imagen($oldImg);
            }

            $cnt = encuesta_contar_respuestas($pdo, $id);
            if ($cnt === 0) {
                $rep = encuesta_reemplazar_preguntas($pdo, $id, $preguntas);
                if (!$rep['ok']) {
                    echo json_encode($rep, JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            echo json_encode(['ok' => true, 'msg' => 'Encuesta actualizada.', 'id' => $id], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $slug = encuesta_slug_unico($pdo, $slugBase, null);
        $urlImg = $nuevaImgEnc !== '' && encuesta_imagen_path_valida($nuevaImgEnc) ? $nuevaImgEnc : '';
        $pdo->prepare(
            'INSERT INTO encuesta (ambito, titulo, slug, descripcion, url_imagen, estado, exige_login, mostrar_resultados, fecha_inicio, fecha_fin)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([$ambito, mb_substr($titulo, 0, 200), $slug, $descripcion !== '' ? $descripcion : null, $urlImg, $estado, $exige, $mostrar, $fi, $ff]);
        $newId = (int) $pdo->lastInsertId();
        $rep = encuesta_reemplazar_preguntas($pdo, $newId, $preguntas);
        if (!$rep['ok']) {
            echo json_encode(['ok' => false, 'msg' => $rep['msg'], 'id' => $newId], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => true, 'msg' => 'Encuesta creada.', 'id' => $newId], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'cambiar_estado') {
        $id = (int) ($_POST['id_encuesta'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if (!encuesta_obtener($pdo, $id) || !isset(encuesta_estados()[$estado])) {
            echo json_encode(['ok' => false, 'msg' => 'Datos inválidos'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $pdo->prepare('UPDATE encuesta SET estado = ? WHERE id_encuesta = ?')->execute([$estado, $id]);
        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'eliminar') {
        $id = (int) ($_POST['id_encuesta'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $enc = encuesta_obtener($pdo, $id);
        $stImgQ = $pdo->prepare('SELECT url_imagen FROM encuesta_pregunta WHERE id_encuesta = ?');
        $stImgQ->execute([$id]);
        $qImgs = $stImgQ->fetchAll(PDO::FETCH_COLUMN) ?: [];

        $stIds = $pdo->prepare('SELECT id_pregunta FROM encuesta_pregunta WHERE id_encuesta = ?');
        $stIds->execute([$id]);
        $qids = $stIds->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $opImgs = [];
        if ($qids) {
            $in = implode(',', array_fill(0, count($qids), '?'));
            $stOpImg = $pdo->prepare("SELECT url_imagen FROM encuesta_opcion WHERE id_pregunta IN ($in)");
            $stOpImg->execute(array_values($qids));
            $opImgs = $stOpImg->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        $stR = $pdo->prepare('SELECT id_respuesta FROM encuesta_respuesta WHERE id_encuesta = ?');
        $stR->execute([$id]);
        $rids = $stR->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if ($rids) {
            $in = implode(',', array_fill(0, count($rids), '?'));
            $pdo->prepare("DELETE FROM encuesta_respuesta_item WHERE id_respuesta IN ($in)")->execute(array_values($rids));
        }
        $pdo->prepare('DELETE FROM encuesta_respuesta WHERE id_encuesta = ?')->execute([$id]);
        if ($qids) {
            $in = implode(',', array_fill(0, count($qids), '?'));
            $pdo->prepare("DELETE FROM encuesta_opcion WHERE id_pregunta IN ($in)")->execute(array_values($qids));
        }
        $pdo->prepare('DELETE FROM encuesta_pregunta WHERE id_encuesta = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM encuesta WHERE id_encuesta = ?')->execute([$id]);

        if ($enc) {
            encuesta_borrar_archivo_imagen(trim((string) ($enc['url_imagen'] ?? '')));
        }
        foreach ($qImgs as $qi) {
            encuesta_borrar_archivo_imagen(trim((string) $qi));
        }
        foreach ($opImgs as $oi) {
            encuesta_borrar_archivo_imagen(trim((string) $oi));
        }

        echo json_encode(['ok' => true, 'msg' => 'Encuesta eliminada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error del servidor'], JSON_UNESCAPED_UNICODE);
}
