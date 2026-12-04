<?php
declare(strict_types=1);

/**
 * Constancia / hoja imprimible del Libro de reclamaciones.
 * Acceso: /libro_reclamaciones_hoja?codigo=LR-…&t=token
 */
require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/libro_reclamaciones_helper.php';

$codigo = trim((string) ($_GET['codigo'] ?? ''));
$token = trim((string) ($_GET['t'] ?? ''));

if ($codigo === '' || !libro_reclamaciones_token_valido($codigo, $token)) {
    http_response_code(403);
    echo 'Enlace de hoja no válido o incompleto.';
    exit;
}

$row = libro_reclamaciones_por_codigo($pdo, $codigo);
if (!$row) {
    http_response_code(404);
    echo 'Hoja no encontrada.';
    exit;
}

$prov = libro_reclamaciones_proveedor($pdo);
$tipos = libro_reclamaciones_tipos();
$estados = libro_reclamaciones_estados();
$tipo = (string) $row['tipo'];
$plazo = libro_reclamaciones_plazo_dias($tipo);
$fechaReg = !empty($row['fecha_registro']) ? date('d/m/Y H:i', strtotime((string) $row['fecha_registro'])) : '—';
$fechaResp = !empty($row['fecha_respuesta']) ? date('d/m/Y H:i', strtotime((string) $row['fecha_respuesta'])) : null;

$e = static function ($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hoja <?= $e($row['codigo']) ?> — Libro de reclamaciones</title>
  <style>
    :root { --ink:#1f2937; --muted:#64748b; --line:#d1d5db; --gold:#B9984B; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Georgia, 'Times New Roman', serif; color: var(--ink); background: #f3f4f6; }
    .sheet { max-width: 800px; margin: 24px auto; background: #fff; border: 1px solid var(--line); padding: 28px 32px; }
    h1 { margin: 0 0 4px; font-size: 1.35rem; text-align: center; text-transform: uppercase; letter-spacing: .04em; }
    .sub { text-align: center; color: var(--muted); font-size: .9rem; margin: 0 0 18px; }
    .codigo { text-align: center; font-weight: 700; font-size: 1.1rem; margin: 0 0 20px; color: var(--gold); }
    h2 { font-size: 1rem; margin: 18px 0 8px; border-bottom: 1px solid var(--line); padding-bottom: 4px; }
    dl { margin: 0; display: grid; grid-template-columns: 180px 1fr; gap: 6px 12px; font-size: .92rem; }
    dt { color: var(--muted); }
    dd { margin: 0; }
    .block { margin: 8px 0 0; font-size: .92rem; line-height: 1.5; white-space: pre-wrap; }
    .note { margin-top: 22px; font-size: .82rem; color: var(--muted); line-height: 1.45; }
    .actions { text-align: center; margin: 16px 0 0; }
    .actions button { font: inherit; padding: 8px 16px; cursor: pointer; }
    @media print {
      body { background: #fff; }
      .sheet { margin: 0; border: none; max-width: none; }
      .actions { display: none; }
    }
  </style>
</head>
<body>
  <div class="sheet">
    <h1>Libro de reclamaciones</h1>
    <p class="sub">Hoja de reclamación / queja — Código de Protección y Defensa del Consumidor (Ley 29571)</p>
    <p class="codigo">N.º <?= $e($row['codigo']) ?></p>

    <h2>1. Identificación del proveedor</h2>
    <dl>
      <dt>Razón social</dt><dd><?= $e($prov['razon_social']) ?></dd>
      <dt>RUC</dt><dd><?= $e($prov['ruc'] !== '' ? $prov['ruc'] : '—') ?></dd>
      <dt>Dirección</dt><dd><?php
        $dirParts = array_filter([
            trim((string) ($prov['direccion'] ?? '')),
            trim((string) ($prov['distrito'] ?? '')),
            trim((string) ($prov['provincia'] ?? '')),
            trim((string) ($prov['departamento'] ?? '')),
        ], static fn ($p) => $p !== '');
        echo $e($dirParts !== [] ? implode(', ', $dirParts) : '—');
      ?></dd>
    </dl>

    <h2>2. Identificación del consumidor</h2>
    <dl>
      <dt>Nombre</dt><dd><?= $e($row['nombres']) ?></dd>
      <dt>Documento</dt><dd><?= $e($row['documento_tipo'] . ' ' . $row['documento_nro']) ?></dd>
      <dt>Domicilio</dt><dd><?= $e($row['domicilio']) ?><?= $row['distrito'] !== '' ? ', ' . $e($row['distrito']) : '' ?></dd>
      <dt>Teléfono</dt><dd><?= $e($row['telefono']) ?></dd>
      <dt>Correo</dt><dd><?= $e($row['email']) ?></dd>
    </dl>

    <h2>3. Identificación del bien contratado</h2>
    <dl>
      <dt>Bien / servicio</dt><dd><?= $e($row['descripcion_bien']) ?></dd>
      <dt>Monto</dt><dd><?= $row['monto'] !== null && $row['monto'] !== '' ? 'S/ ' . $e(number_format((float) $row['monto'], 2)) : '—' ?></dd>
      <dt>Pedido / ref.</dt><dd><?= $e($row['pedido_ref'] ?: '—') ?></dd>
    </dl>

    <h2>4. Detalle de la <?= $e(strtolower($tipos[$tipo] ?? $tipo)) ?></h2>
    <dl>
      <dt>Tipo</dt><dd><?= $e($tipos[$tipo] ?? $tipo) ?></dd>
      <dt>Fecha registro</dt><dd><?= $e($fechaReg) ?></dd>
      <dt>Estado</dt><dd><?= $e($estados[(string) $row['estado']] ?? $row['estado']) ?></dd>
    </dl>
    <div class="block"><?= $e($row['detalle']) ?></div>
    <?php if (!empty($row['pedido_consumidor'])): ?>
    <h2>5. Pedido del consumidor</h2>
    <div class="block"><?= $e($row['pedido_consumidor']) ?></div>
    <?php endif; ?>

    <?php if (!empty($row['respuesta_admin'])): ?>
    <h2>Respuesta del proveedor</h2>
    <dl>
      <dt>Fecha respuesta</dt><dd><?= $e($fechaResp ?: '—') ?></dd>
    </dl>
    <div class="block"><?= $e($row['respuesta_admin']) ?></div>
    <?php endif; ?>

    <p class="note">
      Plazo orientativo de atención: <?= (int) $plazo ?> días hábiles desde el registro
      (<?= $tipo === 'queja' ? 'queja' : 'reclamo' ?>).
      Esta constancia acredita el registro de la hoja en el libro virtual del proveedor.
      Conserva este documento. La presentación de un reclamo no impide acudir a otras instancias.
    </p>

    <div class="actions">
      <button type="button" onclick="window.print()">Imprimir / guardar PDF</button>
    </div>
  </div>
</body>
</html>
