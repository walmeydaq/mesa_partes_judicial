<?php
declare(strict_types=1);

/**
 * Registro de legajos.
 * id del legajo: AA + id_usuario (5) + correlativo (7). Ejemplo 26000010000001.
 * Número visible: tipo + correlativo de 8 dígitos + año. Ejemplo LG/00000001-2026.
 * El correlativo del número visible es por tipo (LG o LF) y por año, no por usuario.
 * id del expediente: id del legajo + ítem de 3 dígitos. Ejemplo 26000010000001001.
 */

function legajo_catalogos_simples(): array
{
    return [
        'distrito_judicial' => 'Distritos judiciales',
        'sede' => 'Sedes',
        'organo_judicial' => 'Órganos jurisdiccionales',
        'especialidad' => 'Especialidades',
        'materia' => 'Materias',
        'via_procedimental' => 'Vías procedimentales',
        'etapa_procesal' => 'Etapas procesales',
        'tipo_pretension' => 'Tipos de pretensión',
        'tipo_demandante' => 'Tipos de demandante',
        'tipo_obligacion' => 'Tipos de obligación',
        'especialista' => 'Especialistas',
        'categoria_procesal' => 'Categorías',
        'clasificacion_procesal' => 'Clasificaciones',
        'despacho' => 'Despachos',
        'linea' => 'Líneas',
        'area_trabajo' => 'Áreas de trabajo',
        'cargo' => 'Cargos',
        'tipo_documento' => 'Tipos de documento',
        'tipo_parte' => 'Tipos de parte',
    ];
}

function legajo_tabla_catalogo(string $tabla): bool
{
    return isset(legajo_catalogos_simples()[$tabla]);
}

function legajo_id_txt(mixed $id): string
{
    $txt = trim((string) $id);
    if ($txt === '' || !ctype_digit($txt)) {
        return '';
    }

    return $txt;
}

function legajo_ahora(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d H:i:s');
}

function legajo_anio_actual(): int
{
    return (int) (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y');
}

function legajo_estado_etiqueta(PDO $pdo, string $estadoId): string
{
    $st = $pdo->prepare('SELECT descripcion FROM estado_tramite WHERE id = ? LIMIT 1');
    $st->execute([$estadoId]);
    $txt = $st->fetchColumn();

    return $txt !== false ? (string) $txt : $estadoId;
}

/**
 * Conteos de los legajos del usuario para Mi panel.
 *
 * @return array{
 *   total:int,edicion:int,tramite:int,anulado:int,archivo:int,ejecucion:int,acumulado:int,expedientes:int,casos:int
 * }
 */
function legajo_estadisticas_usuario(PDO $pdo, int $idUsuario): array
{
    $vacio = [
        'total' => 0,
        'edicion' => 0,
        'tramite' => 0,
        'anulado' => 0,
        'archivo' => 0,
        'ejecucion' => 0,
        'acumulado' => 0,
        'expedientes' => 0,
        'casos' => 0,
    ];
    if ($idUsuario <= 0) {
        return $vacio;
    }

    try {
        $st = $pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(estado_id = '01') AS edicion,
                SUM(estado_id = '02') AS tramite,
                SUM(estado_id = '03') AS anulado,
                SUM(estado_id = '04') AS archivo,
                SUM(estado_id = '05') AS ejecucion,
                SUM(estado_id = '06') AS acumulado
             FROM legajo
             WHERE id_usuario = ?"
        );
        $st->execute([$idUsuario]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        $ex = $pdo->prepare(
            "SELECT
                SUM(td.codigo = 'EX') AS expedientes,
                SUM(td.codigo = 'CA') AS casos
             FROM legajo_expediente e
             INNER JOIN legajo l ON l.id = e.id_legajo
             INNER JOIN tipo_documento td ON td.id = e.id_tipo_documento
             WHERE l.id_usuario = ? AND e.estado_id <> '03'"
        );
        $ex->execute([$idUsuario]);
        $rowEx = $ex->fetch(PDO::FETCH_ASSOC) ?: [];

        foreach (['total', 'edicion', 'tramite', 'anulado', 'archivo', 'ejecucion', 'acumulado'] as $clave) {
            $vacio[$clave] = (int) ($row[$clave] ?? 0);
        }
        $vacio['expedientes'] = (int) ($rowEx['expedientes'] ?? 0);
        $vacio['casos'] = (int) ($rowEx['casos'] ?? 0);

        return $vacio;
    } catch (Throwable $e) {
        error_log('legajo_estadisticas_usuario: ' . $e->getMessage());

        return [
            'total' => 0,
            'edicion' => 0,
            'tramite' => 0,
            'anulado' => 0,
            'archivo' => 0,
            'ejecucion' => 0,
            'acumulado' => 0,
            'expedientes' => 0,
            'casos' => 0,
        ];
    }
}

function legajo_catalogo_vigente(PDO $pdo, string $tabla, int $id): bool
{
    if ($id <= 0 || !legajo_tabla_catalogo($tabla)) {
        return false;
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM `{$tabla}` WHERE id = ? AND estado = 'activo'");
    $st->execute([$id]);

    return (int) $st->fetchColumn() > 0;
}

function legajo_opciones(PDO $pdo, string $tabla): array
{
    if (!legajo_tabla_catalogo($tabla)) {
        return [];
    }
    $extra = '';
    if ($tabla === 'organo_judicial') {
        $extra = ', id_distrito_judicial';
    } elseif ($tabla === 'materia') {
        $extra = ', id_especialidad';
    }
    $sql = "SELECT id, codigo, descripcion{$extra} FROM `{$tabla}` WHERE estado = 'activo' ORDER BY descripcion ASC";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $out = [];
    foreach ($rows as $row) {
        $item = [
            'id' => (int) $row['id'],
            'codigo' => (string) $row['codigo'],
            'descripcion' => (string) $row['descripcion'],
        ];
        if ($tabla === 'organo_judicial') {
            $item['id_distrito_judicial'] = (int) ($row['id_distrito_judicial'] ?? 0);
        }
        if ($tabla === 'materia') {
            $item['id_especialidad'] = (int) ($row['id_especialidad'] ?? 0);
        }
        $out[] = $item;
    }

    return $out;
}

function legajo_catalogos_formulario(PDO $pdo): array
{
    $data = [];
    foreach (array_keys(legajo_catalogos_simples()) as $tabla) {
        $data[$tabla] = legajo_opciones($pdo, $tabla);
    }
    $st = $pdo->query(
        "SELECT id, codigo, nombres, apellido_paterno, apellido_materno, id_area_trabajo, id_cargo
         FROM personal WHERE estado = 'activo' ORDER BY apellido_paterno, nombres"
    );
    $personal = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $nombre = trim($row['apellido_paterno'] . ' ' . $row['apellido_materno'] . ' ' . $row['nombres']);
        $personal[] = [
            'id' => (int) $row['id'],
            'codigo' => (string) $row['codigo'],
            'nombre' => $nombre,
            'id_area_trabajo' => (int) ($row['id_area_trabajo'] ?? 0),
            'id_cargo' => (int) ($row['id_cargo'] ?? 0),
        ];
    }
    $data['personal'] = $personal;
    $estados = $pdo->query('SELECT id, descripcion FROM estado_tramite ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $data['estado_tramite'] = array_map(static function (array $row): array {
        return ['id' => (string) $row['id'], 'descripcion' => (string) $row['descripcion']];
    }, $estados);

    return $data;
}

function legajo_asignar_id(PDO $pdo, int $idUsuario): string
{
    if ($idUsuario < 1 || $idUsuario > 99999) {
        throw new RuntimeException('El usuario supera el rango de 5 dígitos del id de legajo.');
    }
    $anio2 = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('y');
    $pdo->prepare(
        'INSERT INTO legajo_serie (anio, id_usuario, correlativo) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE correlativo = correlativo'
    )->execute([$anio2, $idUsuario]);

    $st = $pdo->prepare('SELECT correlativo FROM legajo_serie WHERE anio = ? AND id_usuario = ? FOR UPDATE');
    $st->execute([$anio2, $idUsuario]);
    $siguiente = (int) $st->fetchColumn() + 1;
    if ($siguiente > 9999999) {
        throw new RuntimeException('Se agotó el correlativo de legajos de este usuario en el año.');
    }
    $pdo->prepare('UPDATE legajo_serie SET correlativo = ? WHERE anio = ? AND id_usuario = ?')
        ->execute([$siguiente, $anio2, $idUsuario]);

    return $anio2
        . str_pad((string) $idUsuario, 5, '0', STR_PAD_LEFT)
        . str_pad((string) $siguiente, 7, '0', STR_PAD_LEFT);
}

function legajo_asignar_numero(PDO $pdo, string $tipo, int $anio): string
{
    if (!in_array($tipo, ['LG', 'LF'], true) || $anio < 2000 || $anio > 9999) {
        throw new RuntimeException('No se pudo asignar el número del legajo.');
    }
    $pdo->prepare(
        'INSERT INTO legajo_numero_serie (anio, tipo, correlativo) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE correlativo = correlativo'
    )->execute([$anio, $tipo]);
    $st = $pdo->prepare('SELECT correlativo FROM legajo_numero_serie WHERE anio = ? AND tipo = ? FOR UPDATE');
    $st->execute([$anio, $tipo]);
    $siguiente = (int) $st->fetchColumn() + 1;
    if ($siguiente > 99999999) {
        throw new RuntimeException('Se agotó el correlativo de legajos de este tipo en el año.');
    }
    $pdo->prepare('UPDATE legajo_numero_serie SET correlativo = ? WHERE anio = ? AND tipo = ?')
        ->execute([$siguiente, $anio, $tipo]);

    return $tipo . '/' . str_pad((string) $siguiente, 8, '0', STR_PAD_LEFT) . '-' . $anio;
}

function legajo_expediente_id(string $idLegajo, int $item): string
{
    if (!preg_match('/^\d{14}$/', $idLegajo) || $item < 1 || $item > 999) {
        throw new RuntimeException('No se pudo armar el id del expediente.');
    }

    return $idLegajo . str_pad((string) $item, 3, '0', STR_PAD_LEFT);
}

