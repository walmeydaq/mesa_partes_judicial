<?php
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario'])) { header('Location: ../../index.php'); exit; }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
?>
<style>
    /* Forzamos el grid de 2 columnas para los buscadores */
    .busqueda-container-grid { 
        display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 20px; 
        margin-bottom: 25px; 
        align-items: start; /* AJUSTE: Hace que los bloques solo ocupen el alto de su contenido */
    }
    
    .bloque-entrega { padding: 20px; background: #fff; border-radius: 8px; border: 1px solid #e5e7eb; }
    .bloque-titulo { font-size: 1rem; font-weight: 700; color: #0369a1; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 8px; display: flex; align-items: center; gap: 10px; }
    .status-almacen { background: #dcfce7; color: #166534; padding: 10px; border-radius: 6px; font-weight: bold; text-align: center; margin-bottom: 15px; }
    .item-encomienda { padding: 10px; border: 1px solid #eee; margin-bottom: 10px; border-radius: 6px; cursor: pointer; transition: 0.3s; }
    .item-encomienda:hover { background: #f0f9ff; border-color: #0369a1; }

    /* Ajuste para el grid de resultados finales */
    .grid-2-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        align-items: start; /* AJUSTE: También para la sección de confirmación */
    }

    /* Ajuste para que los inputs no se desborden en pantallas pequeñas */
    @media (max-width: 768px) {
        .busqueda-container-grid, .grid-2-col { grid-template-columns: 1fr; }
    }
</style>

<div class="admin-layout">
    <?php $currentPage = 'entrega'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Entrega de Encomienda</h1>
            <p>Búsqueda por Guía o DNI del Destinatario.</p>
        </header>

        <section class="admin-content">
            
            <div class="busqueda-container-grid">

                <div class="bloque-entrega">
                    <div class="bloque-titulo"><i class="fas fa-id-card"></i> Por DNI Destinatario</div>
                    <div class="form-inline">
                        <div class="filter-group" style="flex:1;">
                            <label>Número de Documento</label>
                            <input type="text" id="busq_dni" class="filter-input" placeholder="Ingrese DNI/RUC">
                        </div>
                        <button type="button" id="btn-buscar-dni" class="btn primary" style="margin-top:25px;">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                </div>

                <div class="bloque-entrega">
                    <div class="bloque-titulo"><i class="fas fa-search"></i> Por Número de Guía</div>
                    <div class="form-inline">
                        <div class="filter-group">
                            <label>Serie</label>
                            <input type="text" id="busq_serie" class="filter-input" placeholder="Ej: SE01">
                        </div>
                        <div class="filter-group">
                            <label>Número</label>
                            <input type="number" id="busq_numero" class="filter-input" placeholder="Ej: 105">
                        </div>
                        <button type="button" id="btn-buscar-guia" class="btn primary" style="margin-top:25px;">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

            </div>

            <div id="container-resultados-dni" class="bloque-entrega" style="display:none;">
                <div class="bloque-titulo"><i class="fas fa-list-ul"></i> Encomiendas Encontradas</div>
                <div id="lista-encomiendas-dni"></div>
            </div>

            <form id="form-entrega-final" style="display:none;">
                <input type="hidden" name="id_encomienda" id="id_encomienda_ent">

                <div class="grid-2-col">
                    <div class="bloque-entrega">
                        <div class="bloque-titulo"><i class="fas fa-box-open"></i> Información de Carga</div>
                        <div id="detalle-carga"></div>
                    </div>

                    <div class="bloque-entrega" style="border-left: 5px solid #0369a1;">
                        <div class="bloque-titulo" style="color:#0369a1;"><i class="fas fa-user-check"></i> Verificación y Cobro</div>
                        
                        <div class="form-group">
                            <label>DNI del Receptor (Físico)</label>
                            <input type="text" id="dni_receptor" class="filter-input" readonly>
                        </div>

                        <div class="form-group" style="margin-top:15px;">
                            <label style="color:#b91c1c; font-weight:bold;">CLAVE DE SEGURIDAD</label>
                            <input type="text" name="clave_validar" id="clave_validar" class="filter-input" 
                                   required autocomplete="off" maxlength="10"
                                   style="font-size: 1.5rem; text-align:center; letter-spacing: 5px; border: 2px solid #b91c1c;">
                        </div>

                        <div id="monto-pago-dest" style="display:none; margin-top:15px; padding:15px; background:#fff7ed; border:1px dashed #ed8936;">
                            <h3 style="margin:0; color:#c05621;">PAGO EN DESTINO:</h3>
                            <div style="font-size: 2rem; font-weight:bold; color:#c05621;">S/ <span id="txt-monto-pagar">0.00</span></div>
                        </div>

                        <div style="margin-top: 25px;">
                            <button type="submit" class="btn primary lg" style="width:100%; height:60px;">
                                <i class="fas fa-hand-holding-box"></i> CONFIRMAR ENTREGA
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </section>
    </main>
</div>
<script src="<?= autoVer('js/entrega.js') ?>" defer></script>