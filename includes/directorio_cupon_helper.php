<?php
declare(strict_types=1);

/**
 * Cupones de descuento para planes del directorio y membresía Comunidad.
 * Cada cupón aplica solo al módulo indicado (`directorio` | `comunidad`).
 */

/** @return list<string> */
function directorio_cupon_modulos_validos(): array
{
    return ['directorio', 'comunidad'];
}

function directorio_cupon_normalizar_modulo(?string $modulo): string
{
    $modulo = strtolower(trim((string) $modulo));
    return in_array($modulo, directorio_cupon_modulos_validos(), true) ? $modulo : 'directorio';
}

function directorio_cupon_etiqueta_modulo(?string $modulo): string
{
    return match (directorio_cupon_normalizar_modulo($modulo)) {
        'comunidad' => 'Comunidad',
        default => 'Directorio',
    };
}

function directorio_cupon_normalizar_codigo(?string $codigo): string
{
    $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) $codigo) ?? '');
    return substr($codigo, 0, 6);
}

function directorio_cupon_generar_codigo(PDO $pdo, int $intentos = 40): string
{
    // Letras y números; sin 0/O/1/I/L para evitar confusiones al leer.
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $intentos; $i++) {
        $codigo = '';
        for ($j = 0; $j < 6; $j++) {
            $codigo .= $chars[random_int(0, $max)];
        }
        $st = $pdo->prepare('SELECT 1 FROM directorio_cupon WHERE codigo = ? LIMIT 1');
        $st->execute([$codigo]);
        if (!$st->fetchColumn()) {
            return $codigo;
        }
    }
    throw new RuntimeException('No se pudo generar un código de cupón único');
}

/**
 * @return array<string,mixed>|null
 */
