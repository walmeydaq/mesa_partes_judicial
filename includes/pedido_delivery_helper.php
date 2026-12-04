<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

/**
 * Helper central del flujo de delivery.
 * - Resolución del vehículo a usar (predeterminado o por confirmación).
 * - Cálculo de costo con tarifas + recargo por multi-asociado.
 * - Registro de cambios de estado del pedido (log de tiempos).
 * - Reservar / liberar repartidor con concurrencia.
 */

require_once __DIR__ . '/distancia_helper.php';
require_once __DIR__ . '/producto_precio_helper.php';
require_once __DIR__ . '/caja_helper.php';
require_once __DIR__ . '/asociado_logistico_helper.php';
require_once __DIR__ . '/repartidor_logistico_helper.php';

/** Estados logísticos que cuentan como repartidor disponible para nuevos pedidos. */
const PEDIDO_REPARTIDOR_ESTADOS_DISPONIBLES = ['stand-by', 'en-ruta'];

/**
 * @return bool
 */
function pedido_delivery_repartidor_esta_disponible(string $estadoLogistico): bool
{
    return in_array($estadoLogistico, PEDIDO_REPARTIDOR_ESTADOS_DISPONIBLES, true);
}

/**
 * Condición SQL: repartidor activo y en stand-by o en-ruta.
 */
function pedido_delivery_sql_repartidor_disponible(string $alias = ''): string
{
    $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
    $estados = "'" . implode("','", PEDIDO_REPARTIDOR_ESTADOS_DISPONIBLES) . "'";
    return "{$p}estado = 'activo' AND {$p}estado_logistico IN ($estados)";
}

/**
 * Valida que un repartidor siga disponible (activo, usuario activo, stand-by o en-ruta).
 */
function pedido_delivery_repartidor_es_disponible(PDO $pdo, int $idRepartidor): bool
{
    if ($idRepartidor <= 0) {
        return false;
    }

    $where = pedido_delivery_sql_repartidor_disponible('r');
    $stmt = $pdo->prepare(
        "SELECT 1
           FROM repartidores r
           INNER JOIN usuario u ON u.id_usuario = r.id_usuario AND u.estado = 'activo'
          WHERE r.id_repartidor = ?
            AND {$where}
          LIMIT 1"
    );
    $stmt->execute([$idRepartidor]);

    if (!(bool) $stmt->fetchColumn()) {
        return false;
    }

    return repartidor_en_horario_activo($pdo, $idRepartidor);
}

/**
 * Vehículos activos ordenados por prioridad de asignación.
 *
 * @return array<int, array{id_vehiculo:int,nombre:string,orden:int}>
 */
function pedido_delivery_vehiculos_activos_ordenados(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT id_vehiculo, nombre, orden
           FROM vehiculos
          WHERE estado = 'activo'
          ORDER BY orden ASC, id_vehiculo ASC"
    );
    return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

/**
 * Indica si el vehículo tiene al menos un repartidor activo en stand-by o en-ruta.
 */
function pedido_delivery_vehiculo_tiene_repartidor_disponible(PDO $pdo, int $idVehiculo): bool
{
    return pedido_delivery_repartidor_disponible_en_vehiculo($pdo, $idVehiculo) !== null;
}

/**
 * Repartidor disponible en un vehículo: activo + stand-by o en-ruta (stand-by primero).
 */
function pedido_delivery_repartidor_disponible_en_vehiculo(PDO $pdo, int $idVehiculo): ?int
{
    if ($idVehiculo <= 0) {
        return null;
    }

    $where = pedido_delivery_sql_repartidor_disponible('r');
    $stmt = $pdo->prepare(
        "SELECT r.id_repartidor
           FROM repartidores r
           INNER JOIN usuario u ON u.id_usuario = r.id_usuario AND u.estado = 'activo'
          WHERE r.id_vehiculo = ?
            AND {$where}
          ORDER BY CASE r.estado_logistico WHEN 'stand-by' THEN 0 ELSE 1 END,
                   r.id_repartidor ASC"
    );
    $stmt->execute([$idVehiculo]);
    $candidatos = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($candidatos as $id) {
        $idRep = (int) $id;
        if ($idRep > 0 && pedido_delivery_repartidor_es_disponible($pdo, $idRep)) {
            return $idRep;
        }
    }

    return null;
}

/**
 * ¿Existe algún repartidor disponible (activo + stand-by/en-ruta) en el sistema?
 */
function pedido_delivery_hay_repartidor_disponible(PDO $pdo, ?int $idVehiculo = null): bool
{
    if ($idVehiculo !== null && $idVehiculo > 0) {
        return pedido_delivery_repartidor_disponible_en_vehiculo($pdo, $idVehiculo) !== null;
    }

    foreach (pedido_delivery_vehiculos_activos_ordenados($pdo) as $v) {
        $idVeh = (int) ($v['id_vehiculo'] ?? 0);
        if ($idVeh > 0 && pedido_delivery_repartidor_disponible_en_vehiculo($pdo, $idVeh) !== null) {
            return true;
        }
    }

    return false;
}

/**
 * Vehículo activo marcado como predeterminado_prog (envíos programados).
 *
 * @return array{id_vehiculo:int,nombre:string,orden:int}|null
 */
function pedido_delivery_vehiculo_predeterminado_programado(PDO $pdo): ?array
{
    $stmt = $pdo->query(
        "SELECT id_vehiculo, nombre, orden
           FROM vehiculos
          WHERE predeterminado_prog = 1 AND estado = 'activo'
          ORDER BY orden ASC, id_vehiculo ASC
          LIMIT 1"
    );
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

    return $row ?: null;
}

/**
 * Selecciona el vehículo predeterminado_prog para envíos programados
 * (inmediato = 0). No usa orden de vehículos.
 *
 * @param array{km_max:float,km_entre:float,cant_asoc:int}|null $cotizacionCtx
 * @return array{ok:bool,msg:string,vehiculo:?array,costo:?array}
 */
