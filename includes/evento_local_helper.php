<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';

const EVENTO_LOCAL_COMENTARIO_MAX_LEN = 500;
const EVENTO_LOCAL_COMENTARIO_COOLDOWN_SEC = 30;

function evento_local_tiene_imagen(?string $path): bool
{
    $path = trim((string) $path);
    if ($path === '') {
        return false;
    }
    if (str_contains($path, 'imagen-no-disponible') || str_contains($path, 'no-image')) {
        return false;
    }
    return true;
}

function evento_local_imagen_url(?string $path): string
{
    $path = trim((string) $path);
    if (!evento_local_tiene_imagen($path)) {
        return '';
    }
    $path = str_replace('\\', '/', $path);
    if (preg_match('/^https?:\/\//i', $path)) {
        $parsed = parse_url($path);
        $path = (string) ($parsed['path'] ?? $path);
    }
    return '/' . ltrim($path, '/');
}

function evento_local_normalizar_datetime(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $value = str_replace('T', ' ', $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
        return null;
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $ts);
}

function evento_local_format_datetime_label(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '';
    }
    return date('d/m/Y H:i', $ts);
}

function evento_local_fecha_evento_valor(array $row): string
{
    $fecha = trim((string) ($row['fecha_evento'] ?? ''));
    if ($fecha !== '') {
        return $fecha;
    }
    return trim((string) ($row['fecha_inicio'] ?? ''));
}

function evento_local_en_ventana_disponibilidad(array $row, ?DateTimeImmutable $ahora = null): bool
{
    if (evento_local_es_festividad($row)) {
        return true;
    }
    $ahora = $ahora ?? new DateTimeImmutable('now');
    $tsNow = $ahora->getTimestamp();
    $ini = trim((string) ($row['fecha_inicio'] ?? ''));
    $fin = trim((string) ($row['fecha_fin'] ?? ''));
    if ($ini !== '') {
        $ts = strtotime($ini);
        if ($ts !== false && $tsNow < $ts) {
            return false;
        }
    }
    if ($fin !== '') {
        $ts = strtotime($fin);
        if ($ts !== false && $tsNow > $ts) {
            return false;
        }
    }
    return true;
}

function evento_local_disponibilidad_label(array $row): string
{
    if (evento_local_es_festividad($row)) {
        return '';
    }
    $iniLabel = evento_local_format_datetime_label((string) ($row['fecha_inicio'] ?? ''));
    $finLabel = evento_local_format_datetime_label((string) ($row['fecha_fin'] ?? ''));
    if ($iniLabel !== '' && $finLabel !== '') {
        return 'Disponible del ' . $iniLabel . ' al ' . $finLabel;
    }
    if ($iniLabel !== '') {
        return 'Disponible desde ' . $iniLabel;
    }
    if ($finLabel !== '') {
        return 'Disponible hasta ' . $finLabel;
    }
    return '';
}

function evento_local_mostrar_publicador(array $row): bool
{
    return evento_local_flag_activo($row['mostrar_publicador'] ?? 0);
}

/**
 * Prepara un ítem de /eventos: festividad en agenda o evento dentro de su ventana de disponibilidad.
 *
 * @param array<string,mixed> $row
 * @return array<string,mixed>|null
 */
function evento_local_listado_preparar(array $row, ?DateTimeImmutable $ahora = null): ?array
{
    $ahora = $ahora ?? new DateTimeImmutable('now');
    if (evento_local_es_festividad($row)) {
        return evento_local_listado_aplicar_festividad($row, $ahora);
    }
    if (!evento_local_en_ventana_disponibilidad($row, $ahora)) {
        return null;
    }
    return $row;
}

/** URL pública del detalle de evento local. */
function evento_local_public_url(string $slug, ?string $baseUrl = null): string
{
    $slug = trim($slug);
    $path = '/eventos/' . rawurlencode($slug);
    if ($baseUrl === null || $baseUrl === '') {
        return $path;
    }

    return rtrim($baseUrl, '/') . $path;
}

function evento_local_parse_coord($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    $n = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($n === false) {
        return null;
    }
    return (float) $n;
}

function evento_local_coords_validas(?float $lat, ?float $lng): bool
{
    if ($lat === null || $lng === null) {
        return false;
    }
    return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
}

function evento_local_flag_activo($value): bool
{
    return (int) $value === 1;
}

