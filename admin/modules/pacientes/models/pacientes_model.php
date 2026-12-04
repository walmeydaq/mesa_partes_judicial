<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {

    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;
    if ($id_establecimiento <= 0) {
        throw new Exception('No se ha detectado un establecimiento activo en la sesión.');
    }

    $action = $_REQUEST['action'] ?? '';

    // Acción para obtener datos en modo edición
    if ($action === 'get') {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT *, CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as hc_formateada FROM pacientes WHERE id_paciente = ?");
        $stmt->execute([$id]);
        $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$paciente) throw new Exception('Paciente no encontrado.');
        echo json_encode(['ok' => true, 'data' => $paciente]);
        exit;
    }

    if ($action === 'save') {
        $id = !empty($_POST['id_paciente']) ? (int)$_POST['id_paciente'] : null;
        
        if (empty($_POST['dni']) || empty($_POST['nombres'])) {
            throw new Exception('DNI y Nombres son obligatorios.');
        }

        // Validación de DNI único (solo para nuevos registros)
        if (!$id) {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM pacientes WHERE dni = ?");
            $stmtCheck->execute([$_POST['dni']]);
            if ($stmtCheck->fetchColumn() > 0) {
                throw new Exception('El DNI ingresado ya se encuentra registrado para otro paciente.');
            }
        }

        $pdo->beginTransaction();

        // Parámetros básicos para UPDATE e INSERT
        $params = [
            $_POST['dni'],
            $_POST['nombres'],
            $_POST['apellidos'],
            !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null,
            $_POST['sexo'] ?? null,
            $_POST['direccion'] ?? '',
            $_POST['celular'] ?? '',
            $_POST['email'] ?? '',
            $_POST['estado_civil'] ?? 'Soltero',
            $_POST['ocupacion'] ?? '',
            !empty($_POST['grupo_sanguineo']) ? $_POST['grupo_sanguineo'] : null,
            $_POST['antecedentes_alergias'] ?? '',
            $_POST['antecedentes_patologicos'] ?? '',
            $_POST['habitos_nocivos'] ?? '',
            $_POST['datos_adicionales'] ?? '',
            $_POST['medicacion_actual'] ?? ''
        ];

        if ($id) {
            // EDICIÓN
            $sql = "UPDATE pacientes SET 
                        dni=?, nombres=?, apellidos=?, fecha_nacimiento=?, sexo=?, direccion=?, 
                        celular=?, email=?, estado_civil=?, ocupacion=?, grupo_sanguineo=?, antecedentes_alergias=?, 
                        antecedentes_patologicos=?, habitos_nocivos=?, datos_adicionales=?, medicacion_actual=?
                    WHERE id_paciente=?";
            $params[] = $id;
        } else {
            // NUEVO REGISTRO: Bloqueo de fila para serie HC
            $stmtSerie = $pdo->prepare("SELECT id_serie, serie_doc, correlativo FROM serie_docs 
                                        WHERE id_establecimiento = ? AND id_tipo_doc = 'HC' FOR UPDATE");
            $stmtSerie->execute([$id_establecimiento]);
            $confSerie = $stmtSerie->fetch(PDO::FETCH_ASSOC);

            if (!$confSerie) {
                throw new Exception("No existe una serie configurada (tipo HC) para este establecimiento.");
            }

            $serieAUsar = $confSerie['serie_doc'];
            $numAUsar = (int)$confSerie['correlativo'];

            // Verificación de unicidad física antes de insertar
            $stmtVerificar = $pdo->prepare("SELECT COUNT(*) FROM pacientes WHERE id_tipo_doc = 'HC' AND serie_doc = ? AND num_doc = ?");
            $stmtVerificar->execute([$serieAUsar, $numAUsar]);
            if ($stmtVerificar->fetchColumn() > 0) {
                throw new Exception("Conflicto de numeración: El código $serieAUsar-$numAUsar ya existe.");
            }

            $sql = "INSERT INTO pacientes (
                        dni, nombres, apellidos, fecha_nacimiento, sexo, direccion, 
                        celular, email, estado_civil, ocupacion, grupo_sanguineo, antecedentes_alergias, 
                        antecedentes_patologicos, habitos_nocivos, datos_adicionales, medicacion_actual,
                        id_tipo_doc, serie_doc, num_doc, id_establecimiento, fecha_registro
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'HC', ?, ?, ?, NOW())";
            
            $params[] = $serieAUsar;
            $params[] = $numAUsar;
            $params[] = $id_establecimiento;

            // Actualizar correlativo
            $pdo->prepare("UPDATE serie_docs SET correlativo = correlativo + 1 WHERE id_serie = ?")
                ->execute([$confSerie['id_serie']]);
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Paciente guardado correctamente.']);
        exit;

    }

} catch (Throwable $e) {
    security_json_error($e);
}