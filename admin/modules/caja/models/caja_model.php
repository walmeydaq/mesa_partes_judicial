<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../includes/caja_access_helper.php';

admin_api_bootstrap([
    'auth' => 'menu',
    'menu_page' => 'caja',
]);

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
    $usuarioSesion = $_SESSION['usuario'];
    $rolSesion = (string) ($usuarioSesion['rol'] ?? '');
    $id_usuario_sesion = resolveSessionUserId($usuarioSesion);
    if ($id_usuario_sesion <= 0) {
        throw new Exception('Sesión inválida.');
    }
    $action = $_REQUEST['action'] ?? '';

    $cajaAbiertaUsuario = static function (PDO $pdo, int $idUsuario): ?array {
        $stmt = $pdo->prepare(
            "SELECT id_caja, fecha_apertura, saldo_inicial
             FROM cajas
             WHERE id_usuario = ? AND estado = 'aperturado'
             LIMIT 1"
        );
        $stmt->execute([$idUsuario]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    };

    $payloadCajaAbierta = static function (?array $cajaAbierta, ?float $saldoSugerido = null): array {
        $payload = [
            'mi_caja_abierta' => $cajaAbierta !== null,
            'id_caja_abierta' => $cajaAbierta ? (int) $cajaAbierta['id_caja'] : null,
        ];
        if ($cajaAbierta === null && $saldoSugerido !== null) {
            $payload['saldo_inicial_sugerido'] = round($saldoSugerido, 2);
        }
        return $payload;
    };

    if ($action === 'check_caja_abierta') {
        $abierta = $cajaAbiertaUsuario($pdo, $id_usuario_sesion);
        $saldoSugerido = $abierta === null
            ? cajaSaldoCajaAnterior($pdo, $id_usuario_sesion)
            : null;
        ob_clean();
        echo json_encode(array_merge(['ok' => true], $payloadCajaAbierta($abierta, $saldoSugerido)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list_cajas') {
        require_once __DIR__ . '/../../../includes/pagination_helper.php';
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? null;
        if ($requestedPer === null || $requestedPer === '') {
            $requestedPer = $_GET['limit'] ?? null;
        }
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $desde = trim((string) ($_GET['desde'] ?? ''));
        $hasta = trim((string) ($_GET['hasta'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? 'aperturado'));
        if (!in_array($estado, ['aperturado', 'cerrado', ''], true)) {
            $estado = 'aperturado';
        }
        if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = '';
        }
        if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $hasta = '';
        }
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_apertura');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_caja' => 'c.id_caja',
            'fecha_apertura' => 'c.fecha_apertura',
            'usuario_nombre' => 'u.nombres',
            'saldo_inicial' => 'c.saldo_inicial',
            't_ingresos' => 't_ingresos',
            't_egresos' => 't_egresos',
            'saldo_actual' => 'saldo_actual',
            'estado' => 'c.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_apertura';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }
        $orderBySql = $allowedSorts[$sortCol] . ' ' . $sortDir;

        $where = ['1=1'];
        $countParams = [];
        if ($estado !== '') {
            $where[] = 'c.estado = ?';
            $countParams[] = $estado;
        }
        if ($desde !== '') {
            $where[] = 'DATE(c.fecha_apertura) >= ?';
            $countParams[] = $desde;
        }
        if ($hasta !== '') {
            $where[] = 'DATE(c.fecha_apertura) <= ?';
            $countParams[] = $hasta;
        }
        if (!cajaUsuarioEsAdmin($rolSesion)) {
            $where[] = 'c.id_usuario = ?';
            $countParams[] = $id_usuario_sesion;
        }
        $baseFrom = 'FROM cajas c INNER JOIN usuario u ON c.id_usuario = u.id_usuario WHERE ' . implode(' AND ', $where);
        $stmtCount = $pdo->prepare("SELECT COUNT(*) " . $baseFrom);
        $stmtCount->execute($countParams);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT c.*, u.nombres as usuario_nombre,
                (SELECT COALESCE(SUM(monto), 0) FROM caja_movimientos WHERE id_caja = c.id_caja AND tipo='ingreso' AND estado_movimiento='activo') as t_ingresos,
                (SELECT COALESCE(SUM(monto), 0) FROM caja_movimientos WHERE id_caja = c.id_caja AND tipo='egreso' AND estado_movimiento='activo') as t_egresos,
                (c.saldo_inicial
                    + COALESCE((SELECT SUM(monto) FROM caja_movimientos WHERE id_caja = c.id_caja AND tipo='ingreso' AND estado_movimiento='activo'), 0)
                    - COALESCE((SELECT SUM(monto) FROM caja_movimientos WHERE id_caja = c.id_caja AND tipo='egreso' AND estado_movimiento='activo'), 0)
                ) AS saldo_actual
                " . $baseFrom . " ORDER BY $orderBySql
                LIMIT " . (int) $meta['per_page'] . " OFFSET " . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($countParams);
        $abierta = $cajaAbiertaUsuario($pdo, $id_usuario_sesion);
        ob_clean();
        echo json_encode(array_merge([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ], $payloadCajaAbierta($abierta)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_movimiento') {
        $idCajaMov = (int) ($_POST['id_caja'] ?? 0);
        if (!cajaUsuarioPuedeAccederCaja($pdo, $idCajaMov, $id_usuario_sesion, $rolSesion)) {
            throw new Exception('No autorizado para operar esta caja.');
        }
        $sql = "INSERT INTO caja_movimientos 
                (id_caja, tipo, id_movimiento_tipo, monto, id_metodo_pago, doc_referencia, fecha_operacion, origen, motivo, fecha_registro, estado_movimiento) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'caja', ?, NOW(), 'activo')";
        $pdo->prepare($sql)->execute([
            $_POST['id_caja'], $_POST['tipo'], $_POST['id_movimiento_tipo'], $_POST['monto'], 
            $_POST['id_metodo_pago'], $_POST['doc_referencia'] ?? '', $_POST['fecha_operacion'], $_POST['motivo'] ?? ''
        ]);
        ob_clean(); echo json_encode(['ok' => true, 'msg' => 'Movimiento registrado.']); exit;
    }

    if ($action === 'get_maestros') {
        $metodos = $pdo->query("SELECT * FROM metodos_pago")->fetchAll(PDO::FETCH_ASSOC);
        $motivos = $pdo->query("SELECT * FROM caja_movimientos_tipos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
        $abierta = $cajaAbiertaUsuario($pdo, $id_usuario_sesion);
        ob_clean();
        echo json_encode(array_merge([
            'ok' => true,
            'metodos' => $metodos,
            'motivos' => $motivos,
        ], $payloadCajaAbierta($abierta)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_tipo_mov') {
        if (!cajaUsuarioEsAdmin($rolSesion)) {
            throw new Exception('Solo el administrador puede configurar motivos.');
        }
        $sql = "INSERT INTO caja_movimientos_tipos (nombre, tipo) VALUES (?, ?)";
        $pdo->prepare($sql)->execute([$_POST['nombre'], $_POST['tipo']]);
        ob_clean(); echo json_encode(['ok' => true]); exit;
    }

    if ($action === 'delete_tipo_mov') {
        if (!cajaUsuarioEsAdmin($rolSesion)) {
            throw new Exception('Solo el administrador puede configurar motivos.');
        }
        $id = $_POST['id'];
        $pdo->prepare("DELETE FROM caja_movimientos_tipos WHERE id_movimiento_tipo = ?")->execute([$id]);
        ob_clean(); echo json_encode(['ok' => true]); exit;
    }

    if ($action === 'cerrar_caja') {
        $id = (int)$_POST['id_caja'];
        if (!cajaUsuarioPuedeAccederCaja($pdo, $id, $id_usuario_sesion, $rolSesion)) {
            throw new Exception('No autorizado para cerrar esta caja.');
        }

        $pdo->beginTransaction();
        try {
            $stmtCaja = $pdo->prepare('SELECT id_usuario, estado FROM cajas WHERE id_caja = ? FOR UPDATE');
            $stmtCaja->execute([$id]);
            $caja = $stmtCaja->fetch(PDO::FETCH_ASSOC);
            if (!$caja) {
                throw new Exception('Caja no encontrada.');
            }
            if ((string) ($caja['estado'] ?? '') !== 'aperturado') {
                throw new Exception('La caja ya está cerrada.');
            }

            $saldoFinal = cajaCalcularSaldoVivo($pdo, $id);
            $pdo->prepare(
                "UPDATE cajas SET estado = 'cerrado', fecha_cierre = NOW(), saldo_final = ? WHERE id_caja = ?"
            )->execute([$saldoFinal, $id]);
            cajaSyncEstadoLogisticoUsuario($pdo, (int) $caja['id_usuario'], 'offline');
            $pdo->commit();
        } catch (Throwable $inner) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $inner;
        }

        ob_clean(); echo json_encode(['ok' => true, 'msg' => 'Caja cerrada.']); exit;
    }
    
    if ($action === 'aperturar') {
        $monto = cajaSaldoCajaAnterior($pdo, $id_usuario_sesion);

        $pdo->beginTransaction();
        try {
            $stmtCheck = $pdo->prepare(
                "SELECT id_caja FROM cajas WHERE id_usuario = ? AND estado = 'aperturado' LIMIT 1 FOR UPDATE"
            );
            $stmtCheck->execute([$id_usuario_sesion]);
            if ($stmtCheck->fetchColumn()) {
                $pdo->rollBack();
                ob_clean();
                echo json_encode([
                    'ok' => false,
                    'msg' => 'Ya existe una caja abierta para su usuario. Debe cerrarla antes de abrir una nueva.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $sql = "INSERT INTO cajas (id_usuario, saldo_inicial, estado, fecha_apertura) VALUES (?, ?, 'aperturado', NOW())";
            $pdo->prepare($sql)->execute([$id_usuario_sesion, $monto]);
            cajaSyncEstadoLogisticoUsuario($pdo, $id_usuario_sesion, 'stand-by');
            $pdo->commit();
        } catch (Throwable $inner) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $inner;
        }

        ob_clean();
        echo json_encode(['ok' => true, 'msg' => 'Caja abierta con éxito.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}