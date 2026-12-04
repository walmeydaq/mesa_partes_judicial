<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/caja_helper.php';
require_once __DIR__ . '/../../../../includes/facturadorpro_helper.php';

admin_api_bootstrap(['auth' => 'admin']);

$pdo = $GLOBALS['pdo'];
date_default_timezone_set('America/Lima');

require_once __DIR__ . '/../../../includes/panel_auth.php';
require_once __DIR__ . '/../../../includes/authz_menu.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

/**
 * @return array{0:string,1:string,2:string} [tipo_documento enum, codigo SUNAT, id_tipo_doc serie_docs]
 */
function ventas_map_tipo(string $tipo): array
{
    return match ($tipo) {
        'factura' => ['factura', '01', 'FA'],
        'boleta' => ['boleta', '03', 'BO'],
        default => ['nota_venta', 'NV', 'NV'],
    };
}

function ventas_id_establecimiento_sesion(?PDO $pdo = null): int
{
    $id = (int) ($_SESSION['id_establecimiento'] ?? 0);
    if ($id > 0) {
        return $id;
    }

    $pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
    if (!$pdo instanceof PDO) {
        return 0;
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
 * Resuelve establecimiento desde sesión (o rehidratación) y opcionalmente query/body,
 * validando que el usuario tenga acceso.
 */
function ventas_resolver_establecimiento(PDO $pdo): int
{
    $idSesion = ventas_id_establecimiento_sesion($pdo);
    $idReq = (int) ($_GET['id_establecimiento'] ?? $_POST['id_establecimiento'] ?? 0);
    $id = $idReq > 0 ? $idReq : $idSesion;
    if ($id <= 0) {
        return 0;
    }

    $uid = function_exists('resolveSessionUserId')
        ? resolveSessionUserId($_SESSION['usuario'] ?? [])
        : 0;
    $rol = (string) (($_SESSION['usuario']['rol'] ?? ''));

    if ($rol === 'admin') {
        $st = $pdo->prepare('SELECT 1 FROM establecimientos WHERE id_establecimiento = ? AND estado = 1 LIMIT 1');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            return $idSesion;
        }
    } elseif ($uid > 0) {
        $st = $pdo->prepare(
            'SELECT 1 FROM usuario_establecimientos WHERE id_usuario = ? AND id_establecimiento = ? LIMIT 1'
        );
        $st->execute([$uid, $id]);
        if (!$st->fetchColumn()) {
            return $idSesion;
        }
    }

    if ($id > 0 && $id !== $idSesion) {
        $_SESSION['id_establecimiento'] = $id;
    }
    return $id;
}

function ventas_tipo_doc_cliente_ok(string $tipoDoc, string $tipoComprobante, string $numero): ?string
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
        if ($tipoDoc === '0' && $numero !== '') {
            return null;
        }
        return 'La boleta requiere DNI u otro documento válido.';
    }
    if ($numero === '' || trim($numero) === '') {
        return 'Indique el documento del cliente.';
    }
    return null;
}

/**
 * @param list<array<string,mixed>> $items
 * @return array{lines:list<array<string,mixed>>,total_gravadas:float,total_exoneradas:float,total_inafectas:float,total_igv:float,total:float}
 */
function ventas_calcular_totales(array $items): array
{
    $lines = [];
    $grav = 0.0;
    $exo = 0.0;
    $ina = 0.0;
    $igv = 0.0;
    $total = 0.0;

    foreach ($items as $it) {
        $cantidad = (float) ($it['cantidad'] ?? 0);
        $precio = (float) ($it['precio_unitario'] ?? 0);
        $afectacion = (string) ($it['codigo_tipo_afectacion_igv'] ?? '10');
        if ($cantidad <= 0 || $precio < 0) {
            continue;
        }
        $calc = facturadorpro_calcular_linea($cantidad, $precio, $afectacion, 18.0);
        $line = array_merge($it, $calc, [
            'codigo_tipo_afectacion_igv' => $afectacion,
            'cantidad' => $cantidad,
        ]);
        $lines[] = $line;

        if ($afectacion === '10') {
            $grav += $calc['total_valor_item'];
            $igv += $calc['total_igv'];
        } elseif ($afectacion === '20') {
            $exo += $calc['total_valor_item'];
        } else {
            $ina += $calc['total_valor_item'];
        }
        $total += $calc['total_item'];
    }

    return [
        'lines' => $lines,
        'total_gravadas' => round($grav, 2),
        'total_exoneradas' => round($exo, 2),
        'total_inafectas' => round($ina, 2),
        'total_igv' => round($igv, 2),
        'total' => round($total, 2),
    ];
}

