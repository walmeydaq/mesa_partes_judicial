<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/directorio_social_helper.php';
require_once __DIR__ . '/directorio_afiliado_persist_helper.php';

/** @return list<string> */
function directorio_bi_columnas(): array
{
    return [
        'nombre_comercial',
        'rubro',
        'ruc',
        'razon_social',
        'etiquetas',
        'detalle',
        'whatsapp',
        'celular',
        'correo',
        'sitio_web',
        'facebook',
        'instagram',
        'tiktok',
        'youtube',
        'linkedin',
        'url_fuente',
    ];
}

function directorio_bi_solo_digitos(string $raw): string
{
    return preg_replace('/\D+/', '', $raw) ?? '';
}

/** @return list<string> */
function directorio_bi_telefono_variantes(string $digitos): array
{
    $digitos = directorio_bi_solo_digitos($digitos);
    if ($digitos === '') {
        return [];
    }
    $out = [$digitos];
    if (strlen($digitos) === 11 && str_starts_with($digitos, '51')) {
        $out[] = substr($digitos, 2);
    } elseif (strlen($digitos) === 9) {
        $out[] = '51' . $digitos;
    }
    return array_values(array_unique($out));
}

function directorio_bi_normalizar_header(string $raw): string
{
    $h = strtolower(trim($raw));
    $h = preg_replace('/^\xEF\xBB\xBF/u', '', $h) ?? $h;
    $h = str_replace([' ', '-'], '_', $h);
    $map = [
        'nombre' => 'nombre_comercial',
        'nombrecomercial' => 'nombre_comercial',
        'web' => 'sitio_web',
        'sitio' => 'sitio_web',
        'url' => 'url_fuente',
        'fuente' => 'url_fuente',
        'urlfuente' => 'url_fuente',
        'whats_app' => 'whatsapp',
        'telefono' => 'celular',
        'tel' => 'celular',
        'email' => 'correo',
    ];
    return $map[$h] ?? $h;
}

function directorio_bi_validar_url(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $raw)) {
        $raw = 'https://' . ltrim($raw, '/');
    }
    if (filter_var($raw, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $parts = parse_url($raw);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return null;
    }
    return mb_substr($raw, 0, 500);
}

function directorio_bi_id_plan_gratuito(PDO $pdo): int
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $st = $pdo->query("SELECT id_plan FROM directorio_plan WHERE slug = 'gratuito' LIMIT 1");
    $id = max(1, (int) ($st->fetchColumn() ?: 1));
    return $id;
}

function directorio_bi_id_rubro_por_nombre(PDO $pdo, string $nombre): int
{
    $nombre = trim($nombre);
    if ($nombre === '') {
        return 0;
    }
    $st = $pdo->prepare(
        'SELECT id_rubro FROM directorio_rubro
         WHERE LOWER(TRIM(nombre)) = LOWER(?)
         LIMIT 1'
    );
    $st->execute([$nombre]);
    return (int) ($st->fetchColumn() ?: 0);
}

function directorio_bi_telefono_existe(PDO $pdo, string $digitos, ?int $excludeId = null): bool
{
    $vars = directorio_bi_telefono_variantes($digitos);
    if ($vars === []) {
        return false;
    }
    $conds = [];
    $params = [];
    foreach ($vars as $i => $v) {
        $k1 = ':c' . $i;
        $k2 = ':w' . $i;
        $conds[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(celular,''),' ',''),'-',''),'+',''),'(',''),')','') = {$k1}";
        $conds[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(whatsapp,''),' ',''),'-',''),'+',''),'(',''),')','') = {$k2}";
        $params[$k1] = $v;
        $params[$k2] = $v;
    }
    $sql = 'SELECT id_afiliado FROM directorio_afiliados WHERE (' . implode(' OR ', $conds) . ')';
    if ($excludeId !== null && $excludeId > 0) {
        $sql .= ' AND id_afiliado <> :ex';
        $params[':ex'] = $excludeId;
    }
    $sql .= ' LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (bool) $st->fetchColumn();
}

function directorio_bi_csv_escape(string $value): string
{
    return '"' . str_replace('"', '""', $value) . '"';
}

function directorio_bi_csv_contenido(): string
{
    $cols = directorio_bi_columnas();
    return "\xEF\xBB\xBF" . implode(',', array_map('directorio_bi_csv_escape', $cols)) . "\r\n";
}

