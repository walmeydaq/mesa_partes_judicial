<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin') || !isset($_GET['id'])) {
    exit('Acceso no autorizado.');
}

require_once __DIR__ . '/../../../../core/config_load.php';

$id = (int) $_GET['id'];
$id_est_sesion = (int) ($_SESSION['id_establecimiento'] ?? 0);

try {
    // Consulta extendida para traer nombres de agencias y clientes
    $sql = "SELECT e.*, 
            CONCAT(e.serie_doc, '-', e.num_doc) as codigo_seguimiento,
            c_rem.dni_ruc as rem_dni, c_rem.nombres_razon as rem_nombre,
            c_des.dni_ruc as des_dni, c_des.nombres_razon as des_nombre,
            a_orig.nombre as agencia_origen,
            a_dest.nombre as agencia_destino,
            u.nombres as cajero
            FROM encomiendas e
            INNER JOIN clientes c_rem ON e.id_remitente = c_rem.id_cliente
            INNER JOIN clientes c_des ON e.id_destinatario = c_des.id_cliente
            INNER JOIN establecimientos a_orig ON e.id_agencia_origen = a_orig.id_establecimiento
            INNER JOIN establecimientos a_dest ON e.id_agencia_destino = a_dest.id_establecimiento
            INNER JOIN usuario u ON e.id_usuario_admision = u.id_usuario
            WHERE e.id_encomienda = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $enc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$enc) {
        exit('Encomienda no encontrada.');
    }

    $id_est_enc = (int) ($enc['id_establecimiento'] ?? 0);
    $id_ag_orig = (int) ($enc['id_agencia_origen'] ?? 0);
    if ($id_est_sesion > 0 && $id_est_sesion !== $id_est_enc && $id_est_sesion !== $id_ag_orig) {
        exit('Acceso no autorizado.');
    }

} catch (Throwable $e) {
    error_log('ticket admision: ' . $e->getMessage());
    exit('Error al cargar el ticket.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket - <?= $enc['codigo_seguimiento'] ?></title>
    <style>
        * { font-family: 'Courier New', Courier, monospace; font-size: 12px; line-height: 1.2; }
        .ticket { width: 80mm; margin: 0 auto; padding: 5px; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .header { margin-bottom: 10px; border-bottom: 1px dashed #000; padding-bottom: 5px; }
        .section { margin-top: 8px; border-bottom: 1px dashed #000; padding-bottom: 5px; }
        .total { font-size: 16px; margin-top: 10px; }
        .clave { font-size: 18px; border: 1px solid #000; padding: 5px; display: inline-block; margin-top: 5px; }
        
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 0; }
            @page { margin: 0; }
        }
    </style>
</head>
<body onload="window.print();">

    <div class="no-print" style="background:#eee; padding:10px; text-align:center;">
        <button onclick="window.print();">Imprimir Ticket</button>
        <button onclick="window.close();">Cerrar</button>
    </div>

    <div class="ticket">
        <div class="header center">
            <span class="bold" style="font-size:16px;">SISMYPE LOGISTIC</span><br>
            <?= htmlspecialchars($enc['agencia_origen']) ?><br>
            FECHA: <?= date('d/m/Y H:i', strtotime($enc['fecha_admision'])) ?><br>
            <span class="bold">GUÍA: <?= $enc['codigo_seguimiento'] ?></span>
        </div>

        <div class="section">
            <span class="bold">REMITENTE:</span><br>
            <?= htmlspecialchars($enc['rem_nombre']) ?><br>
            DOC: <?= $enc['rem_dni'] ?>
        </div>

        <div class="section">
            <span class="bold">DESTINATARIO:</span><br>
            <?= htmlspecialchars($enc['des_nombre']) ?><br>
            DOC: <?= $enc['des_dni'] ?>
        </div>

        <div class="section">
            <span class="bold">DESTINO:</span><br>
            <span class="bold" style="font-size:14px;"><?= htmlspecialchars($enc['agencia_destino']) ?></span>
        </div>

        <div class="section">
            <span class="bold">DETALLE:</span><br>
            Contenido: <?= htmlspecialchars($enc['descripcion_contenido']) ?><br>
            Peso: <?= $enc['peso_kg'] ?> KG
        </div>

        <div class="section center">
            <span class="bold">CLAVE DE RECOJO (SEGURIDAD):</span><br>
            <div class="clave"><?= htmlspecialchars($enc['clave_recojo']) ?></div><br>
            <small>No comparta esta clave con extraños</small>
        </div>

        <div class="section">
            TIPO PAGO: <span class="bold"><?= strtoupper($enc['tipo_pago']) ?></span><br>
            <div class="total bold center">
                TOTAL: S/ <?= number_format((float)$enc['precio_flete'], 2) ?>
            </div>
        </div>

        <div class="footer center" style="margin-top:15px;">
            Gracias por su preferencia.<br>
            Cajero: <?= htmlspecialchars($enc['cajero']) ?><br><br>
            .
        </div>
    </div>

</body>
</html>