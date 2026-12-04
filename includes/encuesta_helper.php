<?php
declare(strict_types=1);

/**
 * Helper de encuestas (ámbitos publico | portal).
 */

function encuesta_ambitos(): array
{
    return [
        'publico' => 'Tema público',
        'portal' => 'Sobre el portal',
    ];
}

function encuesta_estados(): array
{
    return [
        'borrador' => 'Borrador',
        'activa' => 'Activa',
        'cerrada' => 'Cerrada',
    ];
}

function encuesta_tipos_pregunta(): array
{
    return [
        'opcion_unica' => 'Opción única',
        'opcion_multiple' => 'Opción múltiple',
        'escala' => 'Escala',
        'texto_corto' => 'Texto corto',
        'texto_largo' => 'Texto largo',
        'si_no' => 'Sí / No',
    ];
}

function encuesta_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/encuestas/[A-Za-z0-9._-]+\.webp$#', $path);
}

function encuesta_pregunta_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/encuestas/preguntas/[A-Za-z0-9._-]+\.webp$#', $path);
}

function encuesta_opcion_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/encuestas/opciones/[A-Za-z0-9._-]+\.webp$#', $path);
}

/** URL pública o vacío si no hay imagen válida. */
function encuesta_imagen_url_publica(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (
        encuesta_imagen_path_valida($path)
        || encuesta_pregunta_imagen_path_valida($path)
        || encuesta_opcion_imagen_path_valida($path)
    ) {
        return '/' . ltrim(str_replace('\\', '/', $path), '/');
    }
    return '';
}

function encuesta_borrar_archivo_imagen(string $path): void
{
    $path = trim($path);
    if (
        $path === ''
        || (
            !encuesta_imagen_path_valida($path)
            && !encuesta_pregunta_imagen_path_valida($path)
            && !encuesta_opcion_imagen_path_valida($path)
        )
    ) {
        return;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($full)) {
        @unlink($full);
    }
}

function encuesta_tipo_con_opciones(string $tipo): bool
{
    return in_array($tipo, ['opcion_unica', 'opcion_multiple'], true);
}

function encuesta_slugify(string $titulo): string
{
    $s = mb_strtolower(trim($titulo), 'UTF-8');
    $map = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n'];
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    if ($s === '') {
        $s = 'encuesta';
    }
    return mb_substr($s, 0, 200);
}

function encuesta_slug_unico(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = encuesta_slugify($base);
    $candidate = $slug;
    $n = 2;
    while (true) {
        $sql = 'SELECT id_encuesta FROM encuesta WHERE slug = ?';
        $params = [$candidate];
        if ($excludeId !== null) {
            $sql .= ' AND id_encuesta <> ?';
            $params[] = $excludeId;
        }
        $st = $pdo->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        if (!$st->fetchColumn()) {
            return $candidate;
        }
        $candidate = mb_substr($slug, 0, 190) . '-' . $n;
        $n++;
        if ($n > 500) {
            return $slug . '-' . bin2hex(random_bytes(3));
        }
    }
}

function encuesta_meta_decode(?string $raw): array
{
    if ($raw === null || $raw === '') {
        return [];
    }
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}

function encuesta_esta_vigente(array $enc): bool
{
    if (($enc['estado'] ?? '') !== 'activa') {
        return false;
    }
    $now = time();
    $ini = !empty($enc['fecha_inicio']) ? strtotime((string) $enc['fecha_inicio']) : null;
    $fin = !empty($enc['fecha_fin']) ? strtotime((string) $enc['fecha_fin']) : null;
    if ($ini !== null && $ini !== false && $now < $ini) {
        return false;
    }
    if ($fin !== null && $fin !== false && $now > $fin) {
        return false;
    }
    return true;
}

