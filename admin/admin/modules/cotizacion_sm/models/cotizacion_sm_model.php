<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';

    try {
        if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
        
        $id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
        
        // 1. Capturar el establecimiento actual de la sesión
        $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0; 
        
        $action = $_REQUEST['action'] ?? '';

        // --- ACCIÓN: LISTAR COTIZACIONES POR ESTABLECIMIENTO ---
        if ($action === 'list') {
            $search = $_GET['search'] ?? '';
            $params = [$id_establecimiento];
            $where = " WHERE id_establecimiento = ? ";

            if (!empty($search)) {
                $where .= " AND (cliente_nombre LIKE ? OR cliente_dni LIKE ?) ";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $perPageAllowed = [15, 25, 50, 100];
            $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
            $perPage = admin_pagination_allowed_per_page(
                $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
                $perPageAllowed
            );
            $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

            $sqlCount = "SELECT COUNT(*) FROM cotizacion_sm c $where";
            $stmtCount = $pdo->prepare($sqlCount);
            $stmtCount->execute($params);
            $totalItems = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $sortCol = (string) ($_GET['sort'] ?? 'id_cotizacion');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
            $allowedSorts = [
                'codigo' => 'c.id_cotizacion',
                'fecha' => 'c.fecha_emision',
                'cliente' => 'c.cliente_nombre',
                'total' => 'c.total',
                'id_cotizacion' => 'c.id_cotizacion',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'id_cotizacion';
            }
            $orderColSql = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

            $sql = "SELECT c.*, 
                    (SELECT GROUP_CONCAT(s.nombre SEPARATOR ', ') 
                     FROM cotizacion_sm_detalle cd 
                     JOIN servicios_medicos s ON cd.id_servicio = s.id_servicio 
                     WHERE cd.id_cotizacion = c.id_cotizacion) as servicios_list
                    FROM cotizacion_sm c $where ORDER BY {$orderColSql} {$sortDir}
                    LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode([
                'ok' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total_items' => $meta['total_items'],
                'per_page' => $meta['per_page'],
                'page' => $meta['page'],
                'total_pages' => $meta['total_pages'],
            ]);
            exit;
        }

        // --- ACCIÓN: GUARDAR NUEVA COTIZACIÓN ---
        if ($action === 'save') {
            if ($id_establecimiento <= 0) throw new Exception('No se ha detectado un establecimiento activo.');
            
            $pdo->beginTransaction();
            
            $cliente = $_POST['cliente_nombre'];
            $dni = $_POST['cliente_dni'] ?? '';
            $items = json_decode($_POST['items'], true);
            
            $total = 0;
            foreach($items as $i) { $total += $i['precio']; }
            
            $stmtSerie = $pdo->prepare("SELECT id_serie, serie_doc, correlativo FROM serie_docs WHERE id_establecimiento = ? AND id_tipo_doc = 'CO' FOR UPDATE");
            $stmtSerie->execute([$id_establecimiento]);
            $confSerie = $stmtSerie->fetch(PDO::FETCH_ASSOC);

            if (!$confSerie) throw new Exception("No hay serie configurada para Cotizaciones");

            $serieActual = $confSerie['serie_doc'];
            $numeroAUsar = (int)$confSerie['correlativo'];

            // 3. INSERTAR CABECERA DE COTIZACIÓN
            $sql = "INSERT INTO cotizacion_sm (cliente_nombre, cliente_dni, total, id_usuario, id_establecimiento, id_tipo_doc, serie_doc, num_doc) 
                    VALUES (?,?,?,?,?, 'CO', ?, ?)";
            $pdo->prepare($sql)->execute([
                $cliente, 
                $dni, 
                $total, 
                $id_usuario, 
                $id_establecimiento, 
                $serieActual, 
                $numeroAUsar // Se guarda el 1
            ]);

            $id_cot = $pdo->lastInsertId();

            // 4. ACTUALIZAR EL CORRELATIVO EN SERIE_DOCS PARA EL SIGUIENTE
            $pdo->prepare("UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?")
                ->execute([$confSerie['id_serie']]);

            // 5. INSERTAR DETALLES CON INDICACIONES POR SERVICIO
            $stmtDet = $pdo->prepare("INSERT INTO cotizacion_sm_detalle (id_cotizacion, id_servicio, precio_unitario, cantidad_sesiones, indicaciones) VALUES (?,?,?,?,?)");
            foreach($items as $i){
                $stmtDet->execute([
                    $id_cot, 
                    $i['id_servicio'], 
                    $i['precio'], 
                    $i['sesiones'],
                    $i['indicaciones'] ?? null // Guardar indicaciones por cada item
                ]);
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'id_cotizacion' => $id_cot]);
            exit;
        }
    } catch (Throwable $e) {
    security_json_error($e);
}