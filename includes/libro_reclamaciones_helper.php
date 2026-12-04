<?php
declare(strict_types=1);

/**
 * Libro de reclamaciones virtual del portal (proveedor del sitio).
 */

require_once __DIR__ . '/client_ip.php';
require_once __DIR__ . '/privacidad_responsable_helper.php';

/**
 * Datos del proveedor para el Libro de reclamaciones.
 * Fuente única: Privacidad / ARCO (Admin → Configuración).
 *
 * @return array{
 *   razon_social:string,ruc:string,direccion:string,distrito:string,
 *   provincia:string,departamento:string
 * }
 */
function libro_reclamaciones_proveedor(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $row = [];
    try {
        $stmt = $pdo->query(
            'SELECT privacidad_razon_social, privacidad_ruc, privacidad_domicilio, privacidad_distrito,
                    privacidad_provincia, privacidad_departamento, titulo_web
             FROM configuracion LIMIT 1'
        );
        $row = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        error_log('libro_reclamaciones_proveedor: ' . $e->getMessage());
        $row = [];
    }

    $priv = privacidad_responsable_desde_config($row);
    $razon = $priv['razon_social'];
    if ($razon === '') {
        $razon = trim((string) ($row['titulo_web'] ?? 'Chincha.pe')) ?: 'Chincha.pe';
    }

    $cache = [
        'razon_social' => $razon,
        'ruc' => $priv['ruc'],
        'direccion' => $priv['domicilio'],
        'distrito' => $priv['distrito'],
        'provincia' => $priv['provincia'],
        'departamento' => $priv['departamento'],
    ];

    return $cache;
}

/**
 * @deprecated Los datos del proveedor se editan en Admin → Configuración → Privacidad / ARCO.
 * @return array{ok:bool,msg?:string}
 */
function libro_reclamaciones_guardar_proveedor(PDO $pdo, array $data): array
{
    unset($pdo, $data);
    return [
        'ok' => false,
        'msg' => 'Los datos del proveedor se editan en Configuración → Privacidad / ARCO.',
    ];
}

function libro_reclamaciones_tipos(): array
{
    return [
        'reclamo' => 'Reclamo',
        'queja' => 'Queja',
    ];
}

function libro_reclamaciones_estados(): array
{
    return [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En proceso',
        'respondido' => 'Respondido',
        'cerrado' => 'Cerrado',
    ];
}

function libro_reclamaciones_documento_tipos(): array
{
    return ['DNI', 'CE', 'PASAPORTE', 'RUC'];
}

function libro_reclamaciones_plazo_dias(string $tipo): int
{
    return $tipo === 'queja' ? 30 : 15;
}

function libro_reclamaciones_siguiente_codigo(PDO $pdo): string
{
    $anio = date('Y');
    $prefix = 'LR-' . $anio . '-';
    $st = $pdo->prepare(
        "SELECT codigo FROM libro_reclamacion
         WHERE codigo LIKE ? ORDER BY id_reclamacion DESC LIMIT 1"
    );
    $st->execute([$prefix . '%']);
    $last = (string) ($st->fetchColumn() ?: '');
    $n = 1;
    if (preg_match('/^LR-\d{4}-(\d+)$/', $last, $m)) {
        $n = (int) $m[1] + 1;
    }
    return $prefix . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
}

function libro_reclamaciones_token_secreto(): string
{
    $env = getenv('LIBRO_RECLAMACIONES_SECRET');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    // Derivado estable del sitio (no exponer; solo verificación de hoja).
    return hash('sha256', __DIR__ . '|libro_reclamaciones|chincha');
}

function libro_reclamaciones_token(string $codigo): string
{
    return substr(hash_hmac('sha256', $codigo, libro_reclamaciones_token_secreto()), 0, 32);
}

function libro_reclamaciones_token_valido(string $codigo, string $token): bool
{
    if ($codigo === '' || $token === '') {
        return false;
    }
    return hash_equals(libro_reclamaciones_token($codigo), $token);
}

function libro_reclamaciones_url_hoja(string $codigo): string
{
    $q = http_build_query([
        'codigo' => $codigo,
        't' => libro_reclamaciones_token($codigo),
    ]);
    return '/libro_reclamaciones_hoja?' . $q;
}

/**
 * @param array<string,mixed> $input
 * @return array{ok:bool,msg?:string,data?:array<string,mixed>}
 */
