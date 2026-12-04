<?php
declare(strict_types=1);

/**
 * Purga postulaciones «Trabaja con nosotros» vencidas (90 días → borrado total BD + CV).
 *
 * Uso:
 *   php core/migrations/cleanup_trabaja_postulaciones.php           # dry-run
 *   php core/migrations/cleanup_trabaja_postulaciones.php --apply # ejecutar
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/trabaja_con_nosotros_helper.php';

$pdo->exec('SET NAMES utf8mb4');

$argvList = $argv ?? [];
$apply = in_array('--apply', $argvList, true);
$dias = trabaja_postulacion_dias_retencion();

$st = $pdo->prepare(
    'SELECT COUNT(*) FROM trabaja_postulacion
     WHERE fecha_registro < DATE_SUB(NOW(), INTERVAL ? DAY)'
);
$st->execute([$dias]);
$pendientes = (int) $st->fetchColumn();

$report = [
    'ok' => true,
    'modo' => $apply ? 'apply' : 'dry-run',
    'dias_retencion' => $dias,
    'pendientes' => $pendientes,
    'eliminadas' => 0,
    'errores' => 0,
];

if ($apply && $pendientes > 0) {
    $res = trabaja_postulaciones_purgar_vencidas($pdo, $dias, 500);
    $report['eliminadas'] = (int) ($res['eliminadas'] ?? 0);
    $report['errores'] = (int) ($res['errores'] ?? 0);
    $report['revisadas'] = (int) ($res['revisadas'] ?? 0);
}

echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