function encuesta_obtener(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM encuesta WHERE id_encuesta = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function encuesta_obtener_por_slug(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare('SELECT * FROM encuesta WHERE slug = ? LIMIT 1');
    $st->execute([trim($slug)]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function encuesta_cargar_preguntas(PDO $pdo, int $idEncuesta): array
{
    $st = $pdo->prepare(
        'SELECT * FROM encuesta_pregunta WHERE id_encuesta = ? ORDER BY orden ASC, id_pregunta ASC'
    );
    $st->execute([$idEncuesta]);
    $preguntas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if (!$preguntas) {
        return [];
    }
    $ids = array_map(static fn ($p) => (int) $p['id_pregunta'], $preguntas);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stO = $pdo->prepare(
        "SELECT * FROM encuesta_opcion WHERE id_pregunta IN ($in) ORDER BY orden ASC, id_opcion ASC"
    );
    $stO->execute($ids);
    $byQ = [];
    foreach ($stO->fetchAll(PDO::FETCH_ASSOC) ?: [] as $op) {
        $qid = (int) $op['id_pregunta'];
        $byQ[$qid][] = $op;
    }
    foreach ($preguntas as &$p) {
        $p['meta'] = encuesta_meta_decode(isset($p['meta']) ? (is_string($p['meta']) ? $p['meta'] : json_encode($p['meta'])) : null);
        $p['opciones'] = $byQ[(int) $p['id_pregunta']] ?? [];
    }
    unset($p);
    return $preguntas;
}

function encuesta_usuario_ya_respondio(PDO $pdo, int $idEncuesta, int $idUsuario): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM encuesta_respuesta WHERE id_encuesta = ? AND id_usuario = ? LIMIT 1'
    );
    $st->execute([$idEncuesta, $idUsuario]);
    return (bool) $st->fetchColumn();
}

function encuesta_contar_respuestas(PDO $pdo, int $idEncuesta): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM encuesta_respuesta WHERE id_encuesta = ?');
    $st->execute([$idEncuesta]);
    return (int) $st->fetchColumn();
}

/**
 * @param list<array{id_pregunta:int,id_opcion?:int|null,id_opciones?:list<int>,valor_texto?:string|null,valor_numero?:float|null}> $items
 * @return array{ok:bool,msg:string,id_respuesta?:int}
 */
