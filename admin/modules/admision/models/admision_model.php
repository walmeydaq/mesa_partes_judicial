<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso denegado']);
    exit;
}


$action = $_GET['action'] ?? '';
$id_usuario_sesion = $_SESSION['usuario']['id_usuario'];
$id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;

// --- NUEVA ACCIÓN: LISTAR AGENCIAS ---
if ($action === 'list_agencias') {
    try {
        $stmt = $pdo->query("SELECT id_establecimiento, nombre FROM establecimientos WHERE estado = 1 ORDER BY nombre ASC");
        $agencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $agencias]);
    } catch (Throwable $e) {
    security_json_error($e);
}
    exit;
}

// --- ACCIÓN: GUARDAR ADMISIÓN ---
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $stmtSerie = $pdo->prepare("SELECT id_serie, serie_doc, correlativo FROM serie_docs 
                                    WHERE id_establecimiento = ? AND id_tipo_doc = 'SE' LIMIT 1");
        $stmtSerie->execute([$id_establecimiento]);
        $confSerie = $stmtSerie->fetch(PDO::FETCH_ASSOC);

        if (!$confSerie) throw new Exception("No hay una serie configurada para SE en este local.");

        $serieActual = $confSerie['serie_doc'];
        $numeroAUsar = (int)$confSerie['correlativo'];

        function obtenerOCrearCliente($pdo, $dni, $nombre) {
            $stmt = $pdo->prepare("SELECT id_cliente FROM clientes WHERE dni_ruc = ?");
            $stmt->execute([$dni]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cliente) return (int)$cliente['id_cliente'];
            
            $ins = $pdo->prepare("INSERT INTO clientes (dni_ruc, nombres_razon) VALUES (?, ?)");
            $ins->execute([$dni, strtoupper($nombre)]);
            return (int)$pdo->lastInsertId();
        }

        $remitente_id = obtenerOCrearCliente($pdo, $_POST['remitente_dni'], $_POST['remitente_nombre']);
        $destinatario_id = obtenerOCrearCliente($pdo, $_POST['destinatario_dni'], $_POST['destinatario_nombre']);

        $sqlEnc = "INSERT INTO encomiendas (
            id_tipo_doc, serie_doc, num_doc, 
            id_remitente, id_destinatario, 
            id_agencia_origen, id_agencia_destino, id_establecimiento,
            descripcion_contenido, peso_kg, precio_flete, 
            tipo_pago, clave_recojo, estado_actual, id_usuario_admision
        ) VALUES (
            'SE', :serie, :num, 
            :rem, :des, :org, :dst, :est,
            :cont, :peso, :prec, :tpago, :clave, 'admision', :user
        )";

        $stmtEnc = $pdo->prepare($sqlEnc);
        $stmtEnc->execute([
            ':serie' => $serieActual,
            ':num'   => $numeroAUsar,
            ':rem'   => $remitente_id,
            ':des'   => $destinatario_id,
            ':org'   => $id_establecimiento,
            ':dst'   => $_POST['id_agencia_destino'],
            ':est'   => $id_establecimiento,
            ':cont'  => $_POST['contenido'] ?? 'ENCOMIENDA',
            ':peso'  => $_POST['peso'],
            ':prec'  => $_POST['precio'],
            ':tpago' => $_POST['tipo_pago'],
            ':clave' => $_POST['clave_recojo'],
            ':user'  => $id_usuario_sesion
        ]);

        $id_generado = $pdo->lastInsertId();

        $pdo->prepare("UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?")
            ->execute([$confSerie['id_serie']]);

        $pdo->prepare("INSERT INTO encomienda_estados (id_encomienda, estado, id_usuario_registra) VALUES (?, 'admision', ?)")
            ->execute([$id_generado, $id_usuario_sesion]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'id_encomienda' => $id_generado, 'codigo' => "$serieActual-$numeroAUsar"]);

    } catch (Throwable $e) {
    security_json_error($e);
}
    exit;
}