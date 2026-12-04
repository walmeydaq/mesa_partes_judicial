<?php
    
require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
    require_once __DIR__ . '/../../../../core/config_load.php';
    if (!isset($_GET['id'])) die("ID requerido");

    $id = (int)$_GET['id'];
    $formato = $_GET['formato'] ?? 'a4';

    // 1. DATOS DE EMPRESA
    $config = $pdo->query("SELECT * FROM configuracion LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $rutaLogo = !empty($config['url_logo']) ? '../../' . $config['url_logo'] : '';

    // 2. DATOS COTIZACIÓN
    $stmt = $pdo->prepare("SELECT * FROM cotizacion_sm WHERE id_cotizacion = ?");
    $stmt->execute([$id]);
    $cot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cot) die("Cotización no encontrada");

    $codigoVisual = $cot['id_tipo_doc'] . "/" . $cot['serie_doc'] . "-" . $cot['num_doc'];    

    // 3. CONSULTA DE DETALLES
    $detalles = $pdo->prepare("SELECT cd.*, s.nombre FROM cotizacion_sm_detalle cd JOIN servicios_medicos s ON cd.id_servicio = s.id_servicio WHERE cd.id_cotizacion = ?");
    $detalles->execute([$id]);
    $items = $detalles->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotización <?= $codigoVisual ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        
        <?php if ($formato === 'ticket'): ?>
            /* ESTILO TICKET */
            body { width: 80mm; padding: 5mm; color: #000; font-size: 11px; }
            .logo { max-width: 40mm; display: block; margin: 0 auto 5px; }
            .header { text-align: center; margin-bottom: 10px; }
            .sep { border-top: 1px dashed #000; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; }
            .items-table td { padding: 3px 0; vertical-align: top; }
            .total-box { text-align: right; font-weight: bold; font-size: 13px; margin-top: 10px; }
        <?php else: ?>
            /* ESTILO A4 */
            body { padding: 20mm; color: #333; font-size: 13px; }
            .logo { max-width: 180px; margin-bottom: 10px; }
            .header-table { width: 100%; margin-bottom: 30px; }
            .cot-box { border: 2px solid #333; padding: 15px; text-align: center; border-radius: 10px; }
            .info-table { width: 100%; margin-bottom: 20px; background: #f9f9f9; padding: 15px; border-radius: 8px; }
            .items-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            .items-table th { background: #333; color: #fff; padding: 12px; text-align: left; }
            .items-table td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: top; }
            .total-box { margin-top: 30px; text-align: right; font-size: 18px; font-weight: bold; border-top: 2px solid #333; padding-top: 10px; }
        <?php endif; ?>

        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">

    <?php if ($formato === 'ticket'): ?>
        <div class="header">
            <?php if($rutaLogo): ?><img src="<?= $rutaLogo ?>" class="logo"><?php endif; ?>
            <strong><?= strtoupper($config['titulo_web']) ?></strong><br>
            <span>Cel/WA: <?= $config['Whatsapp_Central'] ?></span>
        </div>
        <div class="sep"></div>
        <div style="text-align: center;"><strong>COTIZACIÓN: <?= $codigoVisual ?></strong></div>
        <div class="sep"></div>
        <p><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($cot['fecha_emision'])) ?></p>
        <p><strong>Cliente:</strong> <?= $cot['cliente_nombre'] ?></p>
        <div class="sep"></div>
        <table class="items-table">
            <?php foreach($items as $i): ?>
            <tr>
                <td>
                    <strong><?= $i['nombre'] ?></strong> (x<?= $i['cantidad_sesiones'] ?>)
                    <?php if(!empty($i['indicaciones'])): ?>
                        <br><small style="font-size: 0.9em; font-style: italic;">* <?= $i['indicaciones'] ?></small>
                    <?php endif; ?>
                </td>
                <td align="right">S/ <?= number_format($i['precio_unitario'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <div class="sep"></div>
        <div class="total-box">TOTAL: S/ <?= number_format($cot['total'], 2) ?></div>
        <div class="header" style="margin-top:15px;"><small>Válido por <?= $cot['validez_dias'] ?> días</small></div>

    <?php else: ?>
        <table class="header-table">
            <tr>
                <td width="60%">
                    <?php if($rutaLogo): ?><img src="<?= $rutaLogo ?>" class="logo"><?php endif; ?>
                    <h2><?= strtoupper($config['titulo_web']) ?></h2>
                    <p>WhatsApp: <?= $config['Whatsapp_Central'] ?></p>
                </td>
                <td width="40%">
                    <div class="cot-box">
                        <h2 style="margin-bottom:5px;">COTIZACIÓN</h2>
                        <h1 style="color: #d32f2f;"><?= $codigoVisual ?></h1>
                    </div>
                </td>
            </tr>
        </table>

        <div class="info-table">
            <table width="100%">
                <tr>
                    <td width="50%"><strong>CLIENTE:</strong> <?= $cot['cliente_nombre'] ?></td>
                    <td width="50%" align="right"><strong>FECHA:</strong> <?= date('d/m/Y', strtotime($cot['fecha_emision'])) ?></td>
                </tr>
                <tr>
                    <td><strong>DNI/RUC:</strong> <?= $cot['cliente_dni'] ?: '-' ?></td>
                    <td align="right"><strong>VALIDEZ:</strong> <?= $cot['validez_dias'] ?> días</td>
                </tr>
            </table>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Servicio Médico / Tratamiento</th>
                    <th style="text-align:center;">Sesiones</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $i): ?>
                <tr>
                    <td>
                        <strong><?= $i['nombre'] ?></strong>
                        <?php if(!empty($i['indicaciones'])): ?>
                            <br><small style="color: #555; font-style: italic;">Indicación: <?= $i['indicaciones'] ?></small>
                        <?php endif; ?>
                    </td>
                    <td align="center"><?= $i['cantidad_sesiones'] ?></td>
                    <td align="right">S/ <?= number_format($i['precio_unitario'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total-box">
            TOTAL COTIZADO: S/ <?= number_format($cot['total'], 2) ?>
        </div>

        <div style="margin-top: 50px; font-size: 11px; color: #666; text-align: center;">
            <p>Esta cotización tiene una validez de <?= $cot['validez_dias'] ?> días calendario.</p>
        </div>
    <?php endif; ?>

</body>
</html>