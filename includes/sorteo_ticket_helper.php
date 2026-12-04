<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

/**
 * Lógica central de tickets y participaciones de sorteos.
 */

function sorteo_normalizar_fila(array $row): array
{
    $row['mod_pedido_tienda'] = (int) ($row['mod_pedido_tienda'] ?? 0);
    $row['mod_compra_tickets'] = (int) ($row['mod_compra_tickets'] ?? 0);
    $row['mod_pedido_delivery'] = (int) ($row['mod_pedido_delivery'] ?? 0);
    $row['mod_gratis'] = (int) ($row['mod_gratis'] ?? 0);
    $row['mod_productos_asociado'] = (int) ($row['mod_productos_asociado'] ?? 0);
    $row['gratis_max_tickets_usuario'] = max(1, (int) ($row['gratis_max_tickets_usuario'] ?? 1));
    $row['gratis_aprobacion_auto'] = (int) ($row['gratis_aprobacion_auto'] ?? 1);
    $row['incluye_delivery'] = (int) ($row['incluye_delivery'] ?? 0);
    $row['requiere_confirmacion_ticket'] = (int) ($row['requiere_confirmacion_ticket'] ?? 0);
    $row['es_acumulable'] = (int) ($row['es_acumulable'] ?? 0);
    if (empty($row['tipo_calculo_ticket'])) {
        $row['tipo_calculo_ticket'] = $row['es_acumulable'] ? 'por_acumulado_monto' : 'por_compra_total';
    }
    return $row;
}

