<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

try {
    if (!isset($_SESSION['usuario'])) throw new Exception('Acceso denegado.');

    $start = $_GET['start'] ?? null;
    $end = $_GET['end'] ?? null;

    if (!$start || !$end) throw new Exception('Rango de fechas no definido.');

    $eventos = [];

    // 1. Obtener Citas Generales (Tabla programar_cita)
    $sqlCitas = "SELECT id_cita as id, consultante as title, fecha_cita as start, estado, 'cita' as tipo 
                 FROM programar_cita 
                 WHERE fecha_cita BETWEEN ? AND ? AND estado != 'ANULADO'";
    $stmtC = $pdo->prepare($sqlCitas);
    $stmtC->execute([$start, $end]);
    $citas = $stmtC->fetchAll(PDO::FETCH_ASSOC);

    foreach ($citas as $c) {
        $eventos[] = [
            'id' => 'C-' . $c['id'],
            'title' => 'CITA: ' . $c['title'],
            'start' => $c['start'],
            'backgroundColor' => '#3b82f6', // Azul
            'borderColor' => '#2563eb',
            'extendedProps' => ['tipo' => 'cita', 'real_id' => $c['id']]
        ];
    }

    // 2. Obtener Sesiones de Tratamiento (Tabla atencion_sesiones)
    $sqlSesiones = "SELECT s.id_sesion as id, CONCAT(p.nombres, ' (S', s.numero_sesion, ')') as title, 
                           s.fecha_programada as start, s.estado, 'sesion' as tipo, ad.id_atencion
                    FROM atencion_sesiones s
                    INNER JOIN atencion_detalles ad ON s.id_detalle = ad.id_detalle
                    INNER JOIN atenciones a ON ad.id_atencion = a.id_atencion
                    INNER JOIN pacientes p ON a.id_paciente = p.id_paciente
                    WHERE s.fecha_programada BETWEEN ? AND ? AND s.estado != 'cancelado'";
    $stmtS = $pdo->prepare($sqlSesiones);
    $stmtS->execute([$start, $end]);
    $sesiones = $stmtS->fetchAll(PDO::FETCH_ASSOC);

    foreach ($sesiones as $s) {
        $eventos[] = [
            'id' => 'S-' . $s['id'],
            'title' => $s['title'],
            'start' => $s['start'],
            'backgroundColor' => '#10b981', // Verde
            'borderColor' => '#059669',
            'extendedProps' => [
                'tipo' => 'sesion', 
                'real_id' => $s['id'],
                'id_atencion' => $s['id_atencion']
            ]
        ];
    }

    echo json_encode($eventos);

} catch (Throwable $e) {
    security_json_error($e);
}