<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
    require_once __DIR__ . '/../../../../core/config_load.php';
    require_once __DIR__ . '/../../../includes/authz_menu.php';
    require_once __DIR__ . '/../includes/caja_access_helper.php';

    $usuarioSesion = $_SESSION['usuario'] ?? null;
    if (!$usuarioSesion || empty($_GET['id'])) {
        die('Acceso denegado');
    }

    $rol = (string) ($usuarioSesion['rol'] ?? '');
    if (!in_array($rol, ['admin', 'asociado', 'repartidor'], true)) {
        die('Acceso denegado');
    }

    $idUsuario = resolveSessionUserId($usuarioSesion);
    if ($idUsuario <= 0 || !userCanAccessCurrentPage($pdo, $idUsuario, $rol, 'caja')) {
        die('Acceso denegado');
    }

    $id_caja = (int) $_GET['id'];
    if (!cajaUsuarioPuedeAccederCaja($pdo, $id_caja, $idUsuario, $rol)) {
        die('Acceso denegado');
    }
    $formato = $_GET['formato'] ?? 'a4'; // 'a4' o 'ticket'

    // 1. OBTENER DATOS DE LA EMPRESA
    $stmtConfig = $pdo->query("SELECT titulo_web, descripcion_web, url_logo, Whatsapp_Central FROM configuracion LIMIT 1");
    $config = $stmtConfig->fetch(PDO::FETCH_ASSOC);

    $nombreEmpresa = $config['titulo_web'] ?? 'CENTRO MÉDICO';
    $descripcionEmpresa = $config['descripcion_web'] ?? '';
    $whatsappEmpresa = $config['Whatsapp_Central'] ?? '';
    $rutaLogoDB = $config['url_logo'] ?? ''; 
    $rutaLogoFisica = !empty($rutaLogoDB) ? '../../' . $rutaLogoDB : ''; 

    // 2. OBTENER DATOS DE LA CAJA Y USUARIO
    $sqlCaja = "SELECT c.*, u.nombres, u.apellidos 
                FROM cajas c 
                INNER JOIN usuario u ON c.id_usuario = u.id_usuario 
                WHERE c.id_caja = ?";
    $stmt = $pdo->prepare($sqlCaja);
    $stmt->execute([$id_caja]);
    $caja = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$caja) die("Caja no encontrada");

    // 3. OBTENER MOVIMIENTOS Y SEPARARLOS
    $sqlMov = "SELECT m.*, t.nombre as categoria, mp.nombre as metodo
            FROM caja_movimientos m
            LEFT JOIN caja_movimientos_tipos t ON m.id_movimiento_tipo = t.id_movimiento_tipo
            LEFT JOIN metodos_pago mp ON m.id_metodo_pago = mp.id_metodo_pago
            WHERE m.id_caja = ? AND m.estado_movimiento = 'activo'
            ORDER BY m.fecha_registro ASC";
    $stmtMov = $pdo->prepare($sqlMov);
    $stmtMov->execute([$id_caja]);
    $movimientos = $stmtMov->fetchAll(PDO::FETCH_ASSOC);

    // Separar Ingresos y Egresos
    $ingresos = [];
    $egresos = [];
    $totalIngresos = 0;
    $totalEgresos = 0;

    foreach ($movimientos as $m) {
        if ($m['tipo'] === 'ingreso') {
            $ingresos[] = $m;
            $totalIngresos += (float)$m['monto'];
        } elseif ($m['tipo'] === 'egreso') {
            $egresos[] = $m;
            $totalEgresos += (float)$m['monto'];
        }
    }

    $saldoInicial = (float)$caja['saldo_inicial'];
    $saldoFinalCalculado = $saldoInicial + $totalIngresos - $totalEgresos;

    // CONFIGURACIÓN DE ESTILOS CSS
    $ancho = ($formato === 'ticket') ? '80mm' : '210mm';
    $fontSize = ($formato === 'ticket') ? '11px' : '12px';
    $margin = ($formato === 'ticket') ? '5px' : '20px';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Caja - #<?= $id_caja ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            width: <?= $ancho ?>;
            margin: 0 auto;
            font-size: <?= $fontSize ?>;
            color: #000;
            background: #fff;
        }
        .container { padding: <?= $margin ?>; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 1px dashed #000; padding-bottom: 10px; }
        .logo-img {
            max-width: <?= ($formato === 'ticket') ? '60px' : '100px' ?>;
            height: auto;
            margin-bottom: 5px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        h2, h3, p { margin: 3px 0; }
        .section-title { font-weight: bold; border-bottom: 1px solid #000; margin-top: 15px; margin-bottom: 5px; display: block; background: #eee; padding: 2px;}
        
        .info-row { display: flex; justify-content: space-between; margin-bottom: 3px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }

        table { width: 100%; border-collapse: collapse; margin-top: 5px; margin-bottom: 10px; }
        th { border-bottom: 1px solid #000; text-align: left; font-size: 0.9em; padding-bottom: 3px;}
        td { padding: 4px 0; vertical-align: top; font-size: 0.9em; }
        
        .resumen-box { border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px; }
        
        .doc-ref { display: block; font-size: 0.85em; color: #333; }

        @media print {
            @page { margin: 0; }
            body { margin: 0.5cm; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="container">
        <div class="header">
            <?php if (!empty($rutaLogoFisica) && file_exists(__DIR__ . '/' . $rutaLogoFisica)): ?>
                <img src="<?= $rutaLogoFisica ?>" alt="Logo" class="logo-img">
            <?php endif; ?>
            
            <h2><?= strtoupper($nombreEmpresa) ?></h2>
            <?php if(!empty($descripcionEmpresa)): ?>
                <p><small><?= $descripcionEmpresa ?></small></p>
            <?php endif; ?>
            
            <br>
            <h3>REPORTE DE CAJA #<?= $id_caja ?></h3>
            <p>Estado: <strong><?= strtoupper($caja['estado']) ?></strong></p>
        </div>

        <div class="info-group">
            <div class="info-row">
                <span><strong>Usuario:</strong></span>
                <span><?= $caja['nombres'] ?> <?= $caja['apellidos'] ?></span>
            </div>
            <div class="info-row">
                <span><strong>Apertura:</strong></span>
                <span><?= date('d/m/Y H:i', strtotime($caja['fecha_apertura'])) ?></span>
            </div>
            <?php if($caja['fecha_cierre']): ?>
            <div class="info-row">
                <span><strong>Cierre:</strong></span>
                <span><?= date('d/m/Y H:i', strtotime($caja['fecha_cierre'])) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div>
            <span class="section-title">DETALLE DE INGRESOS (+)</span>
            <table>
                <thead>
                    <tr>
                        <th width="22%">Fecha y hora</th>
                        <th width="53%">Concepto / Referencia</th>
                        <th width="25%" class="text-right">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($ingresos)): ?>
                        <tr><td colspan="3" class="text-center">No hay ingresos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach($ingresos as $m): 
                            $fechaHora = date('d/m/Y H:i', strtotime($m['fecha_registro']));
                            ?>
                        <tr>
                            <td><?= $fechaHora ?></td>
                            <td>
                                <?= $m['categoria'] ?><br>
                                <small><i><?= $m['motivo'] ?></i></small>
                                <?php if(!empty($m['doc_referencia'])): ?>
                                    <span class="doc-ref"><strong>Ref:</strong> <?= $m['doc_referencia'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">S/ <?= number_format((float) $m['monto'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div>
            <span class="section-title">DETALLE DE EGRESOS (-)</span>
            <table>
                <thead>
                    <tr>
                        <th width="22%">Fecha y hora</th>
                        <th width="53%">Concepto / Referencia</th>
                        <th width="25%" class="text-right">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($egresos)): ?>
                        <tr><td colspan="3" class="text-center">No hay egresos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach($egresos as $m): 
                            $fechaHora = date('d/m/Y H:i', strtotime($m['fecha_registro']));
                            ?>
                        <tr>
                            <td><?= $fechaHora ?></td>
                            <td>
                                <?= $m['categoria'] ?><br>
                                <small><i><?= $m['motivo'] ?></i></small>
                                <?php if(!empty($m['doc_referencia'])): ?>
                                    <span class="doc-ref"><strong>Ref:</strong> <?= $m['doc_referencia'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">S/ <?= number_format((float) $m['monto'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="resumen-box">
            <span class="section-title">CUADRE DE CAJA</span>
            <div class="info-row">
                <span>Saldo Inicial:</span>
                <span class="text-right">S/ <?= number_format($saldoInicial, 2) ?></span>
            </div>
            <div class="info-row">
                <span>(+) Total Ingresos:</span>
                <span class="text-right">S/ <?= number_format($totalIngresos, 2) ?></span>
            </div>
            <div class="info-row">
                <span>(-) Total Egresos:</span>
                <span class="text-right">S/ <?= number_format($totalEgresos, 2) ?></span>
            </div>
            <div class="info-row font-bold" style="border-top: 1px solid #000; margin-top: 5px; padding-top: 5px;">
                <span>SALDO FINAL:</span>
                <span class="text-right">S/ <?= number_format($saldoFinalCalculado, 2) ?></span>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px; font-size: 0.9em;">
            <p>__________________________</p>
            <p>Firma Responsable</p>
            <br>
            <p>Fecha Impresión: <?= date('d/m/Y H:i') ?></p>
        </div>
    </div>
</body>
</html>