function sorteo_obtener_por_id(PDO $pdo, int $idSorteo): ?array
{
    if ($idSorteo <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM sorteos WHERE id_sorteo = ? LIMIT 1');
    $stmt->execute([$idSorteo]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? sorteo_normalizar_fila($row) : null;
}

function sorteo_obtener_por_token(PDO $pdo, string $token): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM sorteos WHERE token_unico = ? LIMIT 1');
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? sorteo_normalizar_fila($row) : null;
}

/**
 * @return list<array{id_premio:int,nombre:string,orden:int}>
 */
function sorteo_premios_listar(PDO $pdo, int $idSorteo): array
{
    if ($idSorteo <= 0) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT id_premio, nombre, orden FROM sorteo_premios WHERE id_sorteo = ? AND estado = ? ORDER BY orden ASC, id_premio ASC'
    );
    $stmt->execute([$idSorteo, 'activo']);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function sorteo_modalidades_activas(array $sorteo): array
{
    $sorteo = sorteo_normalizar_fila($sorteo);
    return [
        'pedido_tienda' => $sorteo['mod_pedido_tienda'] === 1,
        'compra_tickets' => $sorteo['mod_compra_tickets'] === 1 && (float) $sorteo['precio_ticket'] > 0,
        'pedido_delivery' => $sorteo['mod_pedido_delivery'] === 1,
        'gratis' => $sorteo['mod_gratis'] === 1,
        'productos_asociado' => $sorteo['mod_productos_asociado'] === 1,
        'boleta_manual' => false,
    ];
}

function sorteo_calcular_cantidad_tickets(array $sorteo, string $modalidad, float $montoElegible, int $cantidadRegistrada = 1): int
{
    $sorteo = sorteo_normalizar_fila($sorteo);
    $modalidad = trim($modalidad);
    $montoMin = (float) ($sorteo['monto_min_boleta'] ?? 0);

    if ($modalidad === 'compra' || $modalidad === 'gratis') {
        return max(0, $cantidadRegistrada);
    }

    if (in_array($modalidad, ['pedido_tienda', 'pedido_delivery', 'productos_asociado', 'boleta'], true)) {
        if ($montoMin <= 0) {
            return $cantidadRegistrada > 0 ? $cantidadRegistrada : 1;
        }
        if ($montoElegible < $montoMin) {
            return 0;
        }
        if (($sorteo['tipo_calculo_ticket'] ?? '') === 'por_acumulado_monto' || (int) $sorteo['es_acumulable'] === 1) {
            return (int) floor($montoElegible / $montoMin);
        }
        return 1;
    }

    return max(0, $cantidadRegistrada);
}

function sorteo_ticket_confirmado_inicial(array $sorteo): int
{
    return (int) sorteo_normalizar_fila($sorteo)['requiere_confirmacion_ticket'] === 1 ? 0 : 1;
}

function sorteo_ticket_es_elegible_sorteo(array $ticket, array $sorteo): bool
{
    if (($ticket['estado'] ?? '') !== 'valido') {
        return false;
    }
    $sorteo = sorteo_normalizar_fila($sorteo);
    if ($sorteo['requiere_confirmacion_ticket'] === 1) {
        return (int) ($ticket['confirmado_usuario'] ?? 0) === 1;
    }
    return true;
}

function sorteo_generar_tickets(PDO $pdo, int $idParticipacion, int $cantidad, ?array $sorteo = null): array
{
    if ($cantidad <= 0) {
        return ['ok' => false, 'msg' => 'Cantidad de tickets inválida', 'generados' => 0];
    }

    $stmtP = $pdo->prepare('SELECT p.*, s.* FROM sorteo_participaciones p JOIN sorteos s ON s.id_sorteo = p.id_sorteo WHERE p.id_participacion = ? FOR UPDATE');
    $stmtP->execute([$idParticipacion]);
    $info = $stmtP->fetch(PDO::FETCH_ASSOC);
    if (!$info) {
        return ['ok' => false, 'msg' => 'Participación no encontrada', 'generados' => 0];
    }

    $sorteo = $sorteo ?? sorteo_normalizar_fila($info);
    $idSorteo = (int) $info['id_sorteo'];
    $confirmadoInicial = sorteo_ticket_confirmado_inicial($sorteo);

    $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM sorteo_tickets WHERE id_participacion = ?');
    $stmtCheck->execute([$idParticipacion]);
    if ((int) $stmtCheck->fetchColumn() > 0) {
        return ['ok' => true, 'msg' => 'Tickets ya existentes', 'generados' => 0];
    }

    $contador = (int) ($sorteo['numero_incial'] ?? 1);
    $stmtLast = $pdo->prepare("
        SELECT t.codigo_ticket FROM sorteo_tickets t
        JOIN sorteo_participaciones p ON t.id_participacion = p.id_participacion
        WHERE p.id_sorteo = ? ORDER BY t.id_ticket DESC LIMIT 1
    ");
    $stmtLast->execute([$idSorteo]);
    $ultimoTicketStr = $stmtLast->fetchColumn();
    if ($ultimoTicketStr) {
        $partes = explode('-', (string) $ultimoTicketStr);
        if (count($partes) === 2) {
            $ultimoNumeroReal = (int) $partes[1];
            if ($ultimoNumeroReal >= $contador) {
                $contador = $ultimoNumeroReal + 1;
            }
        }
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO sorteo_tickets (id_participacion, codigo_ticket, codigo_seguridad, estado, confirmado_usuario)
        VALUES (?, ?, ?, 'valido', ?)
    ");
    $idSorteoFmt = str_pad((string) $idSorteo, 3, '0', STR_PAD_LEFT);
    $generados = 0;
    $codigos = [];

    for ($i = 0; $i < $cantidad; $i++) {
        $correlativo = str_pad((string) $contador, 7, '0', STR_PAD_LEFT);
        $codigoTicket = "TK{$idSorteoFmt}-{$correlativo}";
        $codSeguridad = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $stmtInsert->execute([$idParticipacion, $codigoTicket, $codSeguridad, $confirmadoInicial]);
        $codigos[] = $codigoTicket;
        $contador++;
        $generados++;
    }

    $pdo->prepare('UPDATE sorteos SET numero_incial = ? WHERE id_sorteo = ?')->execute([$contador, $idSorteo]);
    $pdo->prepare('UPDATE sorteo_participaciones SET cantidad_tickets = ? WHERE id_participacion = ?')->execute([$cantidad, $idParticipacion]);

    return ['ok' => true, 'msg' => 'Tickets generados', 'generados' => $generados, 'codigos' => $codigos];
}

function sorteo_crear_participacion(
    PDO $pdo,
    int $idUsuario,
    int $idSorteo,
    string $modalidad,
    string $estado,
    int $cantidadTickets,
    float $montoDeclarado,
    ?string $urlEvidencia = null,
    ?int $idPedido = null,
    int $origenAuto = 0
): array {
    $tokenUnico = bin2hex(random_bytes(32));
    $sql = "INSERT INTO sorteo_participaciones
        (id_usuario, id_sorteo, id_pedido, token_unico, modalidad, cantidad_tickets, monto_declarado,
         url_imagen_evidencia, estado, origen_auto, fecha_registro)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $idUsuario, $idSorteo, $idPedido, $tokenUnico, $modalidad, $cantidadTickets,
        $montoDeclarado, $urlEvidencia, $estado, $origenAuto,
    ]);
    return [
        'ok' => true,
        'id_participacion' => (int) $pdo->lastInsertId(),
        'token' => $tokenUnico,
    ];
}

function sorteo_contar_tickets_gratis_usuario(PDO $pdo, int $idSorteo, int $idUsuario): int
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.cantidad_tickets), 0) FROM sorteo_participaciones p
        WHERE p.id_sorteo = ? AND p.id_usuario = ? AND p.modalidad = 'gratis' AND p.estado != 'rechazado'
    ");
    $stmt->execute([$idSorteo, $idUsuario]);
    return (int) $stmt->fetchColumn();
}