/** Mapa público: check admin activo y coordenadas válidas. */
function evento_local_puede_mostrar_mapa(array $row, ?float $lat = null, ?float $lng = null): bool
{
    if (!evento_local_flag_activo($row['mostrar_mapa'] ?? 1)) {
        return false;
    }
    if ($lat === null) {
        $lat = evento_local_parse_coord($row['latitud'] ?? null);
    }
    if ($lng === null) {
        $lng = evento_local_parse_coord($row['longitud'] ?? null);
    }
    return evento_local_coords_validas($lat, $lng);
}

function evento_local_comentarios_permitidos(array $row): bool
{
    return evento_local_flag_activo($row['permitir_comentarios'] ?? 0)
        && (string) ($row['estado'] ?? '') === 'publicado';
}

function evento_local_comentario_sanitizar(string $text): string
{
    $text = trim(strip_tags($text));
    if ($text === '') {
        return '';
    }
    $len = mb_strlen($text, 'UTF-8');
    if ($len > EVENTO_LOCAL_COMENTARIO_MAX_LEN) {
        $text = mb_substr($text, 0, EVENTO_LOCAL_COMENTARIO_MAX_LEN, 'UTF-8');
    }
    return $text;
}

function evento_local_imagen_path_valida(string $path): bool
{
    $path = trim($path);
    if ($path === '') {
        return false;
    }
    return (bool) preg_match('#^img/eventos_locales/[A-Za-z0-9._-]+\.webp$#', $path);
}

function evento_local_imagen_dir_abs(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'eventos_locales';
}

function evento_local_eliminar_imagen(?string $path): void
{
    $path = trim((string) $path);
    if (!evento_local_imagen_path_valida($path)) {
        return;
    }
    $base = realpath(evento_local_imagen_dir_abs());
    if (!$base) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($full && str_starts_with($full, $base) && is_file($full)) {
        @unlink($full);
    }
}

function evento_local_format_visitas_label(int $visitas): string
{
    require_once __DIR__ . '/directorio_horario_helper.php';
    return directorio_format_visitas_label($visitas);
}

function evento_local_format_visitas_hero_label(int $visitas): string
{
    return 'Visitado : ' . $visitas . ($visitas === 1 ? ' vez' : ' veces');
}

function evento_local_registrar_visita(PDO $pdo, int $idEvento, ?int $idUsuario = null): ?array
{
    require_once __DIR__ . '/visita_helper.php';
    if ($idUsuario === null) {
        $idUsuario = visita_usuario_sesion_id();
    }
    return visita_registrar_evento_local($pdo, $idEvento, $idUsuario);
}

/** Nombre visible del publicador del evento. */
function evento_local_publicador_nombre(?string $nombres, ?string $apellidos): string
{
    $nombre = trim(trim((string) $nombres) . ' ' . trim((string) $apellidos));
    return $nombre;
}

/** URL pública de avatar del publicador o vacío si usa inicial. */
function evento_local_publicador_avatar_url(?string $urlImagen): string
{
    require_once __DIR__ . '/usuario_avatar_helper.php';
    if (!usuario_tiene_foto_avatar($urlImagen)) {
        return '';
    }
    return evento_local_imagen_url($urlImagen);
}

/**
 * Pueden publicar: admin, miembros de la Comunidad o afiliados con plan que incluya eventos.
 */
function evento_local_puede_publicar(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    require_once __DIR__ . '/comunidad_helper.php';
    require_once __DIR__ . '/directorio_plan_helper.php';

    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rol = strtolower(trim((string) ($stRol->fetchColumn() ?: '')));
    if ($rol === 'admin') {
        return true;
    }
    if (comunidad_es_miembro_activo($pdo, $idUsuario)) {
        return true;
    }

    return directorio_usuario_tiene_caracteristica_plan($pdo, $idUsuario, 'eventos');
}

if (!defined('EVENTO_LOCAL_FESTIVIDAD_AGENDA_DIAS')) {
    define('EVENTO_LOCAL_FESTIVIDAD_AGENDA_DIAS', 60);
}

function evento_local_cache_invalidar(): void
{
    require_once __DIR__ . '/cache_helper.php';
    cache_delete_prefix('evento_local:list');
}

function evento_local_es_festividad(array $row): bool
{
    return (int) ($row['es_festividad'] ?? 0) === 1;
}

function evento_local_mes_dia_validos(int $mes, int $dia): bool
{
    if ($mes < 1 || $mes > 12 || $dia < 1 || $dia > 31) {
        return false;
    }
    if ($mes === 2) {
        return $dia <= 29;
    }
    $max = [4, 6, 9, 11];
    if (in_array($mes, $max, true)) {
        return $dia <= 30;
    }
    return true;
}