function pedido_delivery_seleccionar_vehiculo_programado(PDO $pdo, int $idEnvioTipo, ?array $cotizacionCtx = null): array
{
    $fail = ['ok' => false, 'msg' => '', 'vehiculo' => null, 'costo' => null];

    $stmt = $pdo->prepare(
        "SELECT id_envio_tipo, nombre, estado
           FROM envio_tipos
          WHERE id_envio_tipo = ?
          LIMIT 1"
    );
    $stmt->execute([$idEnvioTipo]);
    $envio = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$envio || ($envio['estado'] ?? '') !== 'activo') {
        $fail['msg'] = 'Tipo de envío no válido o inactivo';
        return $fail;
    }

    $v = pedido_delivery_vehiculo_predeterminado_programado($pdo);
    if (!$v) {
        $fail['msg'] = 'No hay vehículo predeterminado configurado para envíos programados';
        return $fail;
    }

    $validarTarifa = is_array($cotizacionCtx)
        && array_key_exists('km_max', $cotizacionCtx)
        && array_key_exists('km_entre', $cotizacionCtx)
        && array_key_exists('cant_asoc', $cotizacionCtx);

    if (!$validarTarifa) {
        return ['ok' => true, 'msg' => '', 'vehiculo' => $v, 'costo' => null];
    }

    $costo = pedido_delivery_calcular_costo(
        $pdo,
        (int) $v['id_vehiculo'],
        $idEnvioTipo,
        (float) $cotizacionCtx['km_max'],
        (float) $cotizacionCtx['km_entre'],
        (int) $cotizacionCtx['cant_asoc']
    );
    if (!$costo['ok']) {
        $nom = trim((string) ($v['nombre'] ?? 'vehículo'));
        return [
            'ok' => false,
            'msg' => 'No hay tarifa configurada para ' . $nom,
            'vehiculo' => $v,
            'costo' => null,
        ];
    }

    return ['ok' => true, 'msg' => '', 'vehiculo' => $v, 'costo' => $costo];
}

/**
 * Selecciona el primer vehículo por `orden` (sin exigir repartidor).
 * Opcionalmente valida tarifa al cotizar.
 *
 * @param array{km_max:float,km_entre:float,cant_asoc:int}|null $cotizacionCtx
 * @return array{ok:bool,msg:string,vehiculo:?array,costo:?array}
 */
function pedido_delivery_seleccionar_vehiculo_por_orden(PDO $pdo, int $idEnvioTipo, ?array $cotizacionCtx = null): array
{
    $vehiculos = pedido_delivery_vehiculos_activos_ordenados($pdo);
    if ($vehiculos === []) {
        return ['ok' => false, 'msg' => 'No hay vehículos activos configurados', 'vehiculo' => null, 'costo' => null];
    }

    $v = $vehiculos[0];
    $idVeh = (int) ($v['id_vehiculo'] ?? 0);
    if ($idVeh <= 0) {
        return ['ok' => false, 'msg' => 'No hay vehículos activos configurados', 'vehiculo' => null, 'costo' => null];
    }

    $validarTarifa = is_array($cotizacionCtx)
        && array_key_exists('km_max', $cotizacionCtx)
        && array_key_exists('km_entre', $cotizacionCtx)
        && array_key_exists('cant_asoc', $cotizacionCtx);

    if (!$validarTarifa) {
        return ['ok' => true, 'msg' => '', 'vehiculo' => $v, 'costo' => null];
    }

    $costo = pedido_delivery_calcular_costo(
        $pdo,
        $idVeh,
        $idEnvioTipo,
        (float) $cotizacionCtx['km_max'],
        (float) $cotizacionCtx['km_entre'],
        (int) $cotizacionCtx['cant_asoc']
    );
    if (!$costo['ok']) {
        $nom = trim((string) ($v['nombre'] ?? 'vehículo'));
        return [
            'ok' => false,
            'msg' => 'No hay tarifa configurada para ' . $nom,
            'vehiculo' => $v,
            'costo' => null,
        ];
    }

    return ['ok' => true, 'msg' => '', 'vehiculo' => $v, 'costo' => $costo];
}

/**
 * Recorre vehículos por `orden` y asigna el primero con repartidor disponible.
 * Si ninguno tiene repartidor, devuelve el primero por orden sin repartidor.
 *
 * @param array{km_max:float,km_entre:float,cant_asoc:int}|null $cotizacionCtx
 * @return array{
 *   ok:bool, msg:string,
 *   vehiculo:?array, id_repartidor:?int, hay_repartidor:bool, costo:?array
 * }
 */
function pedido_delivery_buscar_vehiculo_con_repartidor(
    PDO $pdo,
    int $idEnvioTipo,
    ?array $cotizacionCtx = null
): array {
    $fail = [
        'ok' => false,
        'msg' => '',
        'vehiculo' => null,
        'id_repartidor' => null,
        'hay_repartidor' => false,
        'costo' => null,
    ];

    $vehiculos = pedido_delivery_vehiculos_activos_ordenados($pdo);
    if ($vehiculos === []) {
        $fail['msg'] = 'No hay vehículos activos configurados';
        return $fail;
    }

    $validarTarifa = is_array($cotizacionCtx)
        && array_key_exists('km_max', $cotizacionCtx)
        && array_key_exists('km_entre', $cotizacionCtx)
        && array_key_exists('cant_asoc', $cotizacionCtx);

    foreach ($vehiculos as $v) {
        $idVeh = (int) ($v['id_vehiculo'] ?? 0);
        if ($idVeh <= 0) {
            continue;
        }

        $idRep = pedido_delivery_repartidor_disponible_en_vehiculo($pdo, $idVeh);
        if ($idRep === null || !pedido_delivery_repartidor_es_disponible($pdo, (int) $idRep)) {
            continue;
        }

        $costo = null;
        if ($validarTarifa) {
            $costo = pedido_delivery_calcular_costo(
                $pdo,
                $idVeh,
                $idEnvioTipo,
                (float) $cotizacionCtx['km_max'],
                (float) $cotizacionCtx['km_entre'],
                (int) $cotizacionCtx['cant_asoc']
            );
            if (!$costo['ok']) {
                $nom = trim((string) ($v['nombre'] ?? 'vehículo'));
                return [
                    'ok' => false,
                    'msg' => 'No hay tarifa configurada para ' . $nom,
                    'vehiculo' => $v,
                    'id_repartidor' => (int) $idRep,
                    'hay_repartidor' => true,
                    'costo' => null,
                ];
            }
        }

        return [
            'ok' => true,
            'msg' => '',
            'vehiculo' => $v,
            'id_repartidor' => (int) $idRep,
            'hay_repartidor' => true,
            'costo' => $costo,
        ];
    }

    $v = $vehiculos[0];
    $idVeh = (int) ($v['id_vehiculo'] ?? 0);
    if ($idVeh <= 0) {
        $fail['msg'] = 'No hay vehículos activos configurados';
        return $fail;
    }

    $costo = null;
    if ($validarTarifa) {
        $costo = pedido_delivery_calcular_costo(
            $pdo,
            $idVeh,
            $idEnvioTipo,
            (float) $cotizacionCtx['km_max'],
            (float) $cotizacionCtx['km_entre'],
            (int) $cotizacionCtx['cant_asoc']
        );
        if (!$costo['ok']) {
            $nom = trim((string) ($v['nombre'] ?? 'vehículo'));
            $fail['msg'] = 'No hay tarifa configurada para ' . $nom;
            $fail['vehiculo'] = $v;
            return $fail;
        }
    }

    return [
        'ok' => true,
        'msg' => '',
        'vehiculo' => $v,
        'id_repartidor' => null,
        'hay_repartidor' => false,
        'costo' => $costo,
    ];
}