function legajo_historial(PDO $pdo, string $clave, int $nTabla, string $hdId, int $idUsuario, string $motivo, ?int $idArea = null, ?int $idCargo = null): void
{
    $pdo->prepare(
        'INSERT INTO legajo_historial
         (c_clave, n_tabla, hd_id, id_usuario, fecha, motivo, gls, id_area_trabajo, id_cargo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $clave,
        $nTabla,
        $hdId,
        $idUsuario,
        legajo_ahora(),
        mb_substr($motivo, 0, 100),
        '',
        $idArea,
        $idCargo,
    ]);
}

function legajo_n_tabla(string $tipo): int
{
    return $tipo === 'LF' ? 501 : 500;
}

function legajo_post_int(array $src, string $key): int
{
    return (int) ($src[$key] ?? 0);
}

function legajo_post_str(array $src, string $key, int $max): string
{
    $txt = trim((string) ($src[$key] ?? ''));
    if (mb_strlen($txt) > $max) {
        $txt = mb_substr($txt, 0, $max);
    }

    return $txt;
}

function legajo_post_monto(array $src, string $key): string
{
    $txt = str_replace(',', '.', trim((string) ($src[$key] ?? '0')));
    if ($txt === '' || !is_numeric($txt)) {
        return '0.00';
    }
    $n = round((float) $txt, 2);
    if ($n < 0 || $n > 9999999999.99) {
        throw new RuntimeException('Un monto está fuera de rango.');
    }

    return number_format($n, 2, '.', '');
}

function legajo_tipo_codigo(PDO $pdo, int $id): string
{
    $st = $pdo->prepare("SELECT codigo FROM tipo_documento WHERE id = ? AND estado = 'activo' LIMIT 1");
    $st->execute([$id]);
    $cod = strtoupper((string) $st->fetchColumn());
    if (!in_array($cod, ['EX', 'CA'], true)) {
        throw new RuntimeException('Elija expediente o caso.');
    }

    return $cod;
}

function legajo_aplicar_clase(array $v, string $clase): array
{
    if ($clase === 'CA') {
        $v['nro_externo'] = '';
        $v['exp_anio'] = '';
        $v['cuaderno'] = '';
        $v['dj'] = '';
        $v['dependencia'] = '';
        $v['especialidad_cod'] = '';
        $v['nro_juzgado'] = '';
    } else {
        $v['nro_caso'] = '';
        $v['caso_anio'] = '';
        $v['caso_correlativo'] = '';
    }
    $v['clase'] = $clase;

    return $v;
}

function legajo_validar_obligatorios(PDO $pdo, array $src): void
{
    $tipo = strtoupper(legajo_post_str($src, 'tipo', 2));
    if (!in_array($tipo, ['LG', 'LF'], true)) {
        throw new RuntimeException('Elija juzgado o fiscalía.');
    }
    $reqs = [
        'id_distrito_judicial' => 'distrito_judicial',
        'id_especialidad' => 'especialidad',
        'id_organo_judicial' => 'organo_judicial',
        'id_materia' => 'materia',
        'id_tipo_documento' => 'tipo_documento',
        'id_area_destino' => 'area_trabajo',
        'id_personal_destino' => 'personal',
        'id_cargo_destino' => 'cargo',
    ];
    $nombres = [
        'id_distrito_judicial' => 'distrito judicial',
        'id_especialidad' => 'especialidad',
        'id_organo_judicial' => 'órgano',
        'id_materia' => 'materia',
        'id_tipo_documento' => 'tipo de expediente',
        'id_area_destino' => 'área',
        'id_personal_destino' => 'personal',
        'id_cargo_destino' => 'cargo',
    ];
    foreach ($reqs as $campo => $tabla) {
        $id = legajo_post_int($src, $campo);
        if ($tabla === 'personal') {
            $st = $pdo->prepare("SELECT COUNT(*) FROM personal WHERE id = ? AND estado = 'activo'");
            $st->execute([$id]);
            $ok = (int) $st->fetchColumn() > 0;
        } elseif ($tabla === 'tipo_documento') {
            legajo_tipo_codigo($pdo, $id);
            $ok = true;
        } else {
            $ok = legajo_catalogo_vigente($pdo, $tabla, $id);
        }
        if (!$ok) {
            throw new RuntimeException('Falta un valor válido de ' . $nombres[$campo] . '.');
        }
    }
    $stOrgano = $pdo->prepare('SELECT id_distrito_judicial FROM organo_judicial WHERE id = ? LIMIT 1');
    $stOrgano->execute([legajo_post_int($src, 'id_organo_judicial')]);
    if ((int) $stOrgano->fetchColumn() !== legajo_post_int($src, 'id_distrito_judicial')) {
        throw new RuntimeException('El órgano no pertenece al distrito judicial elegido.');
    }
    $stMateria = $pdo->prepare('SELECT id_especialidad FROM materia WHERE id = ? LIMIT 1');
    $stMateria->execute([legajo_post_int($src, 'id_materia')]);
    if ((int) $stMateria->fetchColumn() !== legajo_post_int($src, 'id_especialidad')) {
        throw new RuntimeException('La materia no pertenece a la especialidad elegida.');
    }
    $stPersonal = $pdo->prepare(
        "SELECT id_area_trabajo, id_cargo FROM personal WHERE id = ? AND estado = 'activo' LIMIT 1"
    );
    $stPersonal->execute([legajo_post_int($src, 'id_personal_destino')]);
    $persona = $stPersonal->fetch(PDO::FETCH_ASSOC);
    if (!$persona || (int) ($persona['id_area_trabajo'] ?? 0) !== legajo_post_int($src, 'id_area_destino')) {
        throw new RuntimeException('El área no corresponde al personal elegido.');
    }
    if ((int) ($persona['id_cargo'] ?? 0) !== legajo_post_int($src, 'id_cargo_destino')) {
        throw new RuntimeException('El cargo no corresponde al personal elegido.');
    }
    if (legajo_tipo_codigo($pdo, legajo_post_int($src, 'id_tipo_documento')) === 'CA') {
        $nroCaso = legajo_post_str($src, 'nro_caso', 20);
        $anioCaso = legajo_post_str($src, 'caso_anio', 4);
        $corrCaso = legajo_post_str($src, 'caso_correlativo', 10);
        if ($nroCaso === '' || !preg_match('/^\d{4}$/', $anioCaso) || !preg_match('/^\d{1,10}$/', $corrCaso)) {
            throw new RuntimeException('Indique el número, el año y el correlativo del caso.');
        }
    } elseif (!preg_match('/^\d{4}$/', legajo_post_str($src, 'exp_anio', 4))) {
        throw new RuntimeException('Indique el año del expediente.');
    }
    foreach ([
        'id_via_procedimental' => 'via_procedimental',
        'id_etapa_procesal' => 'etapa_procesal',
        'id_tipo_pretension' => 'tipo_pretension',
        'id_tipo_demandante' => 'tipo_demandante',
        'id_tipo_obligacion' => 'tipo_obligacion',
        'id_especialista' => 'especialista',
        'id_categoria_procesal' => 'categoria_procesal',
        'id_clasificacion_procesal' => 'clasificacion_procesal',
        'id_despacho' => 'despacho',
        'id_linea' => 'linea',
    ] as $campo => $tabla) {
        $id = legajo_post_int($src, $campo);
        if ($id > 0 && !legajo_catalogo_vigente($pdo, $tabla, $id)) {
            throw new RuntimeException('Un dato opcional no está activo.');
        }
    }
}

function legajo_nullable_id(array $src, string $key): ?int
{
    $id = legajo_post_int($src, $key);

    return $id > 0 ? $id : null;
}

function legajo_fila_valores(array $src): array
{
    return [
        'tipo' => strtoupper(legajo_post_str($src, 'tipo', 2)),
        'id_distrito_judicial' => legajo_post_int($src, 'id_distrito_judicial'),
        'id_organo_judicial' => legajo_post_int($src, 'id_organo_judicial'),
        'id_especialidad' => legajo_post_int($src, 'id_especialidad'),
        'id_materia' => legajo_post_int($src, 'id_materia'),
        'id_tipo_documento' => legajo_post_int($src, 'id_tipo_documento'),
        'id_via_procedimental' => legajo_nullable_id($src, 'id_via_procedimental'),
        'id_etapa_procesal' => legajo_nullable_id($src, 'id_etapa_procesal'),
        'id_tipo_pretension' => legajo_nullable_id($src, 'id_tipo_pretension'),
        'id_tipo_demandante' => legajo_nullable_id($src, 'id_tipo_demandante'),
        'id_tipo_obligacion' => legajo_nullable_id($src, 'id_tipo_obligacion'),
        'id_especialista' => legajo_nullable_id($src, 'id_especialista'),
        'id_categoria_procesal' => legajo_nullable_id($src, 'id_categoria_procesal'),
        'id_clasificacion_procesal' => legajo_nullable_id($src, 'id_clasificacion_procesal'),
        'id_despacho' => legajo_nullable_id($src, 'id_despacho'),
        'id_linea' => legajo_nullable_id($src, 'id_linea'),
        'nro_externo' => legajo_post_str($src, 'nro_externo', 20),
        'exp_anio' => legajo_post_str($src, 'exp_anio', 4),
        'cuaderno' => legajo_post_str($src, 'cuaderno', 10),
        'dj' => legajo_post_str($src, 'dj', 10),
        'dependencia' => legajo_post_str($src, 'dependencia', 10),
        'especialidad_cod' => legajo_post_str($src, 'especialidad_cod', 10),
        'nro_juzgado' => legajo_post_str($src, 'nro_juzgado', 10),
        'nro_caso' => legajo_post_str($src, 'nro_caso', 20),
        'caso_anio' => legajo_post_str($src, 'caso_anio', 4),
        'caso_correlativo' => legajo_post_str($src, 'caso_correlativo', 10),
        'monto_pretension' => legajo_post_monto($src, 'monto_pretension'),
        'monto_otorgado' => legajo_post_monto($src, 'monto_otorgado'),
        'monto_intereses' => legajo_post_monto($src, 'monto_intereses'),
        'saldo_pretension' => legajo_post_monto($src, 'saldo_pretension'),
        'id_area_destino' => legajo_post_int($src, 'id_area_destino'),
        'id_personal_destino' => legajo_post_int($src, 'id_personal_destino'),
        'id_cargo_destino' => legajo_post_int($src, 'id_cargo_destino'),
        'observacion' => legajo_post_str($src, 'observacion', 255),
        'obs_lg' => legajo_post_str($src, 'obs_lg', 250),
    ];
}

