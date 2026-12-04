<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

    $usuarioSesion = $_SESSION['usuario'] ?? null;
    $rol = (string) ($usuarioSesion['rol'] ?? '');
    if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado', 'repartidor'], true)) {
        header('Location: ../../index.php');
        exit;
    }

    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $hoy = date('Y-m-d');
    $esAdminCaja = ($rol === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Caja - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'caja'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <h1>Caja y Finanzas</h1>
                <p class="admin-subtitle">Control de flujos de efectivo. En cada fila use <strong>Editar</strong> para ver el libro de movimientos de esa caja.</p>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de cajas</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="caja-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                <?php if ($esAdminCaja): ?>
                                <button type="button" id="btn-configurar-motivos" class="btn" style="background:#6366f1; color:white;">
                                    <i class="fas fa-cog"></i> Configurar Motivos
                                </button>
                                <?php endif; ?>
                                <button type="button" class="btn primary" id="btn-aperturar-caja">
                                    <i class="fas fa-plus"></i> Aperturar Caja
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="caja-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="f-estado">Estado</label>
                                <select id="f-estado" class="filter-input">
                                    <option value="aperturado" selected>Aperturadas</option>
                                    <option value="cerrado">Cerradas</option>
                                    <option value="">Todas</option>
                                </select>
                            </div>
                            <div class="filter-group"><label for="f-desde">Desde</label><input type="date" id="f-desde" class="filter-input" value=""></div>
                            <div class="filter-group"><label for="f-hasta">Hasta</label><input type="date" id="f-hasta" class="filter-input" value=""></div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-filtrar-caja" class="btn primary small" data-filters-apply>Actualizar</button>
                                <button type="button" id="btn-limpiar-caja" class="btn secondary small" data-filters-clear>Limpiar</button>
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-cajas">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="id_caja">N° Caja <span class="sort-icon"></span></th>
                                    <th class="sortable desc" data-sort="fecha_apertura">F. Apertura <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="usuario_nombre">Usuario <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="saldo_inicial">Inicial <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="t_ingresos">Ingresos (+) <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="t_egresos">Egresos (-) <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="saldo_actual">Saldo <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                    <th style="text-align:right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-cajas-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>

                <div class="admin-panel" id="panel-apertura-caja" style="display:none;">
                    <div class="panel-header"><h2>Aperturar Caja</h2></div>
                    <form id="form-apertura" class="panel-form">
                        <fieldset class="form-section">
                            <legend>Saldo inicial</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="apertura-saldo-inicial">Saldo inicial</label>
                                    <input type="number" step="0.01" name="saldo_inicial" id="apertura-saldo-inicial" value="0.00" class="filter-input" readonly required>
                                    <small class="muted" style="display:block; margin-top:4px;">Se traslada automáticamente el saldo final de su última caja cerrada.</small>
                                </div>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content: flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Confirmar apertura</button>
                            <button type="button" class="btn secondary" id="btn-cancelar-apertura">Cancelar</button>
                        </div>
                    </form>
                </div>

                <div class="admin-panel" id="panel-movimiento" style="display:none;">
                    <div class="panel-header"><h2 id="titulo-mov">Registrar Movimiento</h2></div>
                    <form id="form-movimiento" class="panel-form">
                        <input type="hidden" name="id_caja" id="mov_id_caja">
                        <fieldset class="form-section">
                            <legend>Datos del movimiento</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mov_tipo_flujo">Tipo de flujo</label>
                                    <select name="tipo" id="mov_tipo_flujo" class="filter-input" required>
                                        <option value="ingreso">Ingreso (+)</option>
                                        <option value="egreso">Egreso (—)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="mov_id_tipo">Categoría</label>
                                    <select name="id_movimiento_tipo" id="mov_id_tipo" class="filter-input" required></select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mov_monto">Monto (PEN)</label>
                                    <input type="number" step="0.01" name="monto" id="mov_monto" class="filter-input" required placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label for="mov_metodo">Método de pago</label>
                                    <select name="id_metodo_pago" id="mov_metodo" class="filter-input" required></select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mov_fecha_op">Fecha de la operación</label>
                                    <input type="date" name="fecha_operacion" id="mov_fecha_op" class="filter-input" value="<?= $hoy ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="mov_doc_ref">Referencia (N° doc.)</label>
                                    <input type="text" name="doc_referencia" id="mov_doc_ref" class="filter-input" placeholder="Ej. 001-123456" maxlength="50" autocomplete="off">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="mov_motivo">Observaciones</label>
                                <textarea name="motivo" id="mov_motivo" rows="3" class="filter-input" placeholder="Detalle opcional del movimiento"></textarea>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content: flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" class="btn secondary" id="btn-cancelar-movimiento">Cancelar</button>
                        </div>
                    </form>
                </div>

                <?php if ($esAdminCaja): ?>
                <div class="admin-panel" id="panel-motivos-list" style="display:none;">
                    <div class="admin-filters admin-filters--inline-title" id="motivos-filters-root" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Motivos de movimientos</h2>
                                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mot-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                </button>
                            </div>
                            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                <button type="button" id="btn-nuevo-motivo" class="btn primary"><i class="fas fa-plus"></i> Nuevo Motivo</button>
                                <button type="button" id="btn-cerrar-motivos" class="btn secondary">Ocultar</button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="mot-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="mot-f-q">Buscar</label>
                                <input type="search" id="mot-f-q" class="filter-input" placeholder="Nombre del motivo...">
                            </div>
                            <div class="filter-group">
                                <label for="mot-f-tipo">Tipo</label>
                                <select id="mot-f-tipo" class="filter-input filter-input--sm">
                                    <option value="">Todos</option>
                                    <option value="ingreso">Ingreso</option>
                                    <option value="egreso">Egreso</option>
                                </select>
                            </div>
                            <div class="filter-group filter-group--actions">
                                <button type="button" id="mot-btn-filtrar" class="btn primary small">Aplicar</button>
                                <button type="button" id="mot-btn-limpiar" class="btn secondary small">Limpiar</button>
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-motivos">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="id_movimiento_tipo">ID <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre">Descripción <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="tipo">Tipo de flujo <span class="sort-icon"></span></th>
                                    <th style="text-align:right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-motivos-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-motivos"></div>
                </div>

                <div class="admin-panel" id="panel-motivo-gestion" style="display:none;">
                    <div class="panel-header">
                        <h2 id="modal-titulo">Gestionar Motivo de Caja</h2>
                    </div>
                    <form id="form-gestion-motivo" class="panel-form">
                        <input type="hidden" name="id_movimiento_tipo" id="motivo_id">
                        <fieldset class="form-section">
                            <legend>Datos del motivo</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="motivo_nombre">Nombre / descripción</label>
                                    <input type="text" name="nombre" id="motivo_nombre" class="filter-input" required placeholder="Ej: Pago de alquiler">
                                </div>
                                <div class="form-group">
                                    <label for="motivo_tipo">Tipo de movimiento</label>
                                    <select name="tipo" id="motivo_tipo" class="filter-input" required>
                                        <option value="ingreso">INGRESO (+)</option>
                                        <option value="egreso">EGRESO (-)</option>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content:flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
                            <button type="button" class="btn secondary" id="btn-cancelar-motivo">Cancelar</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <div id="modal-impresion-caja" class="modal">
        <div class="modal-content" style="max-width:400px; text-align:center;">
            <div class="modal-header">
                <h3>Imprimir Reporte Caja</h3>
                <button type="button" class="close-btn" data-modal-close="modal-impresion-caja">&times;</button>
            </div>
            <div style="padding: 20px;">
                <input type="hidden" id="print_id_caja">
                <p>Seleccione el formato:</p>
                <div style="display:flex; justify-content:center; gap:15px; margin-top:15px;">
                    <button type="button" class="btn primary" data-print-format="a4">
                        <i class="fas fa-file-pdf"></i> A4
                    </button>
                    <button type="button" class="btn secondary" data-print-format="ticket">
                        <i class="fas fa-receipt"></i> Ticket
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= autoVer('js/caja.js') ?>" defer></script>
    <?php if ($esAdminCaja): ?>
    <script src="<?= autoVer('js/caja_motivo.js') ?>" defer></script>
    <?php endif; ?>
</body>
</html>