/**
 * Resuelve el vehículo según `orden`. Con confirmación, recorre moto → mototaxi → auto…
 * hasta encontrar repartidor disponible; si ninguno tiene, usa el primero por orden.
 *
 * @param array{km_max:float,km_entre:float,cant_asoc:int}|null $cotizacionCtx
 * @return array{
 *   ok:bool, msg:string,
 *   inmediato:int,
 *   descripcion_envio:string,
 *   id_vehiculo:?int, vehiculo_nombre:?string,
 *   id_repartidor:?int,
 *   hay_repartidor:bool,
 *   costo?:array
 * }
 */
function pedido_delivery_resolver_vehiculo(PDO $pdo, int $idEnvioTipo, ?array $cotizacionCtx = null): array {
    $out = [
        'ok' => false, 'msg' => '',
        'inmediato' => 0,
        'descripcion_envio' => '',
        'id_vehiculo' => null,
        'vehiculo_nombre' => null,
        'id_repartidor' => null,
        'hay_repartidor' => false,
    ];

    $stmt = $pdo->prepare("SELECT id_envio_tipo, nombre, descripcion_envio, inmediato, estado
                             FROM envio_tipos WHERE id_envio_tipo = ? LIMIT 1");
    $stmt->execute([$idEnvioTipo]);
    $envio = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$envio || $envio['estado'] !== 'activo') {
        $out['msg'] = 'Tipo de envío no válido o inactivo';
        return $out;
    }
    $inmediato = (int) ($envio['inmediato'] ?? 0);
    $out['inmediato'] = $inmediato;
    $out['descripcion_envio'] = trim((string) ($envio['descripcion_envio'] ?? ''));

    if ($inmediato === 1) {
        $sel = pedido_delivery_buscar_vehiculo_con_repartidor($pdo, $idEnvioTipo, $cotizacionCtx);
    } else {
        $base = pedido_delivery_seleccionar_vehiculo_programado($pdo, $idEnvioTipo, $cotizacionCtx);
        $sel = [
            'ok' => $base['ok'],
            'msg' => $base['msg'],
            'vehiculo' => $base['vehiculo'],
            'id_repartidor' => null,
            'hay_repartidor' => false,
            'costo' => $base['costo'] ?? null,
        ];
    }

    if (empty($sel['vehiculo'])) {
        $out['msg'] = $sel['msg'] ?: 'No hay vehículos activos configurados';
        return $out;
    }

    $v = $sel['vehiculo'];
    $out['id_vehiculo'] = (int) ($v['id_vehiculo'] ?? 0);
    $out['vehiculo_nombre'] = (string) ($v['nombre'] ?? '');
    $out['id_repartidor'] = !empty($sel['id_repartidor']) ? (int) $sel['id_repartidor'] : null;
    $out['hay_repartidor'] = !empty($sel['hay_repartidor']);

    if (!$sel['ok']) {
        $out['msg'] = $sel['msg'] ?: 'No se pudo asignar el vehículo de envío';
        return $out;
    }

    $out['ok'] = true;
    if (!empty($sel['costo'])) {
        $out['costo'] = $sel['costo'];
    }

    return $out;
}

/**
 * Reserva atómicamente un repartidor para un pedido.
 * Devuelve id_repartidor o null si no quedó nadie disponible.
 */
function pedido_delivery_reservar_repartidor(PDO $pdo, int $idVehiculo): ?int {
    $whereDisp = pedido_delivery_sql_repartidor_disponible('r');
    $sqlStandby = "SELECT r.id_repartidor FROM repartidores r
                    INNER JOIN usuario u ON u.id_usuario = r.id_usuario AND u.estado = 'activo'
                    WHERE r.id_vehiculo = ?
                      AND {$whereDisp}
                      AND r.estado_logistico = 'stand-by'
                    ORDER BY r.id_repartidor ASC
                    LIMIT 1 FOR UPDATE";
    $stmt = $pdo->prepare($sqlStandby);
    $stmt->execute([$idVehiculo]);
    $id = $stmt->fetchColumn();
    if ($id !== false && $id !== null) {
        $pdo->prepare("UPDATE repartidores SET estado_logistico = 'en-ruta' WHERE id_repartidor = ?")
            ->execute([(int) $id]);
        return (int) $id;
    }

    $sqlEnRuta = "SELECT r.id_repartidor FROM repartidores r
                   INNER JOIN usuario u ON u.id_usuario = r.id_usuario AND u.estado = 'activo'
                   WHERE r.id_vehiculo = ?
                     AND {$whereDisp}
                     AND r.estado_logistico = 'en-ruta'
                   ORDER BY r.id_repartidor ASC
                   LIMIT 1 FOR UPDATE";
    $stmt2 = $pdo->prepare($sqlEnRuta);
    $stmt2->execute([$idVehiculo]);
    $id2 = $stmt2->fetchColumn();
    if ($id2 === false || $id2 === null) {
        return null;
    }
    return (int) $id2;
}

/**
 * @return array{nombre:?string,placa:?string}|null
 */
function pedido_delivery_datos_repartidor(PDO $pdo, int $idRepartidor): ?array
{
    if ($idRepartidor <= 0) {
        return null;
    }
    $stmtR = $pdo->prepare(
        "SELECT r.placa, CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS nombre
           FROM repartidores r
           LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
          WHERE r.id_repartidor = ? LIMIT 1"
    );
    $stmtR->execute([$idRepartidor]);
    $rowR = $stmtR->fetch(PDO::FETCH_ASSOC);
    if (!$rowR) {
        return null;
    }
    return [
        'nombre' => trim((string) ($rowR['nombre'] ?? '')),
        'placa' => (string) ($rowR['placa'] ?? ''),
    ];
}

/**
 * Libera al repartidor de un pedido (cancelación / rechazo de pago).
 */
