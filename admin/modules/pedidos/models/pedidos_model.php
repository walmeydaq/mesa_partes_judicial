<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

require_once dirname(__DIR__, 4) . '/includes/sorteo_ticket_helper.php';

  // 1. Verificar seguridad
  if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
  }

        require_once __DIR__ . '/../../../includes/pagination_helper.php';

  $method = $_SERVER['REQUEST_METHOD'];
  $action = $_GET['action'] ?? $_POST['action'] ?? 'list';

  try {

    // --- NUEVO: OBTENER LISTA DE ESTABLECIMIENTOS PARA EL FILTRO ---
    if ($method === 'GET' && $action === 'get_establecimientos') {
        // Nota: La tabla en tu BD es 'establecimientos' (plural)
        $stmt = $pdo->query("SELECT id_establecimiento, nombre FROM establecimientos ORDER BY nombre ASC");
        $establecimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $establecimientos]);
        exit;
    }

    // --- LISTAR PEDIDOS CON FILTROS Y ORDEN ---
    if ($method === 'GET' && $action === 'list') {
      $perPageAllowed = [15, 25, 50, 100];
      $requestedPer = $_GET['per_page'] ?? null;
      if ($requestedPer === null || $requestedPer === '') {
        $requestedPer = $_GET['limit'] ?? null;
      }
      $perPage = admin_pagination_allowed_per_page(
        $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
        $perPageAllowed
      );
      $pageReq = isset($_GET['page']) ? (int) $_GET['page'] : 1;

      // --- 1. Capturar Filtros ---
      $filtroCliente = $_GET['cliente'] ?? '';
      $filtroEstado  = $_GET['estado'] ?? '';
      $filtroEstablecimiento = $_GET['id_establecimiento'] ?? ''; // NUEVO
      $fechaInicio   = $_GET['fecha_inicio'] ?? '';
      $fechaFin      = $_GET['fecha_fin'] ?? '';
      $minTotal      = $_GET['min_total'] ?? '';
      $maxTotal      = $_GET['max_total'] ?? '';
      
      // --- 2. Capturar Ordenamiento ---
      $sortCol = $_GET['sort'] ?? 'fecha_pedido';
      $sortDir = strtoupper($_GET['dir'] ?? 'DESC');
      
      $allowedSorts = [
          'id_pedido' => 'p.id_pedido',
          'cliente' => 'cliente',
          'tipo_cliente' => 'tipo_cliente',
          'fecha_pedido' => 'p.fecha_pedido',
          'total' => 'p.total',
          'estado' => 'p.estado',
          'establecimiento' => 'est_nombre' // Permitir ordenar por nombre de tienda
      ];
      
      if (!array_key_exists($sortCol, $allowedSorts)) {
          $sortCol = 'fecha_pedido';
      }
      $orderBySQL = $allowedSorts[$sortCol];
      $orderDirSQL = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

      // --- 3. Construir WHERE dinámico ---
      $whereClauses = [];
      $params = [];

      if (!empty($filtroCliente)) {
          $whereClauses[] = "(CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) LIKE :cliente
              OR c.nombres_razon LIKE :cliente
              OR c.dni_ruc LIKE :cliente)";
          $params[':cliente'] = "%$filtroCliente%";
      }

      if (!empty($filtroEstado)) {
          $whereClauses[] = "p.estado = :estado";
          $params[':estado'] = $filtroEstado;
      }

      // NUEVO FILTRO SQL
      if (!empty($filtroEstablecimiento)) {
          $whereClauses[] = "p.id_establecimiento = :id_est";
          $params[':id_est'] = $filtroEstablecimiento;
      }

      if (!empty($fechaInicio)) {
          $whereClauses[] = "DATE(p.fecha_pedido) >= :f_ini";
          $params[':f_ini'] = $fechaInicio;
      }

      if (!empty($fechaFin)) {
          $whereClauses[] = "DATE(p.fecha_pedido) <= :f_fin";
          $params[':f_fin'] = $fechaFin;
      }

      if ($minTotal !== '') {
          $whereClauses[] = "p.total >= :min_t";
          $params[':min_t'] = (float)$minTotal;
      }

      if ($maxTotal !== '') {
          $whereClauses[] = "p.total <= :max_t";
          $params[':max_t'] = (float)$maxTotal;
      }

      $sqlWhere = "";
      if (count($whereClauses) > 0) {
          $sqlWhere = " WHERE " . implode(" AND ", $whereClauses);
      }

      // --- 4. Conteo Total ---
      $sqlCount = "SELECT COUNT(*) 
                  FROM pedido p
                  LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
                  LEFT JOIN clientes c ON c.id_cliente = p.id_cliente" . $sqlWhere;
      $stmtCount = $pdo->prepare($sqlCount);
      $stmtCount->execute($params);
      $totalRecords = (int) $stmtCount->fetchColumn();

      $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
      $limit = $meta['per_page'];
      $offset = $meta['offset'];
      $page = $meta['page'];

      // --- 5. Consulta Principal (Actualizada con JOIN a establecimientos) ---
      // Nota: JOIN establecimientos e (plural)
      $sql = "SELECT p.id_pedido, p.codigo_seguimiento,
                    COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—') AS cliente,
                    COALESCE(u.telefono, c.celular) AS telefono,
                    COALESCE(NULLIF(TRIM(u.whatsapp), ''), c.celular) AS whatsapp,
                    CASE WHEN p.id_usuario IS NOT NULL THEN 'Registrado' ELSE 'Invitado' END AS tipo_cliente,
                    p.fecha_pedido,
                    p.total,
                    p.estado,
                    e.nombre AS est_nombre
              FROM pedido p
              LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
              LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
              LEFT JOIN establecimientos e ON e.id_establecimiento = p.id_establecimiento
              $sqlWhere
              ORDER BY $orderBySQL $orderDirSQL
              LIMIT :limit OFFSET :offset";
              
      $stmt = $pdo->prepare($sql);
      
      foreach ($params as $key => $val) {
          $stmt->bindValue($key, $val);
      }
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
      
      $stmt->execute();
      $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

      echo json_encode([
        'ok' => true,
        'pedidos' => $pedidos,
        'total' => $totalRecords,
        'total_items' => $totalRecords,
        'per_page' => $limit,
        'limit' => $limit,
        'page' => $page,
        'total_pages' => $meta['total_pages'],
        'pages' => $meta['total_pages'],
        'current' => $page,
      ]);
      exit;
    }

    // --- OBTENER DETALLE (Actualizado) ---
    if ($method === 'GET' && $action === 'get_detail') {
      $id = (int)($_GET['id_pedido'] ?? 0);
      if ($id <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit;
      }

      // Traemos datos del establecimiento también
      // JOIN establecimientos (plural)
      $stmt = $pdo->prepare("
        SELECT p.*, 
              COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—') as cliente,
              COALESCE(u.telefono, c.celular) as telefono,
              COALESCE(NULLIF(TRIM(u.whatsapp), ''), c.celular) as whatsapp,
              CASE WHEN p.id_usuario IS NOT NULL THEN 'Registrado' ELSE 'Invitado' END as tipo_cliente,
              c.dni_ruc as cliente_dni_invitado,
              e.nombre as est_nombre,
              e.direccion as est_direccion
        FROM pedido p 
        LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
        LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
        LEFT JOIN establecimientos e ON e.id_establecimiento = p.id_establecimiento
        WHERE p.id_pedido = :id");
      $stmt->execute([':id' => $id]);
      $cabecera = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$cabecera) {
        echo json_encode(['ok' => false, 'msg' => 'Pedido no encontrado']);
        exit;
      }

      $stmtDet = $pdo->prepare("
        SELECT dp.id_pedido_det, dp.id_producto, dp.cantidad, dp.precio_unitario, dp.opciones_json, p.nombre AS producto_nombre
        FROM pedido_detalle dp
        JOIN producto p ON p.id_producto = dp.id_producto
        WHERE dp.id_pedido = :id
      ");
      $stmtDet->execute([':id' => $id]);
      $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

      echo json_encode(['ok' => true, 'pedido' => $cabecera, 'detalles' => $detalles]);
      exit;
    }

    // --- ACTUALIZAR PEDIDO COMPLETO ---
    if ($method === 'POST' && $action === 'update_full') {
      $id_pedido = (int)($_POST['id_pedido'] ?? 0);
      $nuevo_estado = $_POST['estado'] ?? '';
      $items_json = $_POST['items'] ?? '[]'; 
      $eliminados_json = $_POST['eliminados'] ?? '[]';

      if ($id_pedido <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit;
      }

      $pdo->beginTransaction();
      $stmtPrev = $pdo->prepare('SELECT estado FROM pedido WHERE id_pedido = ? LIMIT 1');
      $stmtPrev->execute([$id_pedido]);
      $estadoAnterior = (string) ($stmtPrev->fetchColumn() ?: '');
      $stmt = $pdo->prepare("UPDATE pedido SET estado = :est WHERE id_pedido = :id");
      $stmt->execute([':est' => $nuevo_estado, ':id' => $id_pedido]);

      $eliminados = json_decode($eliminados_json, true);
      if (is_array($eliminados) && count($eliminados) > 0) {
        $placeholders = implode(',', array_fill(0, count($eliminados), '?'));
        $sqlDel = "DELETE FROM pedido_detalle WHERE id_pedido = ? AND id_pedido_det IN ($placeholders)";
        $paramsDel = array_merge([$id_pedido], $eliminados);
        $stmtDel = $pdo->prepare($sqlDel);
        $stmtDel->execute($paramsDel);
      }

      $items = json_decode($items_json, true);
      if (is_array($items)) {
        $stmtUpd = $pdo->prepare("UPDATE pedido_detalle SET cantidad = :cant WHERE id_pedido_det = :idd AND id_pedido = :idp");
        foreach ($items as $item) {
          $cant = (int)$item['cantidad'];
          $idd = (int)$item['id_pedido_det']; 
          if ($cant > 0) {
            $stmtUpd->execute([':cant' => $cant, ':idd' => $idd, ':idp' => $id_pedido]);
          }
        }
      }

      $stmtTotal = $pdo->prepare("SELECT SUM(cantidad * precio_unitario) FROM pedido_detalle WHERE id_pedido = :id");
      $stmtTotal->execute([':id' => $id_pedido]);
      $nuevoTotal = $stmtTotal->fetchColumn() ?: 0;

      $stmtUpdTotal = $pdo->prepare("UPDATE pedido SET total = :total WHERE id_pedido = :id");
      $stmtUpdTotal->execute([':total' => $nuevoTotal, ':id' => $id_pedido]);

      $pdo->commit();
      if ($nuevo_estado === 'confirmado' && $estadoAnterior !== 'confirmado') {
        sorteo_procesar_pedido_confirmado($pdo, $id_pedido);
      }
      echo json_encode(['ok' => true, 'msg' => 'Pedido actualizado correctamente']);
      exit;
    }

    // --- ELIMINAR PEDIDO ---
    if ($method === 'POST' && $action === 'delete') {
      $id = (int)($_POST['id_pedido'] ?? 0);
      $pdo->beginTransaction();
      $stmt = $pdo->prepare("DELETE FROM pedido WHERE id_pedido = :id");
      $stmt->execute([':id' => $id]);
      $pdo->commit();
      echo json_encode(['ok' => true, 'msg' => 'Pedido eliminado.']);
      exit;
    }

    // --- CAMBIO RÁPIDO ESTADO ---
    if ($method === 'POST' && $action === 'change_status') {
      $id = (int)($_POST['id_pedido'] ?? 0);
      $estado = $_POST['estado'] ?? '';
      $stmtPrev = $pdo->prepare('SELECT estado FROM pedido WHERE id_pedido = ? LIMIT 1');
      $stmtPrev->execute([$id]);
      $estadoAnterior = (string) ($stmtPrev->fetchColumn() ?: '');
      $stmt = $pdo->prepare("UPDATE pedido SET estado = :estado WHERE id_pedido = :id");
      $stmt->execute([':estado' => $estado, ':id' => $id]);
      if ($estado === 'confirmado' && $estadoAnterior !== 'confirmado') {
        sorteo_procesar_pedido_confirmado($pdo, $id);
      }
      echo json_encode(['ok' => true, 'msg' => 'Estado actualizado.']);
      exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error servidor: ' . $e->getMessage()]);
  }
?>