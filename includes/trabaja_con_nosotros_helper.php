<?php
declare(strict_types=1);

function trabaja_puesto_estados(): array
{
    return ['vigente', 'inactivo'];
}

function trabaja_postulacion_estados_revision(): array
{
    return ['nuevo', 'revisado', 'descartado', 'interesante'];
}

/** Días de conservación de postulaciones y CV antes del borrado total. */
function trabaja_postulacion_dias_retencion(): int
{
    return 90;
}

/**
 * Elimina una postulación, sus puestos asociados y el archivo CV.
 *
 * @return array{ok:bool,msg?:string}
 */
function trabaja_postulacion_eliminar_completa(PDO $pdo, int $idPostulacion): array
{
    $idPostulacion = max(0, $idPostulacion);
    if ($idPostulacion <= 0) {
        return ['ok' => false, 'msg' => 'Postulación no válida.'];
    }

    require_once __DIR__ . '/trabaja_cv_helper.php';

    $st = $pdo->prepare('SELECT cv_ruta FROM trabaja_postulacion WHERE id_postulacion = ? LIMIT 1');
    $st->execute([$idPostulacion]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Postulación no encontrada.'];
    }
    $cvRuta = trim((string) ($row['cv_ruta'] ?? ''));

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM trabaja_postulacion_puesto WHERE id_postulacion = ?')
            ->execute([$idPostulacion]);
        $del = $pdo->prepare('DELETE FROM trabaja_postulacion WHERE id_postulacion = ?');
        $del->execute([$idPostulacion]);
        if ($del->rowCount() < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'msg' => 'No se pudo eliminar la postulación.'];
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if ($cvRuta !== '') {
        trabaja_cv_eliminar($cvRuta);
    }

    return ['ok' => true];
}

/**
 * Borra postulaciones con fecha_registro anterior a N días (CV + filas en BD/admin).
 *
 * @return array{ok:bool,revisadas:int,eliminadas:int,errores:int}
 */
function trabaja_postulaciones_purgar_vencidas(PDO $pdo, ?int $dias = null, int $limite = 200): array
{
    $dias = $dias ?? trabaja_postulacion_dias_retencion();
    $dias = max(1, $dias);
    $limite = max(1, min(500, $limite));

    $st = $pdo->prepare(
        'SELECT id_postulacion
         FROM trabaja_postulacion
         WHERE fecha_registro < DATE_SUB(NOW(), INTERVAL ' . $dias . ' DAY)
         ORDER BY fecha_registro ASC
         LIMIT ' . $limite
    );
    $st->execute();
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);

    $eliminadas = 0;
    $errores = 0;
    foreach ($ids as $id) {
        try {
            $res = trabaja_postulacion_eliminar_completa($pdo, $id);
            if (!empty($res['ok'])) {
                $eliminadas++;
            } else {
                $errores++;
            }
        } catch (Throwable $e) {
            $errores++;
            error_log('trabaja_postulaciones_purgar_vencidas id=' . $id . ': ' . $e->getMessage());
        }
    }

    return [
        'ok' => true,
        'revisadas' => count($ids),
        'eliminadas' => $eliminadas,
        'errores' => $errores,
    ];
}

function trabaja_slugify(string $text): string
{
    $t = trim(mb_strtolower($text, 'UTF-8'));
    $map = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ];
    $t = strtr($t, $map);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t) ?? '';
    $t = trim($t, '-');
    return $t !== '' ? $t : 'puesto';
}

/**
 * @return list<array{id_puesto:int,nombre:string,slug:string,descripcion:?string,estado:string}>
 */
function trabaja_puestos_listar(PDO $pdo, ?string $estado = null): array
{
    $sql = 'SELECT id_puesto, nombre, slug, descripcion, estado FROM trabaja_puesto';
    $params = [];
    if ($estado !== null && $estado !== '') {
        $sql .= ' WHERE estado = :e';
        $params[':e'] = $estado;
    }
    $sql .= ' ORDER BY nombre ASC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $out = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $out[] = [
            'id_puesto' => (int) $row['id_puesto'],
            'nombre' => (string) $row['nombre'],
            'slug' => (string) $row['slug'],
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
            'estado' => (string) $row['estado'],
        ];
    }
    return $out;
}

/**
 * @param list<int> $ids
 * @return list<int>
 */
function trabaja_puestos_filtrar_vigentes_ids(PDO $pdo, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));
    if ($ids === []) {
        return [];
    }
    $place = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        "SELECT id_puesto FROM trabaja_puesto
         WHERE estado = 'vigente' AND id_puesto IN ($place)"
    );
    $st->execute($ids);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

/**
 * @param list<int> $idsPuesto
 */
function trabaja_postulacion_sync_puestos(PDO $pdo, int $idPostulacion, array $idsPuesto): void
{
    $pdo->prepare('DELETE FROM trabaja_postulacion_puesto WHERE id_postulacion = ?')->execute([$idPostulacion]);
    $idsPuesto = array_values(array_unique(array_filter(array_map('intval', $idsPuesto), static fn ($id) => $id > 0)));
    if ($idsPuesto === []) {
        return;
    }
    $st = $pdo->prepare(
        'INSERT INTO trabaja_postulacion_puesto (id_postulacion, id_puesto) VALUES (?, ?)'
    );
    foreach ($idsPuesto as $idP) {
        $st->execute([$idPostulacion, $idP]);
    }
}

/**
 * @return list<array{id_puesto:int,nombre:string}>
 */
function trabaja_postulacion_puestos(PDO $pdo, int $idPostulacion): array
{
    $st = $pdo->prepare(
        'SELECT p.id_puesto, p.nombre
         FROM trabaja_postulacion_puesto pp
         INNER JOIN trabaja_puesto p ON p.id_puesto = pp.id_puesto
         WHERE pp.id_postulacion = ?
         ORDER BY p.nombre ASC'
    );
    $st->execute([$idPostulacion]);
    $out = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $out[] = [
            'id_puesto' => (int) $row['id_puesto'],
            'nombre' => (string) $row['nombre'],
        ];
    }
    return $out;
}

function trabaja_slug_unico_puesto(PDO $pdo, string $base, int $exceptId = 0): string
{
    $slug = trabaja_slugify($base);
    $n = 0;
    while (true) {
        $try = $n === 0 ? $slug : ($slug . '-' . $n);
        $st = $pdo->prepare(
            'SELECT id_puesto FROM trabaja_puesto WHERE slug = ? AND id_puesto <> ? LIMIT 1'
        );
        $st->execute([$try, $exceptId]);
        if (!$st->fetchColumn()) {
            return $try;
        }
        $n++;
        if ($n > 200) {
            return $slug . '-' . bin2hex(random_bytes(3));
        }
    }
}