function pedido_delivery_liberar_repartidor(PDO $pdo, int $idRepartidor): void {
    if ($idRepartidor <= 0) return;
    $stmt = $pdo->prepare("UPDATE repartidores SET estado_logistico = 'stand-by'
                            WHERE id_repartidor = ? AND estado_logistico = 'en-ruta'");
    $stmt->execute([$idRepartidor]);
}

/**
 * Calcula el costo del delivery usando tarifas_kilometraje.
 *
 * @return array{
 *   ok:bool, msg:string,
 *   precio_base:float, recargo:float, total:float,
 *   km_total:float, km_entre_asociados:float, tarifa?:array
 * }
 */
function pedido_delivery_calcular_costo(
    PDO $pdo,
    int $idVehiculo,
    int $idEnvioTipo,
    float $kmAsociadoCliente,
    float $kmEntreAsociados,
    int $cantAsociados
): array {
    $out = [
        'ok' => false, 'msg' => '',
        'precio_base' => 0.0, 'recargo' => 0.0, 'total' => 0.0,
        'km_total' => round($kmAsociadoCliente + $kmEntreAsociados, 3),
        'km_entre_asociados' => round($kmEntreAsociados, 3),
    ];

    $stmt = $pdo->prepare(
        "SELECT id_tarifa_km, km_desde, km_hasta, precio_rango, recargo
           FROM tarifas_kilometraje
          WHERE id_vehiculo = ? AND id_envio_tipo = ? AND estado = 'activo'
            AND ? >= km_desde AND ? <= km_hasta
          ORDER BY km_desde ASC LIMIT 1"
    );
    $stmt->execute([$idVehiculo, $idEnvioTipo, $kmAsociadoCliente, $kmAsociadoCliente]);
    $tarifa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tarifa) {
        $stmt2 = $pdo->prepare(
            "SELECT id_tarifa_km, km_desde, km_hasta, precio_rango, recargo
               FROM tarifas_kilometraje
              WHERE id_vehiculo = ? AND id_envio_tipo = ? AND estado = 'activo'
              ORDER BY km_hasta DESC LIMIT 1"
        );
        $stmt2->execute([$idVehiculo, $idEnvioTipo]);
        $tarifa = $stmt2->fetch(PDO::FETCH_ASSOC);
    }

    if (!$tarifa) {
        $out['msg'] = 'No hay tarifa configurada para este vehículo y tipo de envío';
        return $out;
    }

    $precioBase = (float) $tarifa['precio_rango'];
    $recargoKm  = (float) $tarifa['recargo'];

    $recargoTotal = 0.0;
    if ($cantAsociados > 1 && $kmEntreAsociados > 0 && $recargoKm > 0) {
        $recargoTotal = round($recargoKm * $kmEntreAsociados, 2);
    }

    $out['ok'] = true;
    $out['precio_base'] = round($precioBase, 2);
    $out['recargo']     = $recargoTotal;
    $out['total']       = round($precioBase + $recargoTotal, 2);
    $out['tarifa']      = $tarifa;
    return $out;
}

/**
 * Cambia el estado del pedido y registra en pedido_estados_log.
 */
function pedido_delivery_cambiar_estado(
    PDO $pdo,
    int $idPedido,
    string $nuevoEstado,
    ?int $idUsuario = null,
    ?string $observacion = null
): bool {
    if ($idPedido <= 0 || $nuevoEstado === '') return false;

    $stmtAct = $pdo->prepare("SELECT estado FROM pedido WHERE id_pedido = ? LIMIT 1");
    $stmtAct->execute([$idPedido]);
    $estadoAnt = $stmtAct->fetchColumn();
    if ($estadoAnt === false) return false;
    if ((string) $estadoAnt === $nuevoEstado) {
        return true;
    }

    $pdo->prepare("UPDATE pedido SET estado = ? WHERE id_pedido = ?")
        ->execute([$nuevoEstado, $idPedido]);

    $pdo->prepare(
        "INSERT INTO pedido_estados_log (id_pedido, estado_anterior, estado_nuevo, id_usuario, observacion)
         VALUES (?, ?, ?, ?, ?)"
    )->execute([
        $idPedido,
        (string) $estadoAnt,
        $nuevoEstado,
        $idUsuario,
        $observacion,
    ]);
    return true;
}

/**
 * Registra un evento en pedido_estados_log sin cambiar el estado del pedido.
 */
function pedido_delivery_registrar_log(
    PDO $pdo,
    int $idPedido,
    string $estadoReferencia,
    ?int $idUsuario = null,
    ?string $observacion = null
): bool {
    if ($idPedido <= 0 || $estadoReferencia === '') {
        return false;
    }

    $stmtAct = $pdo->prepare('SELECT estado FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtAct->execute([$idPedido]);
    $estadoAnt = $stmtAct->fetchColumn();
    if ($estadoAnt === false) {
        return false;
    }

    $pdo->prepare(
        'INSERT INTO pedido_estados_log (id_pedido, estado_anterior, estado_nuevo, id_usuario, observacion)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([
        $idPedido,
        (string) $estadoAnt,
        $estadoReferencia,
        $idUsuario,
        $observacion,
    ]);

    return true;
}

/**
 * Exige que cada ítem del carrito pertenezca a un asociado activo.
 *
 * @param array<int, array{id_producto:int,cantidad:int,opciones_json?:string|null}> $itemsInput
 * @return array{ok:bool,msg:string,productos_sin_asociado:array<int,string>}
 */
function pedido_items_requieren_asociado(PDO $pdo, array $itemsInput): array
{
    $out = [
        'ok' => true,
        'msg' => '',
        'productos_sin_asociado' => [],
    ];

    $idsNeeded = [];
    foreach ($itemsInput as $it) {
        $id = (int) ($it['id_producto'] ?? 0);
        $c = (int) ($it['cantidad'] ?? 0);
        if ($id > 0 && $c > 0) {
            $idsNeeded[] = $id;
        }
    }

    if ($idsNeeded === []) {
        return ['ok' => false, 'msg' => 'No hay productos válidos.', 'productos_sin_asociado' => []];
    }

    $idsUnicos = array_values(array_unique($idsNeeded));
    $ph = implode(',', array_fill(0, count($idsUnicos), '?'));

    $sql = "SELECT p.id_producto, p.nombre, p.id_asociado, a.estado AS asoc_estado
              FROM producto p
              LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
             WHERE p.id_producto IN ($ph)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idsUnicos);
    $info = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $info[(int) $r['id_producto']] = $r;
    }

    $sinAsoc = [];
    foreach ($idsUnicos as $idp) {
        if (!isset($info[$idp])) {
            $sinAsoc[] = 'Producto #' . $idp;
            continue;
        }
        $row = $info[$idp];
        $idAsoc = ($row['id_asociado'] !== null && $row['id_asociado'] !== '')
            ? (int) $row['id_asociado']
            : 0;
        if ($idAsoc <= 0 || (string) ($row['asoc_estado'] ?? '') !== 'activo') {
            $nombre = trim((string) ($row['nombre'] ?? ''));
            $sinAsoc[] = $nombre !== '' ? $nombre : ('Producto #' . $idp);
        }
    }

    $sinAsoc = array_values(array_unique($sinAsoc));
    if ($sinAsoc !== []) {
        $out['ok'] = false;
        $out['productos_sin_asociado'] = $sinAsoc;
        $out['msg'] = 'Todos los productos del pedido deben tener un asociado asignado. '
            . 'Retira o reemplaza: ' . implode(', ', $sinAsoc) . '.';
    }

    return $out;
}

/**
 * Valida asociados del carrito y si alguno restringe envío inmediato.
 *
 * @param array<int, array{id_producto:int,cantidad:int,opciones_json?:string|null}> $itemsInput
 * @return array{
 *   ok:bool,
 *   msg:string,
 *   solo_programado:bool,
 *   mensaje:string,
 *   productos_sin_asociado:array<int,string>,
 *   productos_afectados:array<int,string>,
 *   asociados:array<int,string>
 * }
 */
