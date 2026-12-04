<?php
declare(strict_types=1);

/**
 * Emisión de ventas asociadas a suscripciones del directorio.
 * Reutiliza la lógica de series/caja/IGV del módulo ventas.
 */

require_once __DIR__ . '/caja_helper.php';
require_once __DIR__ . '/facturadorpro_helper.php';

/**
 * @return array{0:string,1:string,string} [tipo_documento, codigo_sunat, id_tipo_doc]
 */
function ventas_dir_map_tipo(string $tipo): array
{
    return match ($tipo) {
        'factura' => ['factura', '01', 'FA'],
        'boleta' => ['boleta', '03', 'BO'],
        default => ['nota_venta', 'NV', 'NV'],
    };
}

function ventas_dir_id_establecimiento(PDO $pdo): int
{
    $id = (int) ($_SESSION['id_establecimiento'] ?? 0);
    if ($id > 0) {
        return $id;
    }
    $uid = 0;
    if (function_exists('resolveSessionUserId')) {
        $uid = resolveSessionUserId($_SESSION['usuario'] ?? []);
    }
    if ($uid <= 0) {
        return 0;
    }
    if (function_exists('assignPrincipalEstablecimientoIfEmpty')) {
        assignPrincipalEstablecimientoIfEmpty($pdo, $uid);
    }
    $st = $pdo->prepare(
        'SELECT id_establecimiento FROM usuario_establecimientos
          WHERE id_usuario = ?
          ORDER BY es_principal DESC, id_establecimiento ASC
          LIMIT 1'
    );
    $st->execute([$uid]);
    $id = (int) ($st->fetchColumn() ?: 0);
    if ($id > 0) {
        $_SESSION['id_establecimiento'] = $id;
    }
    return $id;
}

/**
 * Primera serie activa del establecimiento para el tipo.
 */
function ventas_dir_primera_serie(PDO $pdo, int $idEstablecimiento, string $idTipoDoc): ?string
{
    $st = $pdo->prepare(
        'SELECT serie_doc FROM serie_docs
          WHERE id_establecimiento = ? AND id_tipo_doc = ?
          ORDER BY id_serie ASC
          LIMIT 1'
    );
    $st->execute([$idEstablecimiento, $idTipoDoc]);
    $serie = $st->fetchColumn();
    return $serie !== false && $serie !== null && $serie !== '' ? (string) $serie : null;
}

/**
 * @return array{serie:string,numero:int}|null
 */
