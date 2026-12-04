<?php
declare(strict_types=1);

/**
 * Perfil mínimo de registro: DNI, sexo, fecha de nacimiento, ubicación Chincha,
 * celular/WhatsApp y declaración de comunicaciones comerciales (Sí/No, opt-in libre).
 * Quien inicia sesión debe completarlos en /completar_datos_registro/.
 * Solo mayores de edad (≥18) pueden registrarse / completar perfil.
 * La publicidad es opcional: «No autorizo» no impide usar la cuenta.
 * Celular/WhatsApp es obligatorio (registro o completar perfil si faltaba, p. ej. OAuth).
 */

/**
 * Solo dígitos del número de celular / WhatsApp.
 */
function usuario_normalizar_whatsapp(string $raw): string
{
    return preg_replace('/\D+/', '', $raw) ?? '';
}

/**
 * Valida celular peruano (9 dígitos que empiezan en 9; admite prefijo 51).
 *
 * @return array{ok: bool, msg?: string, digits?: string}
 */
function usuario_validar_whatsapp_registro(string $raw): array
{
    $digits = usuario_normalizar_whatsapp($raw);
    if ($digits === '') {
        return ['ok' => false, 'msg' => 'Ingresa tu número de celular o WhatsApp.'];
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '51')) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) > 20) {
        $digits = substr($digits, 0, 20);
    }
    if (strlen($digits) !== 9 || !ctype_digit($digits) || $digits[0] !== '9') {
        return [
            'ok' => false,
            'msg' => 'Ingresa un celular peruano válido de 9 dígitos (ej. 987654321).',
        ];
    }
    return ['ok' => true, 'digits' => $digits];
}

/**
 * Número válido ya guardado en telefono o whatsapp (cualquiera basta).
 */
function usuario_contacto_telefonico_desde_fila(?array $row): string
{
    if ($row === null) {
        return '';
    }
    foreach (['whatsapp', 'telefono'] as $col) {
        $val = usuario_validar_whatsapp_registro((string) ($row[$col] ?? ''));
        if (!empty($val['ok']) && !empty($val['digits'])) {
            return (string) $val['digits'];
        }
    }
    return '';
}

function usuario_tiene_contacto_telefonico(?array $row): bool
{
    return usuario_contacto_telefonico_desde_fila($row) !== '';
}

/** Edad mínima para registro y cuenta de cliente. */
function usuario_edad_minima_registro(): int
{
    return 18;
}

/**
 * Fecha máxima permitida (YYYY-MM-DD) para ser ≥ edad mínima hoy (America/Lima).
 */
function usuario_fecha_nacimiento_max_permitida(?int $edadMinima = null): string
{
    $min = $edadMinima ?? usuario_edad_minima_registro();
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $hoy = new DateTimeImmutable('today', $tz);
    return $hoy->modify('-' . $min . ' years')->format('Y-m-d');
}

/**
 * Valida fecha de nacimiento Y-m-d y que la persona tenga al menos la edad mínima.
 *
 * @return array{ok: bool, msg?: string, fecha?: string}
 */
function usuario_validar_fecha_nacimiento_registro(string $fechaRaw, ?int $edadMinima = null): array
{
    $fechaRaw = trim($fechaRaw);
    $min = $edadMinima ?? usuario_edad_minima_registro();
    if ($fechaRaw === '') {
        return ['ok' => false, 'msg' => 'Ingresa tu fecha de nacimiento.'];
    }
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaRaw, $tz);
    if (!$dt || $dt->format('Y-m-d') !== $fechaRaw) {
        return ['ok' => false, 'msg' => 'Fecha de nacimiento no válida.'];
    }
    $hoy = new DateTimeImmutable('today', $tz);
    if ($dt > $hoy) {
        return ['ok' => false, 'msg' => 'La fecha de nacimiento no puede ser futura.'];
    }
    $edad = $dt->diff($hoy)->y;
    if ($edad < $min) {
        return [
            'ok' => false,
            'msg' => 'Solo pueden registrarse personas mayores de ' . $min . ' años.',
        ];
    }
    return ['ok' => true, 'fecha' => $fechaRaw];
}

/**
 * Parsea la declaración de comunicaciones comerciales (opt-in libre).
 * Acepta "Sí" (1) o "No" (0). Ambos permiten completar el perfil y usar la cuenta.
 *
 * @param array<string, mixed> $post
 * @return array{ok: bool, msg?: string, valor?: int}
 */