function pedido_motivo_producto_label(?string $motivo): string
{
    return match ($motivo) {
        'sin_asociado' => 'sin asociado asignado',
        'descanso', 'offline', 'fuera_horario', 'inactivo' => asociado_motivo_solo_programado_label($motivo),
        default => 'no disponible para envío inmediato',
    };
}

/**
 * @return array{id_producto:int,nombre:string,id_asociado:?int,asociado_nombre:?string,motivo:string,motivo_label:string}
 */
function pedido_producto_detalle_afectado(
    int $idProducto,
    string $nombre,
    ?int $idAsociado,
    ?string $asociadoNombre,
    string $motivo
): array {
    return [
        'id_producto' => $idProducto,
        'nombre' => $nombre,
        'id_asociado' => ($idAsociado !== null && $idAsociado > 0) ? $idAsociado : null,
        'asociado_nombre' => ($asociadoNombre !== null && trim($asociadoNombre) !== '') ? trim($asociadoNombre) : null,
        'motivo' => $motivo,
        'motivo_label' => pedido_motivo_producto_label($motivo),
    ];
}

function pedido_items_disponibilidad_asociados(PDO $pdo, array $itemsInput): array
{
    $base = pedido_items_requieren_asociado($pdo, $itemsInput);
    $out = [
        'ok' => (bool) $base['ok'],
        'msg' => (string) ($base['msg'] ?? ''),
        'mensaje' => (string) ($base['msg'] ?? ''),
        'solo_programado' => false,
        'productos_sin_asociado' => $base['productos_sin_asociado'] ?? [],
        'productos_afectados' => [],
        'productos_detalle' => [],
        'asociados' => [],
    ];

    if (!$out['ok']) {
        $out['solo_programado'] = true;
        $out['productos_afectados'] = $out['productos_sin_asociado'];
        $out['productos_detalle'] = pedido_items_detalle_sin_asociado($pdo, $itemsInput);
        return $out;
    }

    $idsNeeded = [];
    foreach ($itemsInput as $it) {
        $id = (int) ($it['id_producto'] ?? 0);
        $c = (int) ($it['cantidad'] ?? 0);
        if ($id > 0 && $c > 0) {
            $idsNeeded[] = $id;
        }
    }
    if ($idsNeeded === []) {
        return $out;
    }

    $idsUnicos = array_values(array_unique($idsNeeded));
    $ph = implode(',', array_fill(0, count($idsUnicos), '?'));
    $stmt = $pdo->prepare(
        "SELECT p.id_producto, p.nombre, p.id_asociado,
                COALESCE(NULLIF(TRIM(a.nombre_comercial), ''), a.razon_social) AS asoc_nombre
           FROM producto p
           LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
          WHERE p.id_producto IN ($ph)"
    );
    $stmt->execute($idsUnicos);

    $afectados = [];
    $productosDetalle = [];
    $asociadosMotivos = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $idProd = (int) ($row['id_producto'] ?? 0);
        $idAsoc = (int) ($row['id_asociado'] ?? 0);
        if ($idAsoc <= 0) {
            continue;
        }
        $motivo = asociado_motivo_solo_programado($pdo, $idAsoc);
        if ($motivo === null) {
            continue;
        }
        $nombreProd = trim((string) ($row['nombre'] ?? ''));
        if ($nombreProd !== '') {
            $afectados[] = $nombreProd;
        }
        $asociadosMotivos[$idAsoc] = $motivo;
        if ($idProd > 0) {
            $productosDetalle[] = pedido_producto_detalle_afectado(
                $idProd,
                $nombreProd !== '' ? $nombreProd : ('Producto #' . $idProd),
                $idAsoc,
                (string) ($row['asoc_nombre'] ?? ''),
                $motivo
            );
        }
    }

    $afectados = array_values(array_unique($afectados));
    if ($afectados !== []) {
        $out['solo_programado'] = true;
        $out['productos_afectados'] = $afectados;
        $out['productos_detalle'] = $productosDetalle;
        $out['asociados'] = $asociadosMotivos;
        $out['mensaje'] = 'Solo puede enviar el pedido con envío programado porque el asociado no se encuentra disponible, está en descanso o fuera de horario.';
        $out['msg'] = $out['mensaje'];
    }

    return $out;
}

/**
 * @param array<int, array{id_producto:int,cantidad:int,opciones_json?:string|null}> $itemsInput
 * @return array<int, array{id_producto:int,nombre:string,id_asociado:?int,asociado_nombre:?string,motivo:string,motivo_label:string}>
 */
function pedido_items_detalle_sin_asociado(PDO $pdo, array $itemsInput): array
{
    $idsNeeded = [];
    foreach ($itemsInput as $it) {
        $id = (int) ($it['id_producto'] ?? 0);
        $c = (int) ($it['cantidad'] ?? 0);
        if ($id > 0 && $c > 0) {
            $idsNeeded[] = $id;
        }
    }
    if ($idsNeeded === []) {
        return [];
    }

    $idsUnicos = array_values(array_unique($idsNeeded));
    $ph = implode(',', array_fill(0, count($idsUnicos), '?'));
    $stmt = $pdo->prepare(
        "SELECT p.id_producto, p.nombre, p.id_asociado, a.estado AS asoc_estado,
                COALESCE(NULLIF(TRIM(a.nombre_comercial), ''), a.razon_social) AS asoc_nombre
           FROM producto p
           LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
          WHERE p.id_producto IN ($ph)"
    );
    $stmt->execute($idsUnicos);

    $detalle = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $idProd = (int) ($row['id_producto'] ?? 0);
        if ($idProd <= 0) {
            continue;
        }
        $idAsoc = ($row['id_asociado'] !== null && $row['id_asociado'] !== '')
            ? (int) $row['id_asociado']
            : 0;
        $asocEstado = (string) ($row['asoc_estado'] ?? '');
        $motivo = null;
        if ($idAsoc <= 0) {
            $motivo = 'sin_asociado';
        } elseif ($asocEstado !== 'activo') {
            $motivo = 'inactivo';
        }
        if ($motivo === null) {
            continue;
        }
        $nombreProd = trim((string) ($row['nombre'] ?? ''));
        $detalle[] = pedido_producto_detalle_afectado(
            $idProd,
            $nombreProd !== '' ? $nombreProd : ('Producto #' . $idProd),
            $idAsoc > 0 ? $idAsoc : null,
            (string) ($row['asoc_nombre'] ?? ''),
            $motivo
        );
    }

    return $detalle;
}

/**
 * Rechaza envío inmediato si algún asociado del pedido no está disponible.
 *
 * @param array<int, array{id_asociado:int}> $asociadosAgrupados
 */
