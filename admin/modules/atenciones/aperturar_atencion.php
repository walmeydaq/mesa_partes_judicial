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
    <title>Aperturar Atención -SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Aperturar Nueva Atención</h1>
                <a href="atenciones.php" class="btn secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Listado
                </a>
            </header>

            <section class="admin-content">
                <div class="admin-panel" style="max-width: 700px; margin: 0 auto;">
                    <form id="form-apertura-atencion">
                        <div class="form-group">
                            <label>DNI del Paciente</label>
                            <div style="display:flex; gap:10px;">
                                <input type="text" id="dni-busqueda" class="filter-input" placeholder="Ingrese DNI para buscar" required>
                                <button type="button" id="btn-verificar-pac" class="btn secondary">Verificar</button>
                                <a href="pacientes.php" id="btn-crear-pac-link" class="btn primary" style="display:none; background-color: #28a745; text-decoration: none; align-items: center; justify-content: center;">
                                    <i class="fas fa-user-plus"></i> Crear Paciente
                                </a>
                            </div>
                        </div>

                        <div id="info-paciente-container" class="admin-panel" style="display:none; background: #f4f7f6; border-left: 5px solid var(--admin-primary); margin: 20px 0;">
                            <h3 style="margin-top:0; color:var(--admin-primary);"><i class="fas fa-user-check"></i> Datos del Paciente</h3>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 0.95rem;">
                                <div><strong>Nombres:</strong> <span id="p-nombres"></span></div>
                                <div><strong>Apellidos:</strong> <span id="p-apellidos"></span></div>
                                <div><strong>N° Historia:</strong> <span id="p-historia"></span></div>
                                <div><strong>Celular:</strong> <span id="p-celular"></span></div>
                                <div><strong>Email:</strong> <span id="p-email"></span></div>
                                <div><strong>Dirección:</strong> <span id="p-direccion"></span></div>
                            </div>
                            <input type="hidden" name="id_paciente" id="id_paciente_hidden">
                        </div>

                        <div class="form-group">
                            <label>Vincular Cita Programada (Opcional)</label>
                            <select id="select-citas-pendientes" name="id_cita" class="filter-input">
                                <option value="">Atención Directa (Sin cita previa)</option>
                            </select>
                        </div>

                        <div class="modal-actions" style="justify-content: flex-start; margin-top: 30px;">
                            <button type="submit" id="btn-guardar-apertura" class="btn primary" disabled>Confirmar Apertura</button>
                            <a href="atenciones.php" class="btn secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>

    <script src="<?= autoVer('js/aperturar_atencion.js') ?>" defer></script>
</body>
</html>
