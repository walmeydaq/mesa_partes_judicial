<?php
declare(strict_types=1);

require_once __DIR__ . '/legajo_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

function documento_ahora(): string
{
    return legajo_ahora();
}

function documento_anio(): int
{
    return legajo_anio_actual();
}

function documento_estado_etiqueta(string $estadoId): string
{
    return match ($estadoId) {
        '02' => 'En trámite',
        '03' => 'Anulado',
        default => $estadoId,
    };
}

function documento_mov_etiqueta(PDO $pdo, string $estadoId): string
{
    $st = $pdo->prepare('SELECT descripcion FROM estado_mov_doc WHERE id = ? LIMIT 1');
    $st->execute([$estadoId]);
    $txt = $st->fetchColumn();

    return $txt !== false ? (string) $txt : $estadoId;
}

function documento_catalogos(PDO $pdo, int $idUsuario): array
{
    $tipos = $pdo->query(
        "SELECT id, codigo, descripcion FROM tipo_doc WHERE estado = 'activo' ORDER BY descripcion"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $calificaciones = $pdo->query(
        "SELECT id, codigo, descripcion FROM calificacion WHERE estado = 'activo' ORDER BY descripcion"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $personal = $pdo->query(
        "SELECT id, nombres, apellido_paterno, apellido_materno, id_area_trabajo, id_cargo
         FROM personal WHERE estado = 'activo' ORDER BY apellido_paterno, nombres"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $personas = [];
    foreach ($personal as $row) {
        $personas[] = [
            'id' => (int) $row['id'],
            'nombre' => trim($row['apellido_paterno'] . ' ' . $row['apellido_materno'] . ' ' . $row['nombres']),
            'id_area_trabajo' => (int) ($row['id_area_trabajo'] ?? 0),
            'id_cargo' => (int) ($row['id_cargo'] ?? 0),
        ];
    }
    $areas = $pdo->query("SELECT id, descripcion FROM area_trabajo WHERE estado = 'activo' ORDER BY descripcion")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $cargos = $pdo->query("SELECT id, descripcion FROM cargo WHERE estado = 'activo' ORDER BY descripcion")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $stLeg = $pdo->prepare(
        "SELECT CAST(id AS CHAR) AS id, numero, tipo, anio FROM legajo WHERE id_usuario = ? AND estado_id <> '03' ORDER BY fecha_ing DESC"
    );
    $stLeg->execute([$idUsuario]);
    $usuarios = documento_usuarios($pdo);

    return [
        'tipo_doc' => $tipos,
        'calificacion' => $calificaciones,
        'personal' => $personas,
        'area_trabajo' => $areas,
        'cargo' => $cargos,
        'legajos' => $stLeg->fetchAll(PDO::FETCH_ASSOC) ?: [],
        'usuarios' => $usuarios,
    ];
}

function documento_usuarios(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id_usuario, nombres, apellidos, email FROM usuario WHERE estado = 'activo' ORDER BY nombres, apellidos LIMIT 400"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $out = [];
    foreach ($rows as $row) {
        $nombre = trim($row['nombres'] . ' ' . $row['apellidos']);
        if ($nombre === '') {
            $nombre = (string) $row['email'];
        }
        $out[] = ['id' => (int) $row['id_usuario'], 'nombre' => $nombre];
    }

    return $out;
}

function documento_usuario_activo(PDO $pdo, int $id): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM usuario WHERE id_usuario = ? AND estado = 'activo'");
    $st->execute([$id]);

    return (int) $st->fetchColumn() > 0;
}

function documento_tipo_codigo(PDO $pdo, int $id): string
{
    $st = $pdo->prepare("SELECT codigo FROM tipo_doc WHERE id = ? AND estado = 'activo' LIMIT 1");
    $st->execute([$id]);
    $cod = strtoupper((string) $st->fetchColumn());
    if ($cod === '') {
        throw new RuntimeException('Elija el tipo de documento.');
    }

    return $cod;
}

function documento_asignar_numero(PDO $pdo, string $clase): array
{
    $anio = documento_anio();
    $pdo->prepare(
        'INSERT INTO documento_serie (anio, clase, correlativo) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE correlativo = correlativo'
    )->execute([$anio, $clase]);
    $st = $pdo->prepare('SELECT correlativo FROM documento_serie WHERE anio = ? AND clase = ? FOR UPDATE');
    $st->execute([$anio, $clase]);
    $n = (int) $st->fetchColumn() + 1;
    if ($n > 99999999) {
        throw new RuntimeException('Se agotó el correlativo de documentos de este año.');
    }
    $pdo->prepare('UPDATE documento_serie SET correlativo = ? WHERE anio = ? AND clase = ?')->execute([$n, $anio, $clase]);

    return ['anio' => $anio, 'numero' => $clase . '/' . str_pad((string) $n, 8, '0', STR_PAD_LEFT) . '-' . $anio];
}

function documento_legajo_propio(PDO $pdo, int $idUsuario, string $idLegajo): ?array
{
    $idLegajo = legajo_id_txt($idLegajo);
    if ($idLegajo === '') {
        return null;
    }
    $st = $pdo->prepare(
        "SELECT CAST(id AS CHAR) AS id, tipo, estado_id, id_area_destino, id_cargo_destino
         FROM legajo WHERE id = ? AND id_usuario = ? LIMIT 1"
    );
    $st->execute([$idLegajo, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function documento_expediente_de(PDO $pdo, string $idLegajo, string $idExpediente): ?array
{
    $idExpediente = legajo_id_txt($idExpediente);
    if ($idExpediente === '') {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT CAST(id AS CHAR) AS id, estado_id FROM legajo_expediente WHERE id = ? AND id_legajo = ? LIMIT 1'
    );
    $st->execute([$idExpediente, $idLegajo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function documento_validar_destino(PDO $pdo, array $src): array
{
    $personal = legajo_post_int($src, 'id_personal_destino');
    $area = legajo_post_int($src, 'id_area_destino');
    $cargo = legajo_post_int($src, 'id_cargo_destino');
    $st = $pdo->prepare(
        "SELECT id_area_trabajo, id_cargo FROM personal WHERE id = ? AND estado = 'activo' LIMIT 1"
    );
    $st->execute([$personal]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int) ($row['id_area_trabajo'] ?? 0) !== $area || (int) ($row['id_cargo'] ?? 0) !== $cargo) {
        throw new RuntimeException('El área y el cargo deben ser los del personal elegido.');
    }
    $destino = legajo_post_int($src, 'id_usuario_destino');
    if (!documento_usuario_activo($pdo, $destino)) {
        throw new RuntimeException('Elija el usuario de destino.');
    }

    return ['personal' => $personal, 'area' => $area, 'cargo' => $cargo, 'usuario' => $destino];
}

function documento_efecto_estado(PDO $pdo, int $idUsuario, string $codigo, ?array $legajo, ?array $expediente, bool $todos): void
{
    if ($legajo === null) {
        return;
    }
    $idLegajo = (string) $legajo['id'];
    if ($codigo === 'AD') {
        $pdo->prepare("UPDATE legajo SET estado_id = '04' WHERE id = ? AND id_usuario = ?")->execute([$idLegajo, $idUsuario]);
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '04' WHERE id_legajo = ? AND estado_id = '02'")->execute([$idLegajo]);
        $areaHist = (int) ($legajo['id_area_destino'] ?? 0);
        $cargoHist = (int) ($legajo['id_cargo_destino'] ?? 0);
        legajo_historial($pdo, $idLegajo, legajo_n_tabla((string) $legajo['tipo']), '12', $idUsuario, 'Archivo por documento', $areaHist > 0 ? $areaHist : null, $cargoHist > 0 ? $cargoHist : null);
        return;
    }
    if ($codigo === 'AE' && $expediente !== null) {
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '04' WHERE id = ?")->execute([(string) $expediente['id']]);
        legajo_historial($pdo, (string) $expediente['id'], 100, '12', $idUsuario, 'Archivo de expediente', null, null);
        return;
    }
    if ($codigo === 'RE') {
        $pdo->prepare("UPDATE legajo SET estado_id = '05' WHERE id = ? AND id_usuario = ?")->execute([$idLegajo, $idUsuario]);
        if ($todos) {
            $pdo->prepare("UPDATE legajo_expediente SET estado_id = '05' WHERE id_legajo = ? AND estado_id = '02'")->execute([$idLegajo]);
        } elseif ($expediente !== null) {
            $pdo->prepare("UPDATE legajo_expediente SET estado_id = '05' WHERE id = ?")->execute([(string) $expediente['id']]);
        }
        $areaHist = (int) ($legajo['id_area_destino'] ?? 0);
        $cargoHist = (int) ($legajo['id_cargo_destino'] ?? 0);
        legajo_historial($pdo, $idLegajo, legajo_n_tabla((string) $legajo['tipo']), '12', $idUsuario, 'Ejecución por documento', $areaHist > 0 ? $areaHist : null, $cargoHist > 0 ? $cargoHist : null);
    }
}

function documento_revertir_efecto(PDO $pdo, int $idUsuario, string $codigo, ?string $idLegajo, ?string $idExpediente): void
{
    if ($idLegajo === null || $idLegajo === '') {
        return;
    }
    if ($codigo === 'AD') {
        $pdo->prepare("UPDATE legajo SET estado_id = '02' WHERE id = ? AND id_usuario = ? AND estado_id = '04'")->execute([$idLegajo, $idUsuario]);
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '02' WHERE id_legajo = ? AND estado_id = '04'")->execute([$idLegajo]);
        return;
    }
    if ($codigo === 'AE' && $idExpediente) {
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '02' WHERE id = ? AND id_legajo = ? AND estado_id = '04'")->execute([$idExpediente, $idLegajo]);
        return;
    }
    if ($codigo === 'RE') {
        $pdo->prepare("UPDATE legajo SET estado_id = '02' WHERE id = ? AND id_usuario = ? AND estado_id = '05'")->execute([$idLegajo, $idUsuario]);
        if ($idExpediente) {
            $pdo->prepare("UPDATE legajo_expediente SET estado_id = '02' WHERE id = ? AND estado_id = '05'")->execute([$idExpediente]);
        }
    }
}

function documento_ruta_valida(string $ruta): bool
{
    return (bool) preg_match('#^uploads/documentos/\d{4}/[a-z0-9]+\.pdf$#', $ruta);
}

function documento_guardar_pdfs(int $idDocumento, array $files): array
{
    $nombres = $files['name'] ?? null;
    if (!is_array($nombres)) {
        return [];
    }
    $guardados = [];
    $anio = (string) documento_anio();
    $dir = dirname(__DIR__) . '/uploads/documentos/' . $anio;
    $total = count($nombres);
    if ($total > 8) {
        throw new RuntimeException('Puede adjuntar hasta 8 PDF.');
    }
    for ($i = 0; $i < $total; $i++) {
        $err = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir un PDF.');
        }
        $tmp = (string) ($files['tmp_name'][$i] ?? '');
        $size = (int) ($files['size'][$i] ?? 0);
        $orig = basename((string) ($files['name'][$i] ?? 'documento.pdf'));
        if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > 5 * 1024 * 1024) {
            throw new RuntimeException('Cada PDF debe pesar como máximo 5 MB.');
        }
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-') {
            throw new RuntimeException('Solo se admiten archivos PDF.');
        }
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo preparar la carpeta de documentos.');
        }
        $nombre = bin2hex(random_bytes(8)) . '.pdf';
        $ruta = 'uploads/documentos/' . $anio . '/' . $nombre;
        if (!documento_ruta_valida($ruta) || !move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $nombre)) {
            throw new RuntimeException('No se pudo guardar un PDF.');
        }
        $guardados[] = ['nombre' => mb_substr($orig, 0, 180), 'ruta' => $ruta, 'orden' => count($guardados) + 1];
    }

    return $guardados;
}

function documento_borrar_rutas(array $rutas): void
{
    $base = realpath(dirname(__DIR__) . '/uploads/documentos');
    if ($base === false) {
        return;
    }
    foreach ($rutas as $ruta) {
        if (!documento_ruta_valida((string) $ruta)) {
            continue;
        }
        $abs = realpath(dirname(__DIR__) . '/' . $ruta);
        if ($abs !== false && str_starts_with($abs, $base)) {
            @unlink($abs);
        }
    }
}

function documento_guardar(PDO $pdo, int $idUsuario, array $src, array $files): int
{
    $clase = strtoupper(legajo_post_str($src, 'clase', 2));
    if (!in_array($clase, ['PI', 'PS'], true)) {
        throw new RuntimeException('Elija ingreso o salida.');
    }
    $idTipo = legajo_post_int($src, 'id_tipo_doc');
    $codigo = documento_tipo_codigo($pdo, $idTipo);
    $anioDoc = legajo_post_str($src, 'anio', 4);
    if ($anioDoc !== '' && !preg_match('/^\d{4}$/', $anioDoc)) {
        throw new RuntimeException('El año debe tener 4 dígitos.');
    }
    $idLegajo = legajo_id_txt((string) ($src['id_legajo'] ?? ''));
    $idExpediente = legajo_id_txt((string) ($src['id_expediente'] ?? ''));
    $legajo = null;
    $expediente = null;
    if ($idLegajo === '') {
        if ((string) ($src['confirmar_sin_legajo'] ?? '') !== '1') {
            throw new RuntimeException('Elija un legajo o confirme el registro sin legajo.');
        }
        $idExpediente = '';
    } else {
        $legajo = documento_legajo_propio($pdo, $idUsuario, $idLegajo);
        if ($legajo === null) {
            throw new RuntimeException('El legajo no es suyo.');
        }
        if ($idExpediente === '') {
            throw new RuntimeException('Elija el expediente.');
        }
        $expediente = documento_expediente_de($pdo, $idLegajo, $idExpediente);
        if ($expediente === null) {
            throw new RuntimeException('El expediente no pertenece al legajo.');
        }
    }
    if (in_array($codigo, ['AE', 'RE'], true) && $expediente === null) {
        throw new RuntimeException('Ese tipo de documento necesita un expediente.');
    }
    if ($codigo === 'AD' && $legajo === null) {
        throw new RuntimeException('El archivo de legajo necesita un legajo.');
    }
    $destino = documento_validar_destino($pdo, $src);
    $fechaRecep = null;
    if ($clase === 'PI') {
        $txt = legajo_post_str($src, 'fecha_recepcion', 10);
        if ($txt !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $txt)) {
            throw new RuntimeException('La fecha de recepción no es válida.');
        }
        $fechaRecep = $txt !== '' ? $txt : null;
    }
    $rutas = [];
    $pdo->beginTransaction();
    try {
        $serie = documento_asignar_numero($pdo, $clase);
        $pdo->prepare(
            'INSERT INTO documento (
                numero, clase, anio_serie, estado_id, id_legajo, id_expediente, id_tipo_doc,
                nro, anio, siglas, sumilla, procedencia, destinatario, fecha_recepcion,
                observacion, monto, id_area_destino, id_personal_destino, id_cargo_destino, id_usuario, fecha_ing
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $serie['numero'], $clase, $serie['anio'], '02',
            $idLegajo !== '' ? $idLegajo : null,
            $idExpediente !== '' ? $idExpediente : null,
            $idTipo,
            legajo_post_str($src, 'nro', 20),
            $anioDoc,
            legajo_post_str($src, 'siglas', 20),
            legajo_post_str($src, 'sumilla', 255),
            legajo_post_str($src, 'procedencia', 120),
            legajo_post_str($src, 'destinatario', 120),
            $fechaRecep,
            legajo_post_str($src, 'observacion', 255),
            legajo_post_monto($src, 'monto'),
            $destino['area'], $destino['personal'], $destino['cargo'],
            $idUsuario, documento_ahora(),
        ]);
        $id = (int) $pdo->lastInsertId();
        $pdfs = documento_guardar_pdfs($id, $files);
        $insArch = $pdo->prepare('INSERT INTO documento_archivo (id_documento, nombre, ruta, orden) VALUES (?, ?, ?, ?)');
        foreach ($pdfs as $pdf) {
            $insArch->execute([$id, $pdf['nombre'], $pdf['ruta'], $pdf['orden']]);
            $rutas[] = $pdf['ruta'];
        }
        $pdo->prepare(
            'INSERT INTO mov_doc (
                id_documento, id_usuario_origen, id_usuario_destino, id_area, id_personal, id_cargo, estado_id, fecha_ing
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $id, $idUsuario, $destino['usuario'], $destino['area'], $destino['personal'], $destino['cargo'], '05', documento_ahora(),
        ]);
        documento_efecto_estado($pdo, $idUsuario, $codigo, $legajo, $expediente, (string) ($src['aplica_todos'] ?? '') === '1');
        $pdo->commit();

        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        documento_borrar_rutas($rutas);
        throw $e;
    }
}

