<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $servicios = $pdo->query("SELECT * FROM servicios_medicos WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    $metodos = $pdo->query("SELECT * FROM metodos_pago ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Atenciones - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'atenciones'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Gestión de Atenciones</h1>
                <div class="admin-toolbar">
                    <a href="../cotizacion_sm/cotizacion_sm.php" class="btn secondary" style="background-color: #6c757d; color:white;">
                        <i class="fas fa-file-invoice-dollar"></i> Cotizaciones
                    </a>                    
                    <a href="aperturar_atencion.php" class="btn primary">
                        <i class="fas fa-notes-medical"></i> Aperturar Atención
                    </a>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de atenciones</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="atenciones-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="atenciones-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="f-desde">Desde</label>
                                <input type="date" id="f-desde" class="filter-input" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="filter-group">
                                <label for="f-hasta">Hasta</label>
                                <input type="date" id="f-hasta" class="filter-input" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="filter-group">
                                <label for="f-busqueda">Buscador en tiempo real</label>
                                <input type="text" id="f-busqueda" class="filter-input" placeholder="DNI, Código o Nombre...">
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Actualizar</button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="codigo_atencion">Código <span class="sort-icon"></span></th>
                                    <th class="sortable desc" data-sort="fecha_atencion">Fecha <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="paciente">Paciente <span class="sort-icon"></span></th>
                                    <th>Servicios</th>
                                    <th class="sortable" data-sort="total">Total <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="saldo">Saldo <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="estado_pago">Estado Pago <span class="sort-icon"></span></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-atenciones"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>

    <div id="modal-servicio" class="modal">
        <div class="modal-content" style="max-width:500px;">
            <div class="modal-header">
                <h3>Agregar Servicio</h3>
                <button type="button" class="close-btn" data-modal-close="modal-servicio">&times;</button>
            </div>
            <form id="form-servicio">
                <input type="hidden" name="id_atencion" id="serv_id_atencion">
                <div class="form-group">
                    <label>Servicio Médico</label>
                    <select id="sel-servicio-base" name="id_servicio" class="filter-input" required>
                        <option value="">Seleccione...</option>
                        <?php foreach($servicios as $s): ?>
                            <option value="<?= $s['id_servicio'] ?>" data-precio="<?= $s['precio'] ?>" data-sesiones="<?= $s['sesiones'] ?>">
                                <?= $s['nombre'] ?> (S/ <?= $s['precio'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row" style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Precio (S/)</label>
                        <input type="number" step="0.01" name="precio" id="serv-precio" class="filter-input" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>N° Sesiones</label>
                        <input type="number" name="sesiones" id="serv-sesiones" class="filter-input" required>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Confirmar</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-servicio">Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-pago" class="modal">
        <div class="modal-content" style="max-width:450px;">
            <div class="modal-header">
                <h3>Registrar Pago</h3>
                <button type="button" class="close-btn" data-modal-close="modal-pago">&times;</button>
            </div>
            <form id="form-pago">
                <input type="hidden" name="id_atencion" id="pago_id_atencion">
                <div class="form-group">
                    <label>Monto a pagar (S/)</label>
                    <input type="number" step="0.01" name="monto_pago" id="monto_pago" class="filter-input" required>
                </div>
                <div class="form-group">
                    <label>Método de Pago</label>
                    <select name="id_metodo_pago" class="filter-input" required>
                        <?php foreach($metodos as $m): ?>
                            <option value="<?= $m['id_metodo_pago'] ?>"><?= $m['nombre'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>N° Referencia / Operación</label>
                    <input type="text" name="doc_referencia" class="filter-input" placeholder="Ejm: Transferencia 4567">
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary" style="background-color: #28a745;">Confirmar Ingreso</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-pago">Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-impresion" class="modal">
        <div class="modal-content" style="max-width:400px; text-align:center;">
            <div class="modal-header">
                <h3>Seleccionar Formato</h3>
                <button type="button" class="close-btn" data-modal-close="modal-impresion">&times;</button>
            </div>
            <div style="padding: 20px;">
                <input type="hidden" id="print_id_atencion">
                <p>Elija el formato para imprimir el comprobante:</p>
                <div style="display:flex; justify-content:center; gap:15px; margin-top:15px;">
                    <button type="button" class="btn primary" data-print-format="a4">
                        <i class="fas fa-file-pdf"></i> Formato A4
                    </button>
                    <button type="button" class="btn secondary" data-print-format="ticket">
                        <i class="fas fa-receipt"></i> Formato Ticket
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="modal-quitar-servicio" class="modal">
        <div class="modal-content" style="max-width:450px;">
            <div class="modal-header">
                <h3>Quitar Servicio de Atención</h3>
                <button type="button" class="close-btn" data-modal-close="modal-quitar-servicio">&times;</button>
            </div>
            <div style="padding: 20px;">
                <p style="font-size: 0.9em; color: #666; margin-bottom: 15px;">
                    Seleccione el servicio que desea remover. Solo se permite si no hay pagos registrados en la atención.
                </p>
                <div class="form-group">
                    <label>Servicio a eliminar</label>
                    <select id="sel-quitar-servicio" class="filter-input"></select>
                </div>
                <div class="modal-actions" style="margin-top: 20px;">
                    <button type="button" class="btn primary" style="background-color: #e63946;" data-action="ejecutar-quitar-servicio">
                        <i class="fas fa-trash-alt"></i> Eliminar Servicio
                    </button>
                    <button type="button" class="btn secondary" data-modal-close="modal-quitar-servicio">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= autoVer('js/atenciones.js') ?>" defer></script>
</body>
</html>