function directorio_bi_xml_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function directorio_bi_xlsx_binario(): string
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive no está disponible');
    }
    $cols = directorio_bi_columnas();
    $cells = '';
    foreach ($cols as $i => $name) {
        $col = directorio_bi_xlsx_col_letter($i + 1);
        $cells .= '<c r="' . $col . '1" t="inlineStr"><is><t>' . directorio_bi_xml_escape($name) . '</t></is></c>';
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData><row r="1">' . $cells . '</row></sheetData></worksheet>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Plantilla" sheetId="1" r:id="rId1"/></sheets></workbook>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>';

    $tmp = tempnam(sys_get_temp_dir(), 'bi_xlsx_');
    if ($tmp === false) {
        throw new RuntimeException('No se pudo crear archivo temporal');
    }
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        throw new RuntimeException('No se pudo crear el Excel');
    }
    $zip->addFromString('[Content_Types].xml', $types);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();
    $bin = (string) file_get_contents($tmp);
    @unlink($tmp);
    return $bin;
}

function directorio_bi_xlsx_col_letter(int $index1): string
{
    $s = '';
    $n = $index1;
    while ($n > 0) {
        $n--;
        $s = chr(65 + ($n % 26)) . $s;
        $n = intdiv($n, 26);
    }
    return $s;
}

function directorio_bi_xlsx_col_index(string $cellRef): int
{
    $letters = strtoupper((string) preg_replace('/[0-9]+/', '', $cellRef));
    $n = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $n = $n * 26 + (ord($letters[$i]) - 64);
    }
    return max(0, $n - 1);
}

function directorio_bi_enviar_plantilla(string $formato = 'xlsx'): void
{
    $formato = strtolower(trim($formato));
    if ($formato !== 'csv' && $formato !== 'xlsx') {
        $formato = class_exists('ZipArchive') ? 'xlsx' : 'csv';
    }
    if ($formato === 'xlsx' && class_exists('ZipArchive')) {
        $bin = directorio_bi_xlsx_binario();
        if (!headers_sent()) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="plantilla_busqueda_internet.xlsx"');
            header('Cache-Control: no-store');
            header('Content-Length: ' . strlen($bin));
        }
        echo $bin;
        return;
    }
    $csv = directorio_bi_csv_contenido();
    if (!headers_sent()) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="plantilla_busqueda_internet.csv"');
        header('Cache-Control: no-store');
    }
    echo $csv;
}

/**
 * @return list<array<string,string>>
 */