function pedido_validar_asociados_envio_inmediato(PDO $pdo, array $asociadosAgrupados, int $idEnvioTipo): ?string
{
    if ($idEnvioTipo <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT inmediato FROM envio_tipos WHERE id_envio_tipo = ? AND estado = \'activo\' LIMIT 1');
    $stmt->execute([$idEnvioTipo]);
    $inmediato = (int) ($stmt->fetchColumn() ?: 0);
    if ($inmediato !== 1) {
        return null;
    }

    foreach ($asociadosAgrupados as $a) {
        $idAsoc = (int) ($a['id_asociado'] ?? 0);
        if ($idAsoc <= 0) {
            continue;
        }
        $motivo = asociado_motivo_solo_programado($pdo, $idAsoc);
        if ($motivo !== null) {
            return 'El envío inmediato no está disponible: el asociado está '
                . asociado_motivo_solo_programado_label($motivo)
                . '. Use envío programado.';
        }
    }

    return null;
}

/**
 * Agrupa los items del carrito por id_asociado obteniendo subtotal y coordenadas.
 *
 * @param array<int, array{id_producto:int,cantidad:int,opciones_json?:string|null}> $itemsInput
 * @return array{
 *   ok:bool, msg:string,
 *   asociados: array<int, array{id_asociado:int,lat:float,lng:float,subtotal:float,items:array}>,
 *   total_productos:float,
 *   items_normalizados: array<int, array{id_producto:int,id_asociado:?int,cantidad:int,precio_unitario:float,opciones_json:?string}>
 * }
 */
function pedido_delivery_agrupar_items(PDO $pdo, array $itemsInput): array {
    $out = [
        'ok' => false, 'msg' => '',
        'asociados' => [], 'total_productos' => 0.0,
        'items_normalizados' => [],
    ];

    $idsNeeded = [];
    foreach ($itemsInput as $it) {
        $id = (int) ($it['id_producto'] ?? 0);
        $c  = (int) ($it['cantidad'] ?? 0);
        if ($id > 0 && $c > 0) $idsNeeded[] = $id;
    }
    if (empty($idsNeeded)) {
        $out['msg'] = 'No hay productos válidos';
        return $out;
    }

    $valAsoc = pedido_items_requieren_asociado($pdo, $itemsInput);
    if (!$valAsoc['ok']) {
        $out['msg'] = $valAsoc['msg'];
        return $out;
    }

    $idsUnicos = array_values(array_unique($idsNeeded));
    $ph = implode(',', array_fill(0, count($idsUnicos), '?'));

    $sql = "SELECT p.id_producto, p.precio, p.descuento_valor, p.descuento_tipo, p.id_asociado,
                   a.latitud AS asoc_lat, a.longitud AS asoc_lng, a.razon_social, a.nombre_comercial
              FROM producto p
              LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
             WHERE p.id_producto IN ($ph)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idsUnicos);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $info = [];
    foreach ($rows as $r) {
        $info[(int) $r['id_producto']] = $r;
    }

    $asociados = [];
    $totalProd = 0.0;
    $itemsNorm = [];

    foreach ($itemsInput as $it) {
        $idp = (int) ($it['id_producto'] ?? 0);
        $cnt = (int) ($it['cantidad'] ?? 0);
        if ($idp <= 0 || $cnt <= 0 || !isset($info[$idp])) continue;
        $row = $info[$idp];
        $precioBase = (float) $row['precio'];
        $precio = producto_precio_unitario_efectivo(
            $precioBase,
            (string) ($row['descuento_tipo'] ?? 'ninguno'),
            (float) ($row['descuento_valor'] ?? 0)
        );
        $opcionesJsonLine = (isset($it['opciones_json']) && $it['opciones_json'] !== '')
            ? (string) $it['opciones_json'] : null;
        if ($opcionesJsonLine !== null) {
            if (!function_exists('producto_caracteristicas_extras_total')) {
                require_once __DIR__ . '/producto_caracteristicas_helper.php';
            }
            $precio += producto_caracteristicas_extras_total($pdo, $idp, $opcionesJsonLine);
            $precio = round($precio, 2);
        }
        $idAsoc = $row['id_asociado'] !== null ? (int) $row['id_asociado'] : null;
        $sub    = round($precio * $cnt, 2);
        $totalProd += $sub;

        $itemsNorm[] = [
            'id_producto'     => $idp,
            'id_asociado'     => $idAsoc,
            'cantidad'        => $cnt,
            'precio_unitario' => $precio,
            'opciones_json'   => $opcionesJsonLine,
        ];

        if ($idAsoc !== null) {
            if (!isset($asociados[$idAsoc])) {
                $asociados[$idAsoc] = [
                    'id_asociado'   => $idAsoc,
                    'lat'           => (float) ($row['asoc_lat'] ?? 0),
                    'lng'           => (float) ($row['asoc_lng'] ?? 0),
                    'nombre'        => (string) ($row['nombre_comercial'] ?? $row['razon_social'] ?? ''),
                    'subtotal'      => 0.0,
                    'items'         => [],
                ];
            }
            $asociados[$idAsoc]['subtotal'] += $sub;
            $asociados[$idAsoc]['items'][] = [
                'id_producto' => $idp, 'cantidad' => $cnt, 'precio_unitario' => $precio,
            ];
        }
    }

    foreach ($asociados as &$a) {
        $a['subtotal'] = round($a['subtotal'], 2);
    }
    unset($a);

    $out['ok'] = true;
    $out['asociados'] = array_values($asociados);
    $out['total_productos'] = round($totalProd, 2);
    $out['items_normalizados'] = $itemsNorm;
    return $out;
}

/**
 * Repartidor activo del vehículo predeterminado (stand-by o en-ruta).
 */
function pedido_delivery_resolver_repartidor_predeterminado(PDO $pdo): ?int
{
    foreach (pedido_delivery_vehiculos_activos_ordenados($pdo) as $v) {
        $idVeh = (int) ($v['id_vehiculo'] ?? 0);
        if ($idVeh <= 0) {
            continue;
        }
        $idRep = pedido_delivery_repartidor_disponible_en_vehiculo($pdo, $idVeh);
        if ($idRep !== null && pedido_delivery_repartidor_es_disponible($pdo, (int) $idRep)) {
            return (int) $idRep;
        }
    }

    return null;
}

/**
 * Tras aprobar el pago: reservado para lógica post-pago (asignación manual en revisión de pagos).
 */
function pedido_delivery_post_pago_aprobado(PDO $pdo, int $idPedido, int $idUsuario): void
{
    unset($pdo, $idPedido, $idUsuario);
}

/**
 * Aprueba el pago de un pedido (voucher en revisión o pendiente).
 *
 * @return array{ok:bool,msg:string}
 */
