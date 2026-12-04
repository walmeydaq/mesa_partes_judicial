<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin') || !isset($_GET['id'])) {
    exit('Acceso no autorizado.');
}

require_once __DIR__ . '/../../../../core/config_load.php';

$id_despacho = (int) $_GET['id'];
$id_est_sesion = (int) ($_SESSION['id_establecimiento'] ?? 0);

try {
    $sqlD = "SELECT d.*,
             org.nombre as agencia_origen,
             dest.nombre as agencia_destino,
             u.nombres as usuario_crea
             FROM despachos d
             INNER JOIN establecimientos org ON d.id_agencia_origen = org.id_establecimiento
             INNER JOIN establecimientos dest ON d.id_agencia_destino = dest.id_establecimiento
             INNER JOIN usuario u ON d.id_usuario_crea = u.id_usuario
             WHERE d.id_despacho = ?";

    $stmtD = $pdo->prepare($sqlD);
    $stmtD->execute([$id_despacho]);
    $despacho = $stmtD->fetch(PDO::FETCH_ASSOC);

    if (!$despacho) {
        exit('Despacho no encontrado.');
    }

    $origen = (int) ($despacho['id_agencia_origen'] ?? 0);
    $destino = (int) ($despacho['id_agencia_destino'] ?? 0);
    if ($id_est_sesion > 0 && $id_est_sesion !== $origen && $id_est_sesion !== $destino) {
        exit('Acceso no autorizado.');
    }

    $stmtItems = $pdo->prepare("SELECT e.id_encomienda,
            CONCAT(e.serie_doc, '-', e.num_doc) as codigo_guia,
            e.peso_kg,
            e.tipo_pago,
            rem.nombres_razon as remitente,
            des.nombres_razon as destinatario
        FROM encomiendas e
        INNER JOIN clientes rem ON e.id_remitente = rem.id_cliente
        INNER JOIN clientes des ON e.id_destinatario = des.id_cliente
        WHERE e.id_despacho = ?
        ORDER BY e.serie_doc ASC, e.num_doc ASC");
    $stmtItems->execute([$id_despacho]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('formato_despacho: ' . $e->getMessage());
    exit('Error al cargar el manifiesto.');
}

$doc = htmlspecialchars((string) (($despacho['serie_doc'] ?? '') . '-' . ($despacho['num_doc'] ?? '')), ENT_QUOTES, 'UTF-8');
$totalPeso = 0.0;
foreach ($items as $item) {
    $totalPeso += (float) ($item['peso_kg'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Manifiesto <?= $doc ?></title>
    <style>
        * { font-family: Arial, sans-serif; font-size: 12px; }
        body { margin: 20px; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #333; padding: 6px; }
        th { background: #f0f0f0; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print();">
    <div class="no-print center" style="margin-bottom: 15px;">
        <button type="button" onclick="window.print();">Imprimir</button>
        <button type="button" onclick="window.close();">Cerrar</button>
    </div>

    <div class="center">
        <div class="bold" style="font-size: 18px;">MANIFIESTO DE DESPACHO</div>
        <div>Documento: <span class="bold"><?= $doc ?></span></div>
        <div>Fecha: <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) ($despacho['fecha_crea'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <table style="margin-top: 20px; border: none;">
        <tr>
            <td style="border:none;"><span class="bold">Origen:</span> <?= htmlspecialchars((string) $despacho['agencia_origen'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border:none;"><span class="bold">Destino:</span> <?= htmlspecialchars((string) $despacho['agencia_destino'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td style="border:none;"><span class="bold">Placa:</span> <?= htmlspecialchars((string) ($despacho['vehiculo_placa'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border:none;"><span class="bold">Conductor:</span> <?= htmlspecialchars((string) ($despacho['conductor_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td style="border:none;" colspan="2"><span class="bold">Usuario:</span> <?= htmlspecialchars((string) $despacho['usuario_crea'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Guía</th>
                <th>Remitente</th>
                <th>Destinatario</th>
                <th>Peso (KG)</th>
                <th>Pago</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="6" class="center">Sin encomiendas vinculadas.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td><?= (int) ($i + 1) ?></td>
                        <td><?= htmlspecialchars((string) $item['codigo_guia'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['remitente'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['destinatario'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['peso_kg'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(strtoupper((string) ($item['tipo_pago'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="bold" style="text-align:right;">Total bultos / peso:</td>
                <td class="bold"><?= count($items) ?> / <?= number_format($totalPeso, 2) ?> KG</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