function sorteo_registrar_gratis(PDO $pdo, int $idUsuario, array $sorteo): array
{
    $sorteo = sorteo_normalizar_fila($sorteo);
    $idSorteo = (int) $sorteo['id_sorteo'];
    if ($sorteo['mod_gratis'] !== 1) {
        return ['ok' => false, 'msg' => 'La participación gratuita no está habilitada en este sorteo.'];
    }
    if (($sorteo['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'Este sorteo no está disponible.'];
    }
    $max = $sorteo['gratis_max_tickets_usuario'];
    $ya = sorteo_contar_tickets_gratis_usuario($pdo, $idSorteo, $idUsuario);
    if ($ya >= $max) {
        return ['ok' => false, 'msg' => 'Ya alcanzaste el límite de participación gratuita en este sorteo.'];
    }
    $cantidad = 1;

    try {
        $pdo->beginTransaction();
        $part = sorteo_crear_participacion($pdo, $idUsuario, $idSorteo, 'gratis', 'aprobado', $cantidad, 0, null, null, 1);
        $gen = sorteo_generar_tickets($pdo, $part['id_participacion'], $cantidad, $sorteo);
        if (!$gen['ok']) {
            throw new RuntimeException($gen['msg']);
        }
        $pdo->commit();
        return [
            'ok' => true,
            'token' => $part['token'],
            'requiere_confirmacion' => $sorteo['requiere_confirmacion_ticket'],
            'msg' => '¡Participación registrada!',
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * Otorga (si no existe ya) un ticket de "comunidad" a un usuario en un sorteo.
 * Reutiliza la infraestructura de participación/tickets. Gestiona su propia
 * transacción si no hay una activa.
 */
function sorteo_asignar_ticket_comunidad_usuario(PDO $pdo, int $idSorteo, int $idUsuario): bool
{
    if ($idSorteo <= 0 || $idUsuario <= 0) {
        return false;
    }

    // Evitar duplicados: una participación de comunidad por usuario/sorteo.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM sorteo_participaciones WHERE id_sorteo = ? AND id_usuario = ? AND modalidad = 'comunidad'"
    );
    $stmt->execute([$idSorteo, $idUsuario]);
    if ((int) $stmt->fetchColumn() > 0) {
        return false;
    }

    $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
    if (!$sorteo || ($sorteo['estado'] ?? '') !== 'activo') {
        return false;
    }

    $propia = !$pdo->inTransaction();
    try {
        if ($propia) {
            $pdo->beginTransaction();
        }
        $part = sorteo_crear_participacion($pdo, $idUsuario, $idSorteo, 'comunidad', 'aprobado', 1, 0, null, null, 1);
        $gen = sorteo_generar_tickets($pdo, $part['id_participacion'], 1, $sorteo);
        if (!$gen['ok']) {
            throw new RuntimeException($gen['msg']);
        }
        if ($propia) {
            $pdo->commit();
        }
        return true;
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('sorteo comunidad ticket: ' . $e->getMessage());
        return false;
    }
}

/**
 * Otorga un ticket de "comunidad" a todos los miembros activos de la comunidad
 * para el sorteo indicado. Se usa al crear/aprobar un sorteo activo.
 *
 * @return int número de tickets generados
 */
function sorteo_asignar_tickets_comunidad(PDO $pdo, int $idSorteo): int
{
    if ($idSorteo <= 0) {
        return 0;
    }
    try {
        $stmt = $pdo->query(
            "SELECT id_usuario FROM comunidad_membresia WHERE estado = 'activo' AND fecha_fin >= CURDATE()"
        );
        $ids = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    } catch (Throwable $e) {
        // Tabla de comunidad ausente (migración no aplicada) → nada que hacer.
        return 0;
    }

    $n = 0;
    foreach ($ids as $idUsuario) {
        if (sorteo_asignar_ticket_comunidad_usuario($pdo, $idSorteo, (int) $idUsuario)) {
            $n++;
        }
    }

    return $n;
}

/**
 * Días mínimos entre hoy y la fecha del sorteo (fecha_fin) para publicaciones de afiliado.
 */
function sorteo_afiliado_min_dias_anticipo(): int
{
    return 10;
}

/**
 * Activa un sorteo pendiente (o lo deja activo) y otorga tickets a la comunidad.
 *
 * @return array{ok:bool,msg:string,tickets?:int}
 */
function sorteo_aprobar_y_otorgar_comunidad(PDO $pdo, int $idSorteo, int $idAdmin = 0): array
{
    if ($idSorteo <= 0) {
        return ['ok' => false, 'msg' => 'Sorteo no válido'];
    }
    $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
    if (!$sorteo) {
        return ['ok' => false, 'msg' => 'Sorteo no encontrado'];
    }
    $estadoPrev = (string) ($sorteo['estado'] ?? '');
    if ($estadoPrev === 'finalizado') {
        return ['ok' => false, 'msg' => 'No se puede aprobar un sorteo finalizado'];
    }

    try {
        $pdo->prepare(
            "UPDATE sorteos
             SET estado = 'activo',
                 fecha_aprobacion = NOW(),
                 id_admin_aprobador = ?,
                 motivo_rechazo = NULL
             WHERE id_sorteo = ?"
        )->execute([$idAdmin > 0 ? $idAdmin : null, $idSorteo]);
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    $tickets = 0;
    try {
        $tickets = sorteo_asignar_tickets_comunidad($pdo, $idSorteo);
    } catch (Throwable $e) {
        error_log('sorteo aprobar comunidad: ' . $e->getMessage());
    }

    return [
        'ok' => true,
        'msg' => $tickets > 0
            ? "Sorteo aprobado. Se otorgaron {$tickets} ticket(s) a la comunidad."
            : 'Sorteo aprobado.',
        'tickets' => $tickets,
    ];
}

/**
 * Rechaza un sorteo publicado por afiliado.
 *
 * @return array{ok:bool,msg:string}
 */
function sorteo_rechazar_publicacion(PDO $pdo, int $idSorteo, int $idAdmin = 0, string $motivo = ''): array
{
    if ($idSorteo <= 0) {
        return ['ok' => false, 'msg' => 'Sorteo no válido'];
    }
    $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
    if (!$sorteo) {
        return ['ok' => false, 'msg' => 'Sorteo no encontrado'];
    }
    if ((string) ($sorteo['estado'] ?? '') === 'finalizado') {
        return ['ok' => false, 'msg' => 'No se puede rechazar un sorteo finalizado'];
    }
    $motivo = trim($motivo);
    if (mb_strlen($motivo) > 500) {
        $motivo = mb_substr($motivo, 0, 500);
    }

    try {
        $pdo->prepare(
            "UPDATE sorteos
             SET estado = 'rechazado',
                 id_admin_aprobador = ?,
                 fecha_aprobacion = NOW(),
                 motivo_rechazo = ?
             WHERE id_sorteo = ?"
        )->execute([$idAdmin > 0 ? $idAdmin : null, $motivo !== '' ? $motivo : null, $idSorteo]);
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }

    return ['ok' => true, 'msg' => 'Sorteo rechazado'];
}

function sorteo_monto_elegible_pedido(array $sorteo, array $pedido): float
{
    $total = (float) ($pedido['total'] ?? 0);
    $costoProd = (float) ($pedido['costo_productos'] ?? 0);
    if ($costoProd > 0) {
        $base = $costoProd;
    } else {
        $base = $total - (float) ($pedido['costo_delivery'] ?? 0) - (float) ($pedido['costo_recargo'] ?? 0);
    }
    if (sorteo_normalizar_fila($sorteo)['incluye_delivery'] === 1) {
        return max(0, $total);
    }
    return max(0, $base);
}

function sorteo_pedido_cumple_asociados(PDO $pdo, int $idSorteo, int $idPedido, array $sorteo): bool
{
    if (sorteo_normalizar_fila($sorteo)['mod_productos_asociado'] !== 1) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT id_asociado FROM sorteo_asociados WHERE id_sorteo = ?');
    $stmt->execute([$idSorteo]);
    $permitidos = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($permitidos)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT DISTINCT pa.id_asociado FROM pedido_asociados pa WHERE pa.id_pedido = ?');
    $stmt->execute([$idPedido]);
    $delPedido = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($delPedido)) {
        return false;
    }
    foreach ($delPedido as $idAsoc) {
        if (!in_array((int) $idAsoc, array_map('intval', $permitidos), true)) {
            return false;
        }
    }
    return true;
}

function sorteo_procesar_pedido_confirmado(PDO $pdo, int $idPedido): array
{
    $stmt = $pdo->prepare('SELECT * FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmt->execute([$idPedido]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pedido || ($pedido['estado'] ?? '') !== 'confirmado') {
        return ['ok' => false, 'msg' => 'Pedido no confirmado'];
    }

    $idSorteo = (int) ($pedido['id_sorteo'] ?? 0);
    if ($idSorteo <= 0) {
        return ['ok' => false, 'msg' => 'Sin sorteo vinculado'];
    }

    $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
    if (!$sorteo || ($sorteo['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'Sorteo no activo'];
    }

    $stmtDup = $pdo->prepare('SELECT id_participacion FROM sorteo_participaciones WHERE id_pedido = ? AND id_sorteo = ? LIMIT 1');
    $stmtDup->execute([$idPedido, $idSorteo]);
    if ($stmtDup->fetchColumn()) {
        return ['ok' => true, 'msg' => 'Tickets ya generados para este pedido'];
    }

    $tipoEntrega = (string) ($pedido['tipo_entrega'] ?? 'delivery');
    $modalidad = '';
    if ($tipoEntrega === 'tienda' && $sorteo['mod_pedido_tienda'] === 1) {
        $modalidad = 'pedido_tienda';
    } elseif ($tipoEntrega === 'delivery' && $sorteo['mod_pedido_delivery'] === 1) {
        $modalidad = 'pedido_delivery';
    } elseif ($sorteo['mod_productos_asociado'] === 1) {
        $modalidad = 'productos_asociado';
    }
    if ($modalidad === '') {
        return ['ok' => false, 'msg' => 'Modalidad de pedido no habilitada para el sorteo'];
    }

    if (!sorteo_pedido_cumple_asociados($pdo, $idSorteo, $idPedido, $sorteo)) {
        return ['ok' => false, 'msg' => 'El pedido no cumple asociados del sorteo'];
    }

    $idUsuario = (int) ($pedido['id_usuario'] ?? 0);
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Usuario del pedido no válido'];
    }

    $monto = sorteo_monto_elegible_pedido($sorteo, $pedido);
    $cantidad = sorteo_calcular_cantidad_tickets($sorteo, $modalidad, $monto, 1);
    if ($cantidad <= 0) {
        return ['ok' => false, 'msg' => 'Monto insuficiente para generar tickets'];
    }

    try {
        $pdo->beginTransaction();
        $part = sorteo_crear_participacion($pdo, $idUsuario, $idSorteo, $modalidad, 'aprobado', $cantidad, $monto, null, $idPedido, 1);
        $gen = sorteo_generar_tickets($pdo, $part['id_participacion'], $cantidad, $sorteo);
        if (!$gen['ok']) {
            throw new RuntimeException($gen['msg']);
        }
        $pdo->commit();
        return ['ok' => true, 'msg' => 'Tickets generados', 'token' => $part['token'], 'cantidad' => $cantidad];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

function sorteo_ticket_usuario_confirmar(PDO $pdo, int $idTicket, int $idUsuario, ?string $ip = null): array
{
    $stmt = $pdo->prepare("
        SELECT t.*, p.id_usuario, p.id_sorteo, s.requiere_confirmacion_ticket, s.estado AS sorteo_estado
        FROM sorteo_tickets t
        JOIN sorteo_participaciones p ON p.id_participacion = t.id_participacion
        JOIN sorteos s ON s.id_sorteo = p.id_sorteo
        WHERE t.id_ticket = ? LIMIT 1
    ");
    $stmt->execute([$idTicket]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Ticket no encontrado'];
    }
    if ((int) $row['id_usuario'] !== $idUsuario) {
        return ['ok' => false, 'msg' => 'No autorizado'];
    }
    if ((int) $row['requiere_confirmacion_ticket'] !== 1) {
        return ['ok' => false, 'msg' => 'Este sorteo no requiere confirmación'];
    }
    if ((int) ($row['confirmado_usuario'] ?? 0) === 1) {
        return ['ok' => true, 'msg' => 'Ya estaba confirmado'];
    }
    $pdo->prepare("
        UPDATE sorteo_tickets SET confirmado_usuario = 1, fecha_confirmacion_usuario = NOW(), ip_confirmacion = ?
        WHERE id_ticket = ?
    ")->execute([$ip, $idTicket]);
    return ['ok' => true, 'msg' => 'Ticket confirmado correctamente'];
}

function sorteo_confirmar_todos_pendientes_participacion(PDO $pdo, int $idParticipacion, int $idUsuario, ?string $ip = null): array
{
    $stmt = $pdo->prepare('SELECT id_usuario, id_sorteo FROM sorteo_participaciones WHERE id_participacion = ?');
    $stmt->execute([$idParticipacion]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p || (int) $p['id_usuario'] !== $idUsuario) {
        return ['ok' => false, 'msg' => 'Participación no encontrada'];
    }
    $stmt = $pdo->prepare("
        SELECT id_ticket FROM sorteo_tickets WHERE id_participacion = ? AND confirmado_usuario = 0 AND estado = 'valido'
    ");
    $stmt->execute([$idParticipacion]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach ($ids as $idT) {
        $r = sorteo_ticket_usuario_confirmar($pdo, (int) $idT, $idUsuario, $ip);
        if ($r['ok']) {
            $n++;
        }
    }
    return ['ok' => true, 'msg' => "Se confirmaron {$n} ticket(s)", 'confirmados' => $n];
}

function sorteo_url_panel_usuario(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/modules/cuenta/mis_sorteos.php';
}

function sorteo_mensaje_whatsapp_participante(array $sorteo, array $participante): string
{
    $nombre = trim(($participante['nombres'] ?? '') . ' ' . ($participante['apellidos'] ?? ''));
    $link = sorteo_url_panel_usuario();
    $plantilla = trim((string) ($sorteo['mensaje_whatsapp_confirmacion'] ?? ''));
    if ($plantilla === '') {
        $plantilla = 'Hola {nombre}, participas en el sorteo "{titulo}". Confirma tu(s) ticket(s) aquí: {link}';
    }
    return str_replace(
        ['{nombre}', '{link}', '{titulo}'],
        [$nombre !== '' ? $nombre : 'participante', $link, (string) ($sorteo['titulo'] ?? 'Sorteo')],
        $plantilla
    );
}

function sorteo_draw_random(PDO $pdo, int $idSorteo, ?int $idPremio = null): array
{
    $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
    if (!$sorteo) {
        return ['ok' => false, 'msg' => 'Sorteo no encontrado'];
    }

    $sql = "
        SELECT t.id_ticket, t.codigo_ticket, t.confirmado_usuario, u.nombres, u.apellidos, u.dni
        FROM sorteo_tickets t
        JOIN sorteo_participaciones p ON p.id_participacion = t.id_participacion
        JOIN usuario u ON u.id_usuario = p.id_usuario
        WHERE p.id_sorteo = ? AND t.estado = 'valido'
        AND t.id_ticket NOT IN (SELECT id_ticket_ganador FROM sorteo_sorteos_realizados WHERE id_sorteo = ?)
    ";
    $params = [$idSorteo, $idSorteo];
    if ($sorteo['requiere_confirmacion_ticket'] === 1) {
        $sql .= ' AND t.confirmado_usuario = 1';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $candidatos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($candidatos)) {
        return ['ok' => false, 'msg' => 'No hay tickets elegibles'];
    }
    $ganador = $candidatos[array_rand($candidatos)];
    $modo = $idPremio > 0 ? 'premio' : 'general';

    $stmtU = $pdo->prepare('SELECT id_usuario FROM sorteo_participaciones p JOIN sorteo_tickets t ON t.id_participacion = p.id_participacion WHERE t.id_ticket = ?');
    $stmtU->execute([(int) $ganador['id_ticket']]);
    $idUsuario = (int) $stmtU->fetchColumn();

    $pdo->prepare("
        INSERT INTO sorteo_sorteos_realizados (id_sorteo, id_premio, id_ticket_ganador, id_usuario, modo)
        VALUES (?, ?, ?, ?, ?)
    ")->execute([$idSorteo, $idPremio > 0 ? $idPremio : null, (int) $ganador['id_ticket'], $idUsuario, $modo]);

    return ['ok' => true, 'ganador' => $ganador, 'modo' => $modo];
}
