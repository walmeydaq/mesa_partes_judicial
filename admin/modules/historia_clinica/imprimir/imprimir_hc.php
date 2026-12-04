<?php

require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
// Salimos de admin/imprimir/ para llegar a db/
require_once __DIR__ . '/../../../../core/config_load.php';

if (!isset($_SESSION['usuario']) || empty($_GET['id'])) {
    die("Acceso denegado");
}

$id_paciente = (int)$_GET['id'];
$formato = $_GET['formato'] ?? 'a4'; // 'a4' o 'ticket'

// 1. OBTENER DATOS DE LA EMPRESA
$stmtConfig = $pdo->query("SELECT titulo_web, descripcion_web, url_logo, Whatsapp_Central FROM configuracion LIMIT 1");
$config = $stmtConfig->fetch(PDO::FETCH_ASSOC);

$nombreEmpresa = $config['titulo_web'] ?? 'CENTRO MÉDICO';
$descripcionEmpresa = $config['descripcion_web'] ?? '';
$whatsappEmpresa = $config['Whatsapp_Central'] ?? '';
// Ajuste de ruta de imagen: subir dos niveles
$rutaLogoDB = $config['url_logo'] ?? ''; 
$rutaLogoFisica = !empty($rutaLogoDB) ? '../../../../' . $rutaLogoDB : ''; 

// 2. OBTENER DATOS DEL PACIENTE
$sqlPac = "SELECT *, 
           CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_historia, 
           DATE_FORMAT(fecha_nacimiento, '%d/%m/%Y') as fecha_nac_fmt 
           FROM pacientes WHERE id_paciente = ?";
$stmtP = $pdo->prepare($sqlPac);
$stmtP->execute([$id_paciente]);
$paciente = $stmtP->fetch(PDO::FETCH_ASSOC);

if (!$paciente) die("Paciente no encontrado");

// 3. OBTENER HISTORIAL COMPLETO (Lógica replicada para reporte)
// 3.1 Atenciones
$sqlAt = "SELECT id_atencion, 
          CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_atencion, 
          DATE_FORMAT(fecha_atencion, '%d/%m/%Y %H:%i') as fecha_fmt, 
          estado_atencion, total, saldo, estado_pago 
          FROM atenciones WHERE id_paciente = ? ORDER BY fecha_atencion DESC";
$stmtA = $pdo->prepare($sqlAt);
$stmtA->execute([$id_paciente]);
$atenciones = $stmtA->fetchAll(PDO::FETCH_ASSOC);

// Estructura completa
$historial = [];
foreach ($atenciones as $at) {
    // 3.2 Servicios por atención
    $sqlDet = "SELECT ad.id_detalle, sm.nombre as servicio_nombre 
               FROM atencion_detalles ad 
               INNER JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio 
               WHERE ad.id_atencion = ?";
    $stmtD = $pdo->prepare($sqlDet);
    $stmtD->execute([$at['id_atencion']]);
    $detalles = $stmtD->fetchAll(PDO::FETCH_ASSOC);

    foreach ($detalles as &$det) {
        // 3.3 Sesiones por servicio
        $sqlSes = "SELECT s.numero_sesion, DATE_FORMAT(s.fecha_programada, '%d/%m/%Y %H:%i') as fecha_prog, s.estado, s.indicaciones
                   FROM atencion_sesiones s
                   WHERE s.id_detalle = ? ORDER BY s.numero_sesion ASC";
        $stmtS = $pdo->prepare($sqlSes);
        $stmtS->execute([$det['id_detalle']]);
        $det['sesiones'] = $stmtS->fetchAll(PDO::FETCH_ASSOC);
    }
    $at['servicios'] = $detalles;
    $historial[] = $at;
}

// CONFIGURACIÓN DE ESTILOS CSS
$ancho = ($formato === 'ticket') ? '80mm' : '210mm';
$fontSize = ($formato === 'ticket') ? '11px' : '12px';
$margin = ($formato === 'ticket') ? '5px' : '20px';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial Clínico - <?= $paciente['dni'] ?></title>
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
        h2, h3, h4, p { margin: 3px 0; }
        
        .section-title { font-weight: bold; border-bottom: 1px solid #000; margin-top: 15px; margin-bottom: 5px; display: block; background: #eee; padding: 2px;}
        
        .info-row { display: flex; justify-content: space-between; }
        .alergias { font-weight: bold; color: #000; margin-top: 5px; border: 1px dashed #000; padding: 2px; text-align: center;}

        /* Estilos para el historial */
        .atencion-block { border-bottom: 1px dashed #000; margin-bottom: 10px; padding-bottom: 10px; }
        .atencion-header { font-weight: bold; margin-bottom: 3px; }
        .servicio-block { margin-left: 10px; margin-top: 5px; }
        .servicio-title { text-decoration: underline; }
        .sesion-row { margin-left: 10px; font-size: 0.9em; display: flex; justify-content: space-between; }
        .indicacion { font-style: italic; font-size: 0.8em; margin-left: 15px; display: block; color: #333; }

        .footer { text-align: center; margin-top: 20px; font-size: 0.9em; border-top: 1px dashed #000; padding-top: 10px; }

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
            <h3>HISTORIA CLÍNICA</h3>
            <p>N°: <strong><?= $paciente['codigo_historia'] ?></strong></p>
        </div>

        <div class="info-group">
            <span class="section-title">DATOS DEL PACIENTE</span>
            <div><strong>Paciente:</strong> <?= $paciente['nombres'] ?> <?= $paciente['apellidos'] ?></div>
            <div class="info-row">
                <span><strong>DNI:</strong> <?= $paciente['dni'] ?></span>
                <span><strong>Cel:</strong> <?= $paciente['celular'] ?></span>
            </div>
            <div class="info-row">
                <span><strong>F. Nac:</strong> <?= $paciente['fecha_nac_fmt'] ?></span>
                <span><strong>Ocup:</strong> <?= $paciente['ocupacion'] ?></span>
            </div>
            
            <?php if(!empty($paciente['antecedentes_alergias'])): ?>
                <div class="alergias">ALERGIAS: <?= $paciente['antecedentes_alergias'] ?></div>
            <?php endif; ?>
        </div>

        <div class="info-group">
            <span class="section-title">HISTORIAL DE ATENCIONES</span>
            
            <?php if(empty($historial)): ?>
                <p style="text-align:center;">No registra atenciones.</p>
            <?php else: ?>
                <?php foreach($historial as $at): ?>
                    <div class="atencion-block">
                        <div class="atencion-header">
                            <?= $at['fecha_fmt'] ?> - <?= $at['codigo_atencion'] ?> 
                            [<?= $at['estado_atencion'] ?>]
                        </div>
                        
                        <?php foreach($at['servicios'] as $serv): ?>
                            <div class="servicio-block">
                                <div class="servicio-title">Sv: <?= $serv['servicio_nombre'] ?></div>
                                
                                <?php foreach($serv['sesiones'] as $ses): ?>
                                    <div class="sesion-row">
                                        <span>Ses. <?= $ses['numero_sesion'] ?> (<?= $ses['fecha_prog'] ?: '---' ?>)</span>
                                        <span>[<?= strtoupper($ses['estado']) ?>]</span>
                                    </div>
                                    <?php if(!empty($ses['indicaciones'])): ?>
                                        <span class="indicacion">> Ind: <?= $ses['indicaciones'] ?></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="footer">
            <p>Fecha de reporte: <?= date('d/m/Y H:i') ?></p>
            <p>*** Documento Confidencial ***</p>
        </div>
    </div>
</body>
</html>