function legajo_obtener(PDO $pdo, string $id, ?int $idUsuarioDueno = null): ?array
{
    $id = legajo_id_txt($id);
    if ($id === '') {
        return null;
    }
    $sql = 'SELECT CAST(id AS CHAR) AS id, numero, tipo, anio, estado_id, fecha_doc, fecha_ing,
            id_distrito_judicial, id_organo_judicial, id_especialidad, id_materia, id_tipo_documento,
            id_via_procedimental, id_etapa_procesal, id_tipo_pretension, id_tipo_demandante,
            id_tipo_obligacion, id_especialista, id_categoria_procesal, id_clasificacion_procesal,
            id_despacho, id_linea, nro_externo, exp_anio, cuaderno, dj, dependencia, especialidad_cod,
            nro_juzgado, nro_caso, caso_anio, caso_correlativo,
            monto_pretension, monto_otorgado, monto_intereses, saldo_pretension,
            id_area_destino, id_personal_destino, id_cargo_destino, observacion, obs_lg,
            CAST(id_usuario AS CHAR) AS id_usuario, acumulado
            FROM legajo WHERE id = ?';
    $params = [$id];
    if ($idUsuarioDueno !== null) {
        $sql .= ' AND id_usuario = ?';
        $params[] = $idUsuarioDueno;
    }
    $sql .= ' LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['id'] = legajo_id_txt($row['id']);
    $row['estado'] = legajo_estado_etiqueta($pdo, (string) $row['estado_id']);
    $row['expediente'] = legajo_expediente_principal($pdo, $row['id']);
    $row['partes'] = legajo_partes_de($pdo, $row['id']);

    return $row;
}

