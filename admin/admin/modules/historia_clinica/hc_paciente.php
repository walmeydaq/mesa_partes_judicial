<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    
    $id_paciente = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $id_establecimiento = $_SESSION['id_establecimiento'] ?? 0;

    // Obtener datos del paciente concatenando la nueva estructura de HC
    $stmt = $pdo->prepare("SELECT *, 
                          CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_hc_fmt,
                          DATE_FORMAT(fecha_nacimiento, '%d/%m/%Y') as fecha_nac_fmt 
                          FROM pacientes 
                          WHERE id_paciente = ? AND id_establecimiento = ?");
    $stmt->execute([$id_paciente, $id_establecimiento]);
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$paciente) {
        die("Paciente no encontrado o no pertenece a este establecimiento.");
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>HC: <?= $paciente['nombres'] ?> - SISMYPE</title>
    <style>
        .hc-container { display: flex; flex-direction: column; gap: 20px; }
        .info-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 10px; }
        .info-item label { display: block; font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; }
        .info-item span { font-size: 0.95rem; color: #1e293b; font-weight: 500; }
        
        .timeline-atencion { border-left: 3px solid var(--admin-primary); margin-left: 10px; padding-left: 20px; position: relative; margin-bottom: 30px; }
        .timeline-atencion::before { content: ''; position: absolute; left: -8px; top: 0; width: 13px; height: 13px; border-radius: 50%; background: var(--admin-primary); }
        .atencion-header { display: flex; justify-content: space-between; align-items: center; background: #f8fafc; padding: 10px 15px; border-radius: 6px; margin-bottom: 10px; }
        
        .sesion-row { border-bottom: 1px solid #f1f5f9; padding: 8px 0; }
        .indicacion-box { background: #fffbeb; border-left: 3px solid #f59e0b; padding: 8px 12px; margin-top: 5px; font-style: italic; font-size: 0.85rem; color: #92400e; }
        
        @media print {
            .admin-header, .sidebar, .admin-toolbar, .filters-bar, .no-print { display: none !important; }
            .admin-main { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .info-card { box-shadow: none; border: 1px solid #eee; }
            body { background: white; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'historia_clinica'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header no-print">
                <div>
                    <h1>Expediente Clínico Digital</h1>
                    <p>Historia Clínica N°: <strong><?= $paciente['codigo_hc_fmt'] ?></strong></p>
                </div>
                <div class="admin-toolbar">
                    <button type="button" id="btn-print-hc" class="btn primary">
                        <i class="fas fa-print"></i> Imprimir HC
                    </button>
                    <a href="historia_clinica.php" class="btn secondary">Volver</a>
                </div>
            </header>

            <section class="admin-content">
                <div class="hc-container">
                    <div class="info-card">
                        <h3 style="border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 15px;">
                            <i class="fas fa-user-medical"></i> Información del Paciente
                        </h3>
                        <div class="info-grid">
                            <div class="info-item"><label>Paciente</label><span><?= $paciente['nombres'] . ' ' . $paciente['apellidos'] ?></span></div>
                            <div class="info-item"><label>DNI</label><span><?= $paciente['dni'] ?></span></div>
                            <div class="info-item"><label>F. Nacimiento</label><span><?= $paciente['fecha_nac_fmt'] ?></span></div>
                            <div class="info-item"><label>Celular</label><span><?= $paciente['celular'] ?: '---' ?></span></div>
                            <div class="info-item"><label>Grupo Sanguíneo</label><span><?= $paciente['grupo_sanguineo'] ?: '---' ?></span></div>
                            <div class="info-item"><label>Ocupación</label><span><?= $paciente['ocupacion'] ?: '---' ?></span></div>
                        </div>
                        <div style="margin-top: 15px;">
                            <label style="font-size: 0.75rem; color: #64748b; font-weight: 600;">ALERGIAS / ANTECEDENTES</label>
                            <p style="font-size: 0.9rem; color: #dc2626; font-weight: bold;"><?= $paciente['antecedentes_alergias'] ?: 'Ninguna registrada.' ?></p>
                        </div>
                    </div>

                    <div class="admin-panel">
                        <h3 style="padding: 20px 20px 0 20px;"><i class="fas fa-history"></i> Historial de Atenciones y Procedimientos</h3>
                        <input type="hidden" id="id_paciente_hc" value="<?= $id_paciente ?>">
                        <div id="historial-atenciones-container" style="padding: 20px;">
                            <div style="text-align:center; padding: 40px;">
                                <i class="fas fa-spinner fa-spin fa-2x"></i><br>Cargando expediente...
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div id="modal-impresion-hc" class="modal">
        <div class="modal-content" style="max-width:500px; text-align:center;">
            <div class="modal-header">
                <h3>Imprimir Historia Clinica</h3>
                <button type="button" class="close-btn" data-modal-close="modal-impresion-hc">&times;</button>
            </div>
            <div style="padding: 20px;">
                <input type="hidden" id="print_id_hc_full">
                <p>Seleccione el formato:</p>
                <div style="display:flex; justify-content:center; gap:10px; margin-top:15px; flex-wrap: wrap;">
                    <button type="button" class="btn primary" data-print-format="a4">
                        <i class="fas fa-file-pdf"></i> HC A4
                    </button>
                    <button type="button" class="btn secondary" data-print-format="ticket">
                        <i class="fas fa-receipt"></i> HC Ticket
                    </button>
                    <button type="button" class="btn info" style="background-color: #17a2b8; color: white;" data-print-format="ficha">
                        <i class="fas fa-id-card"></i> Ficha de Datos
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="modal-editar-sesion-hc" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <h2>Editar Sesión desde HC</h2>
            <form id="form-edit-sesion-hc">
                <input type="hidden" name="action" value="update_sesion">
                <input type="hidden" name="id_sesion" id="hc_id_sesion_hidden">
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha Programada</label>
                        <input type="datetime-local" name="fecha_programada" id="hc-edit-fecha" class="filter-input">
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" id="hc-edit-estado" class="filter-input">
                            <option value="pendiente">Pendiente</option>
                            <option value="realizado">Realizado</option>
                            <option value="reprogramado">Reprogramado</option>
                            <option value="cancelado">Anulado</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-top:15px; width: 100%;">
                    <label>Indicaciones / Observaciones</label>
                    <textarea name="indicaciones" id="hc-edit-indicaciones" class="filter-input" rows="6" placeholder="Escriba las indicaciones aquí..." style="width:100%"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Guardar Cambios</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-editar-sesion-hc">Cancelar</button>
                </div>
            </form>
        </div>
    </div>    

    <script src="<?= autoVer('js/hc_paciente.js') ?>" defer></script>
</body>
</html>