function usuario_parse_acepta_comunicaciones_post(array $post): array
{
    if (!array_key_exists('acepta_comunicaciones_comerciales', $post)) {
        return [
            'ok' => false,
            'msg' => 'Indica si autorizas el envío de comunicaciones comerciales o promocionales.',
        ];
    }
    $v = trim((string) $post['acepta_comunicaciones_comerciales']);
    if ($v !== '0' && $v !== '1') {
        return [
            'ok' => false,
            'msg' => 'Indica si autorizas el envío de comunicaciones comerciales o promocionales.',
        ];
    }
    return ['ok' => true, 'valor' => (int) $v];
}

function usuario_perfil_registro_completo_desde_fila(?array $row): bool
{
    if ($row === null) {
        return false;
    }
    $sexo = trim((string) ($row['id_sexo'] ?? ''));
    $fec = trim((string) ($row['fecha_nacimiento'] ?? ''));
    if ($sexo === '' || $fec === '') {
        return false;
    }
    if (!usuario_validar_fecha_nacimiento_registro($fec)['ok']) {
        return false;
    }

    $dni = preg_replace('/\D+/', '', (string) ($row['dni'] ?? '')) ?? '';
    if (strlen($dni) !== 8) {
        return false;
    }

    if (!array_key_exists('naciste_chincha', $row) || !array_key_exists('vives_chincha', $row)) {
        return false;
    }
    if ($row['naciste_chincha'] === null || $row['naciste_chincha'] === '') {
        return false;
    }
    if ($row['vives_chincha'] === null || $row['vives_chincha'] === '') {
        return false;
    }

    $vives = (int) $row['vives_chincha'];
    if ($vives === 1) {
        $idDist = (int) ($row['id_distrito'] ?? 0);
        if ($idDist <= 0) {
            return false;
        }
    }

    if (
        !array_key_exists('acepta_comunicaciones_comerciales', $row)
        || $row['acepta_comunicaciones_comerciales'] === null
        || $row['acepta_comunicaciones_comerciales'] === ''
    ) {
        return false;
    }
    // Opt-in libre: basta haber declarado Sí (1) o No (0).
    $com = (int) $row['acepta_comunicaciones_comerciales'];
    if ($com !== 0 && $com !== 1) {
        return false;
    }

    if (!usuario_tiene_contacto_telefonico($row)) {
        return false;
    }

    return true;
}

function usuario_perfil_registro_completo(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT dni, id_sexo, fecha_nacimiento, naciste_chincha, vives_chincha, id_distrito,
                acepta_comunicaciones_comerciales, telefono, whatsapp
         FROM usuario WHERE id_usuario = :id LIMIT 1'
    );
    $stmt->execute([':id' => $idUsuario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    $ok = usuario_perfil_registro_completo_desde_fila($row);
    if ($ok && isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
        $_SESSION['usuario']['perfil_registro_ok'] = true;
    } elseif (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
        unset($_SESSION['usuario']['perfil_registro_ok']);
    }
    return $ok;
}

function usuario_perfil_marcar_registro_completo(): void
{
    if (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
        $_SESSION['usuario']['perfil_registro_ok'] = true;
    }
}

function usuario_perfil_ruta_completar_registro(): string
{
    return '/completar_datos_registro/';
}

/** True si la petición actual es la pantalla o API de completar datos de registro. */
function usuario_perfil_es_ruta_completar_registro(): bool
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '');
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    if (str_contains($path, 'completar_datos_registro') || str_contains($script, 'completar_datos_registro')) {
        return true;
    }
    return false;
}

/**
 * Si hay sesión de usuario y faltan datos de registro, redirige a completar perfil.
 * No aplica en la propia pantalla/API de completar datos.
 */
function usuario_exigir_perfil_registro_completo(PDO $pdo): void
{
    $id = (int) ($_SESSION['usuario']['id'] ?? 0);
    if ($id <= 0) {
        return;
    }
    if (usuario_perfil_es_ruta_completar_registro()) {
        return;
    }
    if (usuario_perfil_registro_completo($pdo, $id)) {
        return;
    }

    header('Location: ' . usuario_perfil_ruta_completar_registro());
    exit;
}