function legajo_expediente_principal(PDO $pdo, string $idLegajo): ?array
{
    $st = $pdo->prepare(
        'SELECT CAST(id AS CHAR) AS id, CAST(id_legajo AS CHAR) AS id_legajo, predeterminado, estado_id,
                nro_externo, cuaderno, dj, dependencia, especialidad_cod, nro_juzgado, nro_caso, observacion
         FROM legajo_expediente WHERE id_legajo = ? ORDER BY id ASC LIMIT 1'
    );
    $st->execute([$idLegajo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['id'] = legajo_id_txt($row['id']);
    $row['id_legajo'] = legajo_id_txt($row['id_legajo']);

    return $row;
}

function legajo_partes_de(PDO $pdo, string $idLegajo): array
{
    $st = $pdo->prepare(
        'SELECT lp.id, lp.item, lp.id_parte, lp.id_tipo_parte, lp.estado_id,
                p.codigo, p.razon_social, p.nombres, p.ape_paterno, p.ape_materno, p.numero_doc,
                tp.descripcion AS tipo_parte
         FROM legajo_parte lp
         INNER JOIN parte p ON p.id = lp.id_parte
         INNER JOIN tipo_parte tp ON tp.id = lp.id_tipo_parte
         WHERE lp.id_legajo = ?
         ORDER BY lp.id_tipo_parte, lp.item'
    );
    $st->execute([$idLegajo]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $nombre = trim((string) $row['razon_social']);
        if ($nombre === '') {
            $nombre = trim($row['ape_paterno'] . ' ' . $row['ape_materno'] . ' ' . $row['nombres']);
        }
        $out[] = [
            'id' => (int) $row['id'],
            'item' => (string) $row['item'],
            'id_parte' => (int) $row['id_parte'],
            'id_tipo_parte' => (int) $row['id_tipo_parte'],
            'estado_id' => (string) $row['estado_id'],
            'codigo' => (string) $row['codigo'],
            'nombre' => $nombre,
            'numero_doc' => (string) $row['numero_doc'],
            'tipo_parte' => (string) $row['tipo_parte'],
        ];
    }

    return $out;
}

function legajo_guardar(PDO $pdo, int $idUsuario, array $src, ?string $idExistente = null): string
{
    legajo_validar_obligatorios($pdo, $src);
    $v = legajo_fila_valores($src);
    $claseInicial = legajo_tipo_codigo($pdo, (int) $v['id_tipo_documento']);
    $v = legajo_aplicar_clase($v, $claseInicial);
    $ahora = legajo_ahora();
    $anio = legajo_anio_actual();
    $propia = !$pdo->inTransaction();
    if ($propia) {
        $pdo->beginTransaction();
    }
    try {
        if ($idExistente === null || $idExistente === '') {
            $id = legajo_asignar_id($pdo, $idUsuario);
            $numero = legajo_asignar_numero($pdo, $v['tipo'], $anio);
            $idExp = legajo_expediente_id($id, 1);
            $pdo->prepare(
                'INSERT INTO legajo (
                    id, numero, tipo, anio, estado_id, fecha_doc, fecha_ing,
                    id_distrito_judicial, id_organo_judicial, id_especialidad, id_materia, id_tipo_documento,
                    id_via_procedimental, id_etapa_procesal, id_tipo_pretension, id_tipo_demandante, id_tipo_obligacion,
                    id_especialista, id_categoria_procesal, id_clasificacion_procesal, id_despacho, id_linea,
                    nro_externo, exp_anio, cuaderno, dj, dependencia, especialidad_cod, nro_juzgado, nro_caso,
                    caso_anio, caso_correlativo,
                    monto_pretension, monto_otorgado, monto_intereses, saldo_pretension,
                    id_area_destino, id_personal_destino, id_cargo_destino, observacion, obs_lg, id_usuario
                 ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                 )'
            )->execute([
                $id, $numero, $v['tipo'], $anio, '02', $ahora, $ahora,
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'], $v['id_materia'], $v['id_tipo_documento'],
                $v['id_via_procedimental'], $v['id_etapa_procesal'], $v['id_tipo_pretension'], $v['id_tipo_demandante'], $v['id_tipo_obligacion'],
                $v['id_especialista'], $v['id_categoria_procesal'], $v['id_clasificacion_procesal'], $v['id_despacho'], $v['id_linea'],
                $v['nro_externo'], $v['exp_anio'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'], $v['nro_juzgado'], $v['nro_caso'],
                $v['caso_anio'], $v['caso_correlativo'],
                $v['monto_pretension'], $v['monto_otorgado'], $v['monto_intereses'], $v['saldo_pretension'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'], $v['obs_lg'], $idUsuario,
            ]);
            $pdo->prepare(
                'INSERT INTO legajo_expediente (
                    id, id_legajo, predeterminado, clase, estado_id, fecha_doc, fecha_ing,
                    id_distrito_judicial, id_organo_judicial, id_especialidad, id_materia, id_tipo_documento,
                    nro_externo, exp_anio, cuaderno, dj, dependencia, especialidad_cod, nro_juzgado, nro_caso,
                    caso_anio, caso_correlativo,
                    id_area_destino, id_personal_destino, id_cargo_destino, observacion, registrado_mef
                 ) VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)'
            )->execute([
                $idExp, $id, $claseInicial, '02', $ahora, $ahora,
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'], $v['id_materia'], $v['id_tipo_documento'],
                $v['nro_externo'], $v['exp_anio'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'], $v['nro_juzgado'], $v['nro_caso'],
                $v['caso_anio'], $v['caso_correlativo'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'],
            ]);
            legajo_historial($pdo, $id, legajo_n_tabla($v['tipo']), '01', $idUsuario, 'Alta de legajo', $v['id_area_destino'], $v['id_cargo_destino']);
            legajo_historial($pdo, $idExp, 100, '01', $idUsuario, $claseInicial === 'CA' ? 'Alta de caso' : 'Alta de expediente', $v['id_area_destino'], $v['id_cargo_destino']);
            legajo_partes_iniciales($pdo, $id, $idUsuario, $src);
        } else {
            $actual = legajo_obtener($pdo, $idExistente, $idUsuario);
            if ($actual === null) {
                throw new RuntimeException('No se encontró el legajo.');
            }
            if ((string) $actual['estado_id'] !== '02') {
                throw new RuntimeException('Solo se edita un legajo en trámite.');
            }
            $mismoDia = substr((string) $actual['fecha_ing'], 0, 10) === substr($ahora, 0, 10);
            $motivo = legajo_post_str($src, 'motivo', 100);
            if (!$mismoDia && mb_strlen($motivo) < 5) {
                throw new RuntimeException('Indique el motivo de la modificación (mínimo 5 caracteres).');
            }
            if ($motivo === '') {
                $motivo = 'Modificación';
            }
            $id = $actual['id'];
            $pdo->prepare("UPDATE legajo SET estado_id = '01' WHERE id = ? AND id_usuario = ?")->execute([$id, $idUsuario]);
            $pdo->prepare(
                'UPDATE legajo SET
                    tipo = ?, estado_id = ?, id_distrito_judicial = ?, id_organo_judicial = ?, id_especialidad = ?,
                    id_materia = ?, id_tipo_documento = ?, id_via_procedimental = ?, id_etapa_procesal = ?,
                    id_tipo_pretension = ?, id_tipo_demandante = ?, id_tipo_obligacion = ?, id_especialista = ?,
                    id_categoria_procesal = ?, id_clasificacion_procesal = ?, id_despacho = ?, id_linea = ?,
                    nro_externo = ?, exp_anio = ?, cuaderno = ?, dj = ?, dependencia = ?, especialidad_cod = ?, nro_juzgado = ?, nro_caso = ?,
                    caso_anio = ?, caso_correlativo = ?,
                    monto_pretension = ?, monto_otorgado = ?, monto_intereses = ?, saldo_pretension = ?,
                    id_area_destino = ?, id_personal_destino = ?, id_cargo_destino = ?, observacion = ?, obs_lg = ?
                 WHERE id = ? AND id_usuario = ?'
            )->execute([
                $v['tipo'], '02',
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'],
                $v['id_materia'], $v['id_tipo_documento'], $v['id_via_procedimental'], $v['id_etapa_procesal'],
                $v['id_tipo_pretension'], $v['id_tipo_demandante'], $v['id_tipo_obligacion'], $v['id_especialista'],
                $v['id_categoria_procesal'], $v['id_clasificacion_procesal'], $v['id_despacho'], $v['id_linea'],
                $v['nro_externo'], $v['exp_anio'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'], $v['nro_juzgado'], $v['nro_caso'],
                $v['caso_anio'], $v['caso_correlativo'],
                $v['monto_pretension'], $v['monto_otorgado'], $v['monto_intereses'], $v['saldo_pretension'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'], $v['obs_lg'],
                $id, $idUsuario,
            ]);
            $pdo->prepare(
                'UPDATE legajo_expediente SET
                    clase = ?, id_distrito_judicial = ?, id_organo_judicial = ?, id_especialidad = ?, id_materia = ?, id_tipo_documento = ?,
                    nro_externo = ?, exp_anio = ?, cuaderno = ?, dj = ?, dependencia = ?, especialidad_cod = ?, nro_juzgado = ?, nro_caso = ?,
                    caso_anio = ?, caso_correlativo = ?,
                    id_area_destino = ?, id_personal_destino = ?, id_cargo_destino = ?, observacion = ?
                 WHERE id_legajo = ? AND predeterminado = 1'
            )->execute([
                $claseInicial,
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'], $v['id_materia'], $v['id_tipo_documento'],
                $v['nro_externo'], $v['exp_anio'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'], $v['nro_juzgado'], $v['nro_caso'],
                $v['caso_anio'], $v['caso_correlativo'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'],
                $id,
            ]);
            legajo_historial($pdo, $id, legajo_n_tabla($v['tipo']), '12', $idUsuario, $motivo, $v['id_area_destino'], $v['id_cargo_destino']);
        }
        if ($propia) {
            $pdo->commit();
        }

        return $id;
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_partes_iniciales(PDO $pdo, string $idLegajo, int $idUsuario, array $src): void
{
    $raw = $src['partes_json'] ?? '[]';
    if (is_array($raw)) {
        $lista = $raw;
    } else {
        $lista = json_decode((string) $raw, true);
    }
    if (!is_array($lista)) {
        return;
    }
    foreach ($lista as $item) {
        if (!is_array($item)) {
            continue;
        }
        legajo_parte_agregar($pdo, $idLegajo, $idUsuario, $item, false);
    }
}

function legajo_parte_agregar(PDO $pdo, string $idLegajo, int $idUsuario, array $src, bool $transaccion = true): void
{
    $row = legajo_obtener($pdo, $idLegajo, $idUsuario);
    if ($row === null || (string) $row['estado_id'] !== '02') {
        throw new RuntimeException('No se puede agregar una parte a este legajo.');
    }
    $idTipo = legajo_post_int($src, 'id_tipo_parte');
    $stTipo = $pdo->prepare("SELECT codigo FROM tipo_parte WHERE id = ? AND estado = 'activo' LIMIT 1");
    $stTipo->execute([$idTipo]);
    $codTipo = strtoupper((string) $stTipo->fetchColumn());
    if (!in_array($codTipo, ['DEM', 'DDO', 'PJ'], true)) {
        throw new RuntimeException('Elija si la parte es demandante o demandado.');
    }
    $idParte = legajo_post_int($src, 'id_parte');
    if ($idParte <= 0) {
        $idParte = legajo_parte_crear($pdo, $src);
    } else {
        $st = $pdo->prepare("SELECT COUNT(*) FROM parte WHERE id = ? AND estado = 'activo'");
        $st->execute([$idParte]);
        if ((int) $st->fetchColumn() < 1) {
            throw new RuntimeException('La parte no está activa.');
        }
    }
    $propia = $transaccion && !$pdo->inTransaction();
    if ($propia) {
        $pdo->beginTransaction();
    }
    try {
        $stDup = $pdo->prepare(
            "SELECT COUNT(*) FROM legajo_parte WHERE id_legajo = ? AND id_parte = ? AND id_tipo_parte = ? AND estado_id = '02'"
        );
        $stDup->execute([$idLegajo, $idParte, $idTipo]);
        if ((int) $stDup->fetchColumn() > 0) {
            throw new RuntimeException('Esa parte ya está en el legajo con el mismo tipo.');
        }
        $item = legajo_parte_siguiente_item($pdo, $idLegajo, $idTipo);
        $pdo->prepare(
            'INSERT INTO legajo_parte (id_legajo, item, id_parte, id_tipo_parte, fecha_ing, id_usuario, estado_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$idLegajo, $item, $idParte, $idTipo, legajo_ahora(), $idUsuario, '02']);
        if ($propia) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_parte_crear(PDO $pdo, array $src): int
{
    $tipo = legajo_post_str($src, 'tipo_persona', 12);
    if (!in_array($tipo, ['natural', 'juridica'], true)) {
        $tipo = 'natural';
    }
    $razon = legajo_post_str($src, 'razon_social', 150);
    $nombres = legajo_post_str($src, 'nombres', 150);
    $paterno = legajo_post_str($src, 'ape_paterno', 150);
    if ($tipo === 'juridica' && $razon === '') {
        throw new RuntimeException('Indique la razón social de la parte.');
    }
    if ($tipo === 'natural' && $nombres === '' && $paterno === '') {
        throw new RuntimeException('Indique el nombre de la parte.');
    }
    $codigo = legajo_post_str($src, 'codigo_parte', 8);
    if ($codigo === '') {
        $sig = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM parte')->fetchColumn();
        $codigo = str_pad((string) $sig, 8, '0', STR_PAD_LEFT);
    }
    if (!preg_match('/^[A-Za-z0-9]{1,8}$/', $codigo)) {
        throw new RuntimeException('El código de la parte no es válido.');
    }
    $codigo = str_pad($codigo, 8, '0', STR_PAD_LEFT);
    $st = $pdo->prepare('SELECT id FROM parte WHERE codigo = ? LIMIT 1');
    $st->execute([$codigo]);
    $existe = (int) $st->fetchColumn();
    if ($existe > 0) {
        return $existe;
    }
    $pdo->prepare(
        'INSERT INTO parte (codigo, tipo_persona, numero_doc, ape_paterno, ape_materno, nombres, razon_social, direccion, telefono, correo, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $codigo,
        $tipo,
        legajo_post_str($src, 'numero_doc', 11),
        $paterno,
        legajo_post_str($src, 'ape_materno', 150),
        $nombres,
        $razon,
        legajo_post_str($src, 'direccion', 120),
        legajo_post_str($src, 'telefono', 120),
        legajo_post_str($src, 'correo', 120),
        'activo',
    ]);

    return (int) $pdo->lastInsertId();
}

function legajo_parte_siguiente_item(PDO $pdo, string $idLegajo, int $idTipo): string
{
    $st = $pdo->prepare("SELECT item FROM legajo_parte WHERE id_legajo = ? AND id_tipo_parte = ? AND estado_id = '02' ORDER BY item DESC LIMIT 1");
    $st->execute([$idLegajo, $idTipo]);
    $ultimo = (int) $st->fetchColumn();
    $sig = $ultimo + 1;
    if ($sig > 9999) {
        throw new RuntimeException('No caben más partes de ese tipo.');
    }

    return str_pad((string) $sig, 4, '0', STR_PAD_LEFT);
}

function legajo_parte_quitar(PDO $pdo, string $idLegajo, int $idUsuario, int $idFila): void
{
    $row = legajo_obtener($pdo, $idLegajo, $idUsuario);
    if ($row === null || (string) $row['estado_id'] !== '02') {
        throw new RuntimeException('No se puede quitar la parte.');
    }
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id_tipo_parte FROM legajo_parte WHERE id = ? AND id_legajo = ? LIMIT 1');
        $st->execute([$idFila, $idLegajo]);
        $idTipo = (int) $st->fetchColumn();
        if ($idTipo <= 0) {
            throw new RuntimeException('La parte no pertenece al legajo.');
        }
        $libre = legajo_parte_item_libre($pdo, $idLegajo, $idTipo);
        $pdo->prepare("UPDATE legajo_parte SET estado_id = '03', item = ? WHERE id = ? AND id_legajo = ?")
            ->execute([$libre, $idFila, $idLegajo]);
        legajo_parte_reordenar($pdo, $idLegajo, $idTipo);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_parte_item_libre(PDO $pdo, string $idLegajo, int $idTipo): string
{
    $st = $pdo->prepare('SELECT item FROM legajo_parte WHERE id_legajo = ? AND id_tipo_parte = ?');
    $st->execute([$idLegajo, $idTipo]);
    $usados = array_flip($st->fetchAll(PDO::FETCH_COLUMN) ?: []);
    for ($n = 8001; $n <= 8999; $n++) {
        $item = (string) $n;
        if (!isset($usados[$item])) {
            return $item;
        }
    }
    throw new RuntimeException('No se pudo reordenar las partes.');
}

function legajo_parte_reordenar(PDO $pdo, string $idLegajo, int $idTipo): void
{
    $st = $pdo->prepare(
        "SELECT id FROM legajo_parte WHERE id_legajo = ? AND id_tipo_parte = ? AND estado_id = '02' ORDER BY item ASC, id ASC"
    );
    $st->execute([$idLegajo, $idTipo]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $tmp = $pdo->prepare('UPDATE legajo_parte SET item = ? WHERE id = ?');
    $n = 1;
    foreach ($ids as $idFila) {
        $tmp->execute(['9' . str_pad((string) $n, 3, '0', STR_PAD_LEFT), $idFila]);
        $n++;
    }
    $n = 1;
    foreach ($ids as $idFila) {
        $tmp->execute([str_pad((string) $n, 4, '0', STR_PAD_LEFT), $idFila]);
        $n++;
    }
}

function legajo_parte_predeterminado(PDO $pdo, string $idLegajo, int $idUsuario): void
{
    $stTipo = $pdo->prepare("SELECT id FROM tipo_parte WHERE codigo = 'PJ' AND estado = 'activo' LIMIT 1");
    $stTipo->execute();
    $idTipo = (int) $stTipo->fetchColumn();
    $stParte = $pdo->prepare("SELECT id FROM parte WHERE codigo = '01000000' AND estado = 'activo' LIMIT 1");
    $stParte->execute();
    $idParte = (int) $stParte->fetchColumn();
    if ($idTipo <= 0 || $idParte <= 0) {
        throw new RuntimeException('Falta la parte Poder Judicial en el catálogo.');
    }
    $dup = $pdo->prepare(
        "SELECT COUNT(*) FROM legajo_parte WHERE id_legajo = ? AND id_parte = ? AND estado_id = '02'"
    );
    $dup->execute([$idLegajo, $idParte]);
    if ((int) $dup->fetchColumn() > 0) {
        return;
    }
    legajo_parte_agregar($pdo, $idLegajo, $idUsuario, [
        'id_tipo_parte' => $idTipo,
        'id_parte' => $idParte,
    ]);
}

function legajo_anular(PDO $pdo, string $idLegajo, int $idUsuario, string $motivo): void
{
    $motivo = trim($motivo);
    if (mb_strlen($motivo) < 5) {
        throw new RuntimeException('Indique el motivo de la anulación (mínimo 5 caracteres).');
    }
    $row = legajo_obtener($pdo, $idLegajo, $idUsuario);
    if ($row === null) {
        throw new RuntimeException('No se encontró el legajo.');
    }
    if ((string) $row['estado_id'] !== '02') {
        throw new RuntimeException('Solo se anula un legajo en trámite.');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE legajo SET estado_id = '03' WHERE id = ?")->execute([$row['id']]);
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '03' WHERE id_legajo = ?")->execute([$row['id']]);
        legajo_historial($pdo, $row['id'], legajo_n_tabla((string) $row['tipo']), '03', $idUsuario, $motivo);
        $st = $pdo->prepare('SELECT CAST(id AS CHAR) AS id FROM legajo_expediente WHERE id_legajo = ?');
        $st->execute([$row['id']]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $idExp) {
            legajo_historial($pdo, legajo_id_txt($idExp), 100, '03', $idUsuario, $motivo);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_cambiar_estado(PDO $pdo, string $idLegajo, int $idUsuario, string $estadoId, string $motivo): void
{
    if (!in_array($estadoId, ['02', '03', '05'], true)) {
        throw new RuntimeException('El estado solo puede pasar a en trámite, anulado o en ejecución.');
    }
    $motivo = trim($motivo);
    if (mb_strlen($motivo) < 5) {
        throw new RuntimeException('Indique el motivo del cambio de estado (mínimo 5 caracteres).');
    }
    $row = legajo_obtener($pdo, $idLegajo, null);
    if ($row === null) {
        throw new RuntimeException('No se encontró el legajo.');
    }
    if ((string) $row['estado_id'] === $estadoId) {
        throw new RuntimeException('El legajo ya está en ese estado.');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE legajo SET estado_id = ? WHERE id = ?')->execute([$estadoId, $row['id']]);
        if ($estadoId === '03') {
            $pdo->prepare("UPDATE legajo_expediente SET estado_id = '03' WHERE id_legajo = ?")->execute([$row['id']]);
        }
        legajo_historial($pdo, $row['id'], legajo_n_tabla((string) $row['tipo']), $estadoId, $idUsuario, $motivo);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_buscar_partes(PDO $pdo, string $q): array
{
    $q = trim($q);
    if (mb_strlen($q) < 2) {
        return [];
    }
    $like = '%' . $q . '%';
    $st = $pdo->prepare(
        "SELECT id, codigo, tipo_persona, numero_doc, ape_paterno, ape_materno, nombres, razon_social
         FROM parte
         WHERE estado = 'activo'
           AND (codigo LIKE ? OR numero_doc LIKE ? OR razon_social LIKE ? OR nombres LIKE ? OR ape_paterno LIKE ?)
         ORDER BY razon_social, ape_paterno, nombres
         LIMIT 20"
    );
    $st->execute([$like, $like, $like, $like, $like]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $nombre = trim((string) $row['razon_social']);
        if ($nombre === '') {
            $nombre = trim($row['ape_paterno'] . ' ' . $row['ape_materno'] . ' ' . $row['nombres']);
        }
        $out[] = [
            'id' => (int) $row['id'],
            'codigo' => (string) $row['codigo'],
            'tipo_persona' => (string) $row['tipo_persona'],
            'numero_doc' => (string) $row['numero_doc'],
            'nombre' => $nombre,
        ];
    }

    return $out;
}

function legajo_historial_de(PDO $pdo, string $idLegajo): array
{
    $st = $pdo->prepare(
        'SELECT h.hd_id, h.n_tabla, h.fecha, h.motivo, CAST(h.c_clave AS CHAR) AS c_clave,
                u.nombres
         FROM legajo_historial h
         LEFT JOIN usuario u ON u.id_usuario = h.id_usuario
         WHERE h.c_clave = ?
            OR h.c_clave IN (SELECT id FROM legajo_expediente WHERE id_legajo = ?)
         ORDER BY h.fecha DESC, h.id DESC
         LIMIT 50'
    );
    $st->execute([$idLegajo, $idLegajo]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $out[] = [
            'hd_id' => (string) $row['hd_id'],
            'n_tabla' => (int) $row['n_tabla'],
            'fecha' => (string) $row['fecha'],
            'motivo' => (string) $row['motivo'],
            'c_clave' => legajo_id_txt($row['c_clave']),
            'usuario' => (string) ($row['nombres'] ?? ''),
        ];
    }

    return $out;
}

function legajo_expediente_nombre(string $clase): string
{
    return $clase === 'CA' ? 'Caso' : 'Expediente';
}

function legajo_expediente_clase(string $tipoLegajo, string $clase): string
{
    if ($tipoLegajo === 'LF') {
        return 'CA';
    }
    $clase = strtoupper(trim($clase));
    if (!in_array($clase, ['EX', 'CA'], true)) {
        throw new RuntimeException('Elija expediente o caso.');
    }

    return $clase;
}

function legajo_expediente_map(PDO $pdo, array $row): array
{
    $row['id'] = legajo_id_txt($row['id']);
    $row['id_legajo'] = legajo_id_txt($row['id_legajo']);
    $row['clase'] = (string) ($row['clase'] ?? 'EX');
    $row['clase_nombre'] = legajo_expediente_nombre($row['clase']);
    $row['predeterminado'] = (int) $row['predeterminado'];
    $row['registrado_mef'] = (int) ($row['registrado_mef'] ?? 0);
    $row['estado'] = legajo_estado_etiqueta($pdo, (string) $row['estado_id']);

    return $row;
}

function legajo_expedientes_de(PDO $pdo, string $idLegajo): array
{
    $st = $pdo->prepare(
        'SELECT CAST(e.id AS CHAR) AS id, CAST(e.id_legajo AS CHAR) AS id_legajo, e.predeterminado, e.clase,
                e.estado_id, e.fecha_ing, e.nro_externo, e.cuaderno, e.nro_caso, e.registrado_mef,
                e.id_area_destino, a.descripcion AS area
         FROM legajo_expediente e
         LEFT JOIN area_trabajo a ON a.id = e.id_area_destino
         WHERE e.id_legajo = ?
         ORDER BY e.id ASC'
    );
    $st->execute([$idLegajo]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $out[] = legajo_expediente_map($pdo, $row);
    }

    return $out;
}

function legajo_expediente_obtener(PDO $pdo, string $idExpediente, int $idUsuario): ?array
{
    $idExpediente = legajo_id_txt($idExpediente);
    if (!preg_match('/^\d{17}$/', $idExpediente)) {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT CAST(e.id AS CHAR) AS id, CAST(e.id_legajo AS CHAR) AS id_legajo, e.predeterminado, e.clase,
                e.estado_id, e.fecha_doc, e.fecha_ing, e.id_distrito_judicial, e.id_organo_judicial,
                e.id_especialidad, e.id_materia, e.id_tipo_documento, e.nro_externo, e.cuaderno, e.dj,
                e.dependencia, e.especialidad_cod, e.nro_juzgado, e.nro_caso, e.id_area_destino,
                e.id_personal_destino, e.id_cargo_destino, e.observacion, e.registrado_mef,
                l.tipo AS tipo_legajo, CAST(l.id_usuario AS CHAR) AS id_usuario, l.estado_id AS estado_legajo
         FROM legajo_expediente e
         INNER JOIN legajo l ON l.id = e.id_legajo
         WHERE e.id = ? AND l.id_usuario = ?
         LIMIT 1'
    );
    $st->execute([$idExpediente, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row = legajo_expediente_map($pdo, $row);
    $row['partes'] = legajo_expediente_partes_de($pdo, $row['id'], $row['id_legajo']);

    return $row;
}

function legajo_expediente_partes_de(PDO $pdo, string $idExpediente, string $idLegajo): array
{
    $partes = legajo_partes_de($pdo, $idLegajo);
    $st = $pdo->prepare('SELECT id_legajo_parte FROM legajo_expediente_parte WHERE id_expediente = ?');
    $st->execute([$idExpediente]);
    $marcadas = array_flip(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []));
    foreach ($partes as &$parte) {
        $parte['marcada'] = isset($marcadas[(int) $parte['id']]) ? 1 : 0;
    }
    unset($parte);

    return $partes;
}

function legajo_expediente_siguiente_item(PDO $pdo, string $idLegajo): int
{
    $st = $pdo->prepare(
        'SELECT CAST(id AS CHAR) AS id FROM legajo_expediente WHERE id_legajo = ? ORDER BY id DESC LIMIT 1 FOR UPDATE'
    );
    $st->execute([$idLegajo]);
    $ultimo = legajo_id_txt($st->fetchColumn());
    $item = $ultimo === '' ? 0 : (int) substr($ultimo, -3);
    if ($item >= 999) {
        throw new RuntimeException('Este legajo ya tiene 999 expedientes o casos.');
    }

    return $item + 1;
}

function legajo_expediente_sincronizar_legajo(PDO $pdo, array $legajo, array $exp): void
{
    $pdo->prepare(
        'UPDATE legajo SET id_area_destino = ?, id_personal_destino = ?, id_cargo_destino = ? WHERE id = ?'
    )->execute([$exp['id_area_destino'], $exp['id_personal_destino'], $exp['id_cargo_destino'], $legajo['id']]);

    $cuaderno = trim((string) ($exp['cuaderno'] ?? ''));
    if ((int) ($exp['predeterminado'] ?? 0) === 1 && ($cuaderno === '' || $cuaderno === '0')) {
        $pdo->prepare(
            'UPDATE legajo SET
                id_distrito_judicial = ?, id_organo_judicial = ?, id_especialidad = ?, id_materia = ?,
                nro_externo = ?, cuaderno = ?, dj = ?, dependencia = ?, especialidad_cod = ?, nro_juzgado = ?, nro_caso = ?
             WHERE id = ?'
        )->execute([
            $exp['id_distrito_judicial'], $exp['id_organo_judicial'], $exp['id_especialidad'], $exp['id_materia'],
            $exp['nro_externo'], $exp['cuaderno'], $exp['dj'], $exp['dependencia'], $exp['especialidad_cod'],
            $exp['nro_juzgado'], $exp['nro_caso'], $legajo['id'],
        ]);
    }
}

function legajo_expediente_valores(PDO $pdo, array $src): array
{
    $area = legajo_post_int($src, 'id_area_destino');
    $personal = legajo_post_int($src, 'id_personal_destino');
    $cargo = legajo_post_int($src, 'id_cargo_destino');
    if (!legajo_catalogo_vigente($pdo, 'area_trabajo', $area)) {
        throw new RuntimeException('Elija el área.');
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM personal WHERE id = ? AND estado = 'activo'");
    $st->execute([$personal]);
    if ((int) $st->fetchColumn() < 1) {
        throw new RuntimeException('Elija el personal.');
    }
    if (!legajo_catalogo_vigente($pdo, 'cargo', $cargo)) {
        throw new RuntimeException('Elija el cargo.');
    }
    foreach ([
        'id_distrito_judicial' => 'distrito_judicial',
        'id_organo_judicial' => 'organo_judicial',
        'id_especialidad' => 'especialidad',
        'id_materia' => 'materia',
    ] as $campo => $tabla) {
        if (!legajo_catalogo_vigente($pdo, $tabla, legajo_post_int($src, $campo))) {
            throw new RuntimeException('Falta un dato del proceso.');
        }
    }

    return [
        'id_distrito_judicial' => legajo_post_int($src, 'id_distrito_judicial'),
        'id_organo_judicial' => legajo_post_int($src, 'id_organo_judicial'),
        'id_especialidad' => legajo_post_int($src, 'id_especialidad'),
        'id_materia' => legajo_post_int($src, 'id_materia'),
        'nro_externo' => legajo_post_str($src, 'nro_externo', 20),
        'cuaderno' => legajo_post_str($src, 'cuaderno', 10),
        'dj' => legajo_post_str($src, 'dj', 10),
        'dependencia' => legajo_post_str($src, 'dependencia', 10),
        'especialidad_cod' => legajo_post_str($src, 'especialidad_cod', 10),
        'nro_juzgado' => legajo_post_str($src, 'nro_juzgado', 10),
        'nro_caso' => legajo_post_str($src, 'nro_caso', 20),
        'id_area_destino' => $area,
        'id_personal_destino' => $personal,
        'id_cargo_destino' => $cargo,
        'observacion' => legajo_post_str($src, 'observacion', 250),
        'registrado_mef' => ((string) ($src['registrado_mef'] ?? '0')) === '1' ? 1 : 0,
        'predeterminado' => ((string) ($src['predeterminado'] ?? '0')) === '1' ? 1 : 0,
    ];
}

function legajo_expediente_guardar(PDO $pdo, int $idUsuario, string $idLegajo, array $src, ?string $idExistente = null): string
{
    $legajo = legajo_obtener($pdo, $idLegajo, $idUsuario);
    if ($legajo === null || (string) $legajo['estado_id'] !== '02') {
        throw new RuntimeException('El legajo no está en trámite.');
    }
    foreach (['id_distrito_judicial', 'id_organo_judicial', 'id_especialidad', 'id_materia'] as $campo) {
        $src[$campo] = $legajo[$campo];
    }
    $v = legajo_expediente_valores($pdo, $src);
    $clase = legajo_expediente_clase((string) $legajo['tipo'], (string) ($src['clase'] ?? ''));
    $ahora = legajo_ahora();
    $propia = !$pdo->inTransaction();
    if ($propia) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare('SELECT id FROM legajo WHERE id = ? FOR UPDATE')->execute([$legajo['id']]);
        if ($idExistente === null || $idExistente === '') {
            $item = legajo_expediente_siguiente_item($pdo, $legajo['id']);
            $id = legajo_expediente_id($legajo['id'], $item);
            $pdo->prepare(
                'INSERT INTO legajo_expediente (
                    id, id_legajo, predeterminado, clase, estado_id, fecha_doc, fecha_ing,
                    id_distrito_judicial, id_organo_judicial, id_especialidad, id_materia, id_tipo_documento,
                    nro_externo, cuaderno, dj, dependencia, especialidad_cod, nro_juzgado, nro_caso,
                    id_area_destino, id_personal_destino, id_cargo_destino, observacion, registrado_mef
                 ) VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $id, $legajo['id'], $clase, '02', $ahora, $ahora,
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'], $v['id_materia'],
                (int) $legajo['id_tipo_documento'],
                $v['nro_externo'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'],
                $v['nro_juzgado'], $v['nro_caso'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'],
                $v['registrado_mef'],
            ]);
            legajo_historial($pdo, $id, 100, '01', $idUsuario, 'Alta de ' . strtolower(legajo_expediente_nombre($clase)), $v['id_area_destino'], $v['id_cargo_destino']);
        } else {
            $actual = legajo_expediente_obtener($pdo, $idExistente, $idUsuario);
            if ($actual === null || $actual['id_legajo'] !== $legajo['id']) {
                throw new RuntimeException('No se encontró el expediente.');
            }
            if ((string) $actual['estado_id'] !== '02') {
                throw new RuntimeException('Solo se edita un expediente en trámite.');
            }
            $quierePred = (int) $v['predeterminado'] === 1;
            if ((int) $actual['predeterminado'] === 1 && !$quierePred) {
                throw new RuntimeException('Elija otro expediente o caso como predeterminado. Este legajo no puede quedar sin uno.');
            }
            $mismoDia = substr((string) $actual['fecha_ing'], 0, 10) === substr($ahora, 0, 10);
            $motivo = legajo_post_str($src, 'motivo', 100);
            if (!$mismoDia && mb_strlen($motivo) < 5) {
                throw new RuntimeException('Indique el motivo de la modificación (mínimo 5 caracteres).');
            }
            if ($motivo === '') {
                $motivo = 'Modificación';
            }
            $id = $actual['id'];
            $pdo->prepare("UPDATE legajo_expediente SET estado_id = '01' WHERE id = ?")->execute([$id]);
            $pdo->prepare(
                'UPDATE legajo_expediente SET
                    estado_id = ?, id_distrito_judicial = ?, id_organo_judicial = ?, id_especialidad = ?, id_materia = ?,
                    nro_externo = ?, cuaderno = ?, dj = ?, dependencia = ?, especialidad_cod = ?, nro_juzgado = ?, nro_caso = ?,
                    id_area_destino = ?, id_personal_destino = ?, id_cargo_destino = ?, observacion = ?, registrado_mef = ?
                 WHERE id = ?'
            )->execute([
                '02',
                $v['id_distrito_judicial'], $v['id_organo_judicial'], $v['id_especialidad'], $v['id_materia'],
                $v['nro_externo'], $v['cuaderno'], $v['dj'], $v['dependencia'], $v['especialidad_cod'],
                $v['nro_juzgado'], $v['nro_caso'],
                $v['id_area_destino'], $v['id_personal_destino'], $v['id_cargo_destino'], $v['observacion'],
                $v['registrado_mef'], $id,
            ]);
            legajo_historial($pdo, $id, 100, '12', $idUsuario, $motivo, $v['id_area_destino'], $v['id_cargo_destino']);
            if ($quierePred && (int) $actual['predeterminado'] !== 1) {
                $pdo->prepare('UPDATE legajo_expediente SET predeterminado = 0 WHERE id_legajo = ?')->execute([$legajo['id']]);
                $pdo->prepare('UPDATE legajo_expediente SET predeterminado = 1 WHERE id = ?')->execute([$id]);
            }
            if ((int) $actual['predeterminado'] === 1 || $quierePred) {
                $v['predeterminado'] = 1;
                legajo_expediente_sincronizar_legajo($pdo, $legajo, $v);
            }
        }
        legajo_expediente_partes_guardar($pdo, $id, $legajo['id'], $src);
        if ($propia) {
            $pdo->commit();
        }

        return $id;
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_expediente_partes_guardar(PDO $pdo, string $idExpediente, string $idLegajo, array $src): void
{
    $raw = $src['partes_ids'] ?? '[]';
    $ids = is_array($raw) ? $raw : json_decode((string) $raw, true);
    if (!is_array($ids)) {
        $ids = [];
    }
    $limpios = [];
    foreach ($ids as $idFila) {
        $idFila = (int) $idFila;
        if ($idFila > 0) {
            $limpios[$idFila] = $idFila;
        }
    }
    if ($limpios !== []) {
        $marcas = implode(',', array_fill(0, count($limpios), '?'));
        $params = array_merge([$idLegajo], array_values($limpios));
        $st = $pdo->prepare(
            "SELECT id FROM legajo_parte WHERE id_legajo = ? AND estado_id = '02' AND id IN ($marcas)"
        );
        $st->execute($params);
        $validos = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
        if (count($validos) !== count($limpios)) {
            throw new RuntimeException('Una parte no pertenece a este legajo.');
        }
        $limpios = $validos;
    }
    $pdo->prepare('DELETE FROM legajo_expediente_parte WHERE id_expediente = ?')->execute([$idExpediente]);
    $ins = $pdo->prepare('INSERT INTO legajo_expediente_parte (id_expediente, id_legajo_parte) VALUES (?, ?)');
    foreach ($limpios as $idFila) {
        $ins->execute([$idExpediente, $idFila]);
    }
}

function legajo_expediente_predeterminado(PDO $pdo, int $idUsuario, string $idExpediente): void
{
    $actual = legajo_expediente_obtener($pdo, $idExpediente, $idUsuario);
    if ($actual === null || (string) $actual['estado_id'] !== '02') {
        throw new RuntimeException('Solo un expediente en trámite puede ser el predeterminado.');
    }
    $propia = !$pdo->inTransaction();
    if ($propia) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare('SELECT id FROM legajo WHERE id = ? FOR UPDATE')->execute([$actual['id_legajo']]);
        $pdo->prepare('UPDATE legajo_expediente SET predeterminado = 0 WHERE id_legajo = ?')->execute([$actual['id_legajo']]);
        $pdo->prepare('UPDATE legajo_expediente SET predeterminado = 1 WHERE id = ?')->execute([$actual['id']]);
        $actual['predeterminado'] = 1;
        $legajo = legajo_obtener($pdo, $actual['id_legajo'], $idUsuario);
        legajo_expediente_sincronizar_legajo($pdo, $legajo, $actual);
        legajo_historial($pdo, $actual['id'], 100, '12', $idUsuario, 'Marcado como predeterminado', (int) $actual['id_area_destino'], (int) $actual['id_cargo_destino']);
        if ($propia) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function legajo_expediente_anular(PDO $pdo, int $idUsuario, string $idExpediente, string $motivo): void
{
    $motivo = trim($motivo);
    if (mb_strlen($motivo) < 5) {
        throw new RuntimeException('Indique el motivo de la anulación (mínimo 5 caracteres).');
    }
    $actual = legajo_expediente_obtener($pdo, $idExpediente, $idUsuario);
    if ($actual === null) {
        throw new RuntimeException('No se encontró el expediente.');
    }
    if ((int) $actual['predeterminado'] === 1) {
        throw new RuntimeException('Elija otro predeterminado antes de anular este.');
    }
    if ((string) $actual['estado_id'] !== '02') {
        throw new RuntimeException('Solo se anula un expediente en trámite.');
    }
    $propia = !$pdo->inTransaction();
    if ($propia) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare("UPDATE legajo_expediente SET estado_id = '03' WHERE id = ?")->execute([$actual['id']]);
        $pdo->prepare('DELETE FROM legajo_expediente_parte WHERE id_expediente = ?')->execute([$actual['id']]);
        legajo_historial($pdo, $actual['id'], 100, '03', $idUsuario, $motivo, (int) $actual['id_area_destino'], (int) $actual['id_cargo_destino']);
        if ($propia) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Catálogos que se mantienen desde la cuenta.
 * El tipo de expediente usa tipo_documento, solo EX y CA.
 *
 * @return array<string, array{nombre:string, tabla:string}>
 */
function legajo_catalogos_cuenta(): array
{
    return [
        'distrito_judicial' => ['nombre' => 'Distritos judiciales', 'tabla' => 'distrito_judicial'],
        'sede' => ['nombre' => 'Sedes', 'tabla' => 'sede'],
        'organo_judicial' => ['nombre' => 'Órganos jurisdiccionales', 'tabla' => 'organo_judicial'],
        'especialidad' => ['nombre' => 'Especialidades', 'tabla' => 'especialidad'],
        'materia' => ['nombre' => 'Materias', 'tabla' => 'materia'],
        'via_procedimental' => ['nombre' => 'Vías procedimentales', 'tabla' => 'via_procedimental'],
        'tipo_expediente' => ['nombre' => 'Tipos de expediente', 'tabla' => 'tipo_documento'],
        'area_trabajo' => ['nombre' => 'Áreas de trabajo', 'tabla' => 'area_trabajo'],
        'cargo' => ['nombre' => 'Cargos', 'tabla' => 'cargo'],
    ];
}

function legajo_catalogo_cuenta(string $clave): array
{
    $lista = legajo_catalogos_cuenta();
    if (!isset($lista[$clave])) {
        throw new RuntimeException('Catálogo no válido.');
    }

    return $lista[$clave];
}

function legajo_catalogo_txt(array $src, string $key, int $max): string
{
    $txt = trim((string) ($src[$key] ?? ''));
    if (mb_strlen($txt) > $max) {
        $txt = mb_substr($txt, 0, $max);
    }

    return $txt;
}

function legajo_catalogo_cuenta_listar(PDO $pdo, string $clave, int $page, int $perPage, string $q): array
{
    if (!function_exists('admin_pagination_meta')) {
        require_once __DIR__ . '/../admin/includes/pagination_helper.php';
    }
    $cat = legajo_catalogo_cuenta($clave);
    $tabla = $cat['tabla'];
    $where = '1=1';
    $params = [];
    if ($clave === 'tipo_expediente') {
        $where = "codigo IN ('EX', 'CA')";
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        if (ctype_digit($q)) {
            $where .= ' AND (descripcion LIKE ? OR id = ?)';
            $params = [$like, (int) $q];
        } else {
            $where .= $clave === 'tipo_expediente'
                ? ' AND (codigo LIKE ? OR descripcion LIKE ?)'
                : ' AND descripcion LIKE ?';
            $params = $clave === 'tipo_expediente' ? [$like, $like] : [$like];
        }
    }
    $stCount = $pdo->prepare("SELECT COUNT(*) FROM `{$tabla}` WHERE {$where}");
    $stCount->execute($params);
    $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
    if ($clave === 'organo_judicial') {
        $whereOrg = '1=1';
        $paramsOrg = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            if (ctype_digit($q)) {
                $whereOrg .= ' AND (o.descripcion LIKE ? OR o.id = ? OR s.descripcion LIKE ? OR d.descripcion LIKE ?)';
                $paramsOrg = [$like, (int) $q, $like, $like];
            } else {
                $whereOrg .= ' AND (o.descripcion LIKE ? OR s.descripcion LIKE ? OR d.descripcion LIKE ?)';
                $paramsOrg = [$like, $like, $like];
            }
        }
        $stCount = $pdo->prepare(
            "SELECT COUNT(*) FROM organo_judicial o
             LEFT JOIN sede s ON s.id = o.id_sede
             LEFT JOIN distrito_judicial d ON d.id = o.id_distrito_judicial
             WHERE {$whereOrg}"
        );
        $stCount->execute($paramsOrg);
        $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
        $st = $pdo->prepare(
            "SELECT o.id, o.codigo, o.descripcion, o.estado, o.id_sede, o.id_distrito_judicial,
                    IFNULL(s.descripcion, '') AS sede, IFNULL(d.descripcion, '') AS distrito
             FROM organo_judicial o
             LEFT JOIN sede s ON s.id = o.id_sede
             LEFT JOIN distrito_judicial d ON d.id = o.id_distrito_judicial
             WHERE {$whereOrg}
             ORDER BY o.descripcion ASC
             LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($paramsOrg);
        $sedes = $pdo->query(
            "SELECT id, descripcion FROM sede WHERE estado = 'activo' ORDER BY descripcion ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $distritos = $pdo->query(
            "SELECT id, descripcion FROM distrito_judicial WHERE estado = 'activo' ORDER BY descripcion ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'rows' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'pagination' => $meta,
            'sedes' => $sedes,
            'distritos' => $distritos,
            'especialidades' => [],
        ];
    }

    if ($clave === 'materia') {
        $whereMat = '1=1';
        $paramsMat = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            if (ctype_digit($q)) {
                $whereMat .= ' AND (m.descripcion LIKE ? OR m.id = ? OR e.descripcion LIKE ?)';
                $paramsMat = [$like, (int) $q, $like];
            } else {
                $whereMat .= ' AND (m.descripcion LIKE ? OR e.descripcion LIKE ?)';
                $paramsMat = [$like, $like];
            }
        }
        $stCount = $pdo->prepare(
            "SELECT COUNT(*) FROM materia m LEFT JOIN especialidad e ON e.id = m.id_especialidad WHERE {$whereMat}"
        );
        $stCount->execute($paramsMat);
        $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
        $st = $pdo->prepare(
            "SELECT m.id, m.codigo, m.descripcion, m.estado, m.id_especialidad, IFNULL(e.descripcion, '') AS especialidad
             FROM materia m
             LEFT JOIN especialidad e ON e.id = m.id_especialidad
             WHERE {$whereMat}
             ORDER BY m.descripcion ASC
             LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($paramsMat);
        $especialidades = $pdo->query(
            "SELECT id, descripcion FROM especialidad WHERE estado = 'activo' ORDER BY descripcion ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'rows' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'pagination' => $meta,
            'sedes' => [],
            'especialidades' => $especialidades,
        ];
    }

    $st = $pdo->prepare(
        "SELECT id, codigo, descripcion, estado FROM `{$tabla}` WHERE {$where} ORDER BY descripcion ASC
         LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
    );
    $st->execute($params);

    return ['rows' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [], 'pagination' => $meta, 'sedes' => [], 'especialidades' => []];
}

function legajo_catalogo_cuenta_guardar(PDO $pdo, string $clave, array $src): void
{
    $cat = legajo_catalogo_cuenta($clave);
    $tabla = $cat['tabla'];
    $id = (int) ($src['id'] ?? 0);
    $desc = legajo_catalogo_txt($src, 'descripcion', $clave === 'tipo_expediente' ? 80 : 120);
    $estado = ((string) ($src['estado'] ?? '')) === 'inactivo' ? 'inactivo' : 'activo';
    if ($desc === '') {
        throw new RuntimeException('Indique la descripción.');
    }
    $idSede = 0;
    $idDistritoOrgano = 0;
    if ($clave === 'organo_judicial') {
        $idSede = (int) ($src['id_sede'] ?? 0);
        $idDistritoOrgano = (int) ($src['id_distrito_judicial'] ?? 0);
        if (!legajo_catalogo_vigente($pdo, 'sede', $idSede)) {
            throw new RuntimeException('Elija la sede del órgano.');
        }
        if (!legajo_catalogo_vigente($pdo, 'distrito_judicial', $idDistritoOrgano)) {
            throw new RuntimeException('Elija el distrito judicial del órgano.');
        }
    }
    $idEspecialidad = 0;
    if ($clave === 'materia') {
        $idEspecialidad = (int) ($src['id_especialidad'] ?? 0);
        if (!legajo_catalogo_vigente($pdo, 'especialidad', $idEspecialidad)) {
            throw new RuntimeException('Elija la especialidad de la materia.');
        }
    }
    if ($clave === 'tipo_expediente') {
        $codigo = strtoupper(legajo_catalogo_txt($src, 'codigo', 2));
        if (!in_array($codigo, ['EX', 'CA'], true)) {
            throw new RuntimeException('El tipo solo puede ser EX (expediente) o CA (caso).');
        }
        if ($codigo === 'EX' && $estado === 'inactivo') {
            throw new RuntimeException('El tipo expediente se usa al crear el legajo y no puede inactivarse.');
        }
        $dup = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE codigo = ? AND id <> ? LIMIT 1");
        $dup->execute([$codigo, $id]);
        if ((int) $dup->fetchColumn() > 0) {
            throw new RuntimeException('Ese tipo ya existe.');
        }
        if ($id > 0) {
            $codActual = $pdo->prepare('SELECT codigo FROM tipo_documento WHERE id = ? LIMIT 1');
            $codActual->execute([$id]);
            $prev = strtoupper((string) $codActual->fetchColumn());
            if (!in_array($prev, ['EX', 'CA'], true)) {
                throw new RuntimeException('Ese tipo no se edita aquí.');
            }
            $pdo->prepare("UPDATE `{$tabla}` SET descripcion = ?, estado = ? WHERE id = ?")
                ->execute([$desc, $estado, $id]);
            return;
        }
        $pdo->prepare("INSERT INTO `{$tabla}` (codigo, descripcion, estado) VALUES (?, ?, ?)")
            ->execute([$codigo, $desc, $estado]);
        return;
    }
    if ($id > 0) {
        $own = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE id = ? LIMIT 1");
        $own->execute([$id]);
        if ((int) $own->fetchColumn() < 1) {
            throw new RuntimeException('No se encontró el registro.');
        }
        $codigo = (string) $id;
        $pdo->beginTransaction();
        try {
            $tmp = 'N' . bin2hex(random_bytes(4));
            $pdo->prepare("UPDATE `{$tabla}` SET codigo = ? WHERE id = ?")->execute([$tmp, $id]);
            if ($clave === 'organo_judicial') {
                $pdo->prepare("UPDATE `{$tabla}` SET codigo = ?, descripcion = ?, estado = ?, id_sede = ?, id_distrito_judicial = ? WHERE id = ?")
                    ->execute([$codigo, $desc, $estado, $idSede, $idDistritoOrgano, $id]);
            } elseif ($clave === 'materia') {
                $pdo->prepare("UPDATE `{$tabla}` SET codigo = ?, descripcion = ?, estado = ?, id_especialidad = ? WHERE id = ?")
                    ->execute([$codigo, $desc, $estado, $idEspecialidad, $id]);
            } else {
                $pdo->prepare("UPDATE `{$tabla}` SET codigo = ?, descripcion = ?, estado = ? WHERE id = ?")
                    ->execute([$codigo, $desc, $estado, $id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException('No se pudo guardar. El identificador ya está usado.');
        }
        return;
    }
    $pdo->beginTransaction();
    try {
        $tmp = 'N' . bin2hex(random_bytes(4));
        if ($clave === 'organo_judicial') {
            $pdo->prepare("INSERT INTO `{$tabla}` (codigo, descripcion, estado, id_sede, id_distrito_judicial) VALUES (?, ?, ?, ?, ?)")
                ->execute([$tmp, $desc, $estado, $idSede, $idDistritoOrgano]);
        } elseif ($clave === 'materia') {
            $pdo->prepare("INSERT INTO `{$tabla}` (codigo, descripcion, estado, id_especialidad) VALUES (?, ?, ?, ?)")
                ->execute([$tmp, $desc, $estado, $idEspecialidad]);
        } else {
            $pdo->prepare("INSERT INTO `{$tabla}` (codigo, descripcion, estado) VALUES (?, ?, ?)")
                ->execute([$tmp, $desc, $estado]);
        }
        $nuevo = (int) $pdo->lastInsertId();
        if ($nuevo <= 0) {
            throw new RuntimeException('No se pudo asignar el identificador.');
        }
        $pdo->prepare("UPDATE `{$tabla}` SET codigo = ? WHERE id = ?")->execute([(string) $nuevo, $nuevo]);
        $pdo->commit();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException('No se pudo guardar. El identificador ya está usado.');
    }
}

function legajo_personal_listar(PDO $pdo, int $page, int $perPage, string $q): array
{
    if (!function_exists('admin_pagination_meta')) {
        require_once __DIR__ . '/../admin/includes/pagination_helper.php';
    }
    $where = '1=1';
    $params = [];
    if ($q !== '') {
        $where = '(p.codigo LIKE ? OR p.nombres LIKE ? OR p.apellido_paterno LIKE ? OR p.apellido_materno LIKE ? OR p.dni LIKE ?)';
        $like = '%' . $q . '%';
        $params = [$like, $like, $like, $like, $like];
    }
    $stCount = $pdo->prepare("SELECT COUNT(*) FROM personal p WHERE {$where}");
    $stCount->execute($params);
    $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
    $st = $pdo->prepare(
        "SELECT p.id, p.codigo, p.nombres, p.apellido_paterno, p.apellido_materno, p.dni, p.direccion,
                p.telefono, p.correo, p.id_area_trabajo, p.id_cargo, p.estado,
                a.descripcion AS area, c.descripcion AS cargo
         FROM personal p
         LEFT JOIN area_trabajo a ON a.id = p.id_area_trabajo
         LEFT JOIN cargo c ON c.id = p.id_cargo
         WHERE {$where}
         ORDER BY p.apellido_paterno, p.nombres
         LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
    );
    $st->execute($params);

    return ['rows' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [], 'pagination' => $meta];
}

function legajo_personal_guardar(PDO $pdo, array $src): void
{
    $id = (int) ($src['id'] ?? 0);
    $codigo = legajo_catalogo_txt($src, 'codigo', 12);
    if ($codigo === '' || !preg_match('/^[A-Za-z0-9]+$/', $codigo)) {
        throw new RuntimeException('El código solo admite letras y números.');
    }
    $nombres = legajo_catalogo_txt($src, 'nombres', 80);
    $paterno = legajo_catalogo_txt($src, 'apellido_paterno', 80);
    $materno = legajo_catalogo_txt($src, 'apellido_materno', 80);
    if ($nombres === '' && $paterno === '') {
        throw new RuntimeException('Indique el nombre o el apellido.');
    }
    $dni = legajo_catalogo_txt($src, 'dni', 8);
    if ($dni !== '' && !preg_match('/^\d{8}$/', $dni)) {
        throw new RuntimeException('El DNI debe tener 8 dígitos.');
    }
    $correo = legajo_catalogo_txt($src, 'correo', 120);
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('El correo no es válido.');
    }
    $area = (int) ($src['id_area_trabajo'] ?? 0);
    $cargo = (int) ($src['id_cargo'] ?? 0);
    if (!legajo_catalogo_vigente($pdo, 'area_trabajo', $area)) {
        throw new RuntimeException('Elija el área de trabajo.');
    }
    if (!legajo_catalogo_vigente($pdo, 'cargo', $cargo)) {
        throw new RuntimeException('Elija el cargo.');
    }
    $estado = ((string) ($src['estado'] ?? '')) === 'inactivo' ? 'inactivo' : 'activo';
    $dup = $pdo->prepare('SELECT id FROM personal WHERE codigo = ? AND id <> ? LIMIT 1');
    $dup->execute([$codigo, $id]);
    if ((int) $dup->fetchColumn() > 0) {
        throw new RuntimeException('Ese código ya existe.');
    }
    $vals = [
        $codigo, $nombres, $paterno, $materno, $dni,
        legajo_catalogo_txt($src, 'direccion', 120),
        legajo_catalogo_txt($src, 'telefono', 80),
        $correo, $area, $cargo, $estado,
    ];
    if ($id > 0) {
        $vals[] = $id;
        $pdo->prepare(
            'UPDATE personal SET codigo=?, nombres=?, apellido_paterno=?, apellido_materno=?, dni=?,
             direccion=?, telefono=?, correo=?, id_area_trabajo=?, id_cargo=?, estado=? WHERE id=?'
        )->execute($vals);
        return;
    }
    $pdo->prepare(
        'INSERT INTO personal (codigo, nombres, apellido_paterno, apellido_materno, dni, direccion, telefono, correo, id_area_trabajo, id_cargo, estado)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)'
    )->execute($vals);
}
