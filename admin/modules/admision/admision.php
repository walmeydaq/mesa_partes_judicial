<?php
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
?>
<style>
    /* Forzar rejilla de dos columnas para los bloques de clientes */
    .grid-2-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .bloque-admision {
        margin-bottom: 25px;
        padding: 20px;
        background: #fff;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .bloque-titulo {
        font-size: 1rem;
        font-weight: 700;
        color: #0369a1;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
        padding-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    @media (max-width: 768px) {
        .grid-2-col { grid-template-columns: 1fr; }
    }
</style>

<div class="admin-layout">
    <?php $currentPage = 'admision'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Admisión de Encomiendas</h1>
            <p>Gestión de envíos con clave de seguridad.</p>
        </header>

        <section class="admin-content">
            <form id="form-admision" class="panel-form">

                <fieldset class="form-section">
                    <legend><i class="fas fa-users"></i> Identificación de clientes</legend>
                    <div class="grid-2-col">
                        <div class="form-inline" style="display: flex; flex-direction: column; gap: 10px; background: #f0f9ff; border: 1px solid #bae6fd;">
                            <div class="filter-group">
                                <label>DNI Remitente</label>
                                <div style="display:flex; gap:5px;">
                                    <input type="text" id="remitente_dni" name="remitente_dni" class="filter-input" required maxlength="11">
                                    <button type="button" id="btn-buscar-remitente" class="btn primary"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Nombre Completo / Razón Social</label>
                                <input type="text" id="remitente_nombre" name="remitente_nombre" class="filter-input" readonly required>
                            </div>
                        </div>
                        <div class="form-inline" style="display: flex; flex-direction: column; gap: 10px; background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <div class="filter-group">
                                <label>DNI Destinatario</label>
                                <div style="display:flex; gap:5px;">
                                    <input type="text" id="destinatario_dni" name="destinatario_dni" class="filter-input" required maxlength="11">
                                    <button type="button" id="btn-buscar-destinatario" class="btn primary"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Nombre Completo / Razón Social</label>
                                <input type="text" id="destinatario_nombre" name="destinatario_nombre" class="filter-input" readonly required>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend><i class="fas fa-truck-loading"></i> Detalles del envío y flete</legend>
                    <div class="form-row">
                        <div class="filter-group">
                            <label>Agencia Destino</label>
                            <select name="id_agencia_destino" id="id_agencia_destino" class="filter-input" required>
                                <option value="">Cargando agencias...</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Peso (KG)</label>
                            <input type="number" step="0.01" name="peso" class="filter-input" required>
                        </div>
                        <div class="filter-group">
                            <label>Costo (S/)</label>
                            <input type="number" step="0.10" name="precio" class="filter-input" required>
                        </div>
                        <div class="filter-group">
                            <label>Tipo de Pago</label>
                            <select name="tipo_pago" class="filter-input">
                                <option value="origen">Pagado en Origen</option>
                                <option value="destino">Pago en Destino</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend><i class="fas fa-box"></i> Descripción de la carga</legend>
                    <div class="form-row">
                        <div class="filter-group" style="grid-column: span 1;">
                            <label>Contenido / Observaciones</label>
                            <input type="text" name="contenido" class="filter-input" placeholder="Ej: Caja de repuestos, documentos, 2 bultos" style="width: 100%;">
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section" style="border-left: 5px solid #b91c1c;">
                    <legend style="color:#b91c1c;"><i class="fas fa-key"></i> Clave de seguridad para recojo</legend>
                    <div class="form-row">
                        <div class="filter-group">
                            <label>Clave Requerida para Entrega</label>
                            <input type="text" name="clave_recojo" id="clave_recojo" class="filter-input" required 
                                   style="font-weight:bold; color: #b91c1c; font-size:1.3rem; letter-spacing: 2px;">
                        </div>
                        <div style="display: flex; align-items: center; color: #666; font-size: 0.85rem;">
                            <i class="fas fa-info-circle" style="margin-right: 8px;"></i> Esta clave será validada físicamente al momento de la entrega en destino.
                        </div>
                    </div>
                </fieldset>

                <div class="form-actions" style="justify-content: flex-start;">
                    <button type="submit" class="btn primary lg" style="width: 100%; height: 55px; font-size: 1.1rem; font-weight: bold;">
                        <i class="fas fa-print"></i> Registrar admisión y generar ticket
                    </button>
                </div>

            </form>
        </section>
    </main>
</div>
<script src="<?= autoVer('js/admision.js') ?>" defer></script>