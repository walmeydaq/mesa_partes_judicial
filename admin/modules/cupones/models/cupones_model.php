<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_cupon_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function cupones_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function cupones_post_float(string $key, float $default = 0.0): float
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    return (float) $_POST[$key];
}

function cupones_parse_usos_max(?string $raw): ?int
{
    if ($raw === null || trim($raw) === '') {
        return null;
    }
    $n = (int) $raw;
    return $n > 0 ? $n : null;
}

function cupones_parse_modulo(?string $raw): string
{
    $m = directorio_cupon_normalizar_modulo($raw);
    $rawNorm = strtolower(trim((string) $raw));
    if ($rawNorm === '' || !in_array($rawNorm, directorio_cupon_modulos_validos(), true)) {
        throw new RuntimeException('Selecciona el módulo donde se utilizará el cupón (Directorio o Comunidad)');
    }
    return $m;
}

function cupones_parse_fecha(?string $raw): ?string
{
    $raw = trim((string) $raw);
    if ($raw === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
        return null;
    }
    return $raw;
}

function cupones_validar_valor(string $tipo, float $valor): void
{
    if ($valor < 0) {
        throw new RuntimeException('El valor del descuento no puede ser negativo');
    }
    if ($tipo === 'porcentaje' && $valor > 100) {
        throw new RuntimeException('El porcentaje no puede superar 100');
    }
}

