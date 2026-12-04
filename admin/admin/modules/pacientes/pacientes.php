<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php'; 
    $id_edit = $_GET['edit'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pacientes - SISMYPE</title>
    <style>
        .form-group-full { width: 100%; margin-bottom: 15px; }
        .form-group-full textarea { width: 100%; padding: 8px 9px; border-radius: 7px; border: 1px solid #d1d5db; font-size: 0.9rem; resize: vertical; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'pacientes'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1><?= $id_edit ? 'Editar Paciente' : 'Alta de Pacientes' ?></h1>
                <p><?= $id_edit ? 'Edita los datos del paciente' : 'Registra el alta del paciente' ?></p>
            </header>

            <section class="admin-content">
                <div id="panel-form" class="admin-panel">
                    <div class="tabs-container">
                        <button class="tab-btn active" data-tab="pers">Datos Personales</button>
                        <button class="tab-btn" data-tab="med">Antecedentes y Datos Clínicos</button>
                    </div>

                    <form id="form-paciente-registro" class="panel-form" style="max-width: 100%;">
                        <input type="hidden" name="id_paciente" id="id_paciente_hidden" value="<?= htmlspecialchars($id_edit) ?>">
                        
                        <div id="tab-pers" class="tab-content active">
                            <fieldset class="form-section">
                              <legend>Datos personales</legend>
                            <div class="form-grid">
                                <div class="form-column">
                                    <div class="form-group"><label>DNI *</label><input type="text" name="dni" required id="reg_dni"></div>
                                    <div class="form-group"><label>Nombres *</label><input type="text" name="nombres" required id="reg_nombres"></div>
                                    <div class="form-group"><label>Apellidos *</label><input type="text" name="apellidos" required></div>
                                    <div class="form-group"><label>Fecha Nacimiento</label><input type="date" name="fecha_nacimiento"></div>
                                    <div class="form-group">
                                        <label>Sexo</label>
                                        <select name="sexo">
                                            <option value="">Seleccionar</option>
                                            <option value="M">Masculino</option>
                                            <option value="F">Femenino</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-column">
                                    <div class="form-group"><label>Celular</label><input type="text" name="celular"></div>
                                    <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                                    <div class="form-group">
                                        <label>Estado Civil</label>
                                        <select name="estado_civil">
                                            <option value="Soltero">Soltero/a</option>
                                            <option value="Casado">Casado/a</option>
                                            <option value="Divorciado">Divorciado/a</option>
                                            <option value="Viudo">Viudo/a</option>
                                        </select>
                                    </div>
                                    <div class="form-group"><label>Ocupación</label><input type="text" name="ocupacion"></div>
                                    <div class="form-group"><label>Dirección</label><input type="text" name="direccion"></div>
                                </div>
                            </div>
                            </fieldset>
                        </div>

                        <div id="tab-med" class="tab-content">
                            <fieldset class="form-section">
                              <legend>Antecedentes y datos clínicos</legend>
                            <div class="form-group">
                                <label>Grupo Sanguíneo</label>
                                <select name="grupo_sanguineo" style="width: auto; min-width: 200px;">
                                    <option value="">Seleccionar</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                </select>
                            </div>
                            <div class="form-group-full"><label>Alergias</label><textarea name="antecedentes_alergias" rows="2"></textarea></div>
                            <div class="form-group-full"><label>Antecedentes Patológicos</label><textarea name="antecedentes_patologicos" rows="2"></textarea></div>
                            <div class="form-group-full"><label>Hábitos Nocivos (Alcohol/Tabaco/Otros)</label><textarea name="habitos_nocivos" rows="2"></textarea></div>
                            <div class="form-group-full"><label>Medicación Actual</label><textarea name="medicacion_actual" rows="2"></textarea></div>
                            <div class="form-group-full"><label>Datos Adicionales / Observaciones</label><textarea name="datos_adicionales" rows="2"></textarea></div>
                            </fieldset>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn primary">Guardar Paciente</button>
                            <a href="../historia_clinica/historia_clinica.php" class="btn secondary">Ir a H.C.</a>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= autoVer('js/pacientes.js') ?>" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            const dni = params.get('dni_prefill');
            const nombre = params.get('nombre_prefill');
            if (dni) document.getElementById('reg_dni').value = dni;
            if (nombre) document.getElementById('reg_nombres').value = nombre;
        });
    </script>
</body>
</html>
