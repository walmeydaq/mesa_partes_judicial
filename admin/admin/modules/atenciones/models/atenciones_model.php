<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
    $id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;

    $action = $_REQUEST['action'] ?? '';

    if ($action === 'list') {
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $search = $_GET['search'] ?? '';

        $perPageAllowed = [15, 25, 50, 100];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? (int) $_GET['page'] : 1;

        // Filtro por establecimiento + rango de fechas
        $params = [$id_establecimiento, "$desde 00:00:00", "$hasta 23:59:59"];
        $whereSearch = "";

        if (!empty($search)) {
            $whereSearch = " AND (p.dni LIKE ? OR a.codigo_atencion LIKE ? OR p.nombres LIKE ? OR p.apellidos LIKE ?)";
            $searchVal = "%$search%";
            array_push($params, $searchVal, $searchVal, $searchVal, $searchVal);
        }

        $sqlCount = "SELECT COUNT(*) FROM atenciones a
                     JOIN pacientes p ON a.id_paciente = p.id_paciente
                     WHERE a.id_establecimiento = ? AND a.fecha_atencion BETWEEN ? AND ? $whereSearch";
        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);
        $limit = (int) $meta['per_page'];
        $offset = (int) $meta['offset'];
        $page = $meta['page'];

        $sortCol = (string) ($_GET['sort'] ?? 'fecha_atencion');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'codigo_atencion' => 'a.id_atencion',
            'fecha_atencion' => 'a.fecha_atencion',
            'paciente' => 'p.apellidos',
            'total' => 'a.total',
            'saldo' => 'a.saldo',
            'estado_pago' => 'a.estado_pago',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_atencion';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        $sql = "SELECT a.*, 
                       CONCAT(a.id_tipo_doc, '/', a.serie_doc, '-', a.num_doc) as codigo_atencion,
                       DATE_FORMAT(a.fecha_atencion, '%d/%m/%Y %H:%i') as fecha_atencion_fmt,
                       p.dni, p.nombres, p.apellidos,
                       CONCAT(p.id_tipo_doc, '/', p.serie_doc, '-', p.num_doc) as codigo_historia,
                       (SELECT GROUP_CONCAT(sm.nombre SEPARATOR ', ') 
                        FROM atencion_detalles ad 
                        JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio 
                        WHERE ad.id_atencion = a.id_atencion) as servicios
                FROM atenciones a
                JOIN pacientes p ON a.id_paciente = p.id_paciente
                WHERE a.id_establecimiento = ? AND a.fecha_atencion BETWEEN ? AND ? $whereSearch
                ORDER BY {$orderColSql} {$sortDir}
                LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $totalItems,
            'per_page' => $limit,
            'page' => $page,
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $page,
        ]);
        exit;
    }

    if ($action === 'add_servicio') {
        $id_atencion = (int)$_POST['id_atencion'];
        $id_servicio = (int)$_POST['id_servicio'];
        $precio = (float)$_POST['precio'];
        $sesiones = (int)$_POST['sesiones'];

        try {
            $pdo->beginTransaction();
            
            // 1. Insertar el detalle del servicio
            $sqlDetalle = "INSERT INTO atencion_detalles (id_atencion, id_servicio, precio_unitario, cantidad_sesiones) VALUES (?,?,?,?)";
            $stmtDetalle = $pdo->prepare($sqlDetalle);
            $stmtDetalle->execute([$id_atencion, $id_servicio, $precio, $sesiones]);
            
            // Obtener el ID del detalle recién creado para vincular las sesiones
            $id_detalle = (int)$pdo->lastInsertId();

            // 2. GENERACIÓN AUTOMÁTICA DE SESIONES [NUEVO]
            $sqlSesion = "INSERT INTO atencion_sesiones (id_detalle, numero_sesion, estado) VALUES (?, ?, 'pendiente')";
            $stmtSesion = $pdo->prepare($sqlSesion);
            
            for ($i = 1; $i <= $sesiones; $i++) {
                $stmtSesion->execute([$id_detalle, $i]);
            }
            
            // 3. Actualización de totales y saldos en la cabecera
            $sqlUpdate = "UPDATE atenciones SET 
                total = (SELECT SUM(precio_unitario) FROM atencion_detalles WHERE id_atencion = ?), 
                saldo = (SELECT SUM(precio_unitario) FROM atencion_detalles WHERE id_atencion = ?) - (SELECT IFNULL(SUM(monto),0) FROM caja_movimientos WHERE id_referencia = ? AND origen = 'atenciones' AND estado_movimiento='activo') 
                WHERE id_atencion = ?";
                
            $pdo->prepare($sqlUpdate)->execute([$id_atencion, $id_atencion, $id_atencion, $id_atencion]);
            
            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Servicio y ' . $sesiones . ' sesiones agregados correctamente.']);
            exit;
            
        } catch (Throwable $e) {
    security_json_error($e);
}
    }

    if ($action === 'registrar_pago') {
        $id_atencion = (int)$_POST['id_atencion'];
        $id_metodo = (int)$_POST['id_metodo_pago'];
        $monto = (float)$_POST['monto_pago'];
        $doc_ref = $_POST['doc_referencia'] ?? '';

        $pdo->beginTransaction();
        $stmtA = $pdo->prepare("SELECT saldo FROM atenciones WHERE id_atencion = ?");
        $stmtA->execute([$id_atencion]);
        $saldoActual = (float)$stmtA->fetchColumn();

        if ($monto > ($saldoActual + 0.01)) throw new Exception("El monto excede el saldo pendiente.");

        $stmtCaja = $pdo->prepare("SELECT id_caja FROM cajas WHERE id_usuario = ? AND estado = 'aperturado' LIMIT 1");
        $stmtCaja->execute([$id_usuario]);
        $caja = $stmtCaja->fetch(PDO::FETCH_ASSOC);
        if (!$caja) throw new Exception('No tiene una caja abierta.');

        $sqlMov = "INSERT INTO caja_movimientos (id_caja, tipo, id_movimiento_tipo, monto, id_metodo_pago, doc_referencia, fecha_operacion, id_referencia, origen, motivo, fecha_registro, estado_movimiento) 
                   VALUES (?, 'ingreso', 2, ?, ?, ?, CURDATE(), ?, 'atenciones', 'Cobro de atención médica', NOW(), 'activo')";
        $pdo->prepare($sqlMov)->execute([$caja['id_caja'], $monto, $id_metodo, $doc_ref, $id_atencion]);

        $pdo->prepare("UPDATE atenciones SET saldo = saldo - ? WHERE id_atencion = ?")->execute([$monto, $id_atencion]);
        $pdo->prepare("UPDATE atenciones SET estado_pago = IF(saldo <= 0.01, 'pagado', 'pendiente') WHERE id_atencion = ?")->execute([$id_atencion]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Pago registrado.']);
        exit;
    }

    if ($action === 'get_servicios_atencion') {
        $id_atencion = (int)$_GET['id_atencion'];
        
        // El alias 'as servicio_nombre' es fundamental para que el JS lo reconozca
        $sql = "SELECT ad.id_detalle, sm.nombre as servicio_nombre, ad.precio_unitario 
                FROM atencion_detalles ad
                JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio
                WHERE ad.id_atencion = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_atencion]);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'delete_servicio') {
        $id_detalle = (int)$_POST['id_detalle'];

        $stmtAt = $pdo->prepare("SELECT id_atencion FROM atencion_detalles WHERE id_detalle = ?");
        $stmtAt->execute([$id_detalle]);
        $id_atencion = $stmtAt->fetchColumn();

        if (!$id_atencion) throw new Exception("Servicio no encontrado.");

        $pdo->beginTransaction();
        
        // 1. Borramos las sesiones vinculadas al detalle primero
        $pdo->prepare("DELETE FROM atencion_sesiones WHERE id_detalle = ?")->execute([$id_detalle]);
        
        // 2. Borramos el detalle
        $pdo->prepare("DELETE FROM atencion_detalles WHERE id_detalle = ?")->execute([$id_detalle]);

        // 3. Recalculamos totales usando la estructura de documentos (id_tipo_doc, serie_doc, num_doc no cambian, solo el total/saldo)
        $pdo->prepare("UPDATE atenciones SET 
            total = (SELECT IFNULL(SUM(precio_unitario),0) FROM atencion_detalles WHERE id_atencion = ?), 
            saldo = (SELECT IFNULL(SUM(precio_unitario),0) FROM atencion_detalles WHERE id_atencion = ?) - (SELECT IFNULL(SUM(monto),0) FROM caja_movimientos WHERE id_referencia = ? AND origen = 'atenciones' AND estado_movimiento='activo') 
            WHERE id_atencion = ?")
            ->execute([$id_atencion, $id_atencion, $id_atencion, $id_atencion]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Servicio removido correctamente.']);
        exit;
    }    
} catch (Throwable $e) {
    security_json_error($e);
}