function directorio_bi_parse_csv(string $path): array
{
    $fh = fopen($path, 'rb');
    if ($fh === false) {
        throw new RuntimeException('No se pudo leer el archivo');
    }
    $first = fgets($fh);
    if ($first === false) {
        fclose($fh);
        return [];
    }
    $first = preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? $first;
    $delim = (substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';
    rewind($fh);
    $headersRaw = fgetcsv($fh, 0, $delim);
    if (!is_array($headersRaw) || $headersRaw === []) {
        fclose($fh);
        throw new RuntimeException('El archivo no tiene cabeceras');
    }
    if (isset($headersRaw[0])) {
        $headersRaw[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headersRaw[0]) ?? (string) $headersRaw[0];
    }
    $headers = array_map(static fn($h): string => directorio_bi_normalizar_header((string) $h), $headersRaw);
    $rows = [];
    $linea = 1;
    while (($data = fgetcsv($fh, 0, $delim)) !== false) {
        $linea++;
        if ($data === [null] || $data === false) {
            continue;
        }
        $assoc = ['_fila' => (string) $linea];
        $empty = true;
        foreach ($headers as $i => $key) {
            $val = trim((string) ($data[$i] ?? ''));
            if ($val !== '') {
                $empty = false;
            }
            if ($key !== '') {
                $assoc[$key] = $val;
            }
        }
        if (!$empty) {
            $rows[] = $assoc;
        }
    }
    fclose($fh);
    return $rows;
}

/**
 * @return list<string>
 */
function directorio_bi_xlsx_shared_strings(SimpleXMLElement $sst): array
{
    $out = [];
    foreach ($sst->si as $si) {
        $text = '';
        if (isset($si->t)) {
            $text = (string) $si->t;
        } else {
            foreach ($si->r as $r) {
                $text .= (string) $r->t;
            }
        }
        $out[] = $text;
    }
    return $out;
}

/**
 * @return list<array<string,string>>
 */
function directorio_bi_parse_xlsx(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Este servidor no puede leer archivos .xlsx. Use CSV.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('No se pudo abrir el Excel');
    }
    $shared = [];
    $sstXml = $zip->getFromName('xl/sharedStrings.xml');
    if (is_string($sstXml) && $sstXml !== '') {
        $sst = @simplexml_load_string($sstXml);
        if ($sst instanceof SimpleXMLElement) {
            $shared = directorio_bi_xlsx_shared_strings($sst);
        }
    }
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if (!is_string($sheetXml) || $sheetXml === '') {
        $zip->close();
        throw new RuntimeException('El Excel no tiene hoja de datos (sheet1)');
    }
    $sheet = @simplexml_load_string($sheetXml);
    $zip->close();
    if (!$sheet instanceof SimpleXMLElement) {
        throw new RuntimeException('No se pudo interpretar el Excel');
    }
    $sheet->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $rowEls = $sheet->xpath('//m:sheetData/m:row') ?: [];
    if ($rowEls === []) {
        $rowEls = $sheet->xpath('//sheetData/row') ?: [];
    }
    if ($rowEls === []) {
        $ns = $sheet->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        if (isset($ns->sheetData->row)) {
            $rowEls = [];
            foreach ($ns->sheetData->row as $r) {
                $rowEls[] = $r;
            }
        }
    }
    if ($rowEls === []) {
        return [];
    }
    $grid = [];
    foreach ($rowEls as $rowEl) {
        $rIdx = (int) ($rowEl['r'] ?? 0);
        $vals = [];
        foreach ($rowEl->c as $c) {
            $ref = (string) ($c['r'] ?? '');
            $col = directorio_bi_xlsx_col_index($ref);
            $t = (string) ($c['t'] ?? '');
            $val = '';
            if ($t === 's') {
                $si = (int) ($c->v ?? -1);
                $val = $shared[$si] ?? '';
            } elseif ($t === 'inlineStr') {
                $val = (string) ($c->is->t ?? '');
            } else {
                $val = (string) ($c->v ?? '');
            }
            $vals[$col] = trim($val);
        }
        if ($rIdx > 0) {
            $grid[$rIdx] = $vals;
        }
    }
    ksort($grid);
    if ($grid === []) {
        return [];
    }
    $headerRow = array_shift($grid);
    $headers = [];
    $maxCol = $headerRow === [] ? 0 : max(array_keys($headerRow));
    for ($i = 0; $i <= $maxCol; $i++) {
        $headers[$i] = directorio_bi_normalizar_header((string) ($headerRow[$i] ?? ''));
    }
    $out = [];
    foreach ($grid as $rIdx => $vals) {
        $assoc = ['_fila' => (string) $rIdx];
        $empty = true;
        foreach ($headers as $i => $key) {
            $val = trim((string) ($vals[$i] ?? ''));
            if ($val !== '') {
                $empty = false;
            }
            if ($key !== '') {
                $assoc[$key] = $val;
            }
        }
        if (!$empty) {
            $out[] = $assoc;
        }
    }
    return $out;
}

/**
 * @return list<array<string,string>>
 */
function directorio_bi_parse_upload(array $file): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se recibió un archivo válido');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Archivo inválido');
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        throw new RuntimeException('El archivo debe pesar como máximo 5 MB');
    }
    $name = strtolower((string) ($file['name'] ?? ''));
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    if ($ext === 'csv' || $ext === 'txt') {
        return directorio_bi_parse_csv($tmp);
    }
    if ($ext === 'xlsx') {
        return directorio_bi_parse_xlsx($tmp);
    }
    throw new RuntimeException('Formato no permitido. Use .xlsx o .csv');
}

function directorio_bi_campo(array $row, string $key, int $max = 255): string
{
    $v = trim((string) ($row[$key] ?? ''));
    if ($v === '') {
        return '';
    }
    return mb_substr($v, 0, $max);
}

/**
 * @return array{ok:true,id_afiliado:int}|array{ok:false,motivo:string}
 */