function pedido_pago_aprobar(
    PDO $pdo,
    int $idPedido,
    int $idAdmin,
    ?string $observacion = null,
    ?int $idRepartidor = null
): array
{
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido.'];
    }

    $ownTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $ownTx = true;
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT id_pedido, estado, pago_estado, tipo_entrega, total, pago_metodo,
                    pago_referencia, culqi_charge_id, id_repartidor
               FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        if (in_array((string) $ped['estado'], ['cancelado', 'entregado'], true)) {
            throw new RuntimeException('El pedido no puede aprobarse en su estado actual.');
        }
        if (!in_array((string) $ped['pago_estado'], ['en_revision', 'pendiente'], true)) {
            throw new RuntimeException('El pago no está pendiente de aprobación.');
        }

        $pdo->prepare("UPDATE pedido SET pago_estado = 'pagado' WHERE id_pedido = ?")
            ->execute([$idPedido]);

        $docRef = trim((string) ($ped['pago_referencia'] ?? ''));
        if ($docRef === '' && !empty($ped['culqi_charge_id'])) {
            $docRef = (string) $ped['culqi_charge_id'];
        }
        $resCaja = caja_registrar_ingreso_pedido(
            $pdo,
            $idPedido,
            (float) $ped['total'],
            (string) ($ped['pago_metodo'] ?? 'efectivo'),
            $docRef,
            $idAdmin,
            $observacion ?? 'Cobro pedido delivery aprobado',
            true
        );
        if (!$resCaja['ok']) {
            throw new RuntimeException($resCaja['msg']);
        }

        $estadoActual = (string) $ped['estado'];
        $estadosPrevioPago = ['pendiente_pago', 'pendiente', 'borrador'];
        if (in_array($estadoActual, $estadosPrevioPago, true)) {
            pedido_delivery_cambiar_estado(
                $pdo,
                $idPedido,
                'pagado',
                $idAdmin,
                $observacion ?? 'Pago aprobado por administración'
            );
        } elseif ($estadoActual !== 'pagado') {
            pedido_delivery_registrar_log(
                $pdo,
                $idPedido,
                $estadoActual,
                $idAdmin,
                $observacion ?? 'Pago aprobado por administración'
            );
        }

        pedido_delivery_post_pago_aprobado($pdo, $idPedido, $idAdmin);

        if ((string) $ped['tipo_entrega'] === 'delivery' && $idRepartidor !== null && $idRepartidor > 0) {
            $resAsig = pedido_delivery_asignar_repartidor(
                $pdo,
                $idPedido,
                $idRepartidor,
                $idAdmin,
                'Repartidor asignado al aprobar el pago'
            );
            if (!$resAsig['ok']) {
                throw new RuntimeException($resAsig['msg']);
            }
        }

        if ($ownTx) {
            $pdo->commit();
        }
        $msg = 'Pago aprobado correctamente.';
        if ($idRepartidor !== null && $idRepartidor > 0) {
            $msg .= ' Repartidor asignado.';
        }
        return ['ok' => true, 'msg' => $msg];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * Anula un pedido por falta de pago.
 *
 * @return array{ok:bool,msg:string}
 */
function pedido_anular_falta_pago(PDO $pdo, int $idPedido, int $idAdmin, string $motivo): array
{
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido.'];
    }
    $motivo = trim($motivo);
    if ($motivo === '') {
        return ['ok' => false, 'msg' => 'Debes indicar el motivo de anulación.'];
    }
    if (function_exists('mb_strlen') ? mb_strlen($motivo, 'UTF-8') > 500 : strlen($motivo) > 500) {
        return ['ok' => false, 'msg' => 'El motivo no puede superar 500 caracteres.'];
    }

    $ownTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $ownTx = true;
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT id_pedido, estado, pago_estado, id_repartidor
               FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        if ((string) $ped['estado'] === 'cancelado') {
            throw new RuntimeException('El pedido ya está cancelado.');
        }
        if ((string) $ped['estado'] === 'entregado') {
            throw new RuntimeException('No se puede anular un pedido entregado.');
        }

        $idRep = (int) ($ped['id_repartidor'] ?? 0);
        if ($idRep > 0) {
            pedido_delivery_liberar_repartidor($pdo, $idRep);
        }

        $pdo->prepare(
            "UPDATE pedido
                SET pago_estado = 'rechazado',
                    motivo_cancelacion = ?,
                    id_repartidor = NULL,
                    id_vehiculo_asignado = NULL
              WHERE id_pedido = ?"
        )->execute([$motivo, $idPedido]);

        pedido_delivery_cambiar_estado(
            $pdo,
            $idPedido,
            'cancelado',
            $idAdmin,
            'Anulado por falta de pago: ' . $motivo
        );

        if ($ownTx) {
            $pdo->commit();
        }
        return ['ok' => true, 'msg' => 'Pedido anulado correctamente.'];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * Asigna o quita repartidor de un pedido delivery.
 *
 * @return array{ok:bool,msg:string}
 */