/**
 * @return array{mes:int,dia:int}|null
 */
function evento_local_festividad_mes_dia_desde_fecha(string $fechaInicio): ?array
{
    $ts = strtotime($fechaInicio);
    if ($ts === false) {
        return null;
    }
    $mes = (int) date('n', $ts);
    $dia = (int) date('j', $ts);
    if (!evento_local_mes_dia_validos($mes, $dia)) {
        return null;
    }
    return ['mes' => $mes, 'dia' => $dia];
}

function evento_local_festividad_fecha_en_anio(int $mes, int $dia, int $year): ?DateTimeImmutable
{
    if (!evento_local_mes_dia_validos($mes, $dia)) {
        return null;
    }
    if (!checkdate($mes, $dia, $year)) {
        if ($mes === 2 && $dia === 29) {
            return new DateTimeImmutable(sprintf('%04d-02-28 00:00:00', $year));
        }
        return null;
    }
    return new DateTimeImmutable(sprintf('%04d-%02d-%02d 00:00:00', $year, $mes, $dia));
}

/**
 * Proyecta inicio/fin de una festividad al año indicado (conserva hora y duración).
 *
 * @return array{inicio:DateTimeImmutable,fin:?DateTimeImmutable}|null
 */
function evento_local_festividad_proyectar(
    int $mes,
    int $dia,
    int $year,
    ?string $fechaInicio = null,
    ?string $fechaFin = null
): ?array {
    $base = evento_local_festividad_fecha_en_anio($mes, $dia, $year);
    if ($base === null) {
        return null;
    }

    $h = 0;
    $i = 0;
    $s = 0;
    if ($fechaInicio !== null && $fechaInicio !== '') {
        $ts = strtotime($fechaInicio);
        if ($ts !== false) {
            $h = (int) date('H', $ts);
            $i = (int) date('i', $ts);
            $s = (int) date('s', $ts);
        }
    }
    $inicio = $base->setTime($h, $i, $s);
    $fin = null;
    if ($fechaFin !== null && $fechaFin !== '') {
        $tsIni = $fechaInicio !== null && $fechaInicio !== '' ? strtotime($fechaInicio) : false;
        $tsFin = strtotime($fechaFin);
        if ($tsIni !== false && $tsFin !== false && $tsFin >= $tsIni) {
            $fin = $inicio->modify('+' . ($tsFin - $tsIni) . ' seconds');
        }
    }

    return ['inicio' => $inicio, 'fin' => $fin];
}

/**
 * Próxima ocurrencia: este año si aún no terminó; si no, el año siguiente.
 *
 * @return array{inicio:DateTimeImmutable,fin:?DateTimeImmutable,year:int}|null
 */
function evento_local_festividad_proxima_ocurrencia(
    int $mes,
    int $dia,
    ?string $fechaInicio = null,
    ?string $fechaFin = null,
    ?DateTimeImmutable $ahora = null
): ?array {
    $ahora = $ahora ?? new DateTimeImmutable('now');
    $year = (int) $ahora->format('Y');
    for ($offset = 0; $offset <= 1; $offset++) {
        $proy = evento_local_festividad_proyectar($mes, $dia, $year + $offset, $fechaInicio, $fechaFin);
        if ($proy === null) {
            continue;
        }
        $finCmp = $proy['fin'] ?? $proy['inicio']->setTime(23, 59, 59);
        if ($finCmp >= $ahora) {
            return [
                'inicio' => $proy['inicio'],
                'fin' => $proy['fin'],
                'year' => $year + $offset,
            ];
        }
    }
    $yearNext = $year + 1;
    $proy = evento_local_festividad_proyectar($mes, $dia, $yearNext, $fechaInicio, $fechaFin);
    if ($proy === null) {
        return null;
    }
    return ['inicio' => $proy['inicio'], 'fin' => $proy['fin'], 'year' => $yearNext];
}

function evento_local_festividad_visible_en_agenda(
    int $mes,
    int $dia,
    ?string $fechaInicio = null,
    ?string $fechaFin = null,
    ?DateTimeImmutable $ahora = null
): bool {
    $ahora = $ahora ?? new DateTimeImmutable('now');
    $prox = evento_local_festividad_proxima_ocurrencia($mes, $dia, $fechaInicio, $fechaFin, $ahora);
    if ($prox === null) {
        return false;
    }
    if ($prox['inicio'] <= $ahora && ($prox['fin'] === null || $prox['fin'] >= $ahora)) {
        return true;
    }
    $limite = $ahora->modify('+' . EVENTO_LOCAL_FESTIVIDAD_AGENDA_DIAS . ' days');
    return $prox['inicio'] <= $limite;
}