function directorio_bi_insertar_fila(PDO $pdo, array $row, array &$telefonosEnArchivo): array
{
    $nombre = directorio_bi_campo($row, 'nombre_comercial', 180);
    $rubroNombre = directorio_bi_campo($row, 'rubro', 120);
    $celular = directorio_bi_solo_digitos(directorio_bi_campo($row, 'celular', 30));
    $urlRaw = trim((string) ($row['url_fuente'] ?? ''));
    $urlFuente = null;
    if ($urlRaw !== '') {
        $urlFuente = directorio_bi_validar_url($urlRaw);
        if ($urlFuente === null) {
            return ['ok' => false, 'motivo' => 'URL fuente inválida'];
        }
    }

    if ($nombre === '') {
        return ['ok' => false, 'motivo' => 'Falta nombre comercial'];
    }
    if ($rubroNombre === '') {
        return ['ok' => false, 'motivo' => 'Falta rubro'];
    }
    if ($celular !== '' && strlen($celular) < 6) {
        return ['ok' => false, 'motivo' => 'Celular inválido'];
    }

    $idRubro = directorio_bi_id_rubro_por_nombre($pdo, $rubroNombre);
    if ($idRubro <= 0) {
        return ['ok' => false, 'motivo' => 'Rubro no encontrado: ' . $rubroNombre];
    }

    if ($celular !== '') {
        foreach (directorio_bi_telefono_variantes($celular) as $v) {
            if (isset($telefonosEnArchivo[$v])) {
                return ['ok' => false, 'motivo' => 'Celular duplicado en el archivo'];
            }
        }
        if (directorio_bi_telefono_existe($pdo, $celular)) {
            return ['ok' => false, 'motivo' => 'El celular ya existe en el directorio'];
        }
    }

    $whatsapp = directorio_bi_solo_digitos(directorio_bi_campo($row, 'whatsapp', 30));
    if ($whatsapp !== '' && strlen($whatsapp) < 6) {
        return ['ok' => false, 'motivo' => 'WhatsApp inválido'];
    }
    if ($whatsapp === '' && $celular !== '') {
        $whatsapp = $celular;
    } elseif ($whatsapp !== '' && $whatsapp !== $celular) {
        foreach (directorio_bi_telefono_variantes($whatsapp) as $v) {
            if (isset($telefonosEnArchivo[$v])) {
                return ['ok' => false, 'motivo' => 'WhatsApp duplicado en el archivo'];
            }
        }
        if (directorio_bi_telefono_existe($pdo, $whatsapp)) {
            return ['ok' => false, 'motivo' => 'El WhatsApp ya existe en el directorio'];
        }
    }

    $correo = directorio_bi_campo($row, 'correo', 150);
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $correo = '';
    }
    $sitio = directorio_sanitizar_red_social(directorio_bi_campo($row, 'sitio_web', 255));
    $facebook = directorio_sanitizar_red_social(directorio_bi_campo($row, 'facebook', 255));
    $instagram = directorio_sanitizar_red_social(directorio_bi_campo($row, 'instagram', 255));
    $tiktok = directorio_sanitizar_red_social(directorio_bi_campo($row, 'tiktok', 255));
    $youtube = directorio_sanitizar_red_social(directorio_bi_campo($row, 'youtube', 255));
    $linkedin = directorio_sanitizar_red_social(directorio_bi_campo($row, 'linkedin', 255));
    $ruc = directorio_bi_solo_digitos(directorio_bi_campo($row, 'ruc', 15));
    $ruc = $ruc !== '' ? mb_substr($ruc, 0, 15) : null;
    $razon = directorio_bi_campo($row, 'razon_social', 180) ?: null;
    $etiquetas = directorio_bi_campo($row, 'etiquetas', 255) ?: null;
    $detalle = directorio_bi_campo($row, 'detalle', 2000) ?: null;
    $idPlan = directorio_bi_id_plan_gratuito($pdo);
    $slug = directorio_slug_unico($pdo, $nombre, null);

    $sql = 'INSERT INTO directorio_afiliados (
                nombre_comercial, razon_social, ruc, slug, id_rubro, id_plan, origen_listado,
                detalle, whatsapp, celular, correo, facebook, instagram, tiktok, youtube, linkedin,
                enlace_externo, url_fuente, recomendado, destacado, verificado, estado, etiquetas, id_usuario
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,0,\'activo\',?,NULL)';
    $pdo->prepare($sql)->execute([
        $nombre,
        $razon,
        $ruc,
        $slug,
        $idRubro,
        $idPlan,
        'busqueda_internet',
        $detalle,
        $whatsapp !== '' ? $whatsapp : null,
        $celular !== '' ? $celular : null,
        $correo !== '' ? $correo : null,
        $facebook,
        $instagram,
        $tiktok,
        $youtube,
        $linkedin,
        $sitio,
        $urlFuente,
        $etiquetas,
    ]);
    $id = (int) $pdo->lastInsertId();
    directorio_afiliado_touch_actualizacion($pdo, $id);

    foreach (directorio_bi_telefono_variantes($celular) as $v) {
        $telefonosEnArchivo[$v] = true;
    }
    foreach (directorio_bi_telefono_variantes($whatsapp) as $v) {
        $telefonosEnArchivo[$v] = true;
    }

    return ['ok' => true, 'id_afiliado' => $id];
}

