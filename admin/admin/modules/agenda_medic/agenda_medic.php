<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php'; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agenda Médica - SISMYPE</title>
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />
    <style>
        .admin-panel { padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        #calendar { max-width: 100%; margin: 0 auto; height: 750px; }
        .fc-event { cursor: pointer; padding: 2px 5px; }
        .legend-bar { display: flex; gap: 20px; margin-bottom: 15px; padding: 10px; background: #f8fafc; border-radius: 6px; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 0.85rem; font-weight: 600; }
        .dot { width: 12px; height: 12px; border-radius: 50%; }
        /* Colores de la agenda */
        .bg-cita { background-color: #3b82f6; } /* Azul para citas generales */
        .bg-sesion { background-color: #10b981; } /* Verde para sesiones médicas */
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'agenda_medic'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>Agenda Médica Global</h1>
                    <p>Visualización de Citas y Sesiones Programadas</p>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="legend-bar">
                        <div class="legend-item"><span class="dot bg-cita"></span> Citas Generales</div>
                        <div class="legend-item"><span class="dot bg-sesion"></span> Sesiones de Tratamiento</div>
                    </div>

                    <div id='calendar'></div>
                </div>
            </section>
        </main>
    </div>

    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    <script src="<?= autoVer('js/agenda_medic.js') ?>" defer></script>
</body>
</html>
