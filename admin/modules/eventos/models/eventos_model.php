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

        $totalItems = (int) $pdo->query('SELECT COUNT(*) FROM evento_principal')->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "
            SELECT 
                e.id_evento, e.titulo, e.fecha_evento, e.estado, e.codigo_corto,
                et.nombre AS tipo_evento,
                CONCAT(u.nombres, ' ', IFNULL(u.apellidos, '')) AS organizador,
                u.telefono AS telefono_organizador,
                
                (SELECT COUNT(*) FROM evento_lista_regalos l WHERE l.id_evento = e.id_evento) AS total_items,
                
                (SELECT COUNT(*) FROM evento_reserva r WHERE r.id_evento = e.id_evento AND r.estado = 'reservado') AS cant_reservado,
                (SELECT COUNT(*) FROM evento_reserva r WHERE r.id_evento = e.id_evento AND r.estado = 'contactando') AS cant_contactando,
                (SELECT COUNT(*) FROM evento_reserva r WHERE r.id_evento = e.id_evento AND r.estado = 'regalado') AS cant_regalado,
                (SELECT COUNT(*) FROM evento_reserva r WHERE r.id_evento = e.id_evento AND r.estado = 'entregado') AS cant_entregado,
                
                (SELECT COALESCE(SUM(p.precio * l.cantidad_solicitada), 0)
                 FROM evento_lista_regalos l
                 JOIN producto p ON l.id_producto = p.id_producto
                 WHERE l.id_evento = e.id_evento 
                 AND l.estado_regalo = 'regalado') AS monto_total_soles

            FROM evento_principal e
            LEFT JOIN evento_tipo et ON e.id_tipo = et.id_tipo
            LEFT JOIN usuario u ON e.id_usuario_creador = u.id_usuario
            ORDER BY e.fecha_evento DESC
            LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'] . '
        ';

        $stmt = $pdo->query($sql);
        echo json_encode([
            'ok' => true,
            'eventos' => $stmt->fetchAll(PDO::FETCH_ASSOC),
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
                e.id_evento, e.titulo, e.fecha_evento, e.estado, e.codigo_corto,
                et.nombre AS tipo_evento,
                CONCAT(u.nombres, ' ', IFNULL(u.apellidos, '')) AS organizador,
                u.telefono AS telefono_organizador, u.email AS email_organizador
            FROM evento_principal e
            LEFT JOIN evento_tipo et ON e.id_tipo = et.id_tipo
            LEFT JOIN usuario u ON e.id_usuario_creador = u.id_usuario
            WHERE e.id_evento = :id
        ");
        $stmtInfo->execute([':id' => $idEvento]);
        $evento = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        if (!$evento) {
            echo json_encode(['ok' => false, 'msg' => 'Evento no encontrado']);
            exit;
        }

        $stmtRes = $pdo->prepare("
            SELECT 
                r.id_reserva, r.fecha_reserva, r.estado, r.dedicatoria,
                p.nombre AS nombre_producto, p.precio, p.url_imagen,
                u.nombres AS nombre_interesado, u.apellidos AS apellido_interesado,
                u.whatsapp AS celular_interesado, u.email AS email_interesado
            FROM evento_reserva r
            JOIN producto p ON r.id_producto = p.id_producto
            LEFT JOIN usuario u ON r.id_usuario_interesado = u.id_usuario
            WHERE r.id_evento = :id
            ORDER BY r.fecha_reserva DESC
        ");
        $stmtRes->execute([':id' => $idEvento]);
        
        echo json_encode(['ok' => true, 'evento' => $evento, 'reservas' => $stmtRes->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ==========================================================================
    // --- ACCIÓN: ACTUALIZAR ESTADO EVENTO ---
    // ==========================================================================
    if ($method === 'POST' && $action === 'update_event_status') {
        $id = (int)($_POST['id_evento'] ?? 0);
        $est = $_POST['estado'] ?? '';
        $stmt = $pdo->prepare("UPDATE evento_principal SET estado = ? WHERE id_evento = ?");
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

        $stmt = $pdo->prepare("UPDATE evento_reserva SET estado = ? WHERE id_reserva = ?");
        $stmt->execute([$est, $idR]);

        // Si se marca como REGALADO o ENTREGADO, cerramos el ítem en la lista de regalos
        // Esto asegura que se sume al dinero y no se pueda volver a regalar
        if ($est === 'regalado' || $est === 'entregado') {
            $stmtGet = $pdo->prepare("SELECT id_evento, id_producto, id_usuario_interesado FROM evento_reserva WHERE id_reserva = ?");
            $stmtGet->execute([$idR]);
            $row = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $pdo->prepare("
                    UPDATE evento_lista_regalos 
                    SET estado_regalo='regalado', 
                        cantidad_regalada=cantidad_solicitada, 
                        id_usuario_comprador=?, 
                        fecha_compra=NOW() 
                    WHERE id_evento=? AND id_producto=? AND estado_regalo!='regalado' 
                    LIMIT 1
                ")->execute([$row['id_usuario_interesado'], $row['id_evento'], $row['id_producto']]);
            }
        }

        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado a ' . $est]);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error BD: ' . $e->getMessage()]);
}