function encuesta_guardar_respuesta(PDO $pdo, int $idEncuesta, int $idUsuario, array $items, string $ip = ''): array
{
    $enc = encuesta_obtener($pdo, $idEncuesta);
    if (!$enc) {
        return ['ok' => false, 'msg' => 'Encuesta no encontrada.'];
    }
    if (!encuesta_esta_vigente($enc)) {
        return ['ok' => false, 'msg' => 'La encuesta no está disponible.'];
    }
    if ((int) ($enc['exige_login'] ?? 1) === 1 && $idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Debes iniciar sesión para responder.'];
    }
    if (encuesta_usuario_ya_respondio($pdo, $idEncuesta, $idUsuario)) {
        return ['ok' => false, 'msg' => 'Ya respondiste esta encuesta.'];
    }

    $preguntas = encuesta_cargar_preguntas($pdo, $idEncuesta);
    if (!$preguntas) {
        return ['ok' => false, 'msg' => 'La encuesta no tiene preguntas.'];
    }

    $byId = [];
    foreach ($preguntas as $p) {
        $byId[(int) $p['id_pregunta']] = $p;
    }

    $itemsByQ = [];
    foreach ($items as $it) {
        $qid = (int) ($it['id_pregunta'] ?? 0);
        if ($qid > 0) {
            $itemsByQ[$qid] = $it;
        }
    }

    $rows = [];
    foreach ($preguntas as $p) {
        $qid = (int) $p['id_pregunta'];
        $tipo = (string) $p['tipo'];
        $obl = (int) ($p['obligatoria'] ?? 1) === 1;
        $it = $itemsByQ[$qid] ?? null;
        $opcionesValidas = array_map(static fn ($o) => (int) $o['id_opcion'], $p['opciones'] ?? []);

        if ($tipo === 'opcion_unica') {
            $oid = (int) ($it['id_opcion'] ?? 0);
            if ($oid <= 0) {
                if ($obl) {
                    return ['ok' => false, 'msg' => 'Responde: ' . $p['enunciado']];
                }
                continue;
            }
            if (!in_array($oid, $opcionesValidas, true)) {
                return ['ok' => false, 'msg' => 'Opción inválida.'];
            }
            $rows[] = ['id_pregunta' => $qid, 'id_opcion' => $oid, 'valor_texto' => null, 'valor_numero' => null];
        } elseif ($tipo === 'opcion_multiple') {
            $oids = $it['id_opciones'] ?? [];
            if (!is_array($oids)) {
                $oids = [];
            }
            $oids = array_values(array_unique(array_map('intval', $oids)));
            if (!$oids) {
                if ($obl) {
                    return ['ok' => false, 'msg' => 'Responde: ' . $p['enunciado']];
                }
                continue;
            }
            foreach ($oids as $oid) {
                if (!in_array($oid, $opcionesValidas, true)) {
                    return ['ok' => false, 'msg' => 'Opción inválida.'];
                }
                $rows[] = ['id_pregunta' => $qid, 'id_opcion' => $oid, 'valor_texto' => null, 'valor_numero' => null];
            }
        } elseif ($tipo === 'escala') {
            $meta = is_array($p['meta'] ?? null) ? $p['meta'] : [];
            $min = isset($meta['min']) ? (float) $meta['min'] : 1.0;
            $max = isset($meta['max']) ? (float) $meta['max'] : 5.0;
            if (!isset($it['valor_numero']) || $it['valor_numero'] === '' || $it['valor_numero'] === null) {
                if ($obl) {
                    return ['ok' => false, 'msg' => 'Responde: ' . $p['enunciado']];
                }
                continue;
            }
            $num = (float) $it['valor_numero'];
            if ($num < $min || $num > $max) {
                return ['ok' => false, 'msg' => 'Valor fuera de escala.'];
            }
            $rows[] = ['id_pregunta' => $qid, 'id_opcion' => null, 'valor_texto' => null, 'valor_numero' => $num];
        } elseif ($tipo === 'si_no') {
            $val = isset($it['valor_texto']) ? strtolower(trim((string) $it['valor_texto'])) : '';
            if ($val === '') {
                if ($obl) {
                    return ['ok' => false, 'msg' => 'Responde: ' . $p['enunciado']];
                }
                continue;
            }
            if (!in_array($val, ['si', 'no', 'sí'], true)) {
                return ['ok' => false, 'msg' => 'Respuesta Sí/No inválida.'];
            }
            $norm = ($val === 'si' || $val === 'sí') ? 'si' : 'no';
            $rows[] = ['id_pregunta' => $qid, 'id_opcion' => null, 'valor_texto' => $norm, 'valor_numero' => null];
        } else {
            // texto_corto / texto_largo
            $txt = isset($it['valor_texto']) ? trim((string) $it['valor_texto']) : '';
            if ($txt === '') {
                if ($obl) {
                    return ['ok' => false, 'msg' => 'Responde: ' . $p['enunciado']];
                }
                continue;
            }
            $maxLen = $tipo === 'texto_corto' ? 300 : 4000;
            if (mb_strlen($txt) > $maxLen) {
                return ['ok' => false, 'msg' => 'Texto demasiado largo.'];
            }
            $rows[] = ['id_pregunta' => $qid, 'id_opcion' => null, 'valor_texto' => $txt, 'valor_numero' => null];
        }
    }

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            'INSERT INTO encuesta_respuesta (id_encuesta, id_usuario, ip, fecha_envio) VALUES (?,?,?,NOW())'
        );
        $st->execute([$idEncuesta, $idUsuario, mb_substr($ip, 0, 45)]);
        $idResp = (int) $pdo->lastInsertId();
        $ins = $pdo->prepare(
            'INSERT INTO encuesta_respuesta_item (id_respuesta, id_pregunta, id_opcion, valor_texto, valor_numero)
             VALUES (?,?,?,?,?)'
        );
        foreach ($rows as $r) {
            $ins->execute([
                $idResp,
                $r['id_pregunta'],
                $r['id_opcion'],
                $r['valor_texto'],
                $r['valor_numero'],
            ]);
        }
        $pdo->commit();
        return ['ok' => true, 'msg' => 'Gracias por tu respuesta.', 'id_respuesta' => $idResp];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
            return ['ok' => false, 'msg' => 'Ya respondiste esta encuesta.'];
        }
        return ['ok' => false, 'msg' => 'No se pudo guardar la respuesta.'];
    }
}

/**
 * Agregados para resultados admin / públicos.
 */