/**
 * Toma el correlativo actual de serie_docs (establecimiento) y lo incrementa.
 *
 * @return array{serie:string,numero:int}|null
 */
function ventas_siguiente_numero(PDO $pdo, int $idEstablecimiento, string $idTipoDoc, string $serie): ?array
{
    $st = $pdo->prepare(
        "SELECT id_serie, serie_doc, correlativo FROM serie_docs
          WHERE id_establecimiento = ? AND id_tipo_doc = ? AND serie_doc = ?
          LIMIT 1 FOR UPDATE"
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

try {
    if ($action === 'tipos_documento') {
        $idEst = ventas_resolver_establecimiento($pdo);
        if ($idEst <= 0) {
            echo json_encode([
                'ok' => true,
                'data' => [],
                'msg' => 'Seleccione un establecimiento en el menú lateral.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Solo NV / FA / BO con al menos una serie en el establecimiento
        $st = $pdo->prepare(
            "SELECT s.id_tipo_doc, t.descripcion, COUNT(*) AS series_count
               FROM serie_docs s
               JOIN tipo_docs t ON t.id_tipo_doc = s.id_tipo_doc
              WHERE s.id_establecimiento = ?
                AND s.id_tipo_doc IN ('NV', 'FA', 'BO')
              GROUP BY s.id_tipo_doc, t.descripcion
              ORDER BY FIELD(s.id_tipo_doc, 'NV', 'FA', 'BO')"
        );
        $st->execute([$idEst]);
        $rows = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $idTipo = (string) $r['id_tipo_doc'];
            $tipoVenta = match ($idTipo) {
                'FA' => 'factura',
                'BO' => 'boleta',
                default => 'nota_venta',
            };
            $descripcion = trim((string) ($r['descripcion'] ?? ''));
            $labelCorto = match ($idTipo) {
                'FA' => 'Factura',
                'BO' => 'Boleta',
                default => 'Nota de venta',
            };
            $rows[] = [
                'tipo_documento' => $tipoVenta,
                'id_tipo_doc' => $idTipo,
                'label' => $descripcion !== '' ? $descripcion : $labelCorto,
                'descripcion' => $descripcion !== '' ? $descripcion : $labelCorto,
                'series_count' => (int) ($r['series_count'] ?? 0),
            ];
        }

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'id_establecimiento' => $idEst,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'series') {
        $idEst = ventas_resolver_establecimiento($pdo);
        if ($idEst <= 0) {
            echo json_encode([
                'ok' => true,
                'data' => [],
                'msg' => 'Seleccione un establecimiento en el menú lateral.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $tipo = trim((string) ($_GET['tipo_documento'] ?? ''));
        if (!in_array($tipo, ['nota_venta', 'factura', 'boleta'], true)) {
            echo json_encode(['ok' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        [, , $idTipoDoc] = ventas_map_tipo($tipo);

        $st = $pdo->prepare(
            "SELECT s.id_serie, s.serie_doc AS serie, s.correlativo, s.id_tipo_doc,
                    t.descripcion AS tipo_nombre
               FROM serie_docs s
               JOIN tipo_docs t ON t.id_tipo_doc = s.id_tipo_doc
              WHERE s.id_establecimiento = ? AND s.id_tipo_doc = ?
              ORDER BY s.serie_doc ASC"
        );
        $st->execute([$idEst, $idTipoDoc]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'id_establecimiento' => $idEst,
            'id_tipo_doc' => $idTipoDoc,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $q = trim((string) ($_GET['q'] ?? ''));
        $tipo = trim((string) ($_GET['tipo_documento'] ?? ''));
        $ambito = trim((string) ($_GET['ambito'] ?? ''));
        if (!in_array($ambito, ['cpe', 'interna'], true)) {
            $ambito = '';
        }
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $sunat = trim((string) ($_GET['sunat_estado'] ?? ''));
        $fechaIni = trim((string) ($_GET['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($_GET['fecha_fin'] ?? ''));
        $idEst = ventas_resolver_establecimiento($pdo);

        $where = ['1=1'];
        $params = [];
        if ($idEst > 0) {
            $where[] = 'v.id_establecimiento = ?';
            $params[] = $idEst;
        }
        if ($q !== '') {
            $where[] = '(v.cliente_razon_social LIKE ? OR v.cliente_numero_doc LIKE ? OR CONCAT(v.serie, "-", v.numero) LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($ambito === 'cpe') {
            if (in_array($tipo, ['factura', 'boleta'], true)) {
                $where[] = 'v.tipo_documento = ?';
                $params[] = $tipo;
            } else {
                $where[] = "v.tipo_documento IN ('factura', 'boleta')";
            }
        } elseif ($ambito === 'interna') {
            $where[] = "v.tipo_documento = 'nota_venta'";
        } elseif (in_array($tipo, ['nota_venta', 'factura', 'boleta'], true)) {
            $where[] = 'v.tipo_documento = ?';
            $params[] = $tipo;
        }
        if (in_array($estado, ['borrador', 'registrado', 'anulado'], true)) {
            $where[] = 'v.estado = ?';
            $params[] = $estado;
        }
        if ($sunat !== '') {
            $where[] = 'v.sunat_estado = ?';
            $params[] = $sunat;
        }
        if ($fechaIni !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaIni)) {
            $where[] = 'v.fecha_emision >= ?';
            $params[] = $fechaIni;
        }
        if ($fechaFin !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
            $where[] = 'v.fecha_emision <= ?';
            $params[] = $fechaFin;
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $stCount = $pdo->prepare('SELECT COUNT(*) FROM ventas v' . $whereSql);
        $stCount->execute($params);
        $meta = admin_pagination_meta($page, $per, (int) $stCount->fetchColumn());

        $sortCol = (string) ($_GET['sort'] ?? 'fecha_emision');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowed = [
            'fecha_emision' => 'v.fecha_emision',
            'cliente_razon_social' => 'v.cliente_razon_social',
            'tipo_documento' => 'v.tipo_documento',
            'total' => 'v.total',
            'saldo_pendiente' => 'v.saldo_pendiente',
            'id_venta' => 'v.id_venta',
        ];
        if (!isset($allowed[$sortCol])) {
            $sortCol = 'fecha_emision';
        }
        $sortDir = $sortDir === 'ASC' ? 'ASC' : 'DESC';

        $sql = 'SELECT v.id_venta, v.tipo_documento, v.codigo_tipo_documento, v.serie, v.numero,
                       v.cliente_razon_social, v.cliente_numero_doc, v.fecha_emision,
                       v.condicion_pago, v.total, v.saldo_pendiente, v.estado, v.sunat_estado,
                       v.external_id, v.link_xml, v.link_pdf, v.link_cdr, v.fp_number,
                       v.id_establecimiento
                  FROM ventas v'
            . $whereSql
            . ' ORDER BY ' . $allowed[$sortCol] . ' ' . $sortDir . ', v.id_venta DESC'
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM ventas WHERE id_venta = ? LIMIT 1');
        $st->execute([$id]);
        $venta = $st->fetch(PDO::FETCH_ASSOC);
        if (!$venta) {
            admin_api_deny(404, 'Venta no encontrada');
        }
        $stD = $pdo->prepare('SELECT * FROM ventas_detalle WHERE id_venta = ? ORDER BY id_detalle ASC');
        $stD->execute([$id]);
        $venta['detalle'] = $stD->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $venta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'buscar_productos') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $where = "WHERE p.estado = 'activo'";
        if ($q !== '') {
            $where .= ' AND (p.nombre LIKE ? OR p.id_interno LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $sql = "SELECT p.id_producto, p.nombre, p.precio, p.id_interno, p.stock,
                       u.simbolo AS unidad_simbolo, u.descripcion AS unidad_descripcion
                  FROM producto p
                  LEFT JOIN unidad_medida u ON u.id_medida = p.id_medida
                  $where
                  ORDER BY p.nombre ASC
                  LIMIT 30";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'buscar_clientes') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['ok' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $like = '%' . $q . '%';
        $st = $pdo->prepare(
            "SELECT id_cliente, dni_ruc, nombres_razon, celular, email, direccion_frecuente
               FROM clientes
              WHERE dni_ruc LIKE ? OR nombres_razon LIKE ? OR email LIKE ?
              ORDER BY nombres_razon ASC
              LIMIT 20"
        );
        $st->execute([$like, $like, $like]);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar_cliente_rapido') {
        $doc = preg_replace('/\D+/', '', (string) ($_POST['dni_ruc'] ?? '')) ?? '';
        $nombre = trim((string) ($_POST['nombres_razon'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $celular = trim((string) ($_POST['celular'] ?? ''));
        $direccion = trim((string) ($_POST['direccion'] ?? $_POST['direccion_frecuente'] ?? ''));
        if ($doc === '' || $nombre === '') {
            throw new Exception('Documento y nombre del cliente son obligatorios.');
        }
        $st = $pdo->prepare('SELECT id_cliente FROM clientes WHERE dni_ruc = ? LIMIT 1');
        $st->execute([$doc]);
        $existente = $st->fetchColumn();
        if ($existente) {
            $id = (int) $existente;
            $pdo->prepare(
                'UPDATE clientes SET nombres_razon = ?,
                 email = COALESCE(NULLIF(?, ""), email),
                 celular = COALESCE(NULLIF(?, ""), celular),
                 direccion_frecuente = COALESCE(NULLIF(?, ""), direccion_frecuente)
                 WHERE id_cliente = ?'
            )->execute([$nombre, $email, $celular, $direccion, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO clientes (dni_ruc, nombres_razon, celular, email, direccion_frecuente)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $doc,
                $nombre,
                $celular !== '' ? $celular : null,
                $email !== '' ? $email : null,
                $direccion !== '' ? $direccion : null,
            ]);
            $id = (int) $pdo->lastInsertId();
        }
        $st = $pdo->prepare(
            'SELECT id_cliente, dni_ruc, nombres_razon, celular, email, direccion_frecuente
               FROM clientes WHERE id_cliente = ?'
        );
        $st->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Cliente guardado', 'data' => $st->fetch(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar') {
        $rawItems = $_POST['items'] ?? '[]';
        if (is_string($rawItems)) {
            $items = json_decode($rawItems, true);
        } else {
            $items = $rawItems;
        }
        if (!is_array($items) || $items === []) {
            throw new Exception('Agregue al menos un producto.');
        }

        $tipoIn = trim((string) ($_POST['tipo_documento'] ?? 'nota_venta'));
        if (!in_array($tipoIn, ['nota_venta', 'factura', 'boleta'], true)) {
            throw new Exception('Tipo de documento inválido.');
        }
        [$tipoDoc, $codigoTipo, $idTipoDocSerie] = ventas_map_tipo($tipoIn);

        $idEstablecimiento = ventas_resolver_establecimiento($pdo);
        if ($idEstablecimiento <= 0) {
            throw new Exception('Seleccione un establecimiento en el menú lateral.');
        }

        $serie = strtoupper(trim((string) ($_POST['serie'] ?? '')));
        if ($serie === '') {
            throw new Exception('Seleccione la serie. Si no aparece ninguna, agréguela en Establecimientos → Series.');
        }

        $clienteTipoDoc = trim((string) ($_POST['cliente_tipo_doc'] ?? '1'));
        $clienteNumero = preg_replace('/\D+/', '', (string) ($_POST['cliente_numero_doc'] ?? '')) ?? '';
        $clienteRazon = trim((string) ($_POST['cliente_razon_social'] ?? ''));
        $clienteDir = trim((string) ($_POST['cliente_direccion'] ?? ''));
        $clienteEmail = trim((string) ($_POST['cliente_email'] ?? ''));
        $idCliente = (int) ($_POST['id_cliente'] ?? 0);

        if ($clienteRazon === '' || $clienteNumero === '') {
            throw new Exception('Indique cliente (documento y nombre).');
        }
        $errCli = ventas_tipo_doc_cliente_ok($clienteTipoDoc, $tipoDoc, $clienteNumero);
        if ($errCli !== null) {
            throw new Exception($errCli);
        }

        $fechaEmision = trim((string) ($_POST['fecha_emision'] ?? date('Y-m-d')));
        $fechaVenc = trim((string) ($_POST['fecha_vencimiento'] ?? $fechaEmision));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEmision)) {
            throw new Exception('Fecha de emisión inválida.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVenc)) {
            $fechaVenc = $fechaEmision;
        }

        $condicion = trim((string) ($_POST['condicion_pago'] ?? 'contado'));
        if (!in_array($condicion, ['contado', 'credito'], true)) {
            $condicion = 'contado';
        }
        $metodoPago = strtolower(trim((string) ($_POST['metodo_pago'] ?? 'efectivo')));
        if (!in_array($metodoPago, ['efectivo', 'yape', 'plin', 'transferencia'], true)) {
            $metodoPago = 'efectivo';
        }

        $obs = trim((string) ($_POST['observaciones'] ?? ''));
        $calc = ventas_calcular_totales($items);
        if ($calc['lines'] === []) {
            throw new Exception('Ítems inválidos.');
        }

        $idUsuario = resolveSessionUserId($_SESSION['usuario'] ?? []);

        if ($condicion === 'contado') {
            $cajaAbierta = caja_obtener_aperturada($pdo, $idUsuario);
            if ($cajaAbierta === null) {
                throw new Exception('Debe aperturar caja para registrar una venta al contado.');
            }
        }

        $pdo->beginTransaction();
        try {
            $folio = ventas_siguiente_numero($pdo, $idEstablecimiento, $idTipoDocSerie, $serie);
            if ($folio === null) {
                throw new Exception(
                    'La serie «' . $serie . '» no está registrada en este establecimiento para el tipo de documento. '
                    . 'Agrégela en Establecimientos → Series.'
                );
            }

            $saldo = $condicion === 'credito' ? $calc['total'] : 0.0;
            $sunatEstado = ($tipoDoc === 'nota_venta') ? 'no_aplica' : 'pendiente';
            $idAfiliadoVenta = (int) ($_POST['id_afiliado'] ?? 0);
            $idSuscripcionVenta = (int) ($_POST['id_suscripcion'] ?? 0);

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
                    ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    \'registrado\', ?, ?, ?, NOW()
                 )'
            );
            $ins->execute([
                $idEstablecimiento,
                $tipoDoc,
                $codigoTipo,
                $folio['serie'],
                $folio['numero'],
                $idCliente > 0 ? $idCliente : null,
                $idAfiliadoVenta > 0 ? $idAfiliadoVenta : null,
                $idSuscripcionVenta > 0 ? $idSuscripcionVenta : null,
                $clienteTipoDoc,
                $clienteNumero,
                $clienteRazon,
                $clienteDir !== '' ? $clienteDir : null,
                $clienteEmail !== '' ? $clienteEmail : null,
                $fechaEmision,
                $fechaVenc,
                $condicion,
                $condicion === 'contado' ? $metodoPago : null,
                $calc['total_gravadas'],
                $calc['total_exoneradas'],
                $calc['total_inafectas'],
                $calc['total_igv'],
                $calc['total'],
                $saldo,
                $sunatEstado,
                $idUsuario > 0 ? $idUsuario : null,
                $obs !== '' ? $obs : null,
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
                $unidad = strtoupper(trim((string) ($line['unidad_medida'] ?? 'NIU')));
                if ($unidad === '') {
                    $unidad = 'NIU';
                }
                $insD->execute([
                    $idVenta,
                    !empty($line['id_producto']) ? (int) $line['id_producto'] : null,
                    (string) ($line['codigo_interno'] ?? ''),
                    (string) ($line['descripcion'] ?? ''),
                    $unidad,
                    $line['cantidad'],
                    $line['valor_unitario'],
                    $line['precio_unitario'],
                    $line['codigo_tipo_afectacion_igv'],
                    $line['porcentaje_igv'],
                    $line['total_base_igv'],
                    $line['total_igv'],
                    $line['total_impuestos'],
                    $line['total_valor_item'],
                    $line['total_item'],
                ]);
            }

            $cajaRes = null;
            if ($condicion === 'contado') {
                $docRef = $folio['serie'] . '-' . str_pad((string) $folio['numero'], 8, '0', STR_PAD_LEFT);
                $cajaRes = caja_registrar_ingreso_venta(
                    $pdo,
                    $idVenta,
                    $calc['total'],
                    $metodoPago,
                    $docRef,
                    $idUsuario,
                    'Cobro venta ' . $docRef,
                    true
                );
                if (!$cajaRes['ok']) {
                    throw new Exception($cajaRes['msg']);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $folioSerie = $folio['serie'] ?? $serie;
        $folioNumero = (int) ($folio['numero'] ?? 0);
        $msgOk = 'Venta registrada: ' . $folioSerie . '-' . str_pad((string) $folioNumero, 4, '0', STR_PAD_LEFT);
        if (is_array($cajaRes) && !empty($cajaRes['id_movimiento'])) {
            $msgOk .= '. Ingreso en caja #' . (int) ($cajaRes['id_caja'] ?? 0);
        } elseif (is_array($cajaRes) && !empty($cajaRes['ok']) && $condicion === 'contado') {
            $msgOk .= '. ' . (string) ($cajaRes['msg'] ?? 'Cobro registrado en caja');
        }

        echo json_encode([
            'ok' => true,
            'msg' => $msgOk,
            'data' => [
                'id_venta' => $idVenta,
                'serie' => $folioSerie,
                'numero' => $folioNumero,
                'tipo_documento' => $tipoDoc,
                'total' => $calc['total'],
                'saldo_pendiente' => $saldo,
                'id_caja' => is_array($cajaRes) ? ($cajaRes['id_caja'] ?? null) : null,
                'id_movimiento_caja' => is_array($cajaRes) ? ($cajaRes['id_movimiento'] ?? null) : null,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'enviar_sunat') {
        $id = (int) ($_POST['id_venta'] ?? $_GET['id_venta'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM ventas WHERE id_venta = ? LIMIT 1');
        $st->execute([$id]);
        $venta = $st->fetch(PDO::FETCH_ASSOC);
        if (!$venta) {
            throw new Exception('Venta no encontrada.');
        }
        if ($venta['estado'] === 'anulado') {
            throw new Exception('La venta está anulada.');
        }
        if ($venta['tipo_documento'] === 'nota_venta') {
            throw new Exception('Las notas de venta no se envían a SUNAT.');
        }
        if (($venta['sunat_estado'] ?? '') === 'aceptado' && !empty($venta['external_id'])) {
            throw new Exception('El comprobante ya fue aceptado por SUNAT.');
        }

        $stD = $pdo->prepare('SELECT * FROM ventas_detalle WHERE id_venta = ? ORDER BY id_detalle');
        $stD->execute([$id]);
        $detalle = $stD->fetchAll(PDO::FETCH_ASSOC);
        if ($detalle === []) {
            throw new Exception('La venta no tiene detalle.');
        }

        if (!facturadorpro_configurado()) {
            throw new Exception('Configure Facturador PRO en Configuración → Facturador PRO (URL y token).');
        }

        // Si ya tiene external_id, intentar reenvío; si no, crear documento
        if (!empty($venta['external_id']) && ($venta['sunat_estado'] ?? '') === 'enviado') {
            $apiRes = facturadorpro_enviar_sunat((string) $venta['external_id']);
        } else {
            $payload = facturadorpro_map_venta_payload($venta, $detalle);
            // "#" deja que el Facturador PRO asigne el correlativo de su serie
            $payload['numero_documento'] = '#';
            $apiRes = facturadorpro_crear_documento($payload);
        }

        if (!$apiRes['ok']) {
            $pdo->prepare(
                "UPDATE ventas SET sunat_estado = 'rechazado', fp_response_json = ? WHERE id_venta = ?"
            )->execute([
                json_encode($apiRes, JSON_UNESCAPED_UNICODE),
                $id,
            ]);
            throw new Exception($apiRes['msg'] ?? 'Error al enviar a SUNAT');
        }

        $extra = facturadorpro_extraer_respuesta($apiRes);
        $pdo->prepare(
            'UPDATE ventas SET
                sunat_estado = ?,
                external_id = COALESCE(?, external_id),
                fp_number = COALESCE(?, fp_number),
                fp_filename = COALESCE(?, fp_filename),
                link_xml = COALESCE(?, link_xml),
                link_pdf = COALESCE(?, link_pdf),
                link_cdr = COALESCE(?, link_cdr),
                fp_response_json = ?,
                enviado_sunat_at = NOW()
             WHERE id_venta = ?'
        )->execute([
            $extra['sunat_estado'],
            $extra['external_id'],
            $extra['fp_number'],
            $extra['fp_filename'],
            $extra['link_xml'],
            $extra['link_pdf'],
            $extra['link_cdr'],
            json_encode($apiRes['data'] ?? $apiRes, JSON_UNESCAPED_UNICODE),
            $id,
        ]);

        echo json_encode([
            'ok' => true,
            'msg' => $extra['message'] !== '' ? $extra['message'] : 'Comprobante enviado a SUNAT',
            'data' => [
                'id_venta' => $id,
                'sunat_estado' => $extra['sunat_estado'],
                'external_id' => $extra['external_id'],
                'link_pdf' => $extra['link_pdf'],
                'link_xml' => $extra['link_xml'],
                'link_cdr' => $extra['link_cdr'],
                'fp_number' => $extra['fp_number'],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'consultar_estado') {
        $id = (int) ($_POST['id_venta'] ?? $_GET['id_venta'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM ventas WHERE id_venta = ? LIMIT 1');
        $st->execute([$id]);
        $venta = $st->fetch(PDO::FETCH_ASSOC);
        if (!$venta) {
            throw new Exception('Venta no encontrada.');
        }
        if ($venta['tipo_documento'] === 'nota_venta') {
            throw new Exception('Las notas de venta no se consultan en Facturador PRO.');
        }
        $serie = strtoupper(trim((string) ($venta['serie'] ?? '')));
        $numero = (int) ($venta['numero'] ?? 0);
        $fpNumber = trim((string) ($venta['fp_number'] ?? ''));
        $externalId = trim((string) ($venta['external_id'] ?? ''));
        if ($serie === '' || $numero <= 0) {
            throw new Exception('El comprobante no tiene serie/número para consultar.');
        }
        if ($externalId === '' && $fpNumber === '') {
            throw new Exception('El comprobante aún no está registrado en Facturador PRO. Envíelo primero.');
        }
        if (!facturadorpro_configurado()) {
            throw new Exception('Configure Facturador PRO en Configuración → Facturador PRO (URL y token).');
        }

        $apiRes = facturadorpro_consultar_estado($serie, $numero, $fpNumber !== '' ? $fpNumber : null);
        if (!$apiRes['ok']) {
            $pdo->prepare(
                'UPDATE ventas SET fp_response_json = ? WHERE id_venta = ?'
            )->execute([
                json_encode($apiRes, JSON_UNESCAPED_UNICODE),
                $id,
            ]);
            throw new Exception($apiRes['msg'] ?? 'No se pudo consultar el estado');
        }

        $extra = facturadorpro_extraer_respuesta($apiRes);
        $pdo->prepare(
            'UPDATE ventas SET
                sunat_estado = ?,
                external_id = COALESCE(?, external_id),
                fp_number = COALESCE(?, fp_number),
                fp_filename = COALESCE(?, fp_filename),
                link_xml = COALESCE(?, link_xml),
                link_pdf = COALESCE(?, link_pdf),
                link_cdr = COALESCE(?, link_cdr),
                fp_response_json = ?
             WHERE id_venta = ?'
        )->execute([
            $extra['sunat_estado'],
            $extra['external_id'],
            $extra['fp_number'],
            $extra['fp_filename'],
            $extra['link_xml'],
            $extra['link_pdf'],
            $extra['link_cdr'],
            json_encode($apiRes['data'] ?? $apiRes, JSON_UNESCAPED_UNICODE),
            $id,
        ]);

        $estadoLabel = $extra['state_description']
            ?: str_replace('_', ' ', $extra['sunat_estado']);
        $msgOut = 'Estado en Facturador PRO: ' . $estadoLabel;

        echo json_encode([
            'ok' => true,
            'msg' => $msgOut,
            'data' => [
                'id_venta' => $id,
                'sunat_estado' => $extra['sunat_estado'],
                'state_type_id' => $extra['state_type_id'],
                'state_description' => $extra['state_description'],
                'external_id' => $extra['external_id'] ?: $externalId,
                'link_pdf' => $extra['link_pdf'],
                'link_xml' => $extra['link_xml'],
                'link_cdr' => $extra['link_cdr'],
                'fp_number' => $extra['fp_number'],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'anular') {
        $id = (int) ($_POST['id_venta'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM ventas WHERE id_venta = ? LIMIT 1');
        $st->execute([$id]);
        $venta = $st->fetch(PDO::FETCH_ASSOC);
        if (!$venta) {
            throw new Exception('Venta no encontrada.');
        }
        if ($venta['estado'] === 'anulado') {
            throw new Exception('La venta ya está anulada.');
        }
        if (!empty($venta['external_id']) && in_array($venta['sunat_estado'], ['aceptado', 'enviado'], true)) {
            throw new Exception('No se puede anular localmente un comprobante ya enviado a SUNAT. Use nota de crédito en el facturador.');
        }
        $pdo->prepare("UPDATE ventas SET estado = 'anulado' WHERE id_venta = ?")->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Venta anulada'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    if (!headers_sent()) {
        http_response_code(400);
    }
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
