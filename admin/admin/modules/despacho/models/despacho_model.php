<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$action = $_GET['action'] ?? '';
$id_establecimiento = $_SESSION['id_establecimiento'] ?? null;

try {
    // 1. Listar encomiendas usando serie y número (Concatenados como Guía)
    if ($action === 'list_pendientes') {
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $sqlWhere = "FROM encomiendas e
                INNER JOIN clientes c ON e.id_destinatario = c.id_cliente
                INNER JOIN establecimientos est ON e.id_agencia_destino = est.id_establecimiento
                WHERE e.id_agencia_origen = ? AND e.estado_actual = 'admision' AND e.id_despacho IS NULL";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) $sqlWhere");
        $stmtCount->execute([$id_establecimiento]);
        $totalRecords = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $sql = "SELECT e.id_encomienda, 
                CONCAT(e.serie_doc, '-', e.num_doc) as codigo_guia, 
                e.peso_kg, e.tipo_pago, 
                c.nombres_razon as des_nombre, est.nombre as agencia_destino
                $sqlWhere
                ORDER BY e.id_encomienda DESC
                LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_establecimiento]);
        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ]);
        exit;
    }

    // 2. Guardar despacho con id_establecimiento e id_manifiesto
    if ($action === 'save_despacho' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->beginTransaction();

        $id_destino = (int)$_POST['id_agencia_destino'];
        $placa = strtoupper(trim($_POST['vehiculo_placa']));
        $conductor = strtoupper(trim($_POST['conductor_nombre']));
        $paquetes = $_POST['paquetes'] ?? [];

        if (empty($paquetes)) throw new Exception("Debe seleccionar al menos una encomienda.");

        // Obtener serie y correlativo para 'DS'
        $stmtS = $pdo->prepare("SELECT id_serie, serie_doc, correlativo FROM serie_docs 
                               WHERE id_establecimiento = ? AND id_tipo_doc = 'DS' LIMIT 1");
        $stmtS->execute([$id_establecimiento]);
        $confSerie = $stmtS->fetch(PDO::FETCH_ASSOC);

        if (!$confSerie) throw new Exception("No hay serie configurada para DESPACHOS (DS) en este local.");

        $serieActual = $confSerie['serie_doc'];
        $numeroAUsar = (int)$confSerie['correlativo'];

        // INSERT: Incluye id_establecimiento y los campos de documento
        $stmtD = $pdo->prepare("INSERT INTO despachos (
            id_tipo_doc, serie_doc, num_doc, id_establecimiento, id_agencia_origen, 
            id_agencia_destino, vehiculo_placa, conductor_nombre, id_usuario_crea
        ) VALUES ('DS', ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmtD->execute([
            $serieActual, 
            $numeroAUsar, 
            $id_establecimiento, 
            $id_establecimiento, 
            $id_destino, 
            $placa, 
            $conductor, 
            $_SESSION['usuario']['id_usuario']
        ]);
        
        $id_manifiesto = (int)$pdo->lastInsertId();

        // Actualizar correlativo en serie_docs
        $pdo->prepare("UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?")
            ->execute([$confSerie['id_serie']]);

        // Actualizar encomiendas vinculándolas al id_manifiesto (id_despacho)
        $stmtE = $pdo->prepare("UPDATE encomiendas SET id_despacho = ?, estado_actual = 'despachado' WHERE id_encomienda = ?");
        $stmtH = $pdo->prepare("INSERT INTO encomienda_estados (id_encomienda, estado, id_usuario_registra, observaciones) VALUES (?, 'despachado', ?, ?)");

        foreach ($paquetes as $id_envio) {
            $stmtE->execute([$id_manifiesto, $id_envio]);
            $stmtH->execute([$id_envio, $_SESSION['usuario']['id_usuario'], "Despacho: $serieActual-$numeroAUsar"]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'id_manifiesto' => $id_manifiesto, 'documento' => "$serieActual-$numeroAUsar"]);
        exit;
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    security_json_error($e);
}