try {
    if ($action === 'listar') {
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $modulo = trim((string) ($_GET['modulo'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_creacion');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'codigo' => 'codigo',
            'modulo' => 'modulo',
            'tipo_descuento' => 'tipo_descuento',
            'valor' => 'valor',
            'lote' => 'lote',
            'estado' => 'estado',
            'fecha_creacion' => 'fecha_creacion',
            'id_cupon' => 'id_cupon',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_creacion';
        }
        $orderCol = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(codigo LIKE ? OR IFNULL(lote, \'\') LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($estado === 'activo' || $estado === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estado;
        }
        if ($tipo === 'porcentaje' || $tipo === 'monto_fijo') {
            $where[] = 'tipo_descuento = ?';
            $params[] = $tipo;
        }
        if (in_array($modulo, directorio_cupon_modulos_validos(), true)) {
            $where[] = 'modulo = ?';
            $params[] = $modulo;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_cupon' . $whereSql);
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $whereC = [];
        $paramsC = [];
        if ($q !== '') {
            $whereC[] = '(c.codigo LIKE ? OR IFNULL(c.lote, \'\') LIKE ?)';
            $paramsC[] = '%' . $q . '%';
            $paramsC[] = '%' . $q . '%';
        }
        if ($estado === 'activo' || $estado === 'inactivo') {
            $whereC[] = 'c.estado = ?';
            $paramsC[] = $estado;
        }
        if ($tipo === 'porcentaje' || $tipo === 'monto_fijo') {
            $whereC[] = 'c.tipo_descuento = ?';
            $paramsC[] = $tipo;
        }
        if (in_array($modulo, directorio_cupon_modulos_validos(), true)) {
            $whereC[] = 'c.modulo = ?';
            $paramsC[] = $modulo;
        }
        $whereCSql = $whereC !== [] ? ' WHERE ' . implode(' AND ', $whereC) : '';

        $st = $pdo->prepare(
            'SELECT c.*,
                    TRIM(CONCAT(IFNULL(u.nombres, \'\'), \' \', IFNULL(u.apellidos, \'\'))) AS dest_nombre,
                    u.whatsapp AS dest_whatsapp,
                    u.telefono AS dest_telefono
             FROM directorio_cupon c
             LEFT JOIN directorio_cupon_solicitud s ON s.id_cupon = c.id_cupon
             LEFT JOIN usuario u ON u.id_usuario = s.id_usuario'
            . $whereCSql
            . ' ORDER BY c.' . $orderCol . ' ' . $sortDir . ', c.id_cupon DESC'
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($paramsC);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM directorio_cupon WHERE id_cupon = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            admin_api_deny(404, 'Cupón no encontrado');
        }
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'historial') {
        $id = (int) ($_GET['id'] ?? $_GET['id_cupon'] ?? 0);
        if ($id <= 0) {
            admin_api_deny(400, 'ID inválido');
        }
        $stCup = $pdo->prepare('SELECT id_cupon, codigo, modulo FROM directorio_cupon WHERE id_cupon = ? LIMIT 1');
        $stCup->execute([$id]);
        $cupon = $stCup->fetch(PDO::FETCH_ASSOC);
        if (!$cupon) {
            admin_api_deny(404, 'Cupón no encontrado');
        }

        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $stCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_cupon_uso WHERE id_cupon = ?');
        $stCount->execute([$id]);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $st = $pdo->prepare(
            'SELECT u.id_uso, u.modulo, u.id_usuario, u.ref_tipo, u.ref_id, u.detalle,
                    u.precio_lista, u.descuento, u.importe_cobrar, u.fecha_uso,
                    TRIM(CONCAT(IFNULL(us.nombres, \'\'), \' \', IFNULL(us.apellidos, \'\'))) AS usuario_nombre,
                    us.email AS usuario_email
             FROM directorio_cupon_uso u
             LEFT JOIN usuario us ON us.id_usuario = u.id_usuario
             WHERE u.id_cupon = ?
             ORDER BY u.fecha_uso DESC, u.id_uso DESC
             LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute([$id]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        echo json_encode([
            'ok' => true,
            'cupon' => $cupon,
            'data' => $rows,
            'pagination' => $meta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'generar_codigo') {
        $codigo = directorio_cupon_generar_codigo($pdo);
        echo json_encode(['ok' => true, 'codigo' => $codigo], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_cupon'] ?? 0);
        $tipo = cupones_post_str('tipo_descuento', 'porcentaje') ?? 'porcentaje';
        if ($tipo !== 'porcentaje' && $tipo !== 'monto_fijo') {
            $tipo = 'porcentaje';
        }
        $valor = cupones_post_float('valor', 0);
        cupones_validar_valor($tipo, $valor);
        $estado = (cupones_post_str('estado', 'activo') === 'inactivo') ? 'inactivo' : 'activo';
        $modulo = cupones_parse_modulo(cupones_post_str('modulo'));
        $fechaInicio = cupones_parse_fecha(cupones_post_str('fecha_inicio'));
        $fechaFin = cupones_parse_fecha(cupones_post_str('fecha_fin'));
        $usosMax = cupones_parse_usos_max(cupones_post_str('usos_max'));

        $codigoRaw = cupones_post_str('codigo');
        $codigo = $codigoRaw !== null ? directorio_cupon_normalizar_codigo($codigoRaw) : '';
        if ($codigo === '') {
            $codigo = directorio_cupon_generar_codigo($pdo);
        }
        if (strlen($codigo) !== 6) {
            throw new RuntimeException('El código debe tener 6 caracteres (letras y/o números)');
        }

        $stDup = $pdo->prepare('SELECT id_cupon FROM directorio_cupon WHERE codigo = ? AND id_cupon <> ? LIMIT 1');
        $stDup->execute([$codigo, $id]);
        if ($stDup->fetchColumn()) {
            throw new RuntimeException('Ese código ya está en uso');
        }

        if ($id > 0) {
            $pdo->prepare(
                'UPDATE directorio_cupon
                 SET codigo = ?, tipo_descuento = ?, valor = ?, fecha_inicio = ?, fecha_fin = ?,
                     usos_max = ?, estado = ?, modulo = ?
                 WHERE id_cupon = ?'
            )->execute([$codigo, $tipo, $valor, $fechaInicio, $fechaFin, $usosMax, $estado, $modulo, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO directorio_cupon
                 (codigo, tipo_descuento, valor, fecha_inicio, fecha_fin, usos_max, usos_actuales, estado, modulo, lote)
                 VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, NULL)'
            )->execute([$codigo, $tipo, $valor, $fechaInicio, $fechaFin, $usosMax, $estado, $modulo]);
            $id = (int) $pdo->lastInsertId();
        }

        echo json_encode(['ok' => true, 'msg' => 'Cupón guardado', 'id_cupon' => $id, 'codigo' => $codigo], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'crear_masivos' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $cantidad = max(1, min(500, (int) ($_POST['cantidad'] ?? 0)));
        $tipo = cupones_post_str('tipo_descuento', 'porcentaje') ?? 'porcentaje';
        if ($tipo !== 'porcentaje' && $tipo !== 'monto_fijo') {
            $tipo = 'porcentaje';
        }
        $valor = cupones_post_float('valor', 0);
        cupones_validar_valor($tipo, $valor);
        $modulo = cupones_parse_modulo(cupones_post_str('modulo'));
        $fechaInicio = cupones_parse_fecha(cupones_post_str('fecha_inicio'));
        $fechaFin = cupones_parse_fecha(cupones_post_str('fecha_fin'));
        $usosMax = cupones_parse_usos_max(cupones_post_str('usos_max'));
        $lote = 'L' . (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('YmdHis');

        $ins = $pdo->prepare(
            'INSERT INTO directorio_cupon
             (codigo, tipo_descuento, valor, fecha_inicio, fecha_fin, usos_max, usos_actuales, estado, modulo, lote)
             VALUES (?, ?, ?, ?, ?, ?, 0, \'activo\', ?, ?)'
        );

        $codigos = [];
        $pdo->beginTransaction();
        try {
            for ($i = 0; $i < $cantidad; $i++) {
                $codigo = directorio_cupon_generar_codigo($pdo);
                $ins->execute([$codigo, $tipo, $valor, $fechaInicio, $fechaFin, $usosMax, $modulo, $lote]);
                $codigos[] = $codigo;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode([
            'ok' => true,
            'msg' => 'Se generaron ' . count($codigos) . ' cupones',
            'lote' => $lote,
            'codigos' => $codigos,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_cupon'] ?? 0);
        if ($id <= 0) {
            admin_api_deny(400, 'ID inválido');
        }
        $pdo->prepare('DELETE FROM directorio_cupon WHERE id_cupon = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Cupón eliminado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'solicitudes_listar') {
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? 'pendiente'));
        $modulo = trim((string) ($_GET['modulo'] ?? ''));

        $where = [];
        $params = [];
        if (in_array($estado, ['pendiente', 'aprobada', 'rechazada'], true)) {
            $where[] = 's.estado = ?';
            $params[] = $estado;
        }
        if (in_array($modulo, directorio_cupon_modulos_validos(), true)) {
            $where[] = 's.modulo = ?';
            $params[] = $modulo;
        }
        if ($q !== '') {
            $where[] = '(u.email LIKE ? OR u.nombres LIKE ? OR u.apellidos LIKE ? OR CONCAT(IFNULL(u.nombres,\'\'), \' \', IFNULL(u.apellidos,\'\')) LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = $where !== [] ? (' WHERE ' . implode(' AND ', $where)) : '';

        $stCount = $pdo->prepare(
            'SELECT COUNT(*) FROM directorio_cupon_solicitud s
             INNER JOIN usuario u ON u.id_usuario = s.id_usuario' . $whereSql
        );
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $st = $pdo->prepare(
            'SELECT s.id_solicitud, s.id_usuario, s.modulo, s.estado, s.mensaje, s.nota_admin,
                    s.id_cupon, s.fecha_solicitud, s.fecha_resolucion,
                    TRIM(CONCAT(IFNULL(u.nombres, \'\'), \' \', IFNULL(u.apellidos, \'\'))) AS usuario_nombre,
                    u.email, u.whatsapp, u.telefono,
                    c.codigo AS cupon_codigo, c.tipo_descuento AS cupon_tipo, c.valor AS cupon_valor
             FROM directorio_cupon_solicitud s
             INNER JOIN usuario u ON u.id_usuario = s.id_usuario
             LEFT JOIN directorio_cupon c ON c.id_cupon = s.id_cupon'
            . $whereSql
            . ' ORDER BY s.fecha_solicitud DESC, s.id_solicitud DESC
             LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $pendientes = (int) $pdo->query(
            "SELECT COUNT(*) FROM directorio_cupon_solicitud WHERE estado = 'pendiente'"
        )->fetchColumn();

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'pagination' => $meta,
            'conteos' => ['pendientes' => $pendientes],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'solicitud_resolver' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idSol = (int) ($_POST['id_solicitud'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        $nota = cupones_post_str('nota_admin');
        $idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
        $res = directorio_cupon_solicitud_resolver($pdo, $idSol, $estado, $idAdmin, $nota);
        if (!$res['ok']) {
            admin_api_deny(400, $res['msg']);
        }
        echo json_encode(['ok' => true, 'msg' => $res['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'opciones_solicitud') {
        require_once __DIR__ . '/../../../../includes/comunidad_helper.php';
        $st = $pdo->query(
            "SELECT id_plan, nombre, precio_mensual, precio_trimestral, precio_anual
             FROM directorio_plan
             WHERE estado = 'activo'
             ORDER BY orden ASC, id_plan ASC"
        );
        $planes = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $cfg = comunidad_config($pdo);
        echo json_encode([
            'ok' => true,
            'planes' => $planes,
            'comunidad' => [
                'precio_mensual' => (float) ($cfg['precio_mensual'] ?? 0),
                'precio_anual' => (float) ($cfg['precio_anual'] ?? 0),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'solicitud_aprobar_generar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idSol = (int) ($_POST['id_solicitud'] ?? 0);
        $idPlan = (int) ($_POST['id_plan'] ?? 0);
        $periodo = cupones_post_str('periodo');
        $idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
        $res = directorio_cupon_solicitud_aprobar_y_generar(
            $pdo,
            $idSol,
            $idAdmin,
            $idPlan > 0 ? $idPlan : null,
            $periodo
        );
        if (!$res['ok']) {
            admin_api_deny(400, $res['msg']);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Compatibilidad: redirige al flujo con plan/periodo
    if ($action === 'solicitud_generar_cupon' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idSol = (int) ($_POST['id_solicitud'] ?? 0);
        $idPlan = (int) ($_POST['id_plan'] ?? 0);
        $periodo = cupones_post_str('periodo');
        $idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
        $res = directorio_cupon_solicitud_aprobar_y_generar(
            $pdo,
            $idSol,
            $idAdmin,
            $idPlan > 0 ? $idPlan : null,
            $periodo
        );
        if (!$res['ok']) {
            admin_api_deny(400, $res['msg']);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(500, $e->getMessage());
}
