<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$action = $_GET['action'] ?? '';
$id_est = $_SESSION['id_establecimiento'];

try {
    if ($action === 'get_detalle') {
        $id = (int)$_GET['id'];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        // Cabecera del despacho
        $stmt = $pdo->prepare("SELECT d.*, e.nombre as agencia_origen FROM despachos d 
                               INNER JOIN establecimientos e ON d.id_agencia_origen = e.id_establecimiento 
                               WHERE d.id_despacho= ?");
        $stmt->execute([$id]);
        $cab = $stmt->fetch(PDO::FETCH_ASSOC);

        $sqlItemsWhere = "FROM encomiendas e 
                                INNER JOIN clientes r ON e.id_remitente = r.id_cliente
                                INNER JOIN clientes d ON e.id_destinatario = d.id_cliente
                                WHERE e.id_despacho = ? AND e.estado_actual = 'despachado'";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlItemsWhere");
        $stmtCount->execute([$id]);
        $totalRecords = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $stmtI = $pdo->prepare("SELECT e.id_encomienda, e.serie_doc, e.num_doc, e.peso_kg,
                                r.nombres_razon as remitente, d.nombres_razon as destinatario 
                                $sqlItemsWhere
                                ORDER BY e.id_encomienda ASC
                                LIMIT $limit OFFSET $offset");
        $stmtI->execute([$id]);

        echo json_encode([
            'ok' => true,
            'cab' => $cab,
            'items' => $stmtI->fetchAll(PDO::FETCH_ASSOC),
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ]);
        exit;
    }

    if ($action === 'save_recepcion') {
        $pdo->beginTransaction();
        $items = $_POST['items'] ?? [];
        $id_usuario = $_SESSION['usuario']['id_usuario'];

        foreach ($items as $id_enc) {
            // Cambiamos estado a arribado y actualizamos ubicación física al local actual
            $stmt = $pdo->prepare("UPDATE encomiendas SET estado_actual = 'arribado', id_establecimiento = ? WHERE id_encomienda = ?");
            $stmt->execute([$id_est, $id_enc]);

            $stmtH = $pdo->prepare("INSERT INTO encomienda_estados (id_encomienda, estado, id_usuario_registra, observaciones) 
                                    VALUES (?, 'arribado', ?, 'Carga recibida en agencia de destino')");
            $stmtH->execute([$id_enc, $id_usuario]);
        }
        
        $pdo->commit();
        echo json_encode(['ok' => true]);
        exit;
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    security_json_error($e);
}