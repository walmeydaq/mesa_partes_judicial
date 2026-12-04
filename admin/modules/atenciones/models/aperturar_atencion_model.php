<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
    $id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
    
    // Capturar el establecimiento de la sesión
    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;

    $action = $_REQUEST['action'] ?? '';

    if ($action === 'verify_full_paciente') {
        $dni = trim($_POST['dni'] ?? '');
        if (empty($dni)) throw new Exception('DNI requerido.');

        $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE dni = ?");
        $stmt->execute([$dni]);
        $pac = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmtC = $pdo->prepare("SELECT id_cita, dni, DATE_FORMAT(fecha_cita, '%d/%m/%Y %H:%i') as fecha_cita_fmt 
                            FROM programar_cita 
                            WHERE dni = ? AND estado IN ('PROGRAMADO', 'REPROGRAMADO') 
                            ORDER BY fecha_cita ASC");
        $stmtC->execute([$dni]);
        $citas = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        if (!$pac) {
            echo json_encode(['ok' => false, 'msg' => 'El paciente no está registrado.', 'citas' => $citas]);
        } else {
            echo json_encode(['ok' => true, 'paciente' => $pac, 'citas' => $citas]);
        }
        exit;
    }

    if ($action === 'save_apertura') {
        if ($id_establecimiento <= 0) throw new Exception('No se ha detectado un establecimiento activo en la sesión.');
        
        $id_paciente = (int)$_POST['id_paciente'];
        $id_cita = !empty($_POST['id_cita']) ? (int)$_POST['id_cita'] : null;

        $pdo->beginTransaction();

        $stmtSerie = $pdo->prepare("SELECT id_serie, serie_doc, correlativo 
                                    FROM serie_docs 
                                    WHERE id_establecimiento = ? AND id_tipo_doc = 'AT' 
                                    FOR UPDATE");
        $stmtSerie->execute([$id_establecimiento]);
        $confSerie = $stmtSerie->fetch(PDO::FETCH_ASSOC);

        if (!$confSerie) {
            throw new Exception("No hay una serie configurada para 'AT'.");
        }

        $serieActual = $confSerie['serie_doc'];
        $numeroAUsar = (int)$confSerie['correlativo'];
        $codigoVisual = "AT/" . $serieActual . "-" . $numeroAUsar;

        $sql = "INSERT INTO atenciones (
                    id_paciente, 
                    id_usuario_apertura, 
                    id_establecimiento, 
                    id_tipo_doc, 
                    serie_doc, 
                    num_doc, 
                    total, 
                    saldo, 
                    estado_atencion, 
                    estado_pago,
                    fecha_atencion
                ) VALUES (?, ?, ?, 'AT', ?, ?, 0.00, 0.00, 'admision', 'pendiente', NOW())";

        $pdo->prepare($sql)->execute([
            $id_paciente, 
            $id_usuario, 
            $id_establecimiento, 
            $serieActual, 
            $numeroAUsar
        ]);

        // ACTUALIZAR CORRELATIVO
        $pdo->prepare("UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?")
            ->execute([$confSerie['id_serie']]);

        if ($id_cita) {
            $pdo->prepare("UPDATE programar_cita SET estado = 'ASISTIO' WHERE id_cita = ?")->execute([$id_cita]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Atención ' . $codigoVisual . ' aperturada correctamente.']);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}