function directorio_cupon_por_codigo(PDO $pdo, string $codigo): ?array
{
    $codigo = directorio_cupon_normalizar_codigo($codigo);
    if (strlen($codigo) !== 6) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM directorio_cupon WHERE codigo = ? LIMIT 1');
    $st->execute([$codigo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function directorio_cupon_esta_vigente(array $cupon, ?string $hoy = null): bool
{
    if (($cupon['estado'] ?? '') !== 'activo') {
        return false;
    }
    $hoy = $hoy ?: (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
    $ini = trim((string) ($cupon['fecha_inicio'] ?? ''));
    $fin = trim((string) ($cupon['fecha_fin'] ?? ''));
    if ($ini !== '' && $hoy < $ini) {
        return false;
    }
    if ($fin !== '' && $hoy > $fin) {
        return false;
    }
    $usosMax = $cupon['usos_max'];
    if ($usosMax !== null && $usosMax !== '') {
        if ((int) ($cupon['usos_actuales'] ?? 0) >= (int) $usosMax) {
            return false;
        }
    }
    return true;
}

/**
 * Cupón de monto fijo solo aplica si el precio de lista coincide exactamente con su valor.
 * Porcentaje: sin restricción de monto exacto.
 *
 * @return string|null Mensaje de error o null si es válido
 */
function directorio_cupon_error_monto_exacto(array $cupon, float $precioLista): ?string
{
    $tipo = (string) ($cupon['tipo_descuento'] ?? 'porcentaje');
    if ($tipo !== 'monto_fijo') {
        return null;
    }
    $valor = round(max(0.0, (float) ($cupon['valor'] ?? 0)), 2);
    $precioLista = round(max(0.0, $precioLista), 2);
    if (abs($precioLista - $valor) >= 0.009) {
        return 'Este cupón solo puede usarse con un monto exacto de S/ ' . number_format($valor, 2, '.', '');
    }
    return null;
}

/**
 * @return array{descuento:float,importe_cobrar:float,precio_lista:float}
 */
function directorio_cupon_calcular_descuento(float $precioLista, array $cupon): array
{
    $precioLista = max(0.0, round($precioLista, 2));
    $tipo = (string) ($cupon['tipo_descuento'] ?? 'porcentaje');
    $valor = max(0.0, round((float) ($cupon['valor'] ?? 0), 2));
    $descuento = 0.0;
    if ($tipo === 'monto_fijo') {
        // Solo descuenta el valor completo si el precio coincide exactamente.
        if (abs($precioLista - $valor) < 0.009) {
            $descuento = $valor;
        }
    } else {
        $pct = min(100.0, $valor);
        $descuento = round($precioLista * ($pct / 100.0), 2);
        if ($descuento > $precioLista) {
            $descuento = $precioLista;
        }
    }
    return [
        'precio_lista' => $precioLista,
        'descuento' => $descuento,
        'importe_cobrar' => max(0.0, round($precioLista - $descuento, 2)),
    ];
}

/**
 * @param 'directorio'|'comunidad' $moduloEsperado
 * @return array{ok:bool,msg?:string,cupon?:array<string,mixed>,calc?:array{descuento:float,importe_cobrar:float,precio_lista:float}}
 */
function directorio_cupon_validar_para_precio(
    PDO $pdo,
    string $codigo,
    float $precioLista,
    string $moduloEsperado = 'directorio'
): array {
    $cupon = directorio_cupon_por_codigo($pdo, $codigo);
    if (!$cupon) {
        return ['ok' => false, 'msg' => 'Cupón no encontrado'];
    }
    if (!directorio_cupon_esta_vigente($cupon)) {
        return ['ok' => false, 'msg' => 'El cupón no está vigente o ya no tiene usos disponibles'];
    }
    $moduloEsperado = directorio_cupon_normalizar_modulo($moduloEsperado);
    $moduloCupon = directorio_cupon_normalizar_modulo($cupon['modulo'] ?? 'directorio');
    if ($moduloCupon !== $moduloEsperado) {
        return [
            'ok' => false,
            'msg' => 'Este cupón no aplica para ' . directorio_cupon_etiqueta_modulo($moduloEsperado),
        ];
    }
    $errMonto = directorio_cupon_error_monto_exacto($cupon, $precioLista);
    if ($errMonto !== null) {
        return ['ok' => false, 'msg' => $errMonto];
    }
    $calc = directorio_cupon_calcular_descuento($precioLista, $cupon);
    return ['ok' => true, 'cupon' => $cupon, 'calc' => $calc];
}

/**
 * Incrementa usos y registra fila de historial (si la tabla existe).
 *
 * @param array{
 *   modulo?:string,
 *   id_usuario?:?int,
 *   ref_tipo?:?string,
 *   ref_id?:?int,
 *   detalle?:?string,
 *   precio_lista?:float|int|string,
 *   descuento?:float|int|string,
 *   importe_cobrar?:float|int|string,
 *   fecha_uso?:?string
 * } $meta
 */
function directorio_cupon_registrar_uso(PDO $pdo, int $idCupon, array $meta = []): void
{
    if ($idCupon <= 0) {
        return;
    }
    $pdo->prepare(
        'UPDATE directorio_cupon SET usos_actuales = usos_actuales + 1 WHERE id_cupon = ?'
    )->execute([$idCupon]);

    try {
        $stExists = $pdo->query("SHOW TABLES LIKE 'directorio_cupon_uso'");
        if (!$stExists || !$stExists->fetchColumn()) {
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $modulo = directorio_cupon_normalizar_modulo($meta['modulo'] ?? null);
    $idUsuario = isset($meta['id_usuario']) ? (int) $meta['id_usuario'] : 0;
    $refTipo = isset($meta['ref_tipo']) ? substr(trim((string) $meta['ref_tipo']), 0, 40) : null;
    $refId = isset($meta['ref_id']) ? (int) $meta['ref_id'] : 0;
    $detalle = isset($meta['detalle']) ? substr(trim((string) $meta['detalle']), 0, 255) : null;
    $precioLista = round((float) ($meta['precio_lista'] ?? 0), 2);
    $descuento = round((float) ($meta['descuento'] ?? 0), 2);
    $importe = round((float) ($meta['importe_cobrar'] ?? 0), 2);
    $fechaUso = trim((string) ($meta['fecha_uso'] ?? ''));
    if ($fechaUso === '') {
        $fechaUso = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d H:i:s');
    }

    if ($refTipo !== null && $refTipo !== '' && $refId > 0) {
        $stDup = $pdo->prepare(
            'SELECT 1 FROM directorio_cupon_uso WHERE ref_tipo = ? AND ref_id = ? LIMIT 1'
        );
        $stDup->execute([$refTipo, $refId]);
        if ($stDup->fetchColumn()) {
            return;
        }
    }

    $pdo->prepare(
        'INSERT INTO directorio_cupon_uso
         (id_cupon, modulo, id_usuario, ref_tipo, ref_id, detalle, precio_lista, descuento, importe_cobrar, fecha_uso)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $idCupon,
        $modulo,
        $idUsuario > 0 ? $idUsuario : null,
        ($refTipo !== null && $refTipo !== '') ? $refTipo : null,
        $refId > 0 ? $refId : null,
        ($detalle !== null && $detalle !== '') ? $detalle : null,
        $precioLista,
        $descuento,
        $importe,
        $fechaUso,
    ]);
}

/**
 * Normaliza periodo de facturación del directorio.
 *
 * @return 'mensual'|'trimestral'|'anual'
 */
function directorio_periodo_normalizar(?string $periodo): string
{
    $periodo = strtolower(trim((string) $periodo));
    if ($periodo === 'anual') {
        return 'anual';
    }
    if ($periodo === 'trimestral') {
        return 'trimestral';
    }
    return 'mensual';
}

function directorio_periodo_etiqueta(string $periodo): string
{
    return match (directorio_periodo_normalizar($periodo)) {
        'anual' => 'Anual',
        'trimestral' => 'Trimestral',
        default => 'Mensual',
    };
}

/**
 * Precio de lista según plan y periodo.
 */
function directorio_cupon_precio_plan(PDO $pdo, int $idPlan, string $periodo): float
{
    $st = $pdo->prepare(
        'SELECT precio_mensual, precio_trimestral, precio_anual FROM directorio_plan WHERE id_plan = ? LIMIT 1'
    );
    $st->execute([$idPlan]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return 0.0;
    }
    $periodo = directorio_periodo_normalizar($periodo);
    if ($periodo === 'anual') {
        return round((float) ($row['precio_anual'] ?? 0), 2);
    }
    if ($periodo === 'trimestral') {
        return round((float) ($row['precio_trimestral'] ?? 0), 2);
    }
    return round((float) ($row['precio_mensual'] ?? 0), 2);
}

function directorio_suscripcion_fecha_fin(string $periodo, ?string $fechaInicio = null): string
{
    $tz = new DateTimeZone('America/Lima');
    $inicio = $fechaInicio
        ? DateTimeImmutable::createFromFormat('Y-m-d', $fechaInicio, $tz)
        : new DateTimeImmutable('today', $tz);
    if (!$inicio) {
        $inicio = new DateTimeImmutable('today', $tz);
    }
    $periodo = directorio_periodo_normalizar($periodo);
    $fin = match ($periodo) {
        'anual' => $inicio->modify('+1 year'),
        'trimestral' => $inicio->modify('+3 months'),
        default => $inicio->modify('+1 month'),
    };
    return $fin->format('Y-m-d');
}

/**
 * Snapshot de montos (con o sin cupón) para insertar en suscripción.
 *
 * @return array{precio_lista:float,descuento:float,importe_cobrar:float,id_cupon:?int}
 */
function directorio_suscripcion_snapshot_cobro(PDO $pdo, int $idPlan, string $periodo, ?string $codigoCupon = null): array
{
    $precio = directorio_cupon_precio_plan($pdo, $idPlan, $periodo);
    $idCupon = null;
    $descuento = 0.0;
    $importe = $precio;

    $codigo = directorio_cupon_normalizar_codigo($codigoCupon);
    if ($codigo !== '') {
        $val = directorio_cupon_validar_para_precio($pdo, $codigo, $precio, 'directorio');
        if (!$val['ok']) {
            throw new RuntimeException($val['msg'] ?? 'Cupón inválido');
        }
        $idCupon = (int) ($val['cupon']['id_cupon'] ?? 0);
        $descuento = (float) ($val['calc']['descuento'] ?? 0);
        $importe = (float) ($val['calc']['importe_cobrar'] ?? $precio);
    }

    return [
        'precio_lista' => $precio,
        'descuento' => $descuento,
        'importe_cobrar' => $importe,
        'id_cupon' => $idCupon > 0 ? $idCupon : null,
    ];
}

/**
 * @return array<string,mixed>|null
 */
function directorio_cupon_solicitud_pendiente(PDO $pdo, int $idUsuario, string $modulo): ?array
{
    if ($idUsuario <= 0) {
        return null;
    }
    $modulo = directorio_cupon_normalizar_modulo($modulo);
    $st = $pdo->prepare(
        "SELECT * FROM directorio_cupon_solicitud
         WHERE id_usuario = ? AND modulo = ? AND estado = 'pendiente'
         ORDER BY id_solicitud DESC LIMIT 1"
    );
    $st->execute([$idUsuario, $modulo]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Estado resumido para la UI de cuenta.
 *
 * @return array{tiene_pendiente:bool,solicitud:?array<string,mixed>}
 */
function directorio_cupon_solicitud_estado_usuario(PDO $pdo, int $idUsuario, string $modulo): array
{
    $pend = directorio_cupon_solicitud_pendiente($pdo, $idUsuario, $modulo);
    return [
        'tiene_pendiente' => $pend !== null,
        'solicitud' => $pend,
    ];
}

/**
 * @return array{ok:bool,msg:string,id_solicitud?:int}
 */
function directorio_cupon_solicitud_crear(PDO $pdo, int $idUsuario, string $modulo, ?string $mensaje = null): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Sesión inválida.'];
    }
    $modulo = directorio_cupon_normalizar_modulo($modulo);
    if (directorio_cupon_solicitud_pendiente($pdo, $idUsuario, $modulo)) {
        return [
            'ok' => false,
            'msg' => 'Ya tienes una solicitud de cupón en verificación para '
                . directorio_cupon_etiqueta_modulo($modulo) . '.',
        ];
    }
    $mensaje = trim((string) $mensaje);
    if (mb_strlen($mensaje) > 500) {
        $mensaje = mb_substr($mensaje, 0, 500);
    }
    $mensajeVal = $mensaje !== '' ? $mensaje : null;

    $pdo->prepare(
        'INSERT INTO directorio_cupon_solicitud (id_usuario, modulo, estado, mensaje)
         VALUES (?, ?, \'pendiente\', ?)'
    )->execute([$idUsuario, $modulo, $mensajeVal]);

    return [
        'ok' => true,
        'msg' => 'Solicitud enviada. La revisaremos pronto.',
        'id_solicitud' => (int) $pdo->lastInsertId(),
    ];
}

/**
 * @return array{ok:bool,msg:string}
 */
function directorio_cupon_solicitud_resolver(
    PDO $pdo,
    int $idSolicitud,
    string $nuevoEstado,
    int $idAdmin,
    ?string $notaAdmin = null
): array {
    $nuevoEstado = strtolower(trim($nuevoEstado));
    if (!in_array($nuevoEstado, ['aprobada', 'rechazada'], true)) {
        return ['ok' => false, 'msg' => 'Estado de resolución no válido.'];
    }
    if ($idSolicitud <= 0) {
        return ['ok' => false, 'msg' => 'Solicitud inválida.'];
    }

    $st = $pdo->prepare('SELECT * FROM directorio_cupon_solicitud WHERE id_solicitud = ? LIMIT 1');
    $st->execute([$idSolicitud]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Solicitud no encontrada.'];
    }
    if ((string) ($row['estado'] ?? '') !== 'pendiente') {
        return ['ok' => false, 'msg' => 'La solicitud ya fue resuelta.'];
    }

    $nota = trim((string) $notaAdmin);
    if (mb_strlen($nota) > 500) {
        $nota = mb_substr($nota, 0, 500);
    }

    $pdo->prepare(
        'UPDATE directorio_cupon_solicitud
         SET estado = ?, nota_admin = ?, id_admin = ?, fecha_resolucion = NOW()
         WHERE id_solicitud = ? AND estado = \'pendiente\''
    )->execute([
        $nuevoEstado,
        $nota !== '' ? $nota : null,
        $idAdmin > 0 ? $idAdmin : null,
        $idSolicitud,
    ]);

    return [
        'ok' => true,
        'msg' => $nuevoEstado === 'aprobada' ? 'Solicitud aprobada.' : 'Solicitud rechazada.',
    ];
}

/**
 * Mensaje WhatsApp al entregar un cupón al usuario.
 */
function directorio_cupon_mensaje_wa_entrega(
    string $nombre,
    string $modulo,
    string $codigo,
    string $tipoDescuento,
    float $valor,
    string $detallePrecio = ''
): string {
    $saludo = $nombre !== '' ? ('Hola ' . $nombre) : 'Hola';
    $valorLabel = $tipoDescuento === 'monto_fijo'
        ? ('S/ ' . number_format($valor, 2, '.', ''))
        : (number_format($valor, 2, '.', '') . '%');
    $modLabel = directorio_cupon_etiqueta_modulo($modulo);
    $extra = $detallePrecio !== '' ? (' · ' . $detallePrecio) : '';
    return $saludo . ', tu cupón para ' . $modLabel . ' es: *' . $codigo . '* (' . $valorLabel . $extra . '). '
        . 'Úsalo al pagar. — Chincha.pe';
}

/**
 * Genera un cupón (monto fijo según plan/periodo) al aprobar una solicitud, o en una ya aprobada sin cupón.
 *
 * Directorio: requiere id_plan + periodo (mensual|trimestral|anual).
 * Comunidad: requiere periodo (mensual|anual).
 *
 * @return array{ok:bool,msg:string,cupon?:array<string,mixed>,whatsapp?:string,telefono?:string,mensaje_wa?:string,detalle?:string}
 */
function directorio_cupon_solicitud_aprobar_y_generar(
    PDO $pdo,
    int $idSolicitud,
    int $idAdmin = 0,
    ?int $idPlan = null,
    ?string $periodo = null
): array {
    $st = $pdo->prepare('SELECT * FROM directorio_cupon_solicitud WHERE id_solicitud = ? LIMIT 1');
    $st->execute([$idSolicitud]);
    $sol = $st->fetch(PDO::FETCH_ASSOC);
    if (!$sol) {
        return ['ok' => false, 'msg' => 'Solicitud no encontrada.'];
    }

    $estado = (string) ($sol['estado'] ?? '');
    if ($estado === 'rechazada') {
        return ['ok' => false, 'msg' => 'La solicitud fue rechazada.'];
    }
    if (!in_array($estado, ['pendiente', 'aprobada'], true)) {
        return ['ok' => false, 'msg' => 'Estado de solicitud no válido.'];
    }
    if (!empty($sol['id_cupon']) && (int) $sol['id_cupon'] > 0) {
        return ['ok' => false, 'msg' => 'Esta solicitud ya tiene un cupón generado.'];
    }

    $modulo = directorio_cupon_normalizar_modulo((string) ($sol['modulo'] ?? 'directorio'));
    $tipo = 'monto_fijo';
    $valor = 0.0;
    $detallePrecio = '';

    if ($modulo === 'comunidad') {
        require_once __DIR__ . '/comunidad_helper.php';
        $periodoNorm = comunidad_normalizar_periodo($periodo);
        $valor = comunidad_precio_por_periodo($pdo, $periodoNorm);
        if ($valor <= 0) {
            return ['ok' => false, 'msg' => 'Configura el precio de Comunidad antes de generar el cupón.'];
        }
        $detallePrecio = 'membresía ' . comunidad_periodo_etiqueta($periodoNorm);
    } else {
        $idPlan = (int) ($idPlan ?? 0);
        if ($idPlan <= 0) {
            return ['ok' => false, 'msg' => 'Selecciona el plan del directorio.'];
        }
        $periodoNorm = directorio_periodo_normalizar($periodo);
        $stP = $pdo->prepare(
            'SELECT id_plan, nombre FROM directorio_plan WHERE id_plan = ? AND estado = \'activo\' LIMIT 1'
        );
        $stP->execute([$idPlan]);
        $plan = $stP->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            return ['ok' => false, 'msg' => 'Plan no encontrado o inactivo.'];
        }
        $valor = directorio_cupon_precio_plan($pdo, $idPlan, $periodoNorm);
        if ($valor <= 0) {
            return ['ok' => false, 'msg' => 'El plan no tiene precio para ese periodo.'];
        }
        $detallePrecio = trim((string) ($plan['nombre'] ?? 'Plan'))
            . ' ' . strtolower(directorio_periodo_etiqueta($periodoNorm));
    }

    $valor = round($valor, 2);
    $codigo = directorio_cupon_generar_codigo($pdo);

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO directorio_cupon
             (codigo, tipo_descuento, valor, fecha_inicio, fecha_fin, usos_max, usos_actuales, estado, modulo, lote)
             VALUES (?, ?, ?, NULL, NULL, 1, 0, \'activo\', ?, NULL)'
        )->execute([$codigo, $tipo, $valor, $modulo]);
        $idCupon = (int) $pdo->lastInsertId();

        if ($estado === 'pendiente') {
            $pdo->prepare(
                'UPDATE directorio_cupon_solicitud
                 SET estado = \'aprobada\', id_cupon = ?, id_admin = ?, fecha_resolucion = NOW()
                 WHERE id_solicitud = ? AND estado = \'pendiente\''
            )->execute([$idCupon, $idAdmin > 0 ? $idAdmin : null, $idSolicitud]);
        } else {
            $pdo->prepare(
                'UPDATE directorio_cupon_solicitud
                 SET id_cupon = ?, id_admin = COALESCE(id_admin, ?)
                 WHERE id_solicitud = ?'
            )->execute([$idCupon, $idAdmin > 0 ? $idAdmin : null, $idSolicitud]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $idUsuario = (int) ($sol['id_usuario'] ?? 0);
    $wa = '';
    $tel = '';
    $nombre = '';
    if ($idUsuario > 0) {
        $stU = $pdo->prepare(
            'SELECT nombres, apellidos, whatsapp, telefono FROM usuario WHERE id_usuario = ? LIMIT 1'
        );
        $stU->execute([$idUsuario]);
        $u = $stU->fetch(PDO::FETCH_ASSOC) ?: [];
        $wa = preg_replace('/\D+/', '', (string) ($u['whatsapp'] ?? '')) ?? '';
        $tel = preg_replace('/\D+/', '', (string) ($u['telefono'] ?? '')) ?? '';
        $nombre = trim((string) (($u['nombres'] ?? '') . ' ' . ($u['apellidos'] ?? '')));
    }

    $mensajeWa = directorio_cupon_mensaje_wa_entrega($nombre, $modulo, $codigo, $tipo, $valor, $detallePrecio);

    return [
        'ok' => true,
        'msg' => 'Solicitud aprobada y cupón creado.',
        'cupon' => [
            'id_cupon' => $idCupon,
            'codigo' => $codigo,
            'tipo_descuento' => $tipo,
            'valor' => $valor,
            'modulo' => $modulo,
        ],
        'detalle' => $detallePrecio,
        'whatsapp' => $wa,
        'telefono' => $tel,
        'mensaje_wa' => $mensajeWa,
    ];
}

/**
 * @deprecated Usar directorio_cupon_solicitud_aprobar_y_generar
 * @return array{ok:bool,msg:string,cupon?:array<string,mixed>,whatsapp?:string,telefono?:string,mensaje_wa?:string}
 */
function directorio_cupon_solicitud_generar_y_vincular(
    PDO $pdo,
    int $idSolicitud,
    string $tipoDescuento,
    float $valor,
    int $idAdmin = 0
): array {
    unset($tipoDescuento, $valor);
    return [
        'ok' => false,
        'msg' => 'Selecciona plan (Directorio) o periodo (Comunidad) para generar el cupón.',
    ];
}

