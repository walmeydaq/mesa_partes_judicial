<?php
declare(strict_types=1);

/**
 * Lógica central de la Comunidad (membresía mensual o anual para rol "usuario").
 *
 * - Se activa al enviar el comprobante Yape/Plin (verificación posterior del admin).
 * - Habilita publicar y otorga un ticket automático por cada sorteo.
 * - Unidos sin pago: plazo de 7 días; al vencer se anula y vuelve al estado inicial.
 */

/** Días para subir el pago tras unirse (estado pendiente). */
const COMUNIDAD_PLAZO_PAGO_DIAS = 7;

/**
 * Normaliza periodo de membresía.
 *
 * @return 'mensual'|'anual'
 */
function comunidad_normalizar_periodo(?string $periodo): string
{
    $p = strtolower(trim((string) $periodo));
    return $p === 'mensual' ? 'mensual' : 'anual';
}

function comunidad_periodo_etiqueta(string $periodo): string
{
    return comunidad_normalizar_periodo($periodo) === 'mensual' ? 'mensual' : 'anual';
}

/**
 * Configuración de la comunidad leída de la tabla única `configuracion`.
 *
 * @return array{precio_anual: float, precio_mensual: float, beneficios: string, numero_yape: string, numero_plin: string, qr_yape: string, qr_plin: string}
 */
function comunidad_config(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $row = [];
    try {
        $stmt = $pdo->query('SELECT * FROM configuracion LIMIT 1');
        $row = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        error_log('comunidad_config: ' . $e->getMessage());
        $row = [];
    }

    $cache = [
        'precio_anual' => (float) ($row['comunidad_precio_anual'] ?? 0),
        'precio_mensual' => (float) ($row['comunidad_precio_mensual'] ?? 0),
        'beneficios' => (string) ($row['comunidad_beneficios'] ?? ''),
        'numero_yape' => (string) ($row['numero_yape'] ?? ''),
        'numero_plin' => (string) ($row['numero_plin'] ?? ''),
        'qr_yape' => (string) ($row['qr_yape'] ?? ''),
        'qr_plin' => (string) ($row['qr_plin'] ?? ''),
    ];

    return $cache;
}

function comunidad_precio_anual(PDO $pdo): float
{
    return (float) comunidad_config($pdo)['precio_anual'];
}

function comunidad_precio_mensual(PDO $pdo): float
{
    return (float) comunidad_config($pdo)['precio_mensual'];
}

function comunidad_precio_por_periodo(PDO $pdo, string $periodo): float
{
    $periodo = comunidad_normalizar_periodo($periodo);
    return $periodo === 'mensual'
        ? round(comunidad_precio_mensual($pdo), 2)
        : round(comunidad_precio_anual($pdo), 2);
}

/**
 * Snapshot de cobro (mensual o anual, con o sin cupón).
 *
 * @return array{precio_lista: float, descuento: float, importe_cobrar: float, id_cupon: ?int, codigo: ?string, periodo: string}
 */
function comunidad_snapshot_cobro(
    PDO $pdo,
    ?string $codigoCupon = null,
    ?int $idCupon = null,
    string $periodo = 'anual'
): array {
    require_once __DIR__ . '/directorio_cupon_helper.php';

    $periodo = comunidad_normalizar_periodo($periodo);
    $precio = comunidad_precio_por_periodo($pdo, $periodo);
    $out = [
        'precio_lista' => $precio,
        'descuento' => 0.0,
        'importe_cobrar' => $precio,
        'id_cupon' => null,
        'codigo' => null,
        'periodo' => $periodo,
    ];

    $cupon = null;
    if ($idCupon !== null && $idCupon > 0) {
        $st = $pdo->prepare('SELECT * FROM directorio_cupon WHERE id_cupon = ? LIMIT 1');
        $st->execute([$idCupon]);
        $cupon = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($cupon && !directorio_cupon_esta_vigente($cupon)) {
            $cupon = null;
        }
        if ($cupon && directorio_cupon_normalizar_modulo($cupon['modulo'] ?? '') !== 'comunidad') {
            $cupon = null;
        }
        if ($cupon && directorio_cupon_error_monto_exacto($cupon, $precio) !== null) {
            $cupon = null;
        }
    } else {
        $codigo = directorio_cupon_normalizar_codigo($codigoCupon);
        if ($codigo !== '') {
            $val = directorio_cupon_validar_para_precio($pdo, $codigo, $precio, 'comunidad');
            if (!$val['ok']) {
                throw new RuntimeException($val['msg'] ?? 'Cupón inválido');
            }
            $cupon = $val['cupon'] ?? null;
        }
    }

    if (is_array($cupon)) {
        $calc = directorio_cupon_calcular_descuento($precio, $cupon);
        $out['descuento'] = (float) ($calc['descuento'] ?? 0);
        $out['importe_cobrar'] = (float) ($calc['importe_cobrar'] ?? $precio);
        $out['id_cupon'] = (int) ($cupon['id_cupon'] ?? 0) ?: null;
        $out['codigo'] = isset($cupon['codigo']) ? (string) $cupon['codigo'] : null;
    }

    return $out;
}

/**
 * Lista de beneficios (una línea por beneficio).
 *
 * @return list<string>
 */
function comunidad_beneficios_lista(PDO $pdo): array
{
    $texto = (string) comunidad_config($pdo)['beneficios'];
    $lineas = preg_split('/\r\n|\r|\n/', $texto) ?: [];
    $lineas = array_values(array_filter(array_map('trim', $lineas), static fn(string $l): bool => $l !== ''));

    return $lineas;
}

/**
 * Fecha límite de pago (+N días desde hoy, America/Lima).
 */
function comunidad_fecha_limite_pago_nueva(?string $desdeYmd = null): string
{
    $base = $desdeYmd !== null && preg_match('/^\d{4}-\d{2}-\d{2}/', $desdeYmd)
        ? substr($desdeYmd, 0, 10)
        : date('Y-m-d');
    return date('Y-m-d', strtotime($base . ' +' . COMUNIDAD_PLAZO_PAGO_DIAS . ' days'));
}

/**
 * Días restantes hasta la fecha límite (0 = vence hoy; negativo = vencido).
 */