function ventas_dir_siguiente_numero(PDO $pdo, int $idEstablecimiento, string $idTipoDoc, string $serie): ?array
{
    $st = $pdo->prepare(
        'SELECT id_serie, serie_doc, correlativo FROM serie_docs
          WHERE id_establecimiento = ? AND id_tipo_doc = ? AND serie_doc = ?
          LIMIT 1 FOR UPDATE'
    );
    $st->execute([$idEstablecimiento, $idTipoDoc, $serie]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $numero = (int) $row['correlativo'];
    if ($numero < 1) {
        $numero = 1;
    }
    $pdo->prepare('UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?')
        ->execute([(int) $row['id_serie']]);
    return ['serie' => (string) $row['serie_doc'], 'numero' => $numero];
}

function ventas_dir_tipo_doc_cliente_ok(string $tipoDoc, string $tipoComprobante, string $numero): ?string
{
    $numero = preg_replace('/\D+/', '', $numero) ?? '';
    if ($tipoComprobante === 'factura') {
        if ($tipoDoc !== '6' || strlen($numero) !== 11) {
            return 'La factura requiere RUC (11 dígitos).';
        }
    } elseif ($tipoComprobante === 'boleta') {
        if ($tipoDoc === '6' && strlen($numero) === 11) {
            return null;
        }
        if (in_array($tipoDoc, ['1', '4'], true) && strlen($numero) >= 8) {
            return null;
        }
        return 'La boleta requiere DNI/CE o RUC válido.';
    }
    return null;
}

/**
 * Resuelve o crea cliente a partir de datos de facturación del afiliado/usuario.
 *
 * @param array<string,mixed> $afiliado
 * @param array<string,mixed>|null $usuario
 * @return array{id_cliente:int,tipo_doc:string,numero:string,razon:string,direccion:string,email:string}
 */
function ventas_dir_resolver_cliente(PDO $pdo, array $afiliado, ?array $usuario, string $tipoDocumento): array
{
    $usuario = $usuario ?: [];
    $tipoCompUsuario = strtolower((string) ($usuario['tipo_comprobante'] ?? ''));
    $ruc = preg_replace('/\D+/', '', (string) ($usuario['ruc'] ?? $afiliado['ruc'] ?? '')) ?? '';
    $razonFact = trim((string) ($usuario['razon_social'] ?? ''));
    $dirFact = trim((string) ($usuario['direccion_facturacion'] ?? $afiliado['direccion'] ?? ''));
    $email = trim((string) ($usuario['email'] ?? $afiliado['correo'] ?? ''));
    $nombre = trim((string) ($afiliado['nombre_comercial'] ?? $afiliado['razon_social'] ?? ''));
    if ($nombre === '') {
        $nombre = trim((string) (($usuario['nombres'] ?? '') . ' ' . ($usuario['apellidos'] ?? '')));
    }

    $dni = preg_replace('/\D+/', '', (string) ($usuario['dni'] ?? $usuario['numero_documento'] ?? '')) ?? '';
    if ($dni === '') {
        $dni = preg_replace('/\D+/', '', (string) ($afiliado['dni'] ?? '')) ?? '';
    }

    if ($tipoDocumento === 'factura') {
        if (strlen($ruc) !== 11) {
            throw new RuntimeException('Para factura el afiliado/usuario debe tener RUC de 11 dígitos en facturación.');
        }
        $tipoDoc = '6';
        $numero = $ruc;
        $razon = $razonFact !== '' ? $razonFact : ($afiliado['razon_social'] ?: $nombre);
    } elseif ($tipoDocumento === 'boleta') {
        if (strlen($ruc) === 11 && ($tipoCompUsuario === 'factura' || $razonFact !== '')) {
            $tipoDoc = '6';
            $numero = $ruc;
            $razon = $razonFact !== '' ? $razonFact : $nombre;
        } elseif (strlen($dni) >= 8) {
            $tipoDoc = '1';
            $numero = $dni;
            $razon = $nombre !== '' ? $nombre : ('Cliente ' . $dni);
        } else {
            throw new RuntimeException('Para boleta se requiere DNI (8+) o RUC del cliente en facturación.');
        }
    } else {
        // Nota de venta: RUC > DNI > fallback genérico
        if (strlen($ruc) === 11) {
            $tipoDoc = '6';
            $numero = $ruc;
            $razon = $razonFact !== '' ? $razonFact : ($afiliado['razon_social'] ?: $nombre);
        } elseif (strlen($dni) >= 8) {
            $tipoDoc = '1';
            $numero = $dni;
            $razon = $nombre !== '' ? $nombre : ('Cliente ' . $dni);
        } else {
            $tipoDoc = '1';
            $numero = '00000000';
            $razon = $nombre !== '' ? $nombre : 'Cliente varios';
        }
    }

    if ($razon === '') {
        throw new RuntimeException('No se pudo determinar el nombre del cliente.');
    }
    $err = ventas_dir_tipo_doc_cliente_ok($tipoDoc, $tipoDocumento, $numero);
    if ($err !== null) {
        throw new RuntimeException($err);
    }

    $st = $pdo->prepare('SELECT id_cliente FROM clientes WHERE dni_ruc = ? LIMIT 1');
    $st->execute([$numero]);
    $idCliente = (int) ($st->fetchColumn() ?: 0);
    if ($idCliente > 0) {
        $pdo->prepare(
            'UPDATE clientes SET nombres_razon = ?, email = COALESCE(NULLIF(?, \'\'), email),
             direccion_frecuente = COALESCE(NULLIF(?, \'\'), direccion_frecuente)
             WHERE id_cliente = ?'
        )->execute([$razon, $email, $dirFact, $idCliente]);
    } else {
        $pdo->prepare(
            'INSERT INTO clientes (dni_ruc, nombres_razon, email, direccion_frecuente)
             VALUES (?, ?, ?, ?)'
        )->execute([$numero, $razon, $email !== '' ? $email : null, $dirFact !== '' ? $dirFact : null]);
        $idCliente = (int) $pdo->lastInsertId();
    }

    return [
        'id_cliente' => $idCliente,
        'tipo_doc' => $tipoDoc,
        'numero' => $numero,
        'razon' => $razon,
        'direccion' => $dirFact,
        'email' => $email,
    ];
}

/**
 * Emite una venta contado por el importe de la suscripción.
 *
 * @return array{ok:bool,id_venta:int,serie:string,numero:int,tipo_documento:string,msg:string}
 */
function ventas_dir_emitir_suscripcion(
    PDO $pdo,
    int $idSuscripcion,
    string $tipoDocumento,
    int $idUsuarioAdmin
): array {
    $tipoDocumento = in_array($tipoDocumento, ['nota_venta', 'boleta', 'factura'], true)
        ? $tipoDocumento
        : 'nota_venta';

    $st = $pdo->prepare(
        'SELECT s.*, a.id_afiliado, a.nombre_comercial, a.razon_social, a.ruc, a.correo, a.direccion,
                a.id_usuario, p.nombre AS plan_nombre,
                u.nombres, u.apellidos, u.email, u.ruc AS usuario_ruc, u.razon_social AS usuario_razon,
                u.direccion_facturacion, u.tipo_comprobante, u.dni
         FROM directorio_suscripcion s
         INNER JOIN directorio_afiliados a ON a.id_afiliado = s.id_afiliado
         LEFT JOIN directorio_plan p ON p.id_plan = s.id_plan
         LEFT JOIN usuario u ON u.id_usuario = a.id_usuario
         WHERE s.id_suscripcion = ?
         LIMIT 1'
    );
    $st->execute([$idSuscripcion]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Suscripción no encontrada');
    }

    $chkVenta = $pdo->prepare(
        "SELECT id_venta FROM ventas
          WHERE id_suscripcion = ? AND estado <> 'anulado'
          ORDER BY id_venta DESC LIMIT 1"
    );
    $chkVenta->execute([$idSuscripcion]);
    if ($chkVenta->fetchColumn()) {
        throw new RuntimeException('Esta suscripción ya fue facturada');
    }

    require_once __DIR__ . '/directorio_cupon_helper.php';
    $periodo = directorio_periodo_normalizar($row['periodo_facturacion'] ?? 'mensual');
    $descuento = (float) ($row['descuento'] ?? 0);
    $importeStored = (float) ($row['importe_cobrar'] ?? 0);
    $precioLista = (float) ($row['precio_lista'] ?? 0);
    if ($precioLista <= 0) {
        $precioLista = directorio_cupon_precio_plan($pdo, (int) $row['id_plan'], $periodo);
    }
    if ($precioLista <= 0 && ($importeStored > 0 || $descuento > 0)) {
        $precioLista = round($importeStored + $descuento, 2);
    }
    // Facturar siempre por el saldo (Importe − Descuento).
    $importe = max(0.0, round($precioLista - $descuento, 2));
    if ($importe <= 0) {
        throw new RuntimeException('El saldo a cobrar es 0; no se puede emitir comprobante');
    }

    $idEstablecimiento = ventas_dir_id_establecimiento($pdo);
    if ($idEstablecimiento <= 0) {
        throw new RuntimeException('Seleccione un establecimiento en el menú lateral');
    }

    [$tipoDoc, $codigoTipo, $idTipoDocSerie] = ventas_dir_map_tipo($tipoDocumento);
    $serie = ventas_dir_primera_serie($pdo, $idEstablecimiento, $idTipoDocSerie);
    if ($serie === null) {
        throw new RuntimeException(
            'No hay serie configurada para ' . $tipoDoc . ' en este establecimiento (Establecimientos → Series).'
        );
    }

    $afiliado = $row;
    $usuario = [
        'nombres' => $row['nombres'] ?? '',
        'apellidos' => $row['apellidos'] ?? '',
        'email' => $row['email'] ?? '',
        'ruc' => $row['usuario_ruc'] ?? '',
        'razon_social' => $row['usuario_razon'] ?? '',
        'direccion_facturacion' => $row['direccion_facturacion'] ?? '',
        'tipo_comprobante' => $row['tipo_comprobante'] ?? '',
        'dni' => $row['dni'] ?? '',
    ];
    $cliente = ventas_dir_resolver_cliente($pdo, $afiliado, $usuario, $tipoDoc);

    if ($idUsuarioAdmin > 0) {
        $cajaAbierta = caja_obtener_aperturada($pdo, $idUsuarioAdmin);
        if ($cajaAbierta === null) {
            throw new RuntimeException('Debe aperturar caja para registrar una venta al contado.');
        }
    }

    $planNombre = (string) ($row['plan_nombre'] ?? 'Plan directorio');
    $descripcion = 'Plan ' . $planNombre . ' — ' . strtolower(directorio_periodo_etiqueta($periodo))
        . ' (afiliado #' . (int) $row['id_afiliado'] . ')';

    $items = [[
        'cantidad' => 1,
        'precio_unitario' => $importe,
        'codigo_tipo_afectacion_igv' => '10',
        'descripcion' => $descripcion,
        'codigo_interno' => 'DIR-' . (int) $row['id_suscripcion'],
        'unidad_medida' => 'ZZ',
        'id_producto' => null,
    ]];
    $calc = [
        'lines' => [],
        'total_gravadas' => 0.0,
        'total_exoneradas' => 0.0,
        'total_inafectas' => 0.0,
        'total_igv' => 0.0,
        'total' => 0.0,
    ];
    // Reusar cálculo de línea de Facturador PRO
    $grav = 0.0;
    $igv = 0.0;
    $total = 0.0;
    foreach ($items as $it) {
        $linea = facturadorpro_calcular_linea(1.0, $importe, '10', 18.0);
        $calc['lines'][] = array_merge($it, $linea, [
            'codigo_tipo_afectacion_igv' => '10',
            'cantidad' => 1.0,
        ]);
        $grav += $linea['total_valor_item'];
        $igv += $linea['total_igv'];
        $total += $linea['total_item'];
    }
    $calc['total_gravadas'] = round($grav, 2);
    $calc['total_igv'] = round($igv, 2);
    $calc['total'] = round($total, 2);

    $fechaEmision = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
    $sunatEstado = ($tipoDoc === 'nota_venta') ? 'no_aplica' : 'pendiente';

    $pdo->beginTransaction();
    try {
        $folio = ventas_dir_siguiente_numero($pdo, $idEstablecimiento, $idTipoDocSerie, $serie);
        if ($folio === null) {
            throw new RuntimeException('No se pudo obtener el correlativo de la serie');
        }

        $ins = $pdo->prepare(
            'INSERT INTO ventas (
                id_establecimiento, tipo_documento, codigo_tipo_documento, serie, numero,
                id_cliente, id_afiliado, id_suscripcion,
                cliente_tipo_doc, cliente_numero_doc, cliente_razon_social,
                cliente_direccion, cliente_email,
                fecha_emision, fecha_vencimiento, moneda, tipo_operacion,
                condicion_pago, metodo_pago,
                total_gravadas, total_exoneradas, total_inafectas, total_igv, total, saldo_pendiente,
                estado, sunat_estado, id_usuario, observaciones, fecha_registro
             ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?,
                ?, ?,
                ?, ?, \'PEN\', \'0101\',
                \'contado\', \'efectivo\',
                ?, 0, 0, ?, ?, 0,
                \'registrado\', ?, ?, ?, NOW()
             )'
        );
        $obs = 'Suscripción directorio #' . (int) $row['id_suscripcion'];
        $ins->execute([
            $idEstablecimiento,
            $tipoDoc,
            $codigoTipo,
            $folio['serie'],
            $folio['numero'],
            $cliente['id_cliente'],
            (int) $row['id_afiliado'],
            (int) $row['id_suscripcion'],
            $cliente['tipo_doc'],
            $cliente['numero'],
            $cliente['razon'],
            $cliente['direccion'] !== '' ? $cliente['direccion'] : null,
            $cliente['email'] !== '' ? $cliente['email'] : null,
            $fechaEmision,
            $fechaEmision,
            $calc['total_gravadas'],
            $calc['total_igv'],
            $calc['total'],
            $sunatEstado,
            $idUsuarioAdmin > 0 ? $idUsuarioAdmin : null,
            $obs,
        ]);
        $idVenta = (int) $pdo->lastInsertId();

        $insD = $pdo->prepare(
            'INSERT INTO ventas_detalle (
                id_venta, id_producto, codigo_interno, descripcion, unidad_medida,
                cantidad, valor_unitario, precio_unitario, codigo_tipo_afectacion_igv,
                porcentaje_igv, total_base_igv, total_igv, total_impuestos,
                total_valor_item, total_item
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        foreach ($calc['lines'] as $line) {
            $insD->execute([
                $idVenta,
                null,
                (string) ($line['codigo_interno'] ?? ''),
                (string) ($line['descripcion'] ?? ''),
                'ZZ',
                1.0,
                $line['valor_unitario'],
                $line['precio_unitario'],
                '10',
                $line['porcentaje_igv'],
                $line['total_base_igv'],
                $line['total_igv'],
                $line['total_impuestos'],
                $line['total_valor_item'],
                $line['total_item'],
            ]);
        }

        if ($idUsuarioAdmin > 0 && function_exists('caja_registrar_ingreso_venta')) {
            $docRef = $folio['serie'] . '-' . str_pad((string) $folio['numero'], 8, '0', STR_PAD_LEFT);
            $cajaRes = caja_registrar_ingreso_venta(
                $pdo,
                $idVenta,
                $calc['total'],
                'efectivo',
                $docRef,
                $idUsuarioAdmin,
                'Cobro plan directorio ' . $docRef,
                true
            );
            if (empty($cajaRes['ok'])) {
                throw new RuntimeException($cajaRes['msg'] ?? 'No se pudo registrar el ingreso en caja');
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'ok' => true,
        'id_venta' => $idVenta,
        'serie' => $folio['serie'],
        'numero' => $folio['numero'],
        'tipo_documento' => $tipoDoc,
        'msg' => 'Comprobante ' . strtoupper($folio['serie']) . '-' . $folio['numero'] . ' registrado',
    ];
}