function pedido_delivery_asignar_repartidor(
    PDO $pdo,
    int $idPedido,
    int $idRepartidor,
    int $idAdmin,
    ?string $observacion = null,
    bool $repartidorTomoPedido = false
): array {
    if ($idPedido <= 0) {
        return ['ok' => false, 'msg' => 'Pedido inválido.'];
    }

    $ownTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $ownTx = true;
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT id_pedido, estado, tipo_entrega, id_repartidor, id_vehiculo_asignado
               FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        if ((string) $ped['tipo_entrega'] !== 'delivery') {
            throw new RuntimeException('Solo aplica a pedidos con envío a domicilio.');
        }
        if ((string) $ped['estado'] === 'cancelado') {
            throw new RuntimeException('No se puede asignar repartidor a un pedido cancelado.');
        }
        if ((string) $ped['estado'] === 'entregado') {
            throw new RuntimeException('El pedido ya fue entregado.');
        }

        $idRepAnterior = (int) ($ped['id_repartidor'] ?? 0);

        if ($idRepartidor <= 0) {
            if ($idRepAnterior > 0) {
                pedido_delivery_liberar_repartidor($pdo, $idRepAnterior);
            }
            $pdo->prepare(
                "UPDATE pedido SET id_repartidor = NULL, id_vehiculo_asignado = NULL WHERE id_pedido = ?"
            )->execute([$idPedido]);
            $pdo->prepare(
                "INSERT INTO pedido_estados_log (id_pedido, estado_anterior, estado_nuevo, id_usuario, observacion)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([
                $idPedido,
                (string) $ped['estado'],
                (string) $ped['estado'],
                $idAdmin,
                $observacion ?? 'Repartidor desasignado por administración',
            ]);
            if ($ownTx) {
                $pdo->commit();
            }
            return ['ok' => true, 'msg' => 'Repartidor desasignado.'];
        }

        $stmtR = $pdo->prepare(
            "SELECT r.id_repartidor, r.id_vehiculo, r.estado, r.estado_logistico, r.placa,
                    CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS nombre
               FROM repartidores r
               LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
              WHERE r.id_repartidor = ? LIMIT 1 FOR UPDATE"
        );
        $stmtR->execute([$idRepartidor]);
        $rep = $stmtR->fetch(PDO::FETCH_ASSOC);
        if (!$rep || (string) $rep['estado'] !== 'activo') {
            throw new RuntimeException('Repartidor no válido o inactivo.');
        }
        $idVehiculo = (int) ($rep['id_vehiculo'] ?? 0);
        if ($idVehiculo <= 0) {
            throw new RuntimeException('El repartidor no tiene vehículo asignado.');
        }

        $logistico = (string) ($rep['estado_logistico'] ?? '');
        if ($idRepAnterior !== $idRepartidor && !pedido_delivery_repartidor_esta_disponible($logistico)) {
            throw new RuntimeException('El repartidor no está disponible (debe estar en stand-by o en ruta).');
        }

        if ($idRepAnterior > 0 && $idRepAnterior !== $idRepartidor) {
            pedido_delivery_liberar_repartidor($pdo, $idRepAnterior);
        }

        if ($idRepAnterior !== $idRepartidor && $logistico === 'stand-by') {
            $pdo->prepare("UPDATE repartidores SET estado_logistico = 'en-ruta' WHERE id_repartidor = ?")
                ->execute([$idRepartidor]);
        }

        $pdo->prepare(
            "UPDATE pedido SET id_repartidor = ?, id_vehiculo_asignado = ? WHERE id_pedido = ?"
        )->execute([$idRepartidor, $idVehiculo, $idPedido]);

        $nomRep = trim((string) ($rep['nombre'] ?? ''));
        $placa = (string) ($rep['placa'] ?? '');
        $textoObs = $observacion ?? ('Repartidor asignado: ' . ($nomRep !== '' ? $nomRep : '#' . $idRepartidor)
            . ($placa !== '' ? ' (' . $placa . ')' : ''));
        $estadoLogSeguimiento = $repartidorTomoPedido ? 'repartidor_tomo_pedido' : 'repartidor_asignado';
        pedido_delivery_registrar_log(
            $pdo,
            $idPedido,
            $estadoLogSeguimiento,
            $idAdmin,
            $textoObs
        );

        if ($ownTx) {
            $pdo->commit();
        }
        return ['ok' => true, 'msg' => 'Repartidor asignado correctamente.'];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/** Minutos de alerta por estado logístico del pedido. Editar aquí para ajustar tiempos. */
function pedido_alertas_minutos(): array
{
    return [
        'pendiente_pago'    => 3,
        'pagado'            => 3,
        'aceptado_asociado' => 5,
        'por_recoger'       => 5,
        'recogido'          => 10,
        'en_camino'         => 10,
    ];
}

function pedido_alerta_minutos_default(): int
{
    return 3;
}

function pedido_alerta_minutos_estado(string $estado): int
{
    $map = pedido_alertas_minutos();
    $min = $map[$estado] ?? pedido_alerta_minutos_default();
    return max(1, (int) $min);
}

function pedido_alerta_segundos_sql_case(string $alias = 'p'): string
{
    $parts = [];
    foreach (pedido_alertas_minutos() as $estado => $minutos) {
        $estadoEsc = str_replace("'", "''", (string) $estado);
        $seg = pedido_alerta_minutos_estado((string) $estado) * 60;
        $parts[] = "WHEN {$alias}.estado = '$estadoEsc' THEN $seg";
    }
    $defaultSeg = pedido_alerta_minutos_default() * 60;
    return 'CASE ' . implode(' ', $parts) . " ELSE $defaultSeg END";
}

function pedido_sql_subquery_fecha_estado_actual(string $alias = 'p'): string
{
    return "(SELECT l.fecha
               FROM pedido_estados_log l
              WHERE l.id_pedido = {$alias}.id_pedido
                AND BINARY l.estado_nuevo = BINARY {$alias}.estado
              ORDER BY l.fecha DESC, l.id_log DESC
              LIMIT 1)";
}

function pedido_sql_expr_fecha_estado_ref(string $alias = 'p'): string
{
    $sub = pedido_sql_subquery_fecha_estado_actual($alias);
    return "COALESCE($sub, {$alias}.fecha_actualizacion, {$alias}.fecha_pedido)";
}

function pedido_sql_cond_atrasado_estado(string $alias = 'p'): string
{
    $fecha = pedido_sql_expr_fecha_estado_ref($alias);
    $umbral = pedido_alerta_segundos_sql_case($alias);
    return "TIMESTAMPDIFF(SECOND, $fecha, NOW()) > ($umbral)";
}

/** Minutos de alerta por estado de la línea pedido_asociados. Editar aquí para ajustar tiempos. */
function pedido_asoc_alertas_minutos(): array
{
    return [
        'pendiente'   => 3,
        'aceptado'    => 5,
        'por_recoger' => 5,
    ];
}

function pedido_asoc_alerta_minutos_default(): int
{
    return 3;
}

function pedido_asoc_alerta_minutos_estado(string $estado): int
{
    $map = pedido_asoc_alertas_minutos();
    $min = $map[$estado] ?? pedido_asoc_alerta_minutos_default();
    return max(1, (int) $min);
}

function pedido_asoc_alerta_segundos_sql_case(string $alias = 'pa'): string
{
    $parts = [];
    foreach (pedido_asoc_alertas_minutos() as $estado => $minutos) {
        $estadoEsc = str_replace("'", "''", (string) $estado);
        $seg = pedido_asoc_alerta_minutos_estado((string) $estado) * 60;
        $parts[] = "WHEN {$alias}.estado = '$estadoEsc' THEN $seg";
    }
    $defaultSeg = pedido_asoc_alerta_minutos_default() * 60;
    return 'CASE ' . implode(' ', $parts) . " ELSE $defaultSeg END";
}

function pedido_asoc_sql_expr_fecha_estado_ref(string $paAlias = 'pa', string $pAlias = 'p'): string
{
    return "COALESCE(
        CASE {$paAlias}.estado
            WHEN 'aceptado' THEN {$paAlias}.hora_aceptado
            WHEN 'por_recoger' THEN {$paAlias}.hora_por_recoger
            WHEN 'recogido' THEN {$paAlias}.hora_recogido
            ELSE NULL
        END,
        {$paAlias}.fecha_registro,
        {$pAlias}.fecha_pedido
    )";
}

function pedido_asoc_sql_cond_atrasado(string $paAlias = 'pa', string $pAlias = 'p'): string
{
    $fecha = pedido_asoc_sql_expr_fecha_estado_ref($paAlias, $pAlias);
    $umbral = pedido_asoc_alerta_segundos_sql_case($paAlias);
    return "TIMESTAMPDIFF(SECOND, $fecha, NOW()) > ($umbral)";
}
