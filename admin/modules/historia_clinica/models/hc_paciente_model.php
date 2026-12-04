<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Sesión expirada.');
    $action = $_REQUEST['action'] ?? '';

    if ($action === 'get_full_hc') {
        $id_paciente = (int)$_GET['id_paciente'];

        $sqlAtenciones = "SELECT id_atencion, 
                        CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_atencion, 
                        DATE_FORMAT(fecha_atencion, '%d/%m/%Y %H:%i') as fecha_fmt, 
                        estado_atencion, total 
                        FROM atenciones WHERE id_paciente = ? ORDER BY fecha_atencion DESC";
        $stmtA = $pdo->prepare($sqlAtenciones);
        $stmtA->execute([$id_paciente]);
        $atenciones = $stmtA->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];

        foreach ($atenciones as $at) {
            $sqlDetalles = "SELECT ad.id_detalle, sm.nombre as servicio_nombre 
                            FROM atencion_detalles ad 
                            INNER JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio 
                            WHERE ad.id_atencion = ?";
            $stmtD = $pdo->prepare($sqlDetalles);
            $stmtD->execute([$at['id_atencion']]);
            $detalles = $stmtD->fetchAll(PDO::FETCH_ASSOC);

            foreach ($detalles as &$det) {
                // Se incluye id_sesion para poder referenciar la edición
                $sqlSesiones = "SELECT s.id_sesion, s.numero_sesion, s.fecha_programada, s.estado, s.indicaciones, u.nombres as editor
                                FROM atencion_sesiones s
                                LEFT JOIN usuario u ON s.id_usuario_edicion = u.id_usuario
                                WHERE s.id_detalle = ? ORDER BY s.numero_sesion ASC";
                $stmtS = $pdo->prepare($sqlSesiones);
                $stmtS->execute([$det['id_detalle']]);
                $det['sesiones'] = $stmtS->fetchAll(PDO::FETCH_ASSOC);
            }

            $at['servicios'] = $detalles;
            $resultado[] = $at;
        }

        echo json_encode(['ok' => true, 'data' => $resultado]);
        exit;
    }

    // NUEVA ACCIÓN: Obtener datos de una sesión específica
    if ($action === 'get_sesion') {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM atencion_sesiones WHERE id_sesion = ?");
        $stmt->execute([$id]); 
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $data]);
        exit;
    }

    // NUEVA ACCIÓN: Actualizar la sesión desde la HC
    if ($action === 'update_sesion') {
        $id_sesion = (int)$_POST['id_sesion'];
        $fecha = !empty($_POST['fecha_programada']) ? $_POST['fecha_programada'] : null;
        $estado = $_POST['estado'];
        $indicaciones = $_POST['indicaciones'];
        $id_usuario_edicion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? null;
        
        $sql = "UPDATE atencion_sesiones SET fecha_programada = ?, estado = ?, indicaciones = ?, id_usuario_edicion = ? WHERE id_sesion = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$fecha, $estado, $indicaciones, $id_usuario_edicion, $id_sesion]);
        
        echo json_encode(['ok' => true, 'msg' => 'Sesión actualizada desde el historial.']);
        exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}