function encuesta_agregar_resultados(PDO $pdo, int $idEncuesta): array
{
    $preguntas = encuesta_cargar_preguntas($pdo, $idEncuesta);
    $totalResp = encuesta_contar_respuestas($pdo, $idEncuesta);
    $out = [];

    foreach ($preguntas as $p) {
        $qid = (int) $p['id_pregunta'];
        $tipo = (string) $p['tipo'];
        $block = [
            'id_pregunta' => $qid,
            'enunciado' => $p['enunciado'],
            'tipo' => $tipo,
            'total_respuestas' => $totalResp,
            'opciones' => [],
            'promedio' => null,
            'si' => 0,
            'no' => 0,
            'textos' => [],
        ];

        if (encuesta_tipo_con_opciones($tipo)) {
            foreach ($p['opciones'] as $op) {
                $oid = (int) $op['id_opcion'];
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM encuesta_respuesta_item WHERE id_pregunta = ? AND id_opcion = ?'
                );
                $st->execute([$qid, $oid]);
                $cnt = (int) $st->fetchColumn();
                $block['opciones'][] = [
                    'id_opcion' => $oid,
                    'texto' => $op['texto'],
                    'votos' => $cnt,
                    'pct' => $totalResp > 0 ? round(($cnt / $totalResp) * 100, 1) : 0,
                ];
            }
        } elseif ($tipo === 'escala') {
            $st = $pdo->prepare(
                'SELECT AVG(valor_numero), COUNT(*) FROM encuesta_respuesta_item
                 WHERE id_pregunta = ? AND valor_numero IS NOT NULL'
            );
            $st->execute([$qid]);
            $row = $st->fetch(PDO::FETCH_NUM);
            $block['promedio'] = $row && $row[0] !== null ? round((float) $row[0], 2) : null;
            $block['n'] = (int) ($row[1] ?? 0);
        } elseif ($tipo === 'si_no') {
            $st = $pdo->prepare(
                "SELECT valor_texto, COUNT(*) c FROM encuesta_respuesta_item
                 WHERE id_pregunta = ? AND valor_texto IS NOT NULL GROUP BY valor_texto"
            );
            $st->execute([$qid]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $v = strtolower((string) $r['valor_texto']);
                if ($v === 'si' || $v === 'sí') {
                    $block['si'] = (int) $r['c'];
                } elseif ($v === 'no') {
                    $block['no'] = (int) $r['c'];
                }
            }
        } else {
            $st = $pdo->prepare(
                'SELECT valor_texto FROM encuesta_respuesta_item
                 WHERE id_pregunta = ? AND valor_texto IS NOT NULL AND valor_texto <> \'\'
                 ORDER BY id_item DESC LIMIT 50'
            );
            $st->execute([$qid]);
            $block['textos'] = array_column($st->fetchAll(PDO::FETCH_ASSOC) ?: [], 'valor_texto');
        }

        $out[] = $block;
    }

    return [
        'total_respuestas' => $totalResp,
        'preguntas' => $out,
    ];
}

/**
 * Sustituye preguntas/opciones de una encuesta (solo si no hay respuestas).
 *
 * @param list<array{tipo:string,enunciado:string,orden?:int,obligatoria?:int,meta?:array,opciones?:list<string|array{texto:string,url_imagen?:string}>,url_imagen?:string}> $preguntas
 */
