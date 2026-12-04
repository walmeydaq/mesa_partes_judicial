<?php
    
require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
    // Ajuste de ruta: salir de admin/imprimir/ para llegar a db/
    require_once __DIR__ . '/../../../../core/config_load.php';

    if (!isset($_SESSION['usuario']) || empty($_GET['id'])) {
        die("Acceso denegado");
    }

    $id_atencion = (int)$_GET['id'];
    $formato = $_GET['formato'] ?? 'a4'; // 'a4' o 'ticket'

    // 1. OBTENER DATOS DE LA EMPRESA
    $stmtConfig = $pdo->query("SELECT titulo_web, descripcion_web, url_logo, Whatsapp_Central FROM configuracion LIMIT 1");
    $config = $stmtConfig->fetch(PDO::FETCH_ASSOC);

    $nombreEmpresa = $config['titulo_web'] ?? 'CENTRO MÉDICO';
    $descripcionEmpresa = $config['descripcion_web'] ?? '';
    $whatsappEmpresa = $config['Whatsapp_Central'] ?? '';

    // Ajuste de ruta de imagen: subir dos niveles (../../) desde admin/imprimir/
    $rutaLogoDB = $config['url_logo'] ?? ''; 
    $rutaLogoFisica = !empty($rutaLogoDB) ? '../../../../' . $rutaLogoDB : ''; 

    // 2. OBTENER DATOS DE LA ATENCIÓN
    $sql = "SELECT a.*, 
            CONCAT(a.id_tipo_doc, '/', a.serie_doc, '-', a.num_doc) as codigo_atencion,
            p.nombres, p.apellidos, p.dni, p.telefono, p.direccion,
            DATE_FORMAT(a.fecha_atencion, '%d/%m/%Y %H:%i') as fecha_fmt
            FROM atenciones a 
            INNER JOIN pacientes p ON a.id_paciente = p.id_paciente 
            WHERE a.id_atencion = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_atencion]);
    $atencion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$atencion) die("Atención no encontrada");

    // 3. OBTENER DETALLES (SERVICIOS)
    $sqlDet = "SELECT ad.precio_unitario, ad.cantidad_sesiones, s.nombre as servicio_nombre
            FROM atencion_detalles ad
            INNER JOIN servicios_medicos s ON ad.id_servicio = s.id_servicio
            WHERE ad.id_atencion = ?";
    $stmtDet = $pdo->prepare($sqlDet);
    $stmtDet->execute([$id_atencion]);
    $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

    // CONFIGURACIÓN DE ESTILOS CSS
    $ancho = ($formato === 'ticket') ? '80mm' : '210mm';
    $fontSize = ($formato === 'ticket') ? '12px' : '14px';
    $margin = ($formato === 'ticket') ? '5px' : '20px'; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Imprimir - <?= $atencion['codigo_atencion'] ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            width: <?= $ancho ?>;
            margin: 0 auto; 
            font-size: <?= $fontSize ?>;
            color: #000;
            background: #fff;
        }
        .container {
            padding: <?= $margin ?>;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .logo-img {
            max-width: <?= ($formato === 'ticket') ? '60px' : '100px' ?>;
            height: auto;
            margin-bottom: 5px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        h2, h3, p { margin: 3px 0; }
        .info-group {
            margin-bottom: 15px;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            text-align: left;
            padding: 5px 0;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .total-box {
            border-top: 1px dashed #000;
            padding-top: 5px;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9em;
        }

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
            
            <?php if(!empty($whatsappEmpresa)): ?>
                <p>WhatsApp: <?= $whatsappEmpresa ?></p>
            <?php endif; ?>

            <br>
            <h3>NOTA DE ATENCIÓN</h3>
            <p><strong><?= $atencion['codigo_atencion'] ?></strong></p>
        </div>

        <div class="info-group">
            <div><strong>Fecha:</strong> <?= $atencion['fecha_fmt'] ?></div>
            <div><strong>Paciente:</strong> <?= $atencion['nombres'] ?> <?= $atencion['apellidos'] ?></div>
            <div><strong>DNI:</strong> <?= $atencion['dni'] ?></div>
        </div>

        <table>
            <thead>
                <tr style="border-bottom: 1px solid #000;">
                    <th>Servicio</th>
                    <th class="text-center" width="15%">Ses.</th>
                    <th class="text-right" width="25%">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($detalles as $d): ?>
                <tr>
                    <td><?= $d['servicio_nombre'] ?></td>
                    <td class="text-center"><?= $d['cantidad_sesiones'] ?></td>
                    <td class="text-right">S/ <?= number_format((float)$d['precio_unitario'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total-box">
            <div class="info-row">
                <span>TOTAL:</span>
                <span>S/ <?= number_format((float)$atencion['total'], 2) ?></span>
            </div>
            <div class="info-row">
                <span>PAGADO:</span>
                <span>S/ <?= number_format((float)$atencion['total'] - (float)$atencion['saldo'], 2) ?></span>
            </div>
            <div class="info-row">
                <span>SALDO:</span>
                <span>S/ <?= number_format((float)$atencion['saldo'], 2) ?></span>
            </div>
        </div>

        <div class="footer">
            <p>Estado: <strong><?= strtoupper($atencion['estado_pago']) ?></strong></p>
            <p>*** Gracias por su preferencia ***</p>
        </div>
    </div>
</body>
</html>