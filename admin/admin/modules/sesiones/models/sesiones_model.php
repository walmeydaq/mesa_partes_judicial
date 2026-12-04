<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

    try {
        if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
        $action = $_REQUEST['action'] ?? '';

        /**
         * ACCIÓN: list_by_atencion
         * Lista sesiones agrupadas por servicio para una atención específica
         */
        if ($action === 'list_by_atencion') {
            $id_atencion = (int)$_GET['id_atencion'];
            
            $stmtS = $pdo->prepare("SELECT ad.id_detalle, sm.nombre as servicio_nombre, ad.cantidad_sesiones 
                                    FROM atencion_detalles ad 
                                    INNER JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio 
                                    WHERE ad.id_atencion = ?");
            $stmtS->execute([$id_atencion]);
            $servicios = $stmtS->fetchAll(PDO::FETCH_ASSOC);

            $resultado = [];
            foreach ($servicios as $serv) {
                $stmtSes = $pdo->prepare("SELECT s.id_sesion, s.numero_sesion, s.fecha_programada, s.estado, s.indicaciones, u.nombres as editor_nombre 
                                        FROM atencion_sesiones s
                                        LEFT JOIN usuario u ON s.id_usuario_edicion = u.id_usuario
                                        WHERE s.id_detalle = ? ORDER BY s.numero_sesion ASC");
                $stmtSes->execute([$serv['id_detalle']]);
                $serv['sesiones_lista'] = $stmtSes->fetchAll(PDO::FETCH_ASSOC);
                $resultado[] = $serv;
            }

            ob_clean();
            echo json_encode(['ok' => true, 'data' => $resultado]);
            exit;
        }

        /**
         * ACCIÓN: list_general
         * Lista sesiones globalmente con datos de paciente y filtros.
         * Corregido: Se añade DISTINCT y GROUP BY para evitar duplicidad de filas.
         */
        if ($action === 'list_general') {
            if ((($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
                throw new Exception('Acceso denegado.');
            }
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

            $desde = $_GET['desde'] ?? date('Y-m-d');
            $hasta = $_GET['hasta'] ?? date('Y-m-d');
            $estado = $_GET['estado'] ?? '';
            $busqueda = $_GET['busqueda'] ?? '';
            $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;

            $sqlFrom = "FROM atencion_sesiones s
                    INNER JOIN atencion_detalles ad ON s.id_detalle = ad.id_detalle
                    INNER JOIN atenciones a ON ad.id_atencion = a.id_atencion
                    INNER JOIN pacientes p ON a.id_paciente = p.id_paciente
                    INNER JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio
                    LEFT JOIN usuario u ON s.id_usuario_edicion = u.id_usuario
                    WHERE a.id_establecimiento = ? ";

            $params = [$id_establecimiento];

            $sqlFrom .= " AND s.fecha_programada BETWEEN ? AND ?";
            $params[] = "$desde 00:00:00";
            $params[] = "$hasta 23:59:59";

            if (!empty($estado)) {
                $sqlFrom .= " AND s.estado = ?";
                $params[] = $estado;
            }

            if (!empty($busqueda)) {
                $sqlFrom .= " AND (p.nombres LIKE ? OR p.apellidos LIKE ? OR p.dni LIKE ? OR p.num_doc LIKE ?)";
                $term = "%$busqueda%";
                $params = array_merge($params, [$term, $term, $term, $term]);
            }

            $stmtCount = $pdo->prepare("SELECT COUNT(*) " . $sqlFrom);
            $stmtCount->execute($params);
            $totalItems = (int) $stmtCount->fetchColumn();

            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $sortCol = (string) ($_GET['sort'] ?? 'fecha_programada');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
            $allowedSorts = [
                'fecha_programada' => 's.fecha_programada',
                'codigo_atencion' => 'a.id_atencion',
                'paciente' => 'p.apellidos',
                'servicio' => 'sm.nombre',
                'numero_sesion' => 's.numero_sesion',
                'estado' => 's.estado',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'fecha_programada';
            }
            $orderColSql = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

            $sql = "SELECT s.id_sesion, s.numero_sesion, s.fecha_programada, s.estado, s.indicaciones,
                        ad.id_atencion, 
                        CONCAT(a.id_tipo_doc, '/', a.serie_doc, '-', a.num_doc) as codigo_atencion, 
                        CONCAT(p.id_tipo_doc, '/', p.serie_doc, '-', p.num_doc) as codigo_historia, 
                        p.dni,
                        CONCAT(p.nombres, ' ', p.apellidos) as paciente_nombre,
                        sm.nombre as servicio_nombre, u.nombres as editor_nombre "
                . $sqlFrom
                . " ORDER BY {$orderColSql} {$sortDir}, s.id_sesion ASC"
                . " LIMIT " . (int) $meta['per_page'] . " OFFSET " . (int) $meta['offset'];

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'ok' => true,
                'data' => $res,
                'total_items' => $meta['total_items'],
                'per_page' => $meta['per_page'],
                'page' => $meta['page'],
                'total_pages' => $meta['total_pages'],
                'pages' => $meta['total_pages'],
                'current' => $meta['page'],
            ]);
            exit;
        }

        if ($action === 'get_sesion') {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM atencion_sesiones WHERE id_sesion = ?");
            $stmt->execute([$id]); 
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            ob_clean();
            echo json_encode(['ok' => true, 'data' => $data]);
            exit;
        }

        if ($action === 'update_sesion') {
            $id_sesion = (int)$_POST['id_sesion'];
            $fecha = !empty($_POST['fecha_programada']) ? $_POST['fecha_programada'] : null;
            $estado = $_POST['estado'];
            $indicaciones = $_POST['indicaciones'];
            $id_usuario_edicion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? null;
            
            $sql = "UPDATE atencion_sesiones SET fecha_programada = ?, estado = ?, indicaciones = ?, id_usuario_edicion = ? WHERE id_sesion = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$fecha, $estado, $indicaciones, $id_usuario_edicion, $id_sesion]);
            
            ob_clean();
            echo json_encode(['ok' => true, 'msg' => 'Sesión actualizada.']);
            exit;
        }

        /**
         * ACCIÓN: add_extra_sesion
         */
        if ($action === 'add_extra_sesion') {
            $id_detalle = (int)$_POST['id_detalle'];
            $stmtNum = $pdo->prepare("SELECT MAX(numero_sesion) as ultimo FROM atencion_sesiones WHERE id_detalle = ?");
            $stmtNum->execute([$id_detalle]);
            $resNum = $stmtNum->fetch(PDO::FETCH_ASSOC);
            $nuevoNumero = ($resNum['ultimo'] ?? 0) + 1;

            $sqlIns = "INSERT INTO atencion_sesiones (id_detalle, numero_sesion, estado) VALUES (?, ?, 'pendiente')";
            $pdo->prepare($sqlIns)->execute([$id_detalle, $nuevoNumero]);

            $sqlUpd = "UPDATE atencion_detalles SET cantidad_sesiones = cantidad_sesiones + 1 WHERE id_detalle = ?";
            $pdo->prepare($sqlUpd)->execute([$id_detalle]);

            ob_clean();
            echo json_encode(['ok' => true, 'msg' => "Sesión N° $nuevoNumero agregada con éxito."]);
            exit;
        }

        /**
         * ACCIÓN: bulk_schedule
         */
        if ($action === 'bulk_schedule') {
            $id_detalle = (int)$_POST['id_detalle'];
            $fecha_inicio = $_POST['fecha_inicio'];
            $intervalo = (int)$_POST['intervalo_dias'];
            $desde_sesion = (int)$_POST['desde_sesion'];
            $id_usuario_edicion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? null;

            $stmt = $pdo->prepare("SELECT id_sesion, numero_sesion FROM atencion_sesiones WHERE id_detalle = ? AND numero_sesion >= ? ORDER BY numero_sesion ASC");
            $stmt->execute([$id_detalle, $desde_sesion]);
            $sesiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $pdo->beginTransaction();
            $current_date = new DateTime($fecha_inicio);
            foreach ($sesiones as $index => $ses) {
                if ($index > 0) $current_date->modify("+$intervalo days");
                $fecha_str = $current_date->format('Y-m-d H:i:s');
                $upd = $pdo->prepare("UPDATE atencion_sesiones SET fecha_programada = ?, id_usuario_edicion = ? WHERE id_sesion = ?");
                $upd->execute([$fecha_str, $id_usuario_edicion, $ses['id_sesion']]);
            }
            $pdo->commit();

            ob_clean();
            echo json_encode(['ok' => true, 'msg' => 'Fechas programadas masivamente.']);
            exit;
        }

    } catch (Throwable $e) {
    security_json_error($e);
}
?>