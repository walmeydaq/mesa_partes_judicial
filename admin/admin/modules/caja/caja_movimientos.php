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
$id_caja = isset($_GET['id_caja']) ? (int) $_GET['id_caja'] : 0;
if ($id_caja <= 0) {
    header('Location: caja.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/includes/caja_access_helper.php';
require_once __DIR__ . '/../../includes/authz_menu.php';

$idUsuarioSesion = resolveSessionUserId($usuarioSesion);
if (
    $idUsuarioSesion <= 0
    || !userCanAccessCurrentPage($pdo, $idUsuarioSesion, $rol, 'caja')
    || !cajaUsuarioPuedeAccederCaja($pdo, $id_caja, $idUsuarioSesion, $rol)
) {
    header('Location: caja.php');
    exit;
}

include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Movimientos de caja - SISMYPE</title>
    <style>
        .movimientos-libro {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 1.25rem;
            align-items: start;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .movimientos-libro .libro-col {
            min-width: 0;
            max-width: 100%;
        }
        .movimientos-libro .admin-table-wrapper {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .movimientos-libro .admin-table {
            width: 100%;
            min-width: 480px;
        }
        @media (max-width: 960px) {
            .movimientos-libro { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'caja'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>Movimientos de caja</h1>
                    <p id="caja-resumen" class="muted">Cargando…</p>
                </div>
                <div class="admin-toolbar">
                    <a href="/admin/caja" class="btn secondary">
                        <i class="fas fa-arrow-left"></i> Volver a Caja
                    </a>
                </div>
            </header>

            <section class="admin-content">
                <div id="alerta-caja-cerrada" class="admin-panel" style="display:none; border-left:4px solid #f59e0b; margin-bottom:1rem;">
                    <p style="margin:0;"><strong>Caja cerrada.</strong> Solo puede consultar movimientos; no es posible extornar.</p>
                </div>
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Movimientos</h2>
                                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mov-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="mov-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="mov-f-q">Buscar</label>
                                <input type="search" id="mov-f-q" class="filter-input" placeholder="Categoría, documento, motivo...">
                            </div>
                            <div class="filter-group filter-group--actions">
                                <button type="button" id="mov-btn-filtrar" class="btn primary small">Aplicar</button>
                                <button type="button" id="mov-btn-limpiar" class="btn secondary small">Limpiar</button>
                            </div>
                        </div>
                    </div>
                <div class="movimientos-libro">
                    <div class="libro-col">
                        <h2 style="color:#059669; margin:0 0 .75rem;">Ingresos (+)</h2>
                        <div class="admin-table-wrapper">
                            <table class="admin-table" id="tabla-ingresos">
                                <thead>
                                    <tr>
                                        <th class="sortable desc" data-sort="fecha_operacion" data-tipo="ingreso">Fecha <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="categoria" data-tipo="ingreso">Categoría <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="metodo" data-tipo="ingreso">Método <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="monto" data-tipo="ingreso">Monto <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="doc_referencia" data-tipo="ingreso">Documento <span class="sort-icon"></span></th>
                                        <th style="text-align:right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-ingresos"></tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" style="text-align:right">Subtotal ingresos</th>
                                        <th id="subtotal-ingresos">S/ 0.00</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div id="pagination-container-ingresos"></div>
                    </div>
                    <div class="libro-col">
                        <h2 style="color:#dc2626; margin:0 0 .75rem;">Egresos (—)</h2>
                        <div class="admin-table-wrapper">
                            <table class="admin-table" id="tabla-egresos">
                                <thead>
                                    <tr>
                                        <th class="sortable desc" data-sort="fecha_operacion" data-tipo="egreso">Fecha <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="categoria" data-tipo="egreso">Categoría <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="metodo" data-tipo="egreso">Método <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="monto" data-tipo="egreso">Monto <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="doc_referencia" data-tipo="egreso">Documento <span class="sort-icon"></span></th>
                                        <th style="text-align:right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-egresos"></tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" style="text-align:right">Subtotal egresos</th>
                                        <th id="subtotal-egresos">S/ 0.00</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div id="pagination-container-egresos"></div>
                    </div>
                </div>
                </div>
            </section>
        </main>
    </div>

    <div id="mov-page-meta" data-id-caja="<?= (int) $id_caja ?>" style="display:none"></div>
    <script src="<?= autoVer('js/caja_movimientos.js') ?>" defer></script>
</body>
</html>