function encuesta_reemplazar_preguntas(PDO $pdo, int $idEncuesta, array $preguntas): array
{
    if (encuesta_contar_respuestas($pdo, $idEncuesta) > 0) {
        return ['ok' => false, 'msg' => 'No se pueden editar preguntas: ya hay respuestas.'];
    }
    $tipos = array_keys(encuesta_tipos_pregunta());

    // Imágenes actuales (preguntas + opciones) para borrar las no reutilizadas
    $stOld = $pdo->prepare('SELECT url_imagen FROM encuesta_pregunta WHERE id_encuesta = ?');
    $stOld->execute([$idEncuesta]);
    $oldImgs = [];
    foreach ($stOld->fetchAll(PDO::FETCH_COLUMN) ?: [] as $u) {
        $u = trim((string) $u);
        if ($u !== '' && encuesta_pregunta_imagen_path_valida($u)) {
            $oldImgs[$u] = true;
        }
    }

    $stIds = $pdo->prepare('SELECT id_pregunta FROM encuesta_pregunta WHERE id_encuesta = ?');
    $stIds->execute([$idEncuesta]);
    $qids = $stIds->fetchAll(PDO::FETCH_COLUMN) ?: [];
    if ($qids) {
        $in = implode(',', array_fill(0, count($qids), '?'));
        $stOldOp = $pdo->prepare("SELECT url_imagen FROM encuesta_opcion WHERE id_pregunta IN ($in)");
        $stOldOp->execute(array_values($qids));
        foreach ($stOldOp->fetchAll(PDO::FETCH_COLUMN) ?: [] as $u) {
            $u = trim((string) $u);
            if ($u !== '' && encuesta_opcion_imagen_path_valida($u)) {
                $oldImgs[$u] = true;
            }
        }
        $pdo->prepare("DELETE FROM encuesta_opcion WHERE id_pregunta IN ($in)")->execute(array_values($qids));
    }
    $pdo->prepare('DELETE FROM encuesta_pregunta WHERE id_encuesta = ?')->execute([$idEncuesta]);

    $insP = $pdo->prepare(
        'INSERT INTO encuesta_pregunta (id_encuesta, tipo, enunciado, url_imagen, orden, obligatoria, meta) VALUES (?,?,?,?,?,?,?)'
    );
    $insO = $pdo->prepare(
        'INSERT INTO encuesta_opcion (id_pregunta, texto, url_imagen, orden) VALUES (?,?,?,?)'
    );

    $keptImgs = [];
    $orden = 0;
    foreach ($preguntas as $p) {
        $tipo = (string) ($p['tipo'] ?? '');
        if (!in_array($tipo, $tipos, true)) {
            continue;
        }
        $enun = trim((string) ($p['enunciado'] ?? ''));
        if ($enun === '') {
            continue;
        }
        $orden++;
        $obl = isset($p['obligatoria']) ? ((int) $p['obligatoria'] ? 1 : 0) : 1;
        $meta = isset($p['meta']) && is_array($p['meta']) ? json_encode($p['meta'], JSON_UNESCAPED_UNICODE) : null;
        if ($tipo === 'escala' && $meta === null) {
            $meta = json_encode(['min' => 1, 'max' => 5], JSON_UNESCAPED_UNICODE);
        }
        $urlImg = trim((string) ($p['url_imagen'] ?? ''));
        if ($urlImg !== '' && !encuesta_pregunta_imagen_path_valida($urlImg)) {
            $urlImg = '';
        }
        if ($urlImg !== '') {
            $keptImgs[$urlImg] = true;
        }
        $insP->execute([
            $idEncuesta,
            $tipo,
            mb_substr($enun, 0, 500),
            $urlImg,
            isset($p['orden']) ? (int) $p['orden'] : $orden,
            $obl,
            $meta,
        ]);
        $pid = (int) $pdo->lastInsertId();
        if (encuesta_tipo_con_opciones($tipo)) {
            $ops = $p['opciones'] ?? [];
            if (!is_array($ops)) {
                $ops = [];
            }
            $oi = 0;
            foreach ($ops as $op) {
                if (is_string($op)) {
                    $t = trim($op);
                    $opUrl = '';
                } elseif (is_array($op)) {
                    $t = trim((string) ($op['texto'] ?? ''));
                    $opUrl = trim((string) ($op['url_imagen'] ?? ''));
                } else {
                    continue;
                }
                if ($t === '') {
                    continue;
                }
                if ($opUrl !== '' && !encuesta_opcion_imagen_path_valida($opUrl)) {
                    $opUrl = '';
                }
                if ($opUrl !== '') {
                    $keptImgs[$opUrl] = true;
                }
                $oi++;
                $insO->execute([$pid, mb_substr($t, 0, 300), $opUrl, $oi]);
            }
        }
    }

    foreach (array_keys($oldImgs) as $oldPath) {
        if (empty($keptImgs[$oldPath])) {
            encuesta_borrar_archivo_imagen($oldPath);
        }
    }

    return ['ok' => true, 'msg' => 'Preguntas guardadas.'];
}