function documento_fila(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        'SELECT d.*, CAST(d.id_legajo AS CHAR) AS id_legajo, CAST(d.id_expediente AS CHAR) AS id_expediente,
                t.codigo AS tipo_codigo, t.descripcion AS tipo_nombre,
                (SELECT m.id_usuario_destino FROM mov_doc m WHERE m.id_documento = d.id ORDER BY m.id ASC LIMIT 1) AS id_usuario_destino
         FROM documento d
         INNER JOIN tipo_doc t ON t.id = d.id_tipo_doc
         WHERE d.id = ? LIMIT 1'
    );
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['id_legajo'] = legajo_id_txt($row['id_legajo']);
    $row['id_expediente'] = legajo_id_txt($row['id_expediente']);
    $arch = $pdo->prepare('SELECT id, nombre, orden FROM documento_archivo WHERE id_documento = ? ORDER BY orden, id');
    $arch->execute([$id]);
    $row['archivos'] = $arch->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $row['estado'] = documento_estado_etiqueta((string) $row['estado_id']);

    return $row;
}

function documento_puede_archivo(PDO $pdo, int $idUsuario, int $idArchivo): ?array
{
    $st = $pdo->prepare(
        'SELECT a.id, a.nombre, a.ruta, a.id_documento, d.id_usuario, CAST(d.id_legajo AS CHAR) AS id_legajo
         FROM documento_archivo a
         INNER JOIN documento d ON d.id = a.id_documento
         WHERE a.id = ? LIMIT 1'
    );
    $st->execute([$idArchivo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || !documento_ruta_valida((string) $row['ruta'])) {
        return null;
    }
    if ((int) $row['id_usuario'] === $idUsuario) {
        return $row;
    }
    $idLegajo = legajo_id_txt($row['id_legajo']);
    if ($idLegajo !== '' && documento_legajo_propio($pdo, $idUsuario, $idLegajo) !== null) {
        return $row;
    }
    $mov = $pdo->prepare(
        'SELECT COUNT(*) FROM mov_doc WHERE id_documento = ? AND (id_usuario_origen = ? OR id_usuario_destino = ?)'
    );
    $mov->execute([(int) $row['id_documento'], $idUsuario, $idUsuario]);
    if ((int) $mov->fetchColumn() > 0) {
        return $row;
    }

    return null;
}

function documento_listar(PDO $pdo, int $idUsuario, int $page, int $perPage): array
{
    $stCount = $pdo->prepare('SELECT COUNT(*) FROM documento WHERE id_usuario = ?');
    $stCount->execute([$idUsuario]);
    $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
    $st = $pdo->prepare(
        'SELECT d.id, d.numero, d.clase, d.estado_id, d.sumilla, d.fecha_ing,
                CAST(d.id_legajo AS CHAR) AS id_legajo, CAST(d.id_expediente AS CHAR) AS id_expediente,
                lg.numero AS legajo_numero
         FROM documento d
         LEFT JOIN legajo lg ON lg.id = d.id_legajo
         WHERE d.id_usuario = ?
         ORDER BY d.fecha_ing DESC
         LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
    );
    $st->execute([$idUsuario]);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $row['id_legajo'] = legajo_id_txt($row['id_legajo']);
        $row['id_expediente'] = legajo_id_txt($row['id_expediente']);
        $row['estado'] = documento_estado_etiqueta((string) $row['estado_id']);
        $rows[] = $row;
    }

    return ['rows' => $rows, 'pagination' => $meta];
}

