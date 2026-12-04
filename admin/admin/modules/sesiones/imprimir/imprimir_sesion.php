<?php
    
require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
	require_once __DIR__ . '/../../../../core/config_load.php';

    if (!isset($_SESSION['usuario']) || empty($_GET['id'])) {
        die("Acceso denegado");
    }

    $id_sesion = (int)$_GET['id'];
    $formato = $_GET['formato'] ?? 'a4'; // 'a4' o 'ticket'

    // 1. OBTENER DATOS DE LA EMPRESA
    $stmtConfig = $pdo->query("SELECT titulo_web, descripcion_web, url_logo, Whatsapp_Central FROM configuracion LIMIT 1");
    $config = $stmtConfig->fetch(PDO::FETCH_ASSOC);

    $nombreEmpresa = $config['titulo_web'] ?? 'CENTRO MÉDICO';
    $descripcionEmpresa = $config['descripcion_web'] ?? '';
    $whatsappEmpresa = $config['Whatsapp_Central'] ?? '';
    // La ruta en la BD suele ser "img/logo.png". Desde admin/imprimir/ debemos subir dos niveles
    $rutaLogoDB = $config['url_logo'] ?? ''; 
    $rutaLogoFisica = !empty($rutaLogoDB) ? '../../../../' . $rutaLogoDB : ''; 

    // 2. OBTENER DATOS DE LA SESIÓN, PACIENTE Y SERVICIO
    $sql = "SELECT s.*, 
            sm.nombre as servicio_nombre, 
            p.nombres, p.apellidos, p.dni, p.telefono,
            CONCAT(a.id_tipo_doc, '/', a.serie_doc, '-', a.num_doc) as codigo_atencion,
            DATE_FORMAT(s.fecha_programada, '%d/%m/%Y %H:%i') as fecha_fmt,
            u.nombres as editor_nombre
            FROM atencion_sesiones s
            INNER JOIN atencion_detalles ad ON s.id_detalle = ad.id_detalle
            INNER JOIN servicios_medicos sm ON ad.id_servicio = sm.id_servicio
            INNER JOIN atenciones a ON ad.id_atencion = a.id_atencion
            INNER JOIN pacientes p ON a.id_paciente = p.id_paciente
            LEFT JOIN usuario u ON s.id_usuario_edicion = u.id_usuario
            WHERE s.id_sesion = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_sesion]);
    $sesion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sesion) die("Sesión no encontrada");

    // CONFIGURACIÓN DE ESTILOS CSS
    $ancho = ($formato === 'ticket') ? '80mm' : '210mm';
    $fontSize = ($formato === 'ticket') ? '12px' : '14px';
    $margin = ($formato === 'ticket') ? '5px' : '20px';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Imprimir Sesión - <?= $sesion['numero_sesion'] ?></title>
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
        .info-group { margin-bottom: 15px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .section-title { font-weight: bold; border-bottom: 1px solid #000; margin-top: 10px; margin-bottom: 5px; display: block; }
        .box-indicaciones { border: 1px solid #000; padding: 5px; min-height: 50px; margin-top: 5px; }
        .footer { text-align: center; margin-top: 20px; font-size: 0.9em; border-top: 1px dashed #000; padding-top: 10px; }

        @media print {
            @page { margin: 0; }
            body { margin: 0.5cm; }
            .no-print { display: none; }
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
            <h3>CONSTANCIA DE SESIÓN</h3>
            <p>Atención: <strong><?= $sesion['codigo_atencion'] ?></strong></p>
        </div>

        <div class="info-group">
            <span class="section-title">PACIENTE</span>
            <div><strong>Nombre:</strong> <?= $sesion['nombres'] ?> <?= $sesion['apellidos'] ?></div>
            <div><strong>DNI:</strong> <?= $sesion['dni'] ?></div>
        </div>

        <div class="info-group">
            <span class="section-title">DETALLE DE LA SESIÓN</span>
            <div><strong>Servicio:</strong> <?= $sesion['servicio_nombre'] ?></div>
            <div class="info-row">
                <span><strong>N° Sesión:</strong> <?= $sesion['numero_sesion'] ?></span>
                <span><strong>Estado:</strong> <?= strtoupper($sesion['estado']) ?></span>
            </div>
            <div><strong>Fecha Programada:</strong> <?= $sesion['fecha_fmt'] ? $sesion['fecha_fmt'] : '---' ?></div>
        </div>

        <div class="info-group">
            <span class="section-title">INDICACIONES / OBSERVACIONES</span>
            <div class="box-indicaciones">
                <?= nl2br($sesion['indicaciones'] ?? 'Sin indicaciones.') ?>
            </div>
        </div>

        <?php if($formato === 'a4'): ?>
        <div style="margin-top: 50px; display: flex; justify-content: space-between;">
            <div style="text-align: center; width: 40%; border-top: 1px solid #000; padding-top: 5px;">
                Firma Paciente
            </div>
            <div style="text-align: center; width: 40%; border-top: 1px solid #000; padding-top: 5px;">
                Firma Especialista
            </div>
        </div>
        <?php endif; ?>

        <div class="footer">
            <p>Fecha de impresión: <?= date('d/m/Y H:i') ?></p>
            <p>*** Gracias por su preferencia ***</p>
        </div>
    </div>
</body>
</html>