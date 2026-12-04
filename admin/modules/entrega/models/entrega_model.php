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


$action = $_GET['action'] ?? '';
$id_est_actual = $_SESSION['id_establecimiento'] ?? null;

try {
    if ($action === 'buscar_guia') {
        $serie = $_GET['serie'] ?? '';
        $num = (int)($_GET['num'] ?? 0);
        
        $sql = "SELECT e.*, c.nombres_razon as destinatario_nombre, c.dni_ruc as destinatario_dni 
                FROM encomiendas e
                INNER JOIN clientes c ON e.id_destinatario = c.id_cliente
                WHERE e.serie_doc = ? 
                  AND e.num_doc = ? 
                  AND e.id_agencia_destino = ? 
                  AND e.estado_actual = 'arribado'";
                  
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$serie, $num, $id_est_actual]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo $data ? json_encode(['ok' => true, 'data' => $data]) : json_encode(['ok' => false, 'msg' => 'No encontrada o no arribada en esta sede.']);
        exit;
    }

    if ($action === 'buscar_dni') {
        $dni = $_GET['dni'] ?? '';
        $sql = "SELECT e.*, c.nombres_razon as destinatario_nombre, c.dni_ruc as destinatario_dni 
                FROM encomiendas e
                INNER JOIN clientes c ON e.id_destinatario = c.id_cliente
                WHERE c.dni_ruc = ? AND e.id_agencia_destino = ? AND e.estado_actual = 'arribado'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$dni, $id_est_actual]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo count($data) > 0 ? json_encode(['ok' => true, 'data' => $data]) : json_encode(['ok' => false, 'msg' => 'No hay bultos para este DNI en esta sede.']);
        exit;
    }

    if ($action === 'procesar_entrega') {
        $id_enc = (int)$_POST['id_encomienda'];
        $clave = trim($_POST['clave_validar']);

        $stmt = $pdo->prepare("SELECT clave_recojo FROM encomiendas WHERE id_encomienda = ?");
        $stmt->execute([$id_enc]);
        $real = $stmt->fetchColumn();

        if ($real !== $clave) throw new Exception("CLAVE DE SEGURIDAD INCORRECTA.");

        $pdo->beginTransaction();
        
        $id_usuario_sesion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario'];

        // Ahora que ya agregaste las columnas, ya podemos guardar fecha y usuario aquí
        $sql_update = "UPDATE encomiendas 
                       SET estado_actual = 'entregado', 
                           fecha_entrega = NOW(), 
                           id_usuario_entrega = ? 
                       WHERE id_encomienda = ?";
        $pdo->prepare($sql_update)->execute([$id_usuario_sesion, $id_enc]);
        
        // También guardamos en el historial (encomienda_estados)
        $sql_historial = "INSERT INTO encomienda_estados (id_encomienda, estado, id_usuario_registra, fecha_registro) 
                          VALUES (?, 'entregado', ?, NOW())";
        $pdo->prepare($sql_historial)->execute([$id_enc, $id_usuario_sesion]);
            
        $pdo->commit();
        echo json_encode(['ok' => true]);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}