/**
 * Actualiza un registro de origen búsqueda internet sin convertirlo en afiliado.
 *
 * @return array{ok:true,id_afiliado:int,msg:string}
 */
function directorio_bi_guardar(PDO $pdo): array
{
    $id = directorio_afiliado_persist_post_int('id_afiliado', 0);
    if ($id <= 0) {
        throw new Exception('ID requerido');
    }

    $st = $pdo->prepare(
        "SELECT * FROM directorio_afiliados
         WHERE id_afiliado = ? AND origen_listado = 'busqueda_internet' LIMIT 1"
    );
    $st->execute([$id]);
    $existente = $st->fetch(PDO::FETCH_ASSOC);
    if (!$existente) {
        throw new Exception('Registro de búsqueda internet no encontrado');
    }

    $nombre = trim((string) (directorio_afiliado_persist_post_str('nombre_comercial', '') ?? ''));
    $nombre = $nombre !== '' ? mb_substr($nombre, 0, 180) : '';
    if ($nombre === '') {
        throw new Exception('Nombre comercial requerido');
    }

    $idRubro = directorio_afiliado_persist_post_int('id_rubro', 0);
    if ($idRubro <= 0) {
        throw new Exception('El rubro es obligatorio');
    }

    $slug = directorio_afiliado_persist_post_str('slug', '') ?? '';
    if ($slug === '') {
        $slug = directorio_slug_unico($pdo, $nombre, $id);
    } else {
        try {
            $slug = directorio_afiliado_slug_validar($pdo, $slug, $id);
        } catch (InvalidArgumentException $e) {
            throw new Exception($e->getMessage());
        }
    }

    $celular = directorio_bi_solo_digitos((string) (directorio_afiliado_persist_post_str('celular') ?? ''));
    $whatsapp = directorio_bi_solo_digitos((string) (directorio_afiliado_persist_post_str('whatsapp') ?? ''));
    if ($celular !== '' && strlen($celular) < 6) {
        throw new Exception('Celular inválido');
    }
    if ($whatsapp !== '' && strlen($whatsapp) < 6) {
        throw new Exception('WhatsApp inválido');
    }
    if ($celular !== '' && directorio_bi_telefono_existe($pdo, $celular, $id)) {
        throw new Exception('El celular ya existe en otro negocio del directorio');
    }
    if ($whatsapp !== '' && $whatsapp !== $celular && directorio_bi_telefono_existe($pdo, $whatsapp, $id)) {
        throw new Exception('El WhatsApp ya existe en otro negocio del directorio');
    }

    $urlRaw = trim((string) ($_POST['url_fuente'] ?? ''));
    $urlFuente = null;
    if ($urlRaw !== '') {
        $urlFuente = directorio_bi_validar_url($urlRaw);
        if ($urlFuente === null) {
            throw new Exception('URL fuente no válida');
        }
    }

    $correo = directorio_afiliado_persist_post_str('correo');
    if ($correo !== null && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
        throw new Exception('Correo no válido');
    }

    $razon = directorio_afiliado_persist_post_str('razon_social');
    if ($razon !== null) {
        $razon = mb_substr($razon, 0, 180);
    }
    $ruc = directorio_bi_solo_digitos((string) (directorio_afiliado_persist_post_str('ruc') ?? ''));
    $ruc = $ruc !== '' ? mb_substr($ruc, 0, 15) : null;

    $detalle = directorio_afiliado_persist_post_str('detalle');
    if ($detalle !== null) {
        $detalle = mb_substr($detalle, 0, 2000);
    }
    $etiquetas = directorio_afiliado_persist_post_str('etiquetas');
    if ($etiquetas !== null) {
        $etiquetas = mb_substr($etiquetas, 0, 255);
    }

    $estado = directorio_afiliado_persist_post_str('estado', (string) ($existente['estado'] ?? 'activo')) ?? 'activo';
    if (!in_array($estado, ['pendiente', 'activo', 'inactivo', 'rechazado'], true)) {
        $estado = 'activo';
    }

    $facebook = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('facebook'));
    $instagram = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('instagram'));
    $tiktok = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('tiktok'));
    $youtube = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('youtube'));
    $linkedin = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('linkedin'));
    $sitio = directorio_sanitizar_red_social(directorio_afiliado_persist_post_str('enlace_externo'));

    $logoActual = directorio_afiliado_persist_post_str('logotipo_actual');
    $logo = directorio_afiliado_persist_procesar_imagen('logotipo', $logoActual, 'af_logo');
    $idPlan = directorio_bi_id_plan_gratuito($pdo);

    $pdo->prepare(
        "UPDATE directorio_afiliados SET
            nombre_comercial=?, razon_social=?, ruc=?, slug=?, id_rubro=?, id_plan=?,
            detalle=?, logotipo=?, whatsapp=?, celular=?, correo=?,
            facebook=?, instagram=?, tiktok=?, youtube=?, linkedin=?, enlace_externo=?,
            url_fuente=?, estado=?, etiquetas=?,
            recomendado=0, destacado=0, verificado=0, id_usuario=NULL,
            origen_listado='busqueda_internet'
         WHERE id_afiliado=? AND origen_listado='busqueda_internet'"
    )->execute([
        $nombre,
        $razon,
        $ruc,
        $slug,
        $idRubro,
        $idPlan,
        $detalle,
        $logo,
        $whatsapp !== '' ? $whatsapp : null,
        $celular !== '' ? $celular : null,
        $correo,
        $facebook,
        $instagram,
        $tiktok,
        $youtube,
        $linkedin,
        $sitio,
        $urlFuente,
        $estado,
        $etiquetas,
        $id,
    ]);

    directorio_afiliado_touch_actualizacion($pdo, $id);
    directorio_afiliado_persist_invalidar_cache();
    return ['ok' => true, 'id_afiliado' => $id, 'msg' => 'Guardado correctamente'];
}

