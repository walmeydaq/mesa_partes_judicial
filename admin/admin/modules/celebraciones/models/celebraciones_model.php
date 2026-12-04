<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
    // ==========================================================================
    // --- ACCIÓN: LISTAR EVENTOS (GET) ---
    // ==========================================================================
    if ($method === 'GET' && $action === 'list') {
        $sortCol = $_GET['sort'] ?? 'fecha_evento';
        $sortDir = strtoupper($_GET['dir'] ?? 'DESC');
        $allowedSorts = [
            'fecha_evento' => 'e.fecha_evento',
            'titulo' => 'e.titulo',
            'organizador' => 'organizador',
            'estado' => 'e.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_evento';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        $q = trim((string) ($_GET['q'] ?? ''));
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = "(e.titulo LIKE :q OR CONCAT(u.nombres, ' ', IFNULL(u.apellidos, '')) LIKE :q)";
            $params[':q'] = '%' . $q . '%';
        }
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'finalizado') {
            $where[] = 'e.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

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

        $stmtCount = $pdo->prepare(
            'SELECT COUNT(*) FROM celebracion e
             LEFT JOIN usuario u ON e.id_usuario_creador = u.id_usuario' . $whereSql
        );
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "
            SELECT 
                e.id_celebracion, e.titulo, e.fecha_evento, e.estado, e.codigo_corto,
                et.nombre AS tipo_evento,
                CONCAT(u.nombres, ' ', IFNULL(u.apellidos, '')) AS organizador,
                u.telefono AS telefono_organizador,
                
                (SELECT COUNT(*) FROM celebracion_lista_regalos l WHERE l.id_celebracion = e.id_celebracion) AS total_items,
                
                (SELECT COUNT(*) FROM celebracion_reserva r WHERE r.id_celebracion = e.id_celebracion AND r.estado = 'reservado') AS cant_reservado,
                (SELECT COUNT(*) FROM celebracion_reserva r WHERE r.id_celebracion = e.id_celebracion AND r.estado = 'contactando') AS cant_contactando,
                (SELECT COUNT(*) FROM celebracion_reserva r WHERE r.id_celebracion = e.id_celebracion AND r.estado = 'regalado') AS cant_regalado,
                (SELECT COUNT(*) FROM celebracion_reserva r WHERE r.id_celebracion = e.id_celebracion AND r.estado = 'entregado') AS cant_entregado,
                
                (SELECT COALESCE(SUM(p.precio * l.cantidad_solicitada), 0)
                 FROM celebracion_lista_regalos l
                 JOIN producto p ON l.id_producto = p.id_producto
                 WHERE l.id_celebracion = e.id_celebracion 
                 AND l.estado_regalo = 'regalado') AS monto_total_soles

            FROM celebracion e
            LEFT JOIN celebracion_tipo et ON e.id_tipo = et.id_tipo
            LEFT JOIN usuario u ON e.id_usuario_creador = u.id_usuario
            $whereSql
            ORDER BY $orderColSql $sortDir
            LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'] . '
        ';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        echo json_encode([
            'ok' => true,
            'celebraciones' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    // ==========================================================================
    // --- ACCIÓN: DETALLES (GET) ---
    // ==========================================================================
    if ($method === 'GET' && $action === 'details') {
        $idEvento = (int)($_GET['id'] ?? 0);
        
        $stmtInfo = $pdo->prepare("
            SELECT 
                e.id_celebracion, e.titulo, e.fecha_evento, e.estado, e.codigo_corto,
                et.nombre AS tipo_evento,
                CONCAT(u.nombres, ' ', IFNULL(u.apellidos, '')) AS organizador,
                u.telefono AS telefono_organizador, u.email AS email_organizador
            FROM celebracion e
            LEFT JOIN celebracion_tipo et ON e.id_tipo = et.id_tipo
            LEFT JOIN usuario u ON e.id_usuario_creador = u.id_usuario
            WHERE e.id_celebracion = :id
        ");
        $stmtInfo->execute([':id' => $idEvento]);
        $evento = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        if (!$evento) {
            echo json_encode(['ok' => false, 'msg' => 'Celebración no encontrada']);
            exit;
        }

        $stmtRes = $pdo->prepare("
            SELECT 
                r.id_reserva, r.fecha_reserva, r.estado, r.dedicatoria,
                p.nombre AS nombre_producto, p.precio, p.url_imagen,
                u.nombres AS nombre_interesado, u.apellidos AS apellido_interesado,
                u.whatsapp AS celular_interesado, u.email AS email_interesado
            FROM celebracion_reserva r
            JOIN producto p ON r.id_producto = p.id_producto
            LEFT JOIN usuario u ON r.id_usuario_interesado = u.id_usuario
            WHERE r.id_celebracion = :id
            ORDER BY r.fecha_reserva DESC
        ");
        $stmtRes->execute([':id' => $idEvento]);
        
        echo json_encode(['ok' => true, 'celebracion' => $evento, 'reservas' => $stmtRes->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ==========================================================================
    // --- ACCIÓN: ACTUALIZAR ESTADO EVENTO ---
    // ==========================================================================
    if ($method === 'POST' && $action === 'update_event_status') {
        $id = (int) ($_POST['id_celebracion'] ?? $_POST['id_evento'] ?? 0);
        $est = $_POST['estado'] ?? '';
        $stmt = $pdo->prepare("UPDATE celebracion SET estado = ? WHERE id_celebracion = ?");
        $stmt->execute([$est, $id]);
        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado']);
        exit;
    }

    // ==========================================================================
    // --- ACCIÓN: ACTUALIZAR ESTADO RESERVA ---
    // ==========================================================================
    if ($method === 'POST' && $action === 'update_reserva_status') {
        $idR = (int)($_POST['id_reserva'] ?? 0);
        $est = $_POST['estado'] ?? ''; 
        
        $validos = ['reservado', 'contactando', 'regalado', 'entregado', 'rechazado'];
        if (!in_array($est, $validos)) {
            echo json_encode(['ok' => false, 'msg' => 'Estado inválido']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE celebracion_reserva SET estado = ? WHERE id_reserva = ?");
        $stmt->execute([$est, $idR]);

        // Si se marca como REGALADO o ENTREGADO, cerramos el ítem en la lista de regalos
        // Esto asegura que se sume al dinero y no se pueda volver a regalar
        if ($est === 'regalado' || $est === 'entregado') {
            $stmtGet = $pdo->prepare("SELECT id_celebracion, id_producto, id_usuario_interesado FROM celebracion_reserva WHERE id_reserva = ?");
            $stmtGet->execute([$idR]);
            $row = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $pdo->prepare("
                    UPDATE celebracion_lista_regalos 
                    SET estado_regalo='regalado', 
                        cantidad_regalada=cantidad_solicitada, 
                        id_usuario_comprador=?, 
                        fecha_compra=NOW() 
                    WHERE id_celebracion=? AND id_producto=? AND estado_regalo!='regalado' 
                    LIMIT 1
                ")->execute([$row['id_usuario_interesado'], $row['id_celebracion'], $row['id_producto']]);
            }
        }

        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado a ' . $est]);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error BD: ' . $e->getMessage()]);
}