<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $id_atencion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $stmt = $pdo->prepare("SELECT 
                        CONCAT(a.id_tipo_doc, '/', a.serie_doc, '-', a.num_doc) as codigo_atencion, 
                        p.nombres, p.apellidos, p.dni 
                        FROM atenciones a 
                        INNER JOIN pacientes p ON a.id_paciente = p.id_paciente 
                        WHERE a.id_atencion = ?");
    $stmt->execute([$id_atencion]);
    $atencion = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$atencion) {
        die("Atención no encontrada.");
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sesiones: <?= $atencion['codigo_atencion'] ?> - SISMYPE</title>
    <style>
        .servicio-header { background: #f3f4f6; padding: 10px; border-radius: 5px; margin-top: 20px; border-left: 4px solid var(--admin-primary); font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
        .header-actions { display: flex; gap: 10px; }
        .sesion-card { background: #fff; border: 1px solid #ddd; padding: 10px; margin-top: 10px; border-radius: 5px; display: grid; grid-template-columns: 100px 1fr 180px 100px 50px; gap: 10px; align-items: center; }
        .estado-pendiente { color: #f59e0b; font-weight: bold; }
        .estado-realizado { color: #10b981; font-weight: bold; }
        .estado-reprogramado { color: #3b82f6; font-weight: bold; }
        .estado-cancelado { color: #ef4444; font-weight: bold; }
        #edit-indicaciones { width: 100%; box-sizing: border-box; resize: vertical; }
        .btn.info { background-color: #0ea5e9; color: white; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'sesiones_lista'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>Control de Sesiones</h1>
                    <p>Paciente: <?= $atencion['nombres'] . ' ' . $atencion['apellidos'] ?> (DNI: <?= $atencion['dni'] ?>)</p>
                </div>
                <button type="button" id="btn-retornar-origen" class="btn secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </header>

            <section class="admin-content">
                <input type="hidden" id="id_atencion_url" value="<?= $id_atencion ?>">
                <div id="contenedor-servicios-sesiones"></div>
            </section>
        </main>
    </div>

    <div id="modal-editar-sesion" class="modal">
        <div class="modal-content" style="max-width: 650px;">
            <h2>Gestionar Sesión</h2>
            <form id="form-gestion-sesion">
                <input type="hidden" name="id_sesion" id="id_sesion_hidden">
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha y Hora Programada</label>
                        <input type="datetime-local" name="fecha_programada" id="edit-fecha" class="filter-input">
                    </div>
                    <div class="form-group">
                        <label>Estado de la Sesión</label>
                        <select name="estado" id="edit-estado" class="filter-input">
                            <option value="pendiente">Pendiente</option>
                            <option value="realizado">Realizado</option>
                            <option value="reprogramado">Reprogramado</option>
                            <option value="cancelado">Anulado</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-top:15px; width: 100%;">
                    <label>Indicaciones del Médico</label>
                    <textarea name="indicaciones" id="edit-indicaciones" class="filter-input" rows="5" placeholder="Observaciones..." style="width: 100%;"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Actualizar Sesión</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-editar-sesion">Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-bulk-schedule" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <h2>Programar Fechas Masivamente</h2>
            <form id="form-bulk-schedule">
                <input type="hidden" name="id_detalle" id="bulk_id_detalle">
                <div class="form-group">
                    <label>Fecha y Hora Inicial (Primera sesión a programar)</label>
                    <input type="datetime-local" name="fecha_inicio" required class="filter-input">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Cada cuántos días</label>
                        <input type="number" name="intervalo_dias" value="1" min="1" required class="filter-input">
                    </div>
                    <div class="form-group">
                        <label>Desde la sesión:</label>
                        <select name="desde_sesion" id="bulk_desde_sesion" class="filter-input">
                            </select>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #666; margin-top: 10px;">
                    * Las fechas se asignarán correlativamente a partir de la sesión seleccionada.
                </p>
                <div class="modal-actions">
                    <button type="submit" class="btn info">Programar Todo</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-bulk-schedule">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= autoVer('js/sesiones.js') ?>" defer></script>
</body>
</html>