/**
 * @param list<array<string,string>> $filas
 * @return array{importados:int,omitidos:list<array{fila:int,nombre:string,celular:string,motivo:string}>}
 */
function directorio_bi_importar_filas(PDO $pdo, array $filas): array
{
    if (count($filas) > 1000) {
        throw new RuntimeException('El archivo supera el máximo de 1000 filas');
    }
    $importados = 0;
    $omitidos = [];
    $vistos = [];
    foreach ($filas as $row) {
        $filaN = (int) ($row['_fila'] ?? 0);
        $nombre = directorio_bi_campo($row, 'nombre_comercial', 180);
        $celular = directorio_bi_solo_digitos(directorio_bi_campo($row, 'celular', 30));
        try {
            $pdo->beginTransaction();
            $res = directorio_bi_insertar_fila($pdo, $row, $vistos);
            if (!empty($res['ok'])) {
                $pdo->commit();
                $importados++;
            } else {
                $pdo->rollBack();
                $omitidos[] = [
                    'fila' => $filaN,
                    'nombre' => $nombre,
                    'celular' => $celular,
                    'motivo' => (string) ($res['motivo'] ?? 'Fila omitida'),
                ];
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $omitidos[] = [
                'fila' => $filaN,
                'nombre' => $nombre,
                'celular' => $celular,
                'motivo' => 'Error al guardar: ' . $e->getMessage(),
            ];
        }
    }
    directorio_afiliado_persist_invalidar_cache();
    return ['importados' => $importados, 'omitidos' => $omitidos];
}