function comunidad_dias_restantes_pago(?string $fechaLimite): ?int
{
    if ($fechaLimite === null || $fechaLimite === '') {
        return null;
    }
    $lim = substr($fechaLimite, 0, 10);
    $tsLim = strtotime($lim . ' 23:59:59');
    $tsHoy = strtotime(date('Y-m-d') . ' 00:00:00');
    if ($tsLim === false || $tsHoy === false) {
        return null;
    }
    return (int) floor(($tsLim - $tsHoy) / 86400);
}

/**
 * Anula membresías pendientes con plazo vencido (borra el registro → estado inicial).
 *
 * @return int cantidad anuladas
 */
function comunidad_procesar_plazos_pago_vencidos(PDO $pdo): int
{
    try {
        // Asegurar límite en pendientes antiguos sin columna poblada.
        $pdo->exec(
            'UPDATE comunidad_membresia
             SET fecha_limite_pago = DATE_ADD(DATE(fecha_registro), INTERVAL ' . (int) COMUNIDAD_PLAZO_PAGO_DIAS . ' DAY)
             WHERE estado = \'pendiente\' AND fecha_limite_pago IS NULL'
        );
        $stmt = $pdo->prepare(
            "DELETE FROM comunidad_membresia
             WHERE estado = 'pendiente'
               AND fecha_limite_pago IS NOT NULL
               AND fecha_limite_pago < CURDATE()"
        );
        $stmt->execute();
        return max(0, $stmt->rowCount());
    } catch (Throwable $e) {
        error_log('comunidad_procesar_plazos_pago_vencidos: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Archiva un periodo de membresía en el historial (no borra la fila vigente).
 *
 * @param array<string,mixed> $mem Fila de comunidad_membresia (o equivalente)
 * @param 'vencido'|'terminado' $estadoFinal
 */
function comunidad_membresia_archivar_periodo(
    PDO $pdo,
    array $mem,
    string $estadoFinal,
    ?int $idAdmin = null,
    ?string $motivo = null,
    ?string $fechaCierre = null
): void {
    $estadoFinal = $estadoFinal === 'terminado' ? 'terminado' : 'vencido';
    $idUsuario = (int) ($mem['id_usuario'] ?? 0);
    if ($idUsuario <= 0) {
        return;
    }
    $periodo = isset($mem['periodo']) && in_array((string) $mem['periodo'], ['mensual', 'anual'], true)
        ? (string) $mem['periodo']
        : null;
    $fechaInicio = !empty($mem['fecha_inicio']) ? (string) $mem['fecha_inicio'] : null;
    $fechaFin = !empty($mem['fecha_fin']) ? (string) $mem['fecha_fin'] : null;
    $cierre = $fechaCierre ?: date('Y-m-d');
    $motivoLimpio = $motivo !== null && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : null;

    $idPago = null;
    try {
        $stPago = $pdo->prepare(
            "SELECT id_pago FROM comunidad_pago
             WHERE id_usuario = ? AND pago_estado = 'pagado'
             ORDER BY id_pago DESC LIMIT 1"
        );
        $stPago->execute([$idUsuario]);
        $idPagoVal = $stPago->fetchColumn();
        if ($idPagoVal !== false) {
            $idPago = (int) $idPagoVal;
        }
    } catch (Throwable $e) {
        // historial sin id_pago
    }

    try {
        $pdo->prepare(
            'INSERT INTO comunidad_membresia_historial
                (id_usuario, periodo, fecha_inicio, fecha_fin, fecha_cierre, estado, motivo, id_admin, id_pago)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $idUsuario,
            $periodo,
            $fechaInicio,
            $fechaFin,
            $cierre,
            $estadoFinal,
            $motivoLimpio,
            $idAdmin !== null && $idAdmin > 0 ? $idAdmin : null,
            $idPago,
        ]);
    } catch (Throwable $e) {
        error_log('comunidad_membresia_archivar_periodo: ' . $e->getMessage());
    }
}

/**
 * Marca como vencidas las membresías activas cuya fecha_fin ya pasó y las archiva.
 *
 * @return int cantidad desactivadas
 */
function comunidad_procesar_membresias_vencidas(PDO $pdo): int
{
    try {
        $st = $pdo->query(
            "SELECT id_membresia, id_usuario, periodo, fecha_inicio, fecha_fin, estado
             FROM comunidad_membresia
             WHERE estado = 'activo'
               AND fecha_fin IS NOT NULL
               AND fecha_fin < CURDATE()"
        );
        $rows = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        if ($rows === []) {
            return 0;
        }
        $upd = $pdo->prepare(
            "UPDATE comunidad_membresia
             SET estado = 'vencido', fecha_limite_pago = NULL, fecha_aviso_pago = NULL
             WHERE id_membresia = ? AND estado = 'activo'"
        );
        $n = 0;
        foreach ($rows as $row) {
            comunidad_membresia_archivar_periodo($pdo, $row, 'vencido', null, 'Vencimiento automático', (string) ($row['fecha_fin'] ?? date('Y-m-d')));
            $upd->execute([(int) $row['id_membresia']]);
            if ($upd->rowCount() > 0) {
                $n++;
            }
        }
        return $n;
    } catch (Throwable $e) {
        error_log('comunidad_procesar_membresias_vencidas: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Termina manualmente una membresía activa (admin).
 *
 * @return array{ok:bool,msg:string}
 */
function comunidad_terminar_membresia(PDO $pdo, int $idUsuario, int $idAdmin, string $motivo = ''): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Usuario inválido.'];
    }
    comunidad_procesar_membresias_vencidas($pdo);

    $st = $pdo->prepare(
        'SELECT id_membresia, id_usuario, periodo, fecha_inicio, fecha_fin, estado
         FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1'
    );
    $st->execute([$idUsuario]);
    $mem = $st->fetch(PDO::FETCH_ASSOC);
    if (!$mem) {
        return ['ok' => false, 'msg' => 'Membresía no encontrada.'];
    }
    if ((string) ($mem['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'La membresía no está activa.'];
    }

    $motivo = trim($motivo);
    if ($motivo === '') {
        $motivo = 'Terminada por administración';
    }

    try {
        $pdo->beginTransaction();
        comunidad_membresia_archivar_periodo($pdo, $mem, 'terminado', $idAdmin, $motivo, date('Y-m-d'));
        $pdo->prepare(
            "UPDATE comunidad_membresia
             SET estado = 'terminado', fecha_limite_pago = NULL, fecha_aviso_pago = NULL
             WHERE id_usuario = ? AND estado = 'activo'"
        )->execute([$idUsuario]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    return ['ok' => true, 'msg' => 'Membresía terminada.'];
}

/**
 * Estado de la membresía del usuario (con último pago).
 *
 * @return array{tiene: bool, estado: string, periodo: ?string, fecha_inicio: ?string, fecha_fin: ?string, fecha_limite_pago: ?string, dias_restantes_pago: ?int, activo: bool, id_cupon: ?int, cobro: array{precio_lista: float, descuento: float, importe_cobrar: float, id_cupon: ?int, periodo: string}, ultimo_pago: ?array<string,mixed>}
 */
function comunidad_estado_usuario(PDO $pdo, int $idUsuario): array
{
    $base = [
        'tiene' => false,
        'estado' => 'ninguna',
        'periodo' => null,
        'fecha_inicio' => null,
        'fecha_fin' => null,
        'fecha_limite_pago' => null,
        'dias_restantes_pago' => null,
        'activo' => false,
        'id_cupon' => null,
        'cobro' => comunidad_snapshot_cobro($pdo, null, null, 'anual'),
        'ultimo_pago' => null,
    ];
    if ($idUsuario <= 0) {
        return $base;
    }

    comunidad_procesar_plazos_pago_vencidos($pdo);
    comunidad_procesar_membresias_vencidas($pdo);

    try {
        $stmt = $pdo->prepare(
            'SELECT estado, periodo, fecha_inicio, fecha_fin, id_cupon, fecha_limite_pago
             FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1'
        );
        $stmt->execute([$idUsuario]);
        $mem = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmtPago = $pdo->prepare(
            'SELECT id_pago, monto, precio_lista, descuento, id_cupon, periodo, pago_metodo, pago_estado, motivo_rechazo, fecha_solicitud, fecha_aprobacion
             FROM comunidad_pago WHERE id_usuario = ? ORDER BY id_pago DESC LIMIT 1'
        );
        $stmtPago->execute([$idUsuario]);
        $pago = $stmtPago->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        // Fallback si migración de cupón/plazo/periodo aún no está aplicada.
        try {
            $stmt = $pdo->prepare('SELECT estado, fecha_inicio, fecha_fin FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1');
            $stmt->execute([$idUsuario]);
            $mem = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmtPago = $pdo->prepare(
                'SELECT id_pago, monto, pago_metodo, pago_estado, motivo_rechazo, fecha_solicitud, fecha_aprobacion
                 FROM comunidad_pago WHERE id_usuario = ? ORDER BY id_pago DESC LIMIT 1'
            );
            $stmtPago->execute([$idUsuario]);
            $pago = $stmtPago->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e2) {
            error_log('comunidad_estado_usuario: ' . $e2->getMessage());
            return $base;
        }
    }

    if (!$mem) {
        $base['ultimo_pago'] = $pago;
        return $base;
    }

    $estado = (string) ($mem['estado'] ?? 'cancelado');
    $fechaFin = $mem['fecha_fin'] ?? null;
    $vigente = $estado === 'activo' && $fechaFin !== null && $fechaFin >= date('Y-m-d');
    $idCupon = isset($mem['id_cupon']) && (int) $mem['id_cupon'] > 0 ? (int) $mem['id_cupon'] : null;
    $fechaLimite = isset($mem['fecha_limite_pago']) && $mem['fecha_limite_pago'] !== null && $mem['fecha_limite_pago'] !== ''
        ? (string) $mem['fecha_limite_pago']
        : null;
    $diasRest = ($estado === 'pendiente') ? comunidad_dias_restantes_pago($fechaLimite) : null;
    $periodoMem = isset($mem['periodo']) && $mem['periodo'] !== null && $mem['periodo'] !== ''
        ? comunidad_normalizar_periodo((string) $mem['periodo'])
        : null;
    $periodoCobro = $periodoMem
        ?? (isset($pago['periodo']) ? comunidad_normalizar_periodo((string) $pago['periodo']) : 'anual');

    return [
        'tiene' => true,
        'estado' => $estado,
        'periodo' => $periodoMem,
        'fecha_inicio' => $mem['fecha_inicio'] ?? null,
        'fecha_fin' => $fechaFin,
        'fecha_limite_pago' => $fechaLimite,
        'dias_restantes_pago' => $diasRest,
        'activo' => $vigente,
        'id_cupon' => $idCupon,
        'cobro' => comunidad_snapshot_cobro($pdo, null, $idCupon, $periodoCobro),
        'ultimo_pago' => $pago,
    ];
}

/** Indica si el usuario es miembro activo (vigente) de la comunidad. */
function comunidad_es_miembro_activo(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    try {
        comunidad_procesar_membresias_vencidas($pdo);
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM comunidad_membresia
             WHERE id_usuario = ? AND estado = 'activo' AND fecha_fin >= CURDATE()"
        );
        $stmt->execute([$idUsuario]);

        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        // Tabla ausente (migración no aplicada) → no bloquear el resto del sitio.
        return false;
    }
}

/**
 * Cantidad de miembros con membresía activa y vigente.
 */
function comunidad_contar_miembros_activos(PDO $pdo): int
{
    try {
        comunidad_procesar_membresias_vencidas($pdo);
        $n = $pdo->query(
            "SELECT COUNT(*) FROM comunidad_membresia
             WHERE estado = 'activo' AND fecha_fin >= CURDATE()"
        )->fetchColumn();

        return max(0, (int) $n);
    } catch (Throwable $e) {
        error_log('comunidad_contar_miembros_activos: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Une al usuario a la comunidad SIN pago (membresía en estado 'pendiente').
 * El cupón se aplica después, al subir el pago.
 *
 * @return array{ok: bool, msg: string, ya: bool}
 */
function comunidad_unirse(PDO $pdo, int $idUsuario, ?string $codigoCupon = null): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Sesión inválida.', 'ya' => false];
    }
    // El cupón se aplica tras unirse (en Subir pago); se ignora aquí a propósito.
    unset($codigoCupon);

    try {
        comunidad_procesar_plazos_pago_vencidos($pdo);
        comunidad_procesar_membresias_vencidas($pdo);

        $stmt = $pdo->prepare('SELECT id_membresia, estado FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1');
        $stmt->execute([$idUsuario]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            $est = (string) ($existente['estado'] ?? '');
            if (in_array($est, ['pendiente', 'activo'], true)) {
                return ['ok' => true, 'msg' => 'Ya formas parte de la comunidad.', 'ya' => true];
            }
            // Cancelado/vencido/terminado: reinicia a pendiente con nuevo plazo.
            $limite = comunidad_fecha_limite_pago_nueva();
            $pdo->prepare(
                "UPDATE comunidad_membresia
                 SET estado = 'pendiente', periodo = NULL, fecha_inicio = NULL, fecha_fin = NULL, id_cupon = NULL,
                     fecha_limite_pago = ?, fecha_aviso_pago = NULL
                 WHERE id_usuario = ?"
            )->execute([$limite, $idUsuario]);
        } else {
            $limite = comunidad_fecha_limite_pago_nueva();
            $pdo->prepare(
                "INSERT INTO comunidad_membresia (id_usuario, estado, id_cupon, fecha_limite_pago)
                 VALUES (?, 'pendiente', NULL, ?)"
            )->execute([$idUsuario, $limite]);
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => $e->getMessage(), 'ya' => false];
    }

    return [
        'ok' => true,
        'msg' => '¡Te uniste a la comunidad! Tienes ' . COMUNIDAD_PLAZO_PAGO_DIAS
            . ' días para subir tu pago; si no, tu membresía será anulada.',
        'ya' => false,
    ];
}

/**
 * Asocia un cupón a la membresía ya unida. Si el importe queda en 0, verifica al instante.
 *
 * @return array{ok: bool, msg: string, gratis?: bool, cobro?: array<string,mixed>}
 */
function comunidad_aplicar_cupon(PDO $pdo, int $idUsuario, string $codigoCupon, string $periodo = 'anual'): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Sesión inválida.'];
    }
    $periodo = comunidad_normalizar_periodo($periodo);

    try {
        $stmt = $pdo->prepare('SELECT id_membresia, estado FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1');
        $stmt->execute([$idUsuario]);
        $mem = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$mem) {
            return ['ok' => false, 'msg' => 'Primero debes unirte a la comunidad.'];
        }

        $stPago = $pdo->prepare(
            "SELECT pago_estado FROM comunidad_pago WHERE id_usuario = ? ORDER BY id_pago DESC LIMIT 1"
        );
        $stPago->execute([$idUsuario]);
        $ultimo = $stPago->fetch(PDO::FETCH_ASSOC);
        if ($ultimo && ($ultimo['pago_estado'] ?? '') === 'pagado') {
            return ['ok' => false, 'msg' => 'Tu membresía ya está verificada.'];
        }
        if ($ultimo && ($ultimo['pago_estado'] ?? '') === 'en_revision') {
            return ['ok' => false, 'msg' => 'Ya tienes un pago en revisión.'];
        }

        $cobro = comunidad_snapshot_cobro($pdo, $codigoCupon, null, $periodo);
        $idCupon = $cobro['id_cupon'];
        if (!$idCupon) {
            return ['ok' => false, 'msg' => 'Cupón inválido.'];
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE comunidad_membresia SET id_cupon = ? WHERE id_usuario = ?')
            ->execute([$idCupon, $idUsuario]);

        if ((float) $cobro['importe_cobrar'] <= 0.009) {
            $pdo->prepare(
                "INSERT INTO comunidad_pago
                    (id_usuario, periodo, monto, precio_lista, descuento, id_cupon, pago_metodo, pago_estado, pago_referencia)
                 VALUES (?, ?, 0, ?, ?, ?, 'cupon', 'pagado', ?)"
            )->execute([
                $idUsuario,
                $periodo,
                $cobro['precio_lista'],
                $cobro['descuento'],
                $idCupon,
                $cobro['codigo'] !== null ? ('CUPON-' . $cobro['codigo']) : 'CUPON',
            ]);
            $idPagoGratis = (int) $pdo->lastInsertId();
            require_once __DIR__ . '/directorio_cupon_helper.php';
            directorio_cupon_registrar_uso($pdo, (int) $idCupon, [
                'modulo' => 'comunidad',
                'id_usuario' => $idUsuario,
                'ref_tipo' => 'comunidad_pago',
                'ref_id' => $idPagoGratis,
                'detalle' => 'Pago comunidad (' . $periodo . ') — cupón 100%',
                'precio_lista' => $cobro['precio_lista'],
                'descuento' => $cobro['descuento'],
                'importe_cobrar' => $cobro['importe_cobrar'],
            ]);
            comunidad_activar_membresia($pdo, $idUsuario, $periodo);
            $pdo->commit();

            try {
                comunidad_otorgar_tickets_sorteos_vigentes($pdo, $idUsuario);
            } catch (Throwable $e) {
                error_log('comunidad tickets cupón gratis: ' . $e->getMessage());
            }

            try {
                $mail = comunidad_email_enviar_bienvenida($pdo, $idUsuario);
                if (!$mail['ok']) {
                    error_log('comunidad bienvenida cupón id=' . $idUsuario . ': ' . ($mail['msg'] ?? ''));
                }
            } catch (Throwable $e) {
                error_log('comunidad bienvenida cupón: ' . $e->getMessage());
            }

            return [
                'ok' => true,
                'msg' => 'Cupón aplicado. Tu membresía ' . comunidad_periodo_etiqueta($periodo) . ' quedó verificada.',
                'gratis' => true,
                'cobro' => $cobro,
            ];
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    return [
        'ok' => true,
        'msg' => 'Cupón aplicado. Paga el monto indicado y sube tu comprobante.',
        'gratis' => false,
        'cobro' => $cobro,
    ];
}

/**
 * Activa/renueva la membresía. Si ya está vigente, extiende desde su fecha_fin.
 *
 * @param 'mensual'|'anual'|string $periodo
 */
function comunidad_activar_membresia(PDO $pdo, int $idUsuario, string $periodo = 'anual'): void
{
    $periodo = comunidad_normalizar_periodo($periodo);
    $delta = $periodo === 'mensual' ? '+1 month' : '+1 year';
    $hoy = date('Y-m-d');
    comunidad_procesar_membresias_vencidas($pdo);

    $stmt = $pdo->prepare('SELECT id_membresia, id_usuario, fecha_inicio, fecha_fin, estado, periodo FROM comunidad_membresia WHERE id_usuario = ? LIMIT 1');
    $stmt->execute([$idUsuario]);
    $mem = $stmt->fetch(PDO::FETCH_ASSOC);

    $baseInicio = $hoy;
    $vigente = $mem
        && ($mem['estado'] ?? '') === 'activo'
        && ($mem['fecha_fin'] ?? '') >= $hoy;

    if ($vigente) {
        $fechaFin = date('Y-m-d', strtotime((string) $mem['fecha_fin'] . ' ' . $delta));
    } else {
        // Periodo anterior concluido: archivar si aún no se archivó como vencido/terminado vía procesar.
        if ($mem && in_array((string) ($mem['estado'] ?? ''), ['vencido', 'terminado', 'cancelado'], true)
            && !empty($mem['fecha_inicio']) && !empty($mem['fecha_fin'])) {
            // Ya desactivado; el historial se generó al vencer/terminar.
        } elseif ($mem && ($mem['estado'] ?? '') === 'activo' && !empty($mem['fecha_fin']) && (string) $mem['fecha_fin'] < $hoy) {
            comunidad_membresia_archivar_periodo($pdo, $mem, 'vencido', null, 'Vencimiento al renovar', (string) $mem['fecha_fin']);
        }
        $fechaFin = date('Y-m-d', strtotime($hoy . ' ' . $delta));
    }

    if ($mem) {
        $pdo->prepare(
            "UPDATE comunidad_membresia
             SET estado = 'activo', periodo = ?, fecha_inicio = COALESCE(fecha_inicio, ?), fecha_fin = ?,
                 fecha_limite_pago = NULL, fecha_aviso_pago = NULL
             WHERE id_usuario = ?"
        )->execute([$periodo, $baseInicio, $fechaFin, $idUsuario]);
        // Si venía de vencido/terminado, reiniciar fecha_inicio al nuevo periodo.
        if (!$vigente) {
            $pdo->prepare(
                'UPDATE comunidad_membresia SET fecha_inicio = ? WHERE id_usuario = ?'
            )->execute([$baseInicio, $idUsuario]);
        }
    } else {
        $pdo->prepare(
            "INSERT INTO comunidad_membresia (id_usuario, estado, periodo, fecha_inicio, fecha_fin)
             VALUES (?, 'activo', ?, ?, ?)"
        )->execute([$idUsuario, $periodo, $baseInicio, $fechaFin]);
    }
}

/**
 * Registra el pago por voucher y activa la membresía al instante.
 * El admin verificará el pago después.
 *
 * @return array{ok: bool, msg: string, id_pago?: int}
 */
function comunidad_registrar_pago_voucher(
    PDO $pdo,
    int $idUsuario,
    float $monto,
    string $metodo,
    string $referencia,
    string $voucherUrl,
    ?float $precioLista = null,
    ?float $descuento = null,
    ?int $idCupon = null,
    string $periodo = 'anual'
): array {
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Sesión inválida.'];
    }
    if (!in_array($metodo, ['yape', 'plin'], true)) {
        return ['ok' => false, 'msg' => 'Método de pago no válido.'];
    }
    $periodo = comunidad_normalizar_periodo($periodo);

    $precioLista = $precioLista !== null ? max(0.0, round($precioLista, 2)) : round($monto, 2);
    $descuento = $descuento !== null ? max(0.0, round($descuento, 2)) : 0.0;
    $monto = max(0.0, round($monto, 2));
    $idCuponVal = ($idCupon !== null && $idCupon > 0) ? $idCupon : null;

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO comunidad_pago
                (id_usuario, periodo, monto, precio_lista, descuento, id_cupon, pago_metodo, pago_estado, pago_referencia, voucher_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'en_revision', ?, ?)"
        );
        $stmt->execute([
            $idUsuario,
            $periodo,
            $monto,
            $precioLista,
            $descuento,
            $idCuponVal,
            $metodo,
            $referencia !== '' ? $referencia : null,
            $voucherUrl !== '' ? $voucherUrl : null,
        ]);
        $idPago = (int) $pdo->lastInsertId();

        if ($idCuponVal) {
            require_once __DIR__ . '/directorio_cupon_helper.php';
            directorio_cupon_registrar_uso($pdo, $idCuponVal, [
                'modulo' => 'comunidad',
                'id_usuario' => $idUsuario,
                'ref_tipo' => 'comunidad_pago',
                'ref_id' => $idPago,
                'detalle' => 'Pago comunidad (' . $periodo . ')',
                'precio_lista' => $precioLista,
                'descuento' => $descuento,
                'importe_cobrar' => $monto,
            ]);
        }

        comunidad_activar_membresia($pdo, $idUsuario, $periodo);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    try {
        comunidad_otorgar_tickets_sorteos_vigentes($pdo, $idUsuario);
    } catch (Throwable $e) {
        error_log('comunidad tickets al activar: ' . $e->getMessage());
    }

    $etiq = comunidad_periodo_etiqueta($periodo);
    return [
        'ok' => true,
        'msg' => 'Comprobante enviado. Tu membresía ' . $etiq . ' ya está activa; verificaremos el pago pronto.',
        'id_pago' => $idPago,
    ];
}

/**
 * Otorga un ticket al usuario por cada sorteo vigente (activo y dentro de fechas).
 *
 * @return int número de sorteos en los que se generó ticket
 */
function comunidad_otorgar_tickets_sorteos_vigentes(PDO $pdo, int $idUsuario): int
{
    require_once __DIR__ . '/sorteo_ticket_helper.php';

    $stmt = $pdo->query(
        "SELECT id_sorteo FROM sorteos
         WHERE estado = 'activo' AND fecha_inicio <= NOW() AND fecha_fin >= NOW()"
    );
    $ids = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    $n = 0;
    foreach ($ids as $idSorteo) {
        if (sorteo_asignar_ticket_comunidad_usuario($pdo, (int) $idSorteo, $idUsuario)) {
            $n++;
        }
    }

    return $n;
}

/**
 * Aprueba (verifica) un pago de comunidad. La membresía ya está activa.
 * Si el pago tiene monto > 0, registra el ingreso en la caja aperturada del admin.
 *
 * @return array{ok: bool, msg: string}
 */
function comunidad_aprobar_pago(PDO $pdo, int $idPago, int $idAdmin): array
{
    $stmt = $pdo->prepare(
        'SELECT id_usuario, pago_estado, monto, pago_metodo, pago_referencia
         FROM comunidad_pago WHERE id_pago = ? LIMIT 1'
    );
    $stmt->execute([$idPago]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pago) {
        return ['ok' => false, 'msg' => 'Pago no encontrado.'];
    }
    if (($pago['pago_estado'] ?? '') === 'pagado') {
        return ['ok' => true, 'msg' => 'El pago ya estaba verificado.'];
    }

    $idUsuario = (int) $pago['id_usuario'];
    $monto = round((float) ($pago['monto'] ?? 0), 2);
    $metodo = (string) ($pago['pago_metodo'] ?? 'yape');
    $referencia = trim((string) ($pago['pago_referencia'] ?? ''));
    $msgCaja = '';

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "UPDATE comunidad_pago
             SET pago_estado = 'pagado', id_admin_aprobador = ?, fecha_aprobacion = NOW(), motivo_rechazo = NULL
             WHERE id_pago = ?"
        )->execute([$idAdmin > 0 ? $idAdmin : null, $idPago]);
        // Reactivar por si estuvo cancelada por un rechazo previo.
        comunidad_activar_membresia($pdo, $idUsuario);

        if ($monto > 0.009) {
            require_once __DIR__ . '/caja_helper.php';
            $doc = $referencia !== '' ? $referencia : ('COM-' . $idPago);
            $cajaRes = caja_registrar_ingreso_comunidad(
                $pdo,
                $idPago,
                $monto,
                $metodo,
                $doc,
                $idAdmin,
                'Cobro membresía Comunidad #' . $idPago . ($referencia !== '' ? (' · Ref. ' . $referencia) : ''),
                true
            );
            if (empty($cajaRes['ok'])) {
                throw new RuntimeException($cajaRes['msg'] ?? 'No se pudo registrar el ingreso en caja.');
            }
            $msgCaja = ' ' . ($cajaRes['msg'] ?? '');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    try {
        $mail = comunidad_email_enviar_bienvenida($pdo, $idUsuario);
        if (!$mail['ok']) {
            error_log('comunidad bienvenida pago id=' . $idUsuario . ': ' . ($mail['msg'] ?? ''));
        }
    } catch (Throwable $e) {
        error_log('comunidad bienvenida pago: ' . $e->getMessage());
    }

    return ['ok' => true, 'msg' => 'Pago verificado y membresía confirmada.' . $msgCaja];
}

/**
 * Rechaza un pago de comunidad y cancela la membresía.
 *
 * @return array{ok: bool, msg: string}
 */
function comunidad_rechazar_pago(PDO $pdo, int $idPago, int $idAdmin, string $motivo): array
{
    $motivo = trim($motivo);
    if ($motivo === '') {
        return ['ok' => false, 'msg' => 'Indica el motivo del rechazo.'];
    }
    $stmt = $pdo->prepare('SELECT id_usuario, pago_estado FROM comunidad_pago WHERE id_pago = ? LIMIT 1');
    $stmt->execute([$idPago]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pago) {
        return ['ok' => false, 'msg' => 'Pago no encontrado.'];
    }

    $idUsuario = (int) $pago['id_usuario'];
    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "UPDATE comunidad_pago
             SET pago_estado = 'rechazado', id_admin_aprobador = ?, motivo_rechazo = ?, fecha_aprobacion = NOW()
             WHERE id_pago = ?"
        )->execute([$idAdmin > 0 ? $idAdmin : null, $motivo, $idPago]);
        // Vuelve al estado inicial del flujo (unido sin pago) con nuevo plazo de 7 días.
        $limite = comunidad_fecha_limite_pago_nueva();
        $pdo->prepare(
            "UPDATE comunidad_membresia
             SET estado = 'pendiente', periodo = NULL, fecha_inicio = NULL, fecha_fin = NULL,
                 fecha_limite_pago = ?, fecha_aviso_pago = NULL
             WHERE id_usuario = ?"
        )->execute([$limite, $idUsuario]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    return ['ok' => true, 'msg' => 'Pago rechazado. La membresía volvió a pendiente de pago (' . COMUNIDAD_PLAZO_PAGO_DIAS . ' días).'];
}

/**
 * Plantilla HTML de bienvenida a la Comunidad (membresía verificada).
 *
 * @param array{cuenta?:string,comunidad?:string,publicar?:string,terminos?:string,privacidad?:string} $enlaces
 */
function comunidad_email_plantilla_bienvenida(
    string $nombre,
    string $tituloSitio,
    ?string $fechaFin,
    array $enlaces,
    string $periodo = 'anual'
): string {
    $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Portal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlCuenta = htmlspecialchars((string) ($enlaces['cuenta'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlComunidad = htmlspecialchars((string) ($enlaces['comunidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPublicar = htmlspecialchars((string) ($enlaces['publicar'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlTerminos = htmlspecialchars((string) ($enlaces['terminos'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPrivacidad = htmlspecialchars((string) ($enlaces['privacidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $periodoLabel = comunidad_periodo_etiqueta($periodo);

    $vigenciaHtml = '';
    if ($fechaFin !== null && $fechaFin !== '') {
        $ts = strtotime($fechaFin);
        $label = $ts ? date('d/m/Y', $ts) : $fechaFin;
        $vigenciaHtml = '<p style="margin:0 0 14px;">Tu membresía ' . htmlspecialchars($periodoLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . ' está verificada'
            . ($label !== '' ? ' hasta el <strong>' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong>' : '')
            . '.</p>';
    } else {
        $vigenciaHtml = '<p style="margin:0 0 14px;">Tu membresía ' . htmlspecialchars($periodoLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . ' de la Comunidad está <strong>verificada</strong>.</p>';
    }

    return '<!DOCTYPE html><html lang="es"><body style="font-family:Arial,sans-serif;line-height:1.55;color:#1e293b;background:#f8fafc;padding:24px;">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">'
        . '<h1 style="margin:0 0 12px;font-size:1.3rem;color:#0f172a;">¡Bienvenido/a a la Comunidad!</h1>'
        . '<p style="margin:0 0 14px;">Hola <strong>' . $nombreEsc . '</strong>,</p>'
        . '<p style="margin:0 0 14px;">Confirmamos tu pago y tu membresía en la Comunidad digital de ' . $tituloEsc . '.</p>'
        . $vigenciaHtml
        . '<p style="margin:0 0 8px;font-weight:700;color:#0f172a;">Con tu membresía puedes:</p>'
        . '<ul style="margin:0 0 16px;padding-left:20px;color:#334155;">'
        . '<li style="margin-bottom:6px;">Realizar publicaciones como usuario y participar en las conversaciones.</li>'
        . '<li style="margin-bottom:6px;">Vender tus articulos en el Marketplace (Según las reglas vigente)</li>'
        . '<li style="margin-bottom:6px;">Publica eventos locales y vacantes de empleo.</li>'
        . '<li style="margin-bottom:6px;">Recibir un ticket automático en los sorteos mientras tu membresía esté vigente.</li>'
        . '</ul>'
        . '<p style="margin:0 0 20px;text-align:center;">'
        . '<a href="' . $urlCuenta . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;margin:0 6px 8px 0;">Ir a mi cuenta</a>'
        . '<a href="' . $urlComunidad . '" style="display:inline-block;background:#fff;color:#B9984B;border:2px solid #B9984B;text-decoration:none;padding:10px 20px;border-radius:999px;font-weight:700;margin:0 0 8px;">Ver Comunidad</a>'
        . '</p>'
        . '<p style="margin:0 0 14px;font-size:0.95rem;"><a href="' . $urlPublicar . '" style="color:#2563eb;">Publicar desde tu cuenta</a></p>'
        . '<p style="margin:0 0 8px;font-size:0.9rem;color:#64748b;">Consulta nuestras condiciones de uso:</p>'
        . '<p style="margin:0;font-size:0.9rem;">'
        . '<a href="' . $urlTerminos . '" style="color:#2563eb;">Términos de servicio</a>'
        . ' &nbsp;·&nbsp; '
        . '<a href="' . $urlPrivacidad . '" style="color:#2563eb;">Política de privacidad</a>'
        . '</p>'
        . '<p style="margin:18px 0 0;font-size:0.82rem;color:#94a3b8;">Este mensaje se envió porque tu pago de membresía fue verificado en ' . $tituloEsc . '.</p>'
        . mail_firma_html()
        . '</div></body></html>';
}

/**
 * Envía el correo de bienvenida cuando la membresía queda verificada (pago aprobado).
 *
 * @return array{ok: bool, msg: string}
 */
function comunidad_email_enviar_bienvenida(PDO $pdo, int $idUsuario, ?array $webConfig = null): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Usuario inválido.'];
    }

    require_once __DIR__ . '/mail_helper.php';
    require_once __DIR__ . '/usuario_email_verificacion_helper.php';

    if ($webConfig === null) {
        global $webConfig;
        if (!is_array($webConfig) || $webConfig === []) {
            $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
            $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
        }
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombres, email FROM usuario WHERE id_usuario = ? LIMIT 1'
    );
    $stmt->execute([$idUsuario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Usuario no encontrado.'];
    }

    $email = strtolower(trim((string) ($row['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'msg' => 'No hay un correo válido en la cuenta.'];
    }

    $estado = comunidad_estado_usuario($pdo, $idUsuario);
    $fechaFin = isset($estado['fecha_fin']) ? (string) $estado['fecha_fin'] : null;
    $periodo = isset($estado['periodo']) ? comunidad_normalizar_periodo((string) $estado['periodo']) : 'anual';

    $base = usuario_email_base_absoluta($cfg);
    if ($base === '') {
        error_log('comunidad_email_enviar_bienvenida: falta url_web/url_sitio válido');
        return [
            'ok' => false,
            'msg' => 'No se pudo generar el correo (URL del sitio no configurada).',
        ];
    }
    $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
    $nombre = trim((string) ($row['nombres'] ?? ''));
    $enlaces = [
        'cuenta' => $base . '/cuenta/comunidad',
        'comunidad' => $base . '/comunidad/',
        'publicar' => $base . '/cuenta/mis_publicaciones',
        'terminos' => $base . '/terminos/',
        'privacidad' => $base . '/privacidad/',
    ];
    $html = comunidad_email_plantilla_bienvenida($nombre, $titulo, $fechaFin, $enlaces, $periodo);

    return mail_enviar(
        $email,
        '¡Bienvenido/a a la Comunidad de ' . ($titulo !== '' ? $titulo : 'Chincha') . '!',
        $html,
        $nombre !== '' ? $nombre : null,
        $cfg,
        true
    );
}

/**
 * Plantilla HTML: recordatorio de pago pendiente (plazo 7 días).
 *
 * @param array{cuenta?:string,comunidad?:string,terminos?:string,privacidad?:string} $enlaces
 */
function comunidad_email_plantilla_pago_pendiente(
    string $nombre,
    string $tituloSitio,
    float $precioMensual,
    float $precioAnual,
    int $diasRestantes,
    string $fechaLimiteLabel,
    array $enlaces
): string {
    $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Portal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlCuenta = htmlspecialchars((string) ($enlaces['cuenta'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlComunidad = htmlspecialchars((string) ($enlaces['comunidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlTerminos = htmlspecialchars((string) ($enlaces['terminos'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPrivacidad = htmlspecialchars((string) ($enlaces['privacidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $precioMesEsc = htmlspecialchars('S/ ' . number_format($precioMensual, 2), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $precioAnioEsc = htmlspecialchars('S/ ' . number_format($precioAnual, 2), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fechaEsc = htmlspecialchars($fechaLimiteLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $plazo = (int) COMUNIDAD_PLAZO_PAGO_DIAS;

    if ($diasRestantes <= 0) {
        $plazoMsg = 'Tu plazo de pago <strong>vence hoy</strong> (' . $fechaEsc . ').';
    } elseif ($diasRestantes === 1) {
        $plazoMsg = 'Te queda <strong>1 día</strong> (hasta el ' . $fechaEsc . ').';
    } else {
        $plazoMsg = 'Te quedan <strong>' . $diasRestantes . ' días</strong> (hasta el ' . $fechaEsc . ').';
    }

    return '<!DOCTYPE html><html lang="es"><body style="font-family:Arial,sans-serif;line-height:1.55;color:#1e293b;background:#f8fafc;padding:24px;">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">'
        . '<h1 style="margin:0 0 12px;font-size:1.25rem;color:#0f172a;">Pago pendiente — Comunidad</h1>'
        . '<p style="margin:0 0 14px;">Hola <strong>' . $nombreEsc . '</strong>,</p>'
        . '<p style="margin:0 0 14px;">Te uniste a la Comunidad de ' . $tituloEsc
        . ' y aún no registramos tu pago. Puedes elegir membresía <strong>mensual</strong> (' . $precioMesEsc
        . ') o <strong>anual</strong> (' . $precioAnioEsc . ').</p>'
        . '<p style="margin:0 0 14px;">Dispones de <strong>' . $plazo . ' días</strong> desde que te uniste para subir tu comprobante. '
        . $plazoMsg . '</p>'
        . '<p style="margin:0 0 14px;padding:12px 14px;background:#fef3c7;border-radius:8px;color:#92400e;">'
        . 'Si no completas el pago dentro del plazo, tu membresía será <strong>anulada</strong> y volverás al estado inicial '
        . '(podrás unirte de nuevo más adelante).</p>'
        . '<p style="margin:0 0 20px;text-align:center;">'
        . '<a href="' . $urlCuenta . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;">Subir pago en mi cuenta</a>'
        . '</p>'
        . '<p style="margin:0 0 14px;font-size:0.95rem;"><a href="' . $urlComunidad . '" style="color:#2563eb;">Ver la Comunidad</a></p>'
        . '<p style="margin:0 0 8px;font-size:0.9rem;color:#64748b;">Consulta nuestras condiciones:</p>'
        . '<p style="margin:0;font-size:0.9rem;">'
        . '<a href="' . $urlTerminos . '" style="color:#2563eb;">Términos de servicio</a>'
        . ' &nbsp;·&nbsp; '
        . '<a href="' . $urlPrivacidad . '" style="color:#2563eb;">Política de privacidad</a>'
        . '</p>'
        . '<p style="margin:18px 0 0;font-size:0.82rem;color:#94a3b8;">Mensaje de recordatorio de pago pendiente en ' . $tituloEsc . '.</p>'
        . mail_firma_html()
        . '</div></body></html>';
}

/**
 * Envía (o reenvía) el correo de pago pendiente. Actualiza fecha_aviso_pago.
 *
 * @return array{ok: bool, msg: string, dias_restantes?: int}
 */
function comunidad_email_enviar_pago_pendiente(PDO $pdo, int $idMembresia, ?array $webConfig = null): array
{
    if ($idMembresia <= 0) {
        return ['ok' => false, 'msg' => 'Membresía inválida.'];
    }

    comunidad_procesar_plazos_pago_vencidos($pdo);

    $stmt = $pdo->prepare(
        "SELECT m.id_membresia, m.id_usuario, m.estado, m.fecha_limite_pago, m.fecha_registro,
                u.nombres, u.email
         FROM comunidad_membresia m
         INNER JOIN usuario u ON u.id_usuario = m.id_usuario
         WHERE m.id_membresia = ? LIMIT 1"
    );
    $stmt->execute([$idMembresia]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Membresía no encontrada (puede haber vencido el plazo).'];
    }
    if (($row['estado'] ?? '') !== 'pendiente') {
        return ['ok' => false, 'msg' => 'Solo se puede avisar a unidos pendientes de pago.'];
    }

    $fechaLimite = (string) ($row['fecha_limite_pago'] ?? '');
    if ($fechaLimite === '') {
        $fechaLimite = comunidad_fecha_limite_pago_nueva((string) ($row['fecha_registro'] ?? date('Y-m-d')));
        $pdo->prepare('UPDATE comunidad_membresia SET fecha_limite_pago = ? WHERE id_membresia = ?')
            ->execute([$fechaLimite, $idMembresia]);
    }

    $dias = comunidad_dias_restantes_pago($fechaLimite);
    if ($dias === null) {
        $dias = COMUNIDAD_PLAZO_PAGO_DIAS;
    }
    if ($dias < 0) {
        comunidad_procesar_plazos_pago_vencidos($pdo);
        return ['ok' => false, 'msg' => 'El plazo ya venció; la membresía fue anulada.'];
    }

    require_once __DIR__ . '/mail_helper.php';
    require_once __DIR__ . '/usuario_email_verificacion_helper.php';

    if ($webConfig === null) {
        global $webConfig;
        if (!is_array($webConfig) || $webConfig === []) {
            $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
            $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
        }
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    $email = strtolower(trim((string) ($row['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'msg' => 'El usuario no tiene un correo válido.'];
    }

    $base = usuario_email_base_absoluta($cfg);
    if ($base === '') {
        error_log('comunidad_email_enviar_pago_pendiente: falta url_web/url_sitio válido');
        return [
            'ok' => false,
            'msg' => 'No se pudo generar el correo (URL del sitio no configurada).',
        ];
    }
    $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
    $nombre = trim((string) ($row['nombres'] ?? ''));
    $tsLim = strtotime($fechaLimite);
    $fechaLabel = $tsLim ? date('d/m/Y', $tsLim) : $fechaLimite;
    $precioMensual = comunidad_precio_mensual($pdo);
    $precioAnual = comunidad_precio_anual($pdo);
    $enlaces = [
        'cuenta' => $base . '/cuenta/comunidad',
        'comunidad' => $base . '/comunidad/',
        'terminos' => $base . '/terminos/',
        'privacidad' => $base . '/privacidad/',
    ];
    $html = comunidad_email_plantilla_pago_pendiente(
        $nombre,
        $titulo,
        $precioMensual,
        $precioAnual,
        $dias,
        $fechaLabel,
        $enlaces
    );

    $asuntoDias = $dias === 1 ? '1 día restante' : ($dias . ' días restantes');
    $res = mail_enviar(
        $email,
        'Pago pendiente Comunidad — ' . $asuntoDias,
        $html,
        $nombre !== '' ? $nombre : null,
        $cfg,
        true
    );
    if (empty($res['ok'])) {
        return ['ok' => false, 'msg' => $res['msg'] ?? 'No se pudo enviar el correo.'];
    }

    try {
        $pdo->prepare('UPDATE comunidad_membresia SET fecha_aviso_pago = NOW() WHERE id_membresia = ?')
            ->execute([$idMembresia]);
    } catch (Throwable $e) {
        error_log('comunidad fecha_aviso_pago: ' . $e->getMessage());
    }

    return [
        'ok' => true,
        'msg' => 'Correo de pago pendiente enviado (' . $asuntoDias . ').',
        'dias_restantes' => $dias,
    ];
}

