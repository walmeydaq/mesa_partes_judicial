<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {
        require_once __DIR__ . '/../../../includes/pagination_helper.php';

    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión no válida');

    // Capturamos el establecimiento de la sesión (tal como en cotizaciones)
    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;
    if ($id_establecimiento <= 0) throw new Exception('No se ha detectado un establecimiento activo.');

    $action = $_REQUEST['action'] ?? '';

    if ($action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $perPage = admin_pagination_allowed_per_page(
            isset($_POST['per_page']) ? (int) $_POST['per_page'] : null,
            $perPageAllowed
        );
        $pageReq = isset($_POST['page']) ? (int) $_POST['page'] : 1;
        $busq = $_POST['busqueda'] ?? '';
        $est = $_POST['estado'] ?? '';
        $desde = $_POST['desde'] ?? '';
        $hasta = $_POST['hasta'] ?? '';
        
        $allowed_columns = [
            'dni' => 'p.dni',
            'nombre_paciente' => 'p.consultante',
            'celular' => 'p.celular',
            'fecha_cita' => 'p.fecha_cita',
            'fecha_registro' => 'p.fecha_registro',
            'estado' => 'p.estado',
        ];
        $sortKey = (string) ($_POST['sort_by'] ?? $_GET['sort'] ?? 'fecha_cita');
        if (!array_key_exists($sortKey, $allowed_columns)) {
            $sortKey = 'fecha_cita';
        }
        $sort_by = $allowed_columns[$sortKey];
        $order = strtoupper((string) ($_POST['order'] ?? $_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        // Filtro obligatorio por establecimiento
        $where = " WHERE p.id_establecimiento = ?";
        $params = [$id_establecimiento];

        if (!empty($busq)) {
            $where .= " AND (p.dni LIKE ? OR p.consultante LIKE ? OR p.celular LIKE ?)";
            $t = "%$busq%";
            array_push($params, $t, $t, $t);
        }
        if (!empty($est)) {
            $where .= " AND p.estado = ?";
            $params[] = $est;
        }
        
        if (!empty($desde) && !empty($hasta)) {
            $where .= " AND DATE(p.fecha_cita) BETWEEN ? AND ?";
            array_push($params, $desde, $hasta);
        } elseif (!empty($desde)) {
            $where .= " AND DATE(p.fecha_cita) >= ?";
            $params[] = $desde;
        } elseif (!empty($hasta)) {
            $where .= " AND DATE(p.fecha_cita) <= ?";
            $params[] = $hasta;
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM programar_cita p $where");
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];
        $page = $meta['page'];
        $totalPages = $meta['total_pages'];

        $sql = "SELECT p.*, DATE_FORMAT(p.fecha_cita, '%d/%m/%Y %H:%i') as fecha_cita_fmt,
                       DATE_FORMAT(p.fecha_registro, '%d/%m/%Y %H:%i') as fecha_reg_fmt,
                       t.descripcion as tipo_atencion_desc,
                       pac.nombres as pac_nombres, pac.apellidos as pac_apellidos,
                       (CASE WHEN pac.id_paciente IS NOT NULL THEN 1 ELSE 0 END) as es_paciente
                FROM programar_cita p
                LEFT JOIN tipos_atencion t ON p.id_tipo_atencion = t.id_tipo
                LEFT JOIN pacientes pac ON p.dni = pac.dni
                $where 
                ORDER BY $sort_by $order 
                LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $totalItems,
            'per_page' => $limit,
            'page' => $page,
            'total_pages' => $totalPages,
            'pages' => $totalPages,
            'current' => $page,
        ]);
        exit;
    }

    if ($action === 'search_paciente') {
        $dni = $_POST['dni'] ?? '';
        if (empty($dni)) throw new Exception('DNI requerido');

        $stmt = $pdo->prepare("SELECT nombres, apellidos, celular FROM pacientes WHERE dni = ? LIMIT 1");
        $stmt->execute([$dni]);
        $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($paciente) {
            echo json_encode(['ok' => true, 'data' => $paciente]);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'Paciente no registrado']);
        }
        exit;
    }

    if ($action === 'get_tipos') {
        $stmt = $pdo->query("SELECT id_tipo, descripcion FROM tipos_atencion ORDER BY id_tipo ASC");
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'save') {
        $sql = "INSERT INTO programar_cita (id_establecimiento, dni, consultante, celular, fecha_cita, id_tipo_atencion) VALUES (?,?,?,?,?,?)";
        $pdo->prepare($sql)->execute([
            $id_establecimiento, 
            $_POST['dni'], 
            $_POST['nombre'], 
            $_POST['celular'], 
            $_POST['fecha'], 
            $_POST['tipo']
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'reprogramar') {
        $pdo->beginTransaction();
        $id_old = $_POST['id_cita'];
        $stmt = $pdo->prepare("SELECT * FROM programar_cita WHERE id_cita = ?");
        $stmt->execute([$id_old]);
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cita) throw new Exception('Cita original no encontrada');

        $pdo->prepare("UPDATE programar_cita SET estado = 'NO ASISTIO' WHERE id_cita = ?")->execute([$id_old]);

        // Al reprogramar mantenemos el id_establecimiento de la cita original o el de la sesión actual
        $sql = "INSERT INTO programar_cita (id_establecimiento, dni, consultante, celular, fecha_cita, id_tipo_atencion, estado, id_cita_padre) 
                VALUES (?, ?, ?, ?, ?, ?, 'REPROGRAMADO', ?)";
        $pdo->prepare($sql)->execute([
            $id_establecimiento,
            $cita['dni'], 
            $cita['consultante'], 
            $cita['celular'], 
            $_POST['nueva_fecha'], 
            $cita['id_tipo_atencion'], 
            $id_old
        ]);

        $pdo->commit();
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'anular') {
        $pdo->prepare("UPDATE programar_cita SET estado = 'ANULADO' WHERE id_cita = ?")->execute([$_POST['id_cita']]);
        echo json_encode(['ok' => true]);
        exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}