function documento_anular(PDO $pdo, int $idUsuario, int $id): void
{
    $doc = documento_fila($pdo, $id);
    if ($doc === null || (int) $doc['id_usuario'] !== $idUsuario) {
        throw new RuntimeException('No se encontró el documento.');
    }
    if ((string) $doc['estado_id'] !== '02') {
        throw new RuntimeException('Solo se anula un documento en trámite.');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE documento SET estado_id = '03' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE mov_doc SET estado_id = '03' WHERE id_documento = ? AND estado_id <> '03'")->execute([$id]);
        documento_revertir_efecto($pdo, $idUsuario, (string) $doc['tipo_codigo'], $doc['id_legajo'] ?: null, $doc['id_expediente'] ?: null);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function documento_expedientes_de(PDO $pdo, int $idUsuario, string $idLegajo): array
{
    if (documento_legajo_propio($pdo, $idUsuario, $idLegajo) === null) {
        throw new RuntimeException('El legajo no es suyo.');
    }
    $st = $pdo->prepare(
        'SELECT CAST(id AS CHAR) AS id, clase, nro_externo, exp_anio, nro_caso, estado_id
         FROM legajo_expediente WHERE id_legajo = ? ORDER BY id'
    );
    $st->execute([$idLegajo]);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $row['id'] = legajo_id_txt($row['id']);
        $ref = (string) $row['clase'] === 'CA'
            ? trim($row['nro_caso'] . ' ' . $row['exp_anio'])
            : trim($row['nro_externo'] . ' ' . $row['exp_anio']);
        $row['etiqueta'] = trim($row['id'] . ' · ' . ($ref !== '' ? $ref : $row['clase']));
        $rows[] = $row;
    }

    return ['expedientes' => $rows, 'partes' => legajo_partes_de($pdo, $idLegajo)];
}

function documento_mov_visible(PDO $pdo, int $idUsuario, int $idMov): ?array
{
    $st = $pdo->prepare(
        'SELECT m.*, d.numero, d.clase, d.estado_id AS doc_estado, d.sumilla, d.id_usuario AS dueno,
                CAST(d.id_legajo AS CHAR) AS id_legajo, CAST(d.id_expediente AS CHAR) AS id_expediente
         FROM mov_doc m
         INNER JOIN documento d ON d.id = m.id_documento
         WHERE m.id = ? AND (m.id_usuario_origen = ? OR m.id_usuario_destino = ?)
         LIMIT 1'
    );
    $st->execute([$idMov, $idUsuario, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['id_legajo'] = legajo_id_txt($row['id_legajo']);
    $row['id_expediente'] = legajo_id_txt($row['id_expediente']);

    return $row;
}

function bandeja_listar(PDO $pdo, int $idUsuario, int $page, int $perPage, string $estado): array
{
    $where = '(m.id_usuario_origen = ? OR m.id_usuario_destino = ?)';
    $params = [$idUsuario, $idUsuario];
    if (preg_match('/^\d{2}$/', $estado)) {
        $where .= ' AND m.estado_id = ?';
        $params[] = $estado;
    }
    $stCount = $pdo->prepare("SELECT COUNT(*) FROM mov_doc m WHERE {$where}");
    $stCount->execute($params);
    $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
    $st = $pdo->prepare(
        "SELECT m.id, m.estado_id, m.fecha_ing, m.fecha_recepcion, m.id_usuario_origen, m.id_usuario_destino,
                d.id AS id_documento, d.numero, d.clase, d.sumilla,
                CAST(d.id_legajo AS CHAR) AS id_legajo, CAST(d.id_expediente AS CHAR) AS id_expediente,
                lg.numero AS legajo_numero,
                e.descripcion AS estado
         FROM mov_doc m
         INNER JOIN documento d ON d.id = m.id_documento
         LEFT JOIN legajo lg ON lg.id = d.id_legajo
         INNER JOIN estado_mov_doc e ON e.id = m.estado_id
         WHERE {$where}
         ORDER BY m.fecha_ing DESC
         LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
    );
    $st->execute($params);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $row['id_legajo'] = legajo_id_txt($row['id_legajo']);
        $row['id_expediente'] = legajo_id_txt($row['id_expediente']);
        $rows[] = $row;
    }

    return ['rows' => $rows, 'pagination' => $meta];
}

function bandeja_recepcionar(PDO $pdo, int $idUsuario, int $idMov): void
{
    $mov = documento_mov_visible($pdo, $idUsuario, $idMov);
    if ($mov === null || (int) $mov['id_usuario_destino'] !== $idUsuario) {
        throw new RuntimeException('Ese movimiento no está en su bandeja.');
    }
    if ((string) $mov['estado_id'] !== '04') {
        throw new RuntimeException('Solo se recepciona un documento enviado.');
    }
    $pdo->prepare("UPDATE mov_doc SET estado_id = '01', fecha_recepcion = ? WHERE id = ?")->execute([documento_ahora(), $idMov]);
}

function bandeja_calificar(PDO $pdo, int $idUsuario, array $src): void
{
    $mov = documento_mov_visible($pdo, $idUsuario, legajo_post_int($src, 'id_mov'));
    if ($mov === null || (int) $mov['id_usuario_destino'] !== $idUsuario) {
        throw new RuntimeException('No puede gestionar ese documento.');
    }
    if (!in_array((string) $mov['estado_id'], ['01', '05'], true)) {
        throw new RuntimeException('Ese documento no está listo para gestionar.');
    }
    if ((string) $mov['doc_estado'] !== '02') {
        throw new RuntimeException('El documento no está en trámite.');
    }
    $idLegajo = $mov['id_legajo'];
    $idExpediente = $mov['id_expediente'];
    if ($idLegajo === '') {
        $idLegajo = legajo_id_txt((string) ($src['id_legajo'] ?? ''));
        $idExpediente = legajo_id_txt((string) ($src['id_expediente'] ?? ''));
        if (documento_legajo_propio($pdo, $idUsuario, $idLegajo) === null) {
            throw new RuntimeException('Asocie un legajo suyo.');
        }
        if (documento_expediente_de($pdo, $idLegajo, $idExpediente) === null) {
            throw new RuntimeException('Elija el expediente de ese legajo.');
        }
    }
    $ids = [];
    foreach (['id_calificacion', 'id_calificacion2', 'id_calificacion3'] as $campo) {
        $idCal = legajo_post_int($src, $campo);
        if ($idCal > 0) {
            $stCal = $pdo->prepare("SELECT COUNT(*) FROM calificacion WHERE id = ? AND estado = 'activo'");
            $stCal->execute([$idCal]);
            if ((int) $stCal->fetchColumn() < 1) {
                throw new RuntimeException('Una calificación no está activa.');
            }
        }
        $ids[] = $idCal > 0 ? $idCal : null;
    }
    if ($ids[0] === null) {
        throw new RuntimeException('Elija al menos una calificación.');
    }
    $fecha = legajo_post_str($src, 'calificacion_fecha', 10);
    if ($fecha === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        throw new RuntimeException('Indique la fecha de calificación.');
    }
    $dias = legajo_post_int($src, 'dias_plazo');
    if ($dias < 0 || $dias > 3650) {
        throw new RuntimeException('Los días de plazo están fuera de rango.');
    }
    $plazo = null;
    if ($dias > 0) {
        $plazo = (new DateTimeImmutable($fecha))->modify('+' . $dias . ' days')->format('Y-m-d');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'UPDATE documento SET
                id_legajo = ?, id_expediente = ?,
                id_calificacion = ?, id_calificacion2 = ?, id_calificacion3 = ?,
                calificacion_sumilla = ?, calificacion_fecha = ?, dias_plazo = ?, fecha_plazo = ?,
                id_usuario_califica = ?
             WHERE id = ?'
        )->execute([
            $idLegajo, $idExpediente, $ids[0], $ids[1], $ids[2],
            legajo_post_str($src, 'calificacion_sumilla', 255), $fecha, $dias, $plazo,
            $idUsuario, (int) $mov['id_documento'],
        ]);
        if ((string) $mov['estado_id'] === '05') {
            $pdo->prepare("UPDATE mov_doc SET estado_id = '01', fecha_recepcion = COALESCE(fecha_recepcion, ?) WHERE id = ?")
                ->execute([documento_ahora(), (int) $mov['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function bandeja_emitir(PDO $pdo, int $idUsuario, array $src): int
{
    $mov = documento_mov_visible($pdo, $idUsuario, legajo_post_int($src, 'id_mov'));
    if ($mov === null || (int) $mov['id_usuario_destino'] !== $idUsuario) {
        throw new RuntimeException('No puede emitir desde ese movimiento.');
    }
    if (!in_array((string) $mov['estado_id'], ['01', '05'], true)) {
        throw new RuntimeException('El documento no está en gestión.');
    }
    $doc = documento_fila($pdo, (int) $mov['id_documento']);
    if ($doc === null || $doc['id_legajo'] === '' || $doc['id_expediente'] === '') {
        throw new RuntimeException('Asocie el legajo y el expediente antes de emitir.');
    }
    if ((int) ($doc['pronuncia_doc_id'] ?? 0) > 0) {
        throw new RuntimeException('Ese documento ya tiene un pronunciamiento.');
    }
    $destino = documento_validar_destino($pdo, $src);
    $stTipo = $pdo->prepare("SELECT id FROM tipo_doc WHERE codigo = 'ESCRITO' AND estado = 'activo' LIMIT 1");
    $stTipo->execute();
    $idTipo = (int) $stTipo->fetchColumn();
    if ($idTipo <= 0) {
        throw new RuntimeException('Falta el tipo de documento para el pronunciamiento.');
    }
    $pdo->beginTransaction();
    try {
        $serie = documento_asignar_numero($pdo, 'PS');
        $pdo->prepare(
            'INSERT INTO documento (
                numero, clase, anio_serie, estado_id, id_legajo, id_expediente, id_tipo_doc,
                nro, anio, siglas, sumilla, procedencia, destinatario,
                observacion, monto, id_area_destino, id_personal_destino, id_cargo_destino, id_usuario, fecha_ing
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $serie['numero'], 'PS', $serie['anio'], '02',
            $doc['id_legajo'], $doc['id_expediente'], $idTipo,
            '', '', '', legajo_post_str($src, 'sumilla', 255), '', '',
            'Documento de gestión', '0.00',
            $destino['area'], $destino['personal'], $destino['cargo'],
            $idUsuario, documento_ahora(),
        ]);
        $idNuevo = (int) $pdo->lastInsertId();
        $pdo->prepare(
            'UPDATE documento SET pronuncia_user = ?, pronuncia_doc_id = ?, pronuncia_fecha = ? WHERE id = ?'
        )->execute([$idUsuario, $idNuevo, documento_ahora(), (int) $doc['id']]);
        $pdo->prepare(
            'INSERT INTO mov_doc (
                id_documento, id_usuario_origen, id_usuario_destino, id_area, id_personal, id_cargo, estado_id, fecha_ing
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $idNuevo, $idUsuario, $destino['usuario'], $destino['area'], $destino['personal'], $destino['cargo'], '05', documento_ahora(),
        ]);
        $estadoActual = $destino['usuario'] === $idUsuario ? '03' : '04';
        $pdo->prepare('UPDATE mov_doc SET estado_id = ? WHERE id = ?')->execute([$estadoActual, (int) $mov['id']]);
        $pdo->commit();

        return $idNuevo;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function consulta_legajos_buscar(PDO $pdo, int $idUsuario, string $modo, string $q): array
{
    $q = trim($q);
    if (mb_strlen($q) < 2) {
        throw new RuntimeException('Escriba al menos 2 caracteres.');
    }
    $like = '%' . $q . '%';
    if ($modo === 'expediente') {
        $sql = "SELECT DISTINCT CAST(l.id AS CHAR) AS id, l.numero, l.tipo, l.anio, l.estado_id, e.descripcion AS estado
                FROM legajo l
                INNER JOIN legajo_expediente x ON x.id_legajo = l.id
                INNER JOIN estado_tramite e ON e.id = l.estado_id
                WHERE l.id_usuario = ? AND (CAST(x.id AS CHAR) LIKE ? OR x.nro_externo LIKE ? OR x.nro_caso LIKE ?)
                ORDER BY l.fecha_ing DESC LIMIT 30";
        $params = [$idUsuario, $like, $like, $like];
    } elseif ($modo === 'parte') {
        $sql = "SELECT DISTINCT CAST(l.id AS CHAR) AS id, l.numero, l.tipo, l.anio, l.estado_id, e.descripcion AS estado
                FROM legajo l
                INNER JOIN legajo_parte lp ON lp.id_legajo = l.id
                INNER JOIN parte p ON p.id = lp.id_parte
                INNER JOIN estado_tramite e ON e.id = l.estado_id
                WHERE l.id_usuario = ? AND (
                    p.nombres LIKE ? OR p.ape_paterno LIKE ? OR p.razon_social LIKE ? OR p.numero_doc LIKE ?
                )
                ORDER BY l.fecha_ing DESC LIMIT 30";
        $params = [$idUsuario, $like, $like, $like, $like];
    } else {
        $sql = "SELECT CAST(l.id AS CHAR) AS id, l.numero, l.tipo, l.anio, l.estado_id, e.descripcion AS estado
                FROM legajo l
                INNER JOIN estado_tramite e ON e.id = l.estado_id
                WHERE l.id_usuario = ? AND l.numero LIKE ?
                ORDER BY l.fecha_ing DESC LIMIT 30";
        $params = [$idUsuario, $like];
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $row['id'] = legajo_id_txt($row['id']);
        $rows[] = $row;
    }

    return $rows;
}

function consulta_legajo_detalle(PDO $pdo, int $idUsuario, string $idLegajo, string $idExpediente): array
{
    $legajo = legajo_obtener($pdo, $idLegajo, $idUsuario);
    if ($legajo === null) {
        throw new RuntimeException('No se encontró el legajo.');
    }
    $exps = documento_expedientes_de($pdo, $idUsuario, $legajo['id']);
    $docs = [];
    if ($idExpediente !== '') {
        if (documento_expediente_de($pdo, $legajo['id'], $idExpediente) === null) {
            throw new RuntimeException('El expediente no pertenece al legajo.');
        }
        $st = $pdo->prepare(
            "SELECT d.id, d.numero, d.clase, d.sumilla, d.estado_id, d.fecha_ing, t.descripcion AS tipo
             FROM documento d
             INNER JOIN tipo_doc t ON t.id = d.id_tipo_doc
             WHERE d.id_expediente = ? AND d.estado_id <> '03'
             ORDER BY d.fecha_ing DESC"
        );
        $st->execute([$idExpediente]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $arch = $pdo->prepare('SELECT id, nombre FROM documento_archivo WHERE id_documento = ? ORDER BY orden, id');
            $arch->execute([(int) $row['id']]);
            $row['estado'] = documento_estado_etiqueta((string) $row['estado_id']);
            $row['archivos'] = $arch->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $docs[] = $row;
        }
    }

    return [
        'legajo' => [
            'id' => $legajo['id'],
            'numero' => (string) ($legajo['numero'] ?? ''),
            'tipo' => $legajo['tipo'],
            'anio' => $legajo['anio'],
            'estado' => $legajo['estado'],
            'observacion' => $legajo['observacion'] ?? '',
        ],
        'expedientes' => $exps['expedientes'],
        'partes' => $exps['partes'],
        'documentos' => $docs,
    ];
}