function evento_local_festividad_fecha_label(int $mes, int $dia, bool $conCadaAnio = true): string
{
    if (!evento_local_mes_dia_validos($mes, $dia)) {
        return '';
    }
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    $label = $dia . ' de ' . ($meses[$mes] ?? '');
    if ($conCadaAnio) {
        $label .= ' (todos los años)';
    }
    return $label;
}

function evento_local_festividad_fecha_corta(int $mes, int $dia): string
{
    if (!evento_local_mes_dia_validos($mes, $dia)) {
        return '';
    }
    return sprintf('%02d/%02d (cada año)', $dia, $mes);
}

/**
 * Ajusta un ítem de listado: proyecta fecha si es festividad, o null si no debe verse en /eventos.
 *
 * @param array<string,mixed> $row
 * @return array<string,mixed>|null
 */
function evento_local_listado_aplicar_festividad(array $row, ?DateTimeImmutable $ahora = null): ?array
{
    if (!evento_local_es_festividad($row)) {
        return $row;
    }
    $mes = (int) ($row['mes'] ?? 0);
    $dia = (int) ($row['dia'] ?? 0);
    if ($mes <= 0 || $dia <= 0) {
        $parsed = evento_local_festividad_mes_dia_desde_fecha((string) ($row['fecha_inicio'] ?? ''));
        if ($parsed === null) {
            return null;
        }
        $mes = $parsed['mes'];
        $dia = $parsed['dia'];
        $row['mes'] = $mes;
        $row['dia'] = $dia;
    }
    $ahora = $ahora ?? new DateTimeImmutable('now');
    if (!evento_local_festividad_visible_en_agenda(
        $mes,
        $dia,
        (string) ($row['fecha_inicio'] ?? ''),
        isset($row['fecha_fin']) ? (string) $row['fecha_fin'] : null,
        $ahora
    )) {
        return null;
    }
    $prox = evento_local_festividad_proxima_ocurrencia(
        $mes,
        $dia,
        (string) ($row['fecha_inicio'] ?? ''),
        isset($row['fecha_fin']) ? (string) $row['fecha_fin'] : null,
        $ahora
    );
    if ($prox === null) {
        return null;
    }
    $row['fecha_inicio'] = $prox['inicio']->format('Y-m-d H:i:s');
    $row['fecha_fin'] = $prox['fin'] !== null ? $prox['fin']->format('Y-m-d H:i:s') : null;
    $row['es_festividad'] = 1;
    $row['mes'] = $mes;
    $row['dia'] = $dia;
    return $row;
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function evento_local_festividad_formatear_calendario(array $row, int $year): array
{
    $mes = (int) ($row['mes'] ?? 0);
    $dia = (int) ($row['dia'] ?? 0);
    if ($mes <= 0 || $dia <= 0) {
        $parsed = evento_local_festividad_mes_dia_desde_fecha((string) ($row['fecha_inicio'] ?? ''));
        $mes = $parsed['mes'] ?? 0;
        $dia = $parsed['dia'] ?? 0;
    }
    $proy = evento_local_festividad_proyectar(
        $mes,
        $dia,
        $year,
        (string) ($row['fecha_inicio'] ?? ''),
        isset($row['fecha_fin']) ? (string) $row['fecha_fin'] : null
    );
    $slug = (string) ($row['slug'] ?? '');
    $item = [
        'id_evento' => (int) ($row['id_evento'] ?? 0),
        'titulo' => (string) ($row['titulo'] ?? ''),
        'slug' => $slug,
        'url' => evento_local_public_url($slug),
        'url_imagen' => evento_local_imagen_url($row['url_imagen'] ?? null),
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'lugar' => (string) ($row['lugar'] ?? ''),
        'categoria_nombre' => (string) ($row['categoria_nombre'] ?? ''),
        'es_festividad' => 1,
        'mes' => $mes,
        'dia' => $dia,
        'fecha_inicio' => $proy !== null ? $proy['inicio']->format('Y-m-d H:i:s') : '',
        'fecha_fin' => ($proy !== null && $proy['fin'] !== null) ? $proy['fin']->format('Y-m-d H:i:s') : '',
        'fecha_label' => evento_local_festividad_fecha_label($mes, $dia, false),
        'fecha_iso' => $proy !== null ? $proy['inicio']->format('Y-m-d') : '',
    ];
    return $item;
}
