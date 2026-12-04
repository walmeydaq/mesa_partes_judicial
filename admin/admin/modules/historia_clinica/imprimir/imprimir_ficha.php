<?php

require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();
// Ajuste de ruta para llegar a db/ desde admin/imprimir/
require_once __DIR__ . '/../../../../core/config_load.php';

if (!isset($_SESSION['usuario']) || empty($_GET['id'])) {
    die("Acceso denegado");
}

$id_paciente = (int)$_GET['id'];

// 1. OBTENER DATOS DE LA EMPRESA
$stmtConfig = $pdo->query("SELECT titulo_web, url_logo FROM configuracion LIMIT 1");
$config = $stmtConfig->fetch(PDO::FETCH_ASSOC);
$rutaLogoDB = $config['url_logo'] ?? ''; 
$rutaLogoFisica = !empty($rutaLogoDB) ? '../../../../' . $rutaLogoDB : ''; 

// 2. OBTENER DATOS DEL PACIENTE (Incluimos fecha_registro)
$sql = "SELECT *, 
        CONCAT(id_tipo_doc, '/', serie_doc, '-', num_doc) as codigo_historia,
        DATE_FORMAT(fecha_nacimiento, '%d / %m / %Y') as fecha_nac_fmt,
        DATE_FORMAT(fecha_registro, '%d / %m / %Y %H:%i') as fecha_reg_fmt 
        FROM pacientes WHERE id_paciente = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_paciente]);
$paciente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paciente) die("Paciente no encontrado");

// Preparar textos
$nombreCompleto = mb_strtoupper(($paciente['nombres'] ?? '') . ' ' . ($paciente['apellidos'] ?? ''));
$telefonos = trim(($paciente['telefono'] ?? '') . ' ' . ($paciente['celular'] ?? ''));

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha Paciente - <?= htmlspecialchars($paciente['nombres']) ?></title>
    <style>
        /* CONFIGURACIÓN PARA ELIMINAR DATOS DEL NAVEGADOR */
        @page {
            size: A4;
            margin: 0; 
        }
        
        body {
            margin: 1.5cm;
            font-family: 'Arial', sans-serif;
            font-size: 13px;
            color: #000;
            line-height: 1.5;
            background-color: #fff;
        }

        header, footer, .no-print {
            display: none !important;
        }

        /* CABECERA */
        .header-print {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }

        .logo-container {
            width: 30%;
        }

        .logo-img {
            width: 100px; /* Tamaño fijo solicitado */
            height: auto;
            max-height: 60px;
            object-fit: contain;
        }

        .title-container {
            width: 40%;
            text-align: center;
        }

        .title-ficha {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .hc-container {
            width: 30%;
            text-align: right;
        }

        /* NÚMERO DE HISTORIA CLÍNICA GRANDE */
        .hc-number {
            font-size: 24px;
            font-weight: bold;
            display: block;
            border: 1px solid #000;
            padding: 5px;
            background: #f9f9f9;
        }

        .fecha-registro {
            font-size: 11px;
            margin-top: 5px;
            color: #333;
        }

        /* CUERPO DE LA FICHA */
        .section-title {
            margin-top: 20px;
            margin-bottom: 12px;
            font-weight: bold;
            text-transform: uppercase;
            background-color: #f2f2f2;
            padding: 4px 10px;
            border: 1px solid #000;
            font-size: 14px;
        }

        .form-row {
            margin-bottom: 8px;
            display: flex;
            align-items: baseline;
            width: 100%;
        }

        .label {
            font-weight: bold;
            margin-right: 8px;
            white-space: nowrap;
            min-width: 160px;
        }

        .data-line {
            flex-grow: 1;
            border-bottom: 1px dashed #000;
            padding-left: 5px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px;
            min-height: 18px;
        }

        .signature-container {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-box {
            text-align: center;
            width: 250px;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 60px;
            padding-top: 5px;
        }

        @media print {
            .no-print { display: none; }
            body { margin: 1.5cm; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="header-print">
        <div class="logo-container">
            <?php if (!empty($rutaLogoFisica) && file_exists(__DIR__ . '/' . $rutaLogoFisica)): ?>
                <img src="<?= $rutaLogoFisica ?>" alt="Logo" class="logo-img">
            <?php endif; ?>
        </div>

        <div class="title-container">
            <div class="title-ficha">FICHA DE DATOS<br>DEL PACIENTE</div>
        </div>

        <div class="hc-container">
            <span style="font-size: 10px; font-weight: bold;">HISTORIA CLÍNICA:</span>
            <span class="hc-number"><?= $paciente['codigo_historia'] ?></span>
            <div class="fecha-registro">
                <strong>Registrado:</strong> <?= $paciente['fecha_reg_fmt'] ?>
            </div>
        </div>
    </div>

    <div class="info-section">
        <div class="form-row">
            <span class="label">Nombres y Apellidos:</span>
            <div class="data-line"><?= $nombreCompleto ?></div>
        </div>

        <div class="form-row">
            <span class="label">DNI:</span>
            <div class="data-line" style="flex-grow: 0; width: 150px;"><?= $paciente['dni'] ?></div>
            <span class="label" style="min-width: 100px; margin-left: 20px;">F. Nacimiento:</span>
            <div class="data-line"><?= $paciente['fecha_nac_fmt'] ?></div>
        </div>

        <div class="form-row">
            <span class="label">Dirección:</span>
            <div class="data-line"><?= $paciente['direccion'] ?? '' ?></div>
        </div>

        <div class="form-row">
            <span class="label">Ocupación:</span>
            <div class="data-line" style="flex-grow: 1;"><?= $paciente['ocupacion'] ?? '' ?></div>
            <span class="label" style="min-width: 100px; margin-left: 20px;">Estado Civil:</span>
            <div class="data-line"><?= $paciente['estado_civil'] ?? '' ?></div>
        </div>

        <div class="form-row">
            <span class="label">Teléfonos:</span>
            <div class="data-line"><?= $telefonos ?></div>
        </div>

        <div class="form-row">
            <span class="label">E-mail:</span>
            <div class="data-line"><?= $paciente['email'] ?? '' ?></div>
        </div>
    </div>

    <div class="section-title">Antecedentes y Datos Clínicos</div>

    <div class="form-row">
        <span class="label">Grupo Sanguíneo:</span>
        <div class="data-line"><?= $paciente['grupo_sanguineo'] ?? '' ?></div>
    </div>

    <div class="form-row">
        <span class="label">Alergias:</span>
        <div class="data-line"><?= $paciente['antecedentes_alergias'] ?? '' ?></div>
    </div>

    <div class="form-row">
        <span class="label">Antecedentes Patológicos:</span>
        <div class="data-line"><?= $paciente['antecedentes_patologicos'] ?? '' ?></div>
    </div>

    <div class="form-row">
        <span class="label">Hábitos Nocivos:</span>
        <div class="data-line"><?= $paciente['habitos_nocivos'] ?? '' ?></div>
    </div>

    <div class="form-row">
        <span class="label">Medicación Actual:</span>
        <div class="data-line"><?= $paciente['medicacion_actual'] ?? '' ?></div>
    </div>

    <div class="form-row">
        <span class="label">Observaciones / Adicional:</span>
        <div class="data-line"><?= $paciente['datos_adicionales'] ?? '' ?></div>
    </div>

    <div class="signature-container">
        <div class="signature-box">
            <div class="signature-line">
                <strong>FIRMA DEL PACIENTE</strong><br>
                D.N.I.: <?= $paciente['dni'] ?>
            </div>
        </div>
    </div>

</body>
</html>