function libro_reclamaciones_validar_entrada(array $input): array
{
    $tipo = (string) ($input['tipo'] ?? '');
    if (!isset(libro_reclamaciones_tipos()[$tipo])) {
        return ['ok' => false, 'msg' => 'Selecciona si es reclamo o queja.'];
    }

    $nombres = trim((string) ($input['nombres'] ?? ''));
    $docTipo = strtoupper(trim((string) ($input['documento_tipo'] ?? 'DNI')));
    $docNro = preg_replace('/[^A-Za-z0-9]/', '', (string) ($input['documento_nro'] ?? '')) ?? '';
    $domicilio = trim((string) ($input['domicilio'] ?? ''));
    $distrito = trim((string) ($input['distrito'] ?? ''));
    $telefono = preg_replace('/[^\d+]/', '', (string) ($input['telefono'] ?? '')) ?? '';
    $email = trim((string) ($input['email'] ?? ''));
    $descripcionBien = trim((string) ($input['descripcion_bien'] ?? ''));
    $detalle = trim((string) ($input['detalle'] ?? ''));
    $pedidoConsumidor = trim((string) ($input['pedido_consumidor'] ?? ''));
    $pedidoRef = trim((string) ($input['pedido_ref'] ?? ''));
    $montoRaw = trim((string) ($input['monto'] ?? ''));

    if ($nombres === '' || mb_strlen($nombres) > 150) {
        return ['ok' => false, 'msg' => 'Indica tu nombre completo.'];
    }
    if (!in_array($docTipo, libro_reclamaciones_documento_tipos(), true)) {
        return ['ok' => false, 'msg' => 'Tipo de documento no válido.'];
    }
    if ($docTipo === 'DNI' && !preg_match('/^\d{8}$/', $docNro)) {
        return ['ok' => false, 'msg' => 'El DNI debe tener 8 dígitos.'];
    }
    if ($docTipo === 'RUC' && !preg_match('/^\d{11}$/', $docNro)) {
        return ['ok' => false, 'msg' => 'El RUC debe tener 11 dígitos.'];
    }
    if ($docNro === '' || strlen($docNro) > 20) {
        return ['ok' => false, 'msg' => 'Indica un número de documento válido.'];
    }
    if ($domicilio === '' || mb_strlen($domicilio) > 255) {
        return ['ok' => false, 'msg' => 'Indica tu domicilio.'];
    }
    if (mb_strlen($distrito) > 100) {
        return ['ok' => false, 'msg' => 'Distrito demasiado largo.'];
    }
    if ($telefono === '' || strlen($telefono) < 6) {
        return ['ok' => false, 'msg' => 'Indica un teléfono o WhatsApp válido.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        return ['ok' => false, 'msg' => 'Indica un correo electrónico válido.'];
    }
    if ($descripcionBien === '' || mb_strlen($descripcionBien) > 500) {
        return ['ok' => false, 'msg' => 'Describe el bien o servicio contratado.'];
    }
    if ($detalle === '' || mb_strlen($detalle) > 5000) {
        return ['ok' => false, 'msg' => 'Describe el detalle del reclamo o queja.'];
    }
    if (mb_strlen($pedidoConsumidor) > 3000) {
        return ['ok' => false, 'msg' => 'El pedido del consumidor es demasiado largo.'];
    }
    if (mb_strlen($pedidoRef) > 80) {
        return ['ok' => false, 'msg' => 'La referencia de pedido es demasiado larga.'];
    }

    $monto = null;
    if ($montoRaw !== '') {
        $montoRaw = str_replace([',', ' '], ['.', ''], $montoRaw);
        if (!is_numeric($montoRaw) || (float) $montoRaw < 0) {
            return ['ok' => false, 'msg' => 'El monto no es válido.'];
        }
        $monto = round((float) $montoRaw, 2);
    }

    return [
        'ok' => true,
        'data' => [
            'tipo' => $tipo,
            'nombres' => $nombres,
            'documento_tipo' => $docTipo,
            'documento_nro' => $docNro,
            'domicilio' => $domicilio,
            'distrito' => $distrito,
            'telefono' => mb_substr($telefono, 0, 20),
            'email' => $email,
            'descripcion_bien' => $descripcionBien,
            'monto' => $monto,
            'pedido_ref' => $pedidoRef !== '' ? $pedidoRef : null,
            'detalle' => $detalle,
            'pedido_consumidor' => $pedidoConsumidor !== '' ? $pedidoConsumidor : null,
        ],
    ];
}

/**
 * @param array<string,mixed> $data Datos ya validados
 * @return array{ok:bool,msg:string,codigo?:string,hoja_url?:string,id?:int}
 */
function libro_reclamaciones_registrar(PDO $pdo, array $data): array
{
    $ip = client_ip();
    if ($ip === '') {
        $ip = '0.0.0.0';
    }

    $attempts = 0;
    while ($attempts < 3) {
        $attempts++;
        try {
            $pdo->beginTransaction();
            $codigo = libro_reclamaciones_siguiente_codigo($pdo);
            $st = $pdo->prepare(
                'INSERT INTO libro_reclamacion
                    (codigo, tipo, nombres, documento_tipo, documento_nro, domicilio, distrito,
                     telefono, email, descripcion_bien, monto, pedido_ref, detalle, pedido_consumidor, ip)
                 VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $codigo,
                $data['tipo'],
                $data['nombres'],
                $data['documento_tipo'],
                $data['documento_nro'],
                $data['domicilio'],
                $data['distrito'],
                $data['telefono'],
                $data['email'],
                $data['descripcion_bien'],
                $data['monto'],
                $data['pedido_ref'],
                $data['detalle'],
                $data['pedido_consumidor'],
                mb_substr($ip, 0, 45),
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();

            return [
                'ok' => true,
                'msg' => 'Tu hoja fue registrada correctamente.',
                'codigo' => $codigo,
                'hoja_url' => libro_reclamaciones_url_hoja($codigo),
                'id' => $id,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Reintento ante colisión de código correlativo.
            if ($attempts < 3 && str_contains($e->getMessage(), 'Duplicate')) {
                continue;
            }
            error_log('libro_reclamaciones_registrar: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'No se pudo registrar la hoja. Inténtalo de nuevo.'];
        }
    }

    return ['ok' => false, 'msg' => 'No se pudo registrar la hoja. Inténtalo de nuevo.'];
}

/**
 * @return array<string,mixed>|null
 */
function libro_reclamaciones_por_codigo(PDO $pdo, string $codigo): ?array
{
    $codigo = trim($codigo);
    if ($codigo === '') {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM libro_reclamacion WHERE codigo = ? LIMIT 1');
    $st->execute([$codigo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array<string,mixed>|null
 */
function libro_reclamaciones_por_id(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM libro_reclamacion WHERE